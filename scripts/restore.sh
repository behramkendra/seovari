#!/bin/bash

# SEO Vari Restore Script
# This script restores SEO Vari from a backup

set -e

echo "🔄 Starting SEO Vari restore..."

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if backup file is provided
if [ $# -eq 0 ]; then
    print_error "Please provide backup file path"
    echo "Usage: $0 <backup_file.tar.gz>"
    exit 1
fi

BACKUP_FILE="$1"
BACKUP_DIR="/var/backups/seovari"
TEMP_DIR="/tmp/seovari_restore_$(date +%s)"

# Check if backup file exists
if [ ! -f "$BACKUP_FILE" ]; then
    print_error "Backup file not found: $BACKUP_FILE"
    exit 1
fi

print_status "Backup file: $BACKUP_FILE"

# Create temporary directory
print_status "Creating temporary directory..."
mkdir -p "$TEMP_DIR"

# Extract backup
print_status "Extracting backup..."
tar -xzf "$BACKUP_FILE" -C "$TEMP_DIR"

# Find the extracted directory
EXTRACTED_DIR=$(find "$TEMP_DIR" -maxdepth 1 -type d -name "seovari_backup_*" | head -1)

if [ -z "$EXTRACTED_DIR" ]; then
    print_error "Could not find extracted backup directory"
    exit 1
fi

print_status "Extracted directory: $EXTRACTED_DIR"

# Stop services
print_status "Stopping services..."
sudo systemctl stop seovari-backend
sudo systemctl stop seovari-frontend
sudo systemctl stop seovari-crawler

# Restore database
print_status "Restoring database..."
if [ -f "$EXTRACTED_DIR/database.sql" ]; then
    sudo mysql -u seovari_user -p'SecurePassword123!' seovari_db < "$EXTRACTED_DIR/database.sql"
    print_status "Database restored successfully"
else
    print_warning "Database backup not found, skipping database restore"
fi

# Restore application files
print_status "Restoring application files..."
if [ -d "$EXTRACTED_DIR/seovari" ]; then
    sudo rm -rf /var/www/seovari
    sudo cp -r "$EXTRACTED_DIR/seovari" /var/www/
    print_status "Application files restored successfully"
else
    print_error "Application files not found in backup"
    exit 1
fi

# Restore Nginx configuration
print_status "Restoring Nginx configuration..."
if [ -f "$EXTRACTED_DIR/nginx.conf" ]; then
    sudo cp "$EXTRACTED_DIR/nginx.conf" /etc/nginx/sites-available/seovari
    sudo nginx -t
    print_status "Nginx configuration restored successfully"
else
    print_warning "Nginx configuration not found in backup"
fi

# Restore systemd services
print_status "Restoring systemd services..."
for service_file in "$EXTRACTED_DIR"/seovari-*.service; do
    if [ -f "$service_file" ]; then
        sudo cp "$service_file" /etc/systemd/system/
        print_status "Restored: $(basename "$service_file")"
    fi
done

# Reload systemd
sudo systemctl daemon-reload

# Set permissions
print_status "Setting permissions..."
sudo chown -R www-data:www-data /var/www/seovari
sudo chmod -R 755 /var/www/seovari
sudo chmod -R 775 /var/www/seovari/backend/storage
sudo chmod -R 775 /var/www/seovari/backend/bootstrap/cache

# Start services
print_status "Starting services..."
sudo systemctl start seovari-backend
sudo systemctl start seovari-frontend
sudo systemctl start seovari-crawler
sudo systemctl restart nginx

# Check service status
print_status "Checking service status..."
sudo systemctl status seovari-backend --no-pager
sudo systemctl status seovari-frontend --no-pager
sudo systemctl status seovari-crawler --no-pager

# Cleanup
print_status "Cleaning up temporary files..."
rm -rf "$TEMP_DIR"

print_status "Restore completed successfully! 🎉"
print_status "All services are running and restored from backup."

# Show backup info if available
if [ -f "$EXTRACTED_DIR/backup_info.txt" ]; then
    print_status "Backup information:"
    cat "$EXTRACTED_DIR/backup_info.txt"
fi

