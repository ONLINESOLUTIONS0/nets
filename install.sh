#!/bin/bash
# aaPanel Laravel Installer Script

echo "================================================="
echo "    aaPanel Web Server Installer for Laravel"
echo "================================================="

# Ensure we are in the script's directory
DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
cd $DIR

echo "[1/7] Setting directory permissions for aaPanel (user: www)..."
chown -R www:www .
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod -R 775 storage bootstrap/cache
chmod -R 775 public

echo "[2/7] Checking for .env file..."
if [ ! -f .env ]; then
    echo "Creating .env from .env.example..."
    cp .env.example .env
    
    # Prompt for database credentials
    echo "================================================="
    echo "    Database Configuration"
    echo "================================================="
    read -p "Enter Database Name: " db_name
    read -p "Enter Database User: " db_user
    read -p "Enter Database Password: " db_pass
    
    # Update .env with new credentials
    sed -i "s/DB_DATABASE=.*/DB_DATABASE=$db_name/" .env
    sed -i "s/DB_USERNAME=.*/DB_USERNAME=$db_user/" .env
    sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$db_pass/" .env
    sed -i "s/APP_ENV=.*/APP_ENV=production/" .env
    sed -i "s/APP_DEBUG=.*/APP_DEBUG=false/" .env
    
    echo "Database configured in .env"
else
    echo ".env file already exists. Skipping DB prompt."
fi

echo "[3/7] Installing Composer Dependencies..."
# Check if composer is installed
if ! command -v composer &> /dev/null
then
    echo "Composer could not be found. Please ensure Composer is installed in aaPanel."
    exit 1
fi
composer install --optimize-autoloader --no-dev

echo "[4/7] Generating Application Key..."
php artisan key:generate --force

echo "[5/7] Running Database Migrations..."
php artisan migrate --force

echo "[6/7] Creating Storage Symlink..."
php artisan storage:link

echo "[7/7] Optimizing Application (Caching)..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set permissions one last time for generated files
chown -R www:www storage bootstrap/cache

echo "================================================="
echo "    Installation Complete!"
echo "================================================="
echo "Note: Make sure to point your aaPanel website's Document Root to the '/public' directory of this folder."
echo "Also, disable 'open_basedir' (cross-site attack restriction) in your aaPanel website settings if you get 500 errors."
echo "================================================="
