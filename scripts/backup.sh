#!/bin/bash

# SEO Vari Backup Script
# This script creates a complete backup of the SEO Vari platform

set -e

echo "💾 Starting SEO Vari backup..."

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

# Configuration
BACKUP_DIR="/var/backups/seovari"
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_NAME="seovari_backup_$DATE"
BACKUP_PATH="$BACKUP_DIR/$BACKUP_NAME"

# Create backup directory
print_status "Creating backup directory..."
sudo mkdir -p "$BACKUP_PATH"

# Backup database
print_status "Backing up database..."
sudo mysqldump -u seovari_user -p'SecurePassword123!' seovari_db > "$BACKUP_PATH/database.sql"

# Backup application files
print_status "Backing up application files..."
sudo cp -r /var/www/seovari "$BACKUP_PATH/"

# Backup Nginx configuration
print_status "Backing up Nginx configuration..."
sudo cp /etc/nginx/sites-available/seovari "$BACKUP_PATH/nginx.conf"

# Backup systemd services
print_status "Backing up systemd services..."
sudo cp /etc/systemd/system/seovari-*.service "$BACKUP_PATH/"

# Create backup info file
print_status "Creating backup info file..."
cat > "$BACKUP_PATH/backup_info.txt" << EOF
SEO Vari Backup Information
==========================
Backup Date: $(date)
Backup Name: $BACKUP_NAME
Database: seovari_db
Application Path: /var/www/seovari
Nginx Config: /etc/nginx/sites-available/seovari
Services: seovari-backend, seovari-frontend, seovari-crawler

Restore Instructions:
1. Stop all services: sudo systemctl stop seovari-*
2. Restore database: mysql -u seovari_user -p seovari_db < database.sql
3. Restore files: sudo cp -r seovari/* /var/www/seovari/
4. Restore configs: sudo cp nginx.conf /etc/nginx/sites-available/seovari
5. Restore services: sudo cp seovari-*.service /etc/systemd/system/
6. Set permissions: sudo chown -R www-data:www-data /var/www/seovari
7. Start services: sudo systemctl start seovari-*
EOF

# Compress backup
print_status "Compressing backup..."
cd "$BACKUP_DIR"
sudo tar -czf "$BACKUP_NAME.tar.gz" "$BACKUP_NAME"
sudo rm -rf "$BACKUP_NAME"

# Set permissions
sudo chown $USER:$USER "$BACKUP_NAME.tar.gz"

# Calculate backup size
BACKUP_SIZE=$(du -h "$BACKUP_NAME.tar.gz" | cut -f1)

print_status "Backup completed successfully! 🎉"
print_status "Backup file: $BACKUP_PATH.tar.gz"
print_status "Backup size: $BACKUP_SIZE"

# Clean old backups (keep last 7 days)
print_status "Cleaning old backups..."
find "$BACKUP_DIR" -name "seovari_backup_*.tar.gz" -mtime +7 -delete

print_status "Backup process completed!"

