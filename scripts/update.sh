#!/bin/bash

# SEO Vari Update Script
# This script updates the SEO Vari platform to the latest version

set -e

echo "🔄 Starting SEO Vari update..."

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

# Check if running as root
if [[ $EUID -eq 0 ]]; then
   print_error "This script should not be run as root for security reasons"
   exit 1
fi

# Create backup
print_status "Creating backup..."
BACKUP_DIR="/var/backups/seovari/$(date +%Y%m%d_%H%M%S)"
sudo mkdir -p "$BACKUP_DIR"
sudo cp -r /var/www/seovari "$BACKUP_DIR/"
print_status "Backup created at: $BACKUP_DIR"

# Stop services
print_status "Stopping services..."
sudo systemctl stop seovari-backend
sudo systemctl stop seovari-frontend
sudo systemctl stop seovari-crawler

# Update Backend
print_status "Updating Backend..."
cd /var/www/seovari/backend
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Update Frontend
print_status "Updating Frontend..."
cd /var/www/seovari/frontend
npm install
npm run build

# Update SERP Crawler
print_status "Updating SERP Crawler..."
cd /var/www/seovari/serp-crawler
npm install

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

# Check service status
print_status "Checking service status..."
sudo systemctl status seovari-backend --no-pager
sudo systemctl status seovari-frontend --no-pager
sudo systemctl status seovari-crawler --no-pager

print_status "Update completed successfully! 🎉"
print_status "All services are running and updated."

