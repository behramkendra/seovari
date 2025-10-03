#!/bin/bash

# SEO Vari Installation Script for Ubuntu 22.04
# This script installs all dependencies and sets up the SEO Vari platform

set -e

echo "🚀 Starting SEO Vari installation..."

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

# Update system packages
print_status "Updating system packages..."
sudo apt update && sudo apt upgrade -y

# Install required packages
print_status "Installing required packages..."
sudo apt install -y \
    nginx \
    mysql-server \
    php8.3 \
    php8.3-fpm \
    php8.3-mysql \
    php8.3-xml \
    php8.3-mbstring \
    php8.3-curl \
    php8.3-zip \
    php8.3-gd \
    php8.3-intl \
    php8.3-bcmath \
    nodejs \
    npm \
    composer \
    git \
    curl \
    wget \
    unzip \
    software-properties-common \
    apt-transport-https \
    ca-certificates \
    gnupg \
    lsb-release

# Install Node.js 18.x
print_status "Installing Node.js 18.x..."
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# Install PM2 globally
print_status "Installing PM2..."
sudo npm install -g pm2

# Configure MySQL
print_status "Configuring MySQL..."
sudo mysql -e "CREATE DATABASE IF NOT EXISTS seovari_db;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'seovari_user'@'localhost' IDENTIFIED BY 'SecurePassword123!';"
sudo mysql -e "GRANT ALL PRIVILEGES ON seovari_db.* TO 'seovari_user'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"

# Create application directory
print_status "Creating application directory..."
sudo mkdir -p /var/www/seovari
sudo chown -R $USER:$USER /var/www/seovari

# Copy application files
print_status "Copying application files..."
cp -r backend /var/www/seovari/
cp -r frontend /var/www/seovari/
cp -r serp-crawler /var/www/seovari/

# Install Backend dependencies
print_status "Installing Backend dependencies..."
cd /var/www/seovari/backend
composer install --optimize-autoloader --no-dev

# Configure Backend
print_status "Configuring Backend..."
cp env.example .env
php artisan key:generate
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
print_status "Running database migrations..."
php artisan migrate --force

# Set permissions
print_status "Setting permissions..."
sudo chown -R www-data:www-data /var/www/seovari
sudo chmod -R 755 /var/www/seovari
sudo chmod -R 775 /var/www/seovari/backend/storage
sudo chmod -R 775 /var/www/seovari/backend/bootstrap/cache

# Install Frontend dependencies
print_status "Installing Frontend dependencies..."
cd /var/www/seovari/frontend
npm install
npm run build

# Install SERP Crawler dependencies
print_status "Installing SERP Crawler dependencies..."
cd /var/www/seovari/serp-crawler
npm install

# Create logs directory
print_status "Creating logs directory..."
mkdir -p /var/www/seovari/serp-crawler/logs
sudo chown -R www-data:www-data /var/www/seovari/serp-crawler/logs

# Configure Nginx
print_status "Configuring Nginx..."
sudo cp /var/www/seovari/deployment/nginx.conf /etc/nginx/sites-available/seovari
sudo ln -sf /etc/nginx/sites-available/seovari /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default

# Test Nginx configuration
print_status "Testing Nginx configuration..."
sudo nginx -t

# Configure Systemd services
print_status "Configuring Systemd services..."
sudo cp /var/www/seovari/deployment/seovari-backend.service /etc/systemd/system/
sudo cp /var/www/seovari/deployment/seovari-frontend.service /etc/systemd/system/
sudo cp /var/www/seovari/deployment/seovari-crawler.service /etc/systemd/system/

# Reload systemd
sudo systemctl daemon-reload

# Enable and start services
print_status "Starting services..."
sudo systemctl enable seovari-backend
sudo systemctl enable seovari-frontend
sudo systemctl enable seovari-crawler
sudo systemctl enable nginx

sudo systemctl start seovari-backend
sudo systemctl start seovari-frontend
sudo systemctl start seovari-crawler
sudo systemctl restart nginx

# Create admin user
print_status "Creating admin user..."
cd /var/www/seovari/backend
php artisan tinker --execute="
\$user = new App\Models\User();
\$user->name = 'Admin';
\$user->email = 'admin@seovari.com';
\$user->password = Hash::make('admin123');
\$user->role = 'admin';
\$user->credits = 10000;
\$user->is_active = true;
\$user->save();
echo 'Admin user created successfully';
"

# Check service status
print_status "Checking service status..."
sudo systemctl status seovari-backend --no-pager
sudo systemctl status seovari-frontend --no-pager
sudo systemctl status seovari-crawler --no-pager
sudo systemctl status nginx --no-pager

print_status "Installation completed successfully! 🎉"
print_status "You can now access SEO Vari at: http://$(curl -s ifconfig.me)"
print_status "Admin credentials: admin@seovari.com / admin123"
print_warning "Please change the admin password after first login!"

echo ""
echo "📋 Next steps:"
echo "1. Configure your domain name in Nginx"
echo "2. Set up SSL certificate with Let's Encrypt"
echo "3. Configure firewall rules"
echo "4. Set up monitoring and backups"
echo "5. Update admin password"
echo ""
echo "🔧 Useful commands:"
echo "  - Check logs: sudo journalctl -u seovari-backend -f"
echo "  - Restart services: sudo systemctl restart seovari-backend"
echo "  - Check status: sudo systemctl status seovari-backend"
echo ""

