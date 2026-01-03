# StreamHub - Detailed Installation Guide

## Table of Contents
1. [System Requirements](#system-requirements)
2. [Step-by-Step Installation](#step-by-step-installation)
3. [Configuration](#configuration)
4. [API Keys Setup](#api-keys-setup)
5. [Testing the Installation](#testing-the-installation)
6. [Troubleshooting](#troubleshooting)

## System Requirements

### Minimum Requirements
- **PHP**: 7.4 or higher
- **MySQL**: 5.7+ or MariaDB 10.2+
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **Memory**: 512MB RAM minimum (1GB+ recommended)
- **Disk Space**: 500MB minimum for application + storage for uploads
- **PHP Extensions**:
  - pdo_mysql
  - mysqli
  - curl
  - json
  - mbstring
  - openssl
  - xml
  - gd or imagick (for image processing)

### Recommended Server Configuration
- **OS**: Ubuntu 20.04/22.04 LTS or CentOS 8+
- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or MariaDB 10.6+
- **Memory**: 2GB RAM
- **CPU**: 2+ cores
- **SSL Certificate**: Let's Encrypt or commercial SSL

## Step-by-Step Installation

### Step 1: Download/Clone the Project

```bash
# Using Git
cd /var/www/
git clone https://github.com/yourusername/streamhub.git
cd streamhub

# Or download and extract ZIP
wget https://github.com/yourusername/streamhub/archive/main.zip
unzip main.zip
cd streamhub-main
```

### Step 2: Set File Permissions

```bash
# Make directories writable
chmod 755 public/uploads
chmod 755 storage/cache
chmod 755 storage/logs

# Create subdirectories if they don't exist
mkdir -p public/uploads/{posters,thumbnails,subtitles}
mkdir -p storage/{cache,logs}

# Set ownership (adjust 'www-data' based on your system)
chown -R www-data:www-data public/uploads
chown -R www-data:www-data storage
```

### Step 3: Configure Environment

```bash
# Copy environment file
cp .env.example .env

# Edit environment file
nano .env
```

Configure the following in `.env`:

```ini
# Application Settings
APP_NAME=StreamHub
APP_URL=http://yourdomain.com  # Change to your domain
APP_ENV=production             # Use 'development' for testing

# Database Configuration
DB_HOST=localhost
DB_PORT=3306
DB_NAME=streaming_platform
DB_USER=your_db_user           # Change this
DB_PASS=your_secure_password   # Change this

# Security (IMPORTANT: Generate strong random keys)
JWT_SECRET=your_super_secret_jwt_key_here_minimum_32_chars
SESSION_SECRET=your_session_secret_here

# API Keys (Get these from respective services)
TMDB_API_KEY=your_tmdb_api_key_here
YOUTUBE_API_KEY=your_youtube_api_key_here

# Logging
LOG_LEVEL=error  # Use 'debug' for development, 'error' for production
```

### Step 4: Create MySQL Database

```bash
# Login to MySQL
mysql -u root -p
```

```sql
-- Create database
CREATE DATABASE streaming_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create dedicated user (recommended)
CREATE USER 'streamhub_user'@'localhost' IDENTIFIED BY 'your_secure_password';

-- Grant privileges
GRANT ALL PRIVILEGES ON streaming_platform.* TO 'streamhub_user'@'localhost';

-- Flush privileges
FLUSH PRIVILEGES;

-- Exit MySQL
EXIT;
```

### Step 5: Import Database Schema

```bash
# Import main schema
mysql -u streamhub_user -p streaming_platform < database/schema.sql

# Import sample data (optional, for testing)
mysql -u streamhub_user -p streaming_platform < database/seed_data.sql
```

### Step 6: Configure Web Server

#### For Apache

1. **Enable Required Modules:**
```bash
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod expires
sudo systemctl restart apache2
```

2. **Create Virtual Host:**
```bash
sudo nano /etc/apache2/sites-available/streamhub.conf
```

Add the following configuration:

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/streamhub/public
    
    <Directory /var/www/streamhub/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    <Directory /var/www/streamhub/public/uploads>
        Options -ExecCGI
        php_flag engine off
        RemoveHandler .php .phtml .php3 .php4 .php5 .phps .cgi .pl .asp .aspx .shtml .shtm .fcgi .fpl .jsp
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/streamhub-error.log
    CustomLog ${APACHE_LOG_DIR}/streamhub-access.log combined
</VirtualHost>
```

3. **Enable Site and Restart:**
```bash
sudo a2ensite streamhub.conf
sudo systemctl restart apache2
```

#### For Nginx

1. **Create Server Block:**
```bash
sudo nano /etc/nginx/sites-available/streamhub
```

Add the following configuration:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/streamhub/public;
    index index.php index.html;
    
    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    
    # Main location
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;  # Adjust PHP version
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }
    
    # Deny access to sensitive files
    location ~ /\. {
        deny all;
    }
    
    location ~ \.(env|git|sql)$ {
        deny all;
    }
    
    # Disable PHP execution in uploads
    location ~* ^/uploads/.*\.php$ {
        deny all;
    }
    
    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # Logs
    access_log /var/log/nginx/streamhub-access.log;
    error_log /var/log/nginx/streamhub-error.log;
}
```

2. **Enable Site and Restart:**
```bash
sudo ln -s /etc/nginx/sites-available/streamhub /etc/nginx/sites-enabled/
sudo nginx -t  # Test configuration
sudo systemctl restart nginx
```

### Step 7: Configure PHP

Edit PHP configuration for optimal performance:

```bash
sudo nano /etc/php/7.4/fpm/php.ini  # Adjust path based on your PHP version
```

Recommended settings:

```ini
memory_limit = 256M
max_execution_time = 300
max_input_time = 300
upload_max_filesize = 50M
post_max_size = 50M
max_file_uploads = 20

# Production settings
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log

# Security
expose_php = Off
allow_url_fopen = On
allow_url_include = Off
```

Restart PHP-FPM:
```bash
sudo systemctl restart php7.4-fpm  # Adjust version
```

## Configuration

### Obtaining API Keys

#### TMDB API Key
1. Visit [https://www.themoviedb.org/](https://www.themoviedb.org/)
2. Create an account and verify your email
3. Go to Settings → API
4. Request an API key (choose "Developer")
5. Fill out the form with your application details
6. Copy the API key (v3 auth)
7. Add to `.env`: `TMDB_API_KEY=your_key_here`

#### YouTube API Key
1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project
3. Enable "YouTube Data API v3"
4. Go to "Credentials" → "Create Credentials" → "API Key"
5. Restrict the API key (HTTP referrers recommended)
6. Copy the API key
7. Add to `.env`: `YOUTUBE_API_KEY=your_key_here`

### Security Configuration

#### Generate Strong Secrets

```bash
# Generate JWT secret (use one of these methods)
openssl rand -base64 32
# OR
php -r "echo bin2hex(random_bytes(32));"
```

Add the generated secret to `.env`:
```ini
JWT_SECRET=your_generated_secret_here
```

#### Configure Firewall (Optional but Recommended)

```bash
# UFW (Ubuntu)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp  # SSH
sudo ufw enable

# Fail2ban (Brute force protection)
sudo apt install fail2ban
sudo systemctl enable fail2ban
```

### SSL Certificate (Production)

#### Using Let's Encrypt (Free)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache  # For Apache
# OR
sudo apt install certbot python3-certbot-nginx   # For Nginx

# Obtain certificate
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com  # Apache
# OR
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com   # Nginx

# Auto-renewal (certbot sets this up automatically, but verify)
sudo certbot renew --dry-run
```

Update `.env`:
```ini
APP_URL=https://yourdomain.com
```

## Testing the Installation

### 1. Test Database Connection

Create a test file: `/var/www/streamhub/test_db.php`

```php
<?php
require __DIR__ . '/includes/bootstrap.php';
try {
    $db = App\Core\Database::getInstance();
    echo "Database connection successful!";
    
    // Test query
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "\nUsers in database: " . $result['count'];
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

Access: `http://yourdomain.com/test_db.php`

**Important:** Delete this file after testing!

### 2. Test Homepage

Visit: `http://yourdomain.com/`

You should see the StreamHub homepage with navigation.

### 3. Test Login

Default admin credentials (if you imported seed data):
- Email: `admin@streamhub.com`
- Password: `admin123`

**⚠️ IMPORTANT:** Change this password immediately!

### 4. Test Admin Panel

After logging in as admin, visit: `http://yourdomain.com/admin`

You should see the admin dashboard.

## Troubleshooting

### Issue: 500 Internal Server Error

**Solutions:**
1. Check Apache/Nginx error logs:
```bash
tail -f /var/log/apache2/streamhub-error.log  # Apache
tail -f /var/log/nginx/streamhub-error.log     # Nginx
```

2. Check PHP error log:
```bash
tail -f /var/log/php_errors.log
```

3. Verify file permissions:
```bash
ls -la public/uploads storage/
```

4. Check `.htaccess` exists in `/public/` directory

### Issue: Database Connection Failed

**Solutions:**
1. Verify MySQL is running:
```bash
sudo systemctl status mysql
```

2. Test MySQL connection:
```bash
mysql -u streamhub_user -p streaming_platform
```

3. Check `.env` database credentials

4. Verify user privileges:
```sql
SHOW GRANTS FOR 'streamhub_user'@'localhost';
```

### Issue: 404 on All Pages (Except Homepage)

**Solutions:**
1. **Apache:** Enable mod_rewrite:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

2. Verify `.htaccess` in `/public/` directory

3. Check `AllowOverride All` in Apache config

4. **Nginx:** Verify `try_files` directive in config

### Issue: Images Not Loading

**Solutions:**
1. Check upload directory permissions:
```bash
chmod 755 public/uploads
chown -R www-data:www-data public/uploads
```

2. Verify image paths in database

3. Check PHP `file_uploads = On` in php.ini

### Issue: API Errors

**Solutions:**
1. Verify API keys in `.env`

2. Check API rate limits:
   - TMDB: 40 requests per 10 seconds
   - YouTube: 10,000 units per day

3. Test API connectivity:
```php
<?php
$tmdb_key = 'your_key';
$url = "https://api.themoviedb.org/3/movie/550?api_key=$tmdb_key";
$response = file_get_contents($url);
echo $response;
```

### Issue: Upload Fails

**Solutions:**
1. Check PHP upload limits in php.ini:
```ini
upload_max_filesize = 50M
post_max_size = 50M
```

2. Restart PHP-FPM after changes:
```bash
sudo systemctl restart php7.4-fpm
```

3. Check available disk space:
```bash
df -h
```

## Performance Optimization

### 1. Enable OPcache

In `php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
```

### 2. MySQL Optimization

```sql
-- Add to /etc/mysql/mysql.conf.d/mysqld.cnf
[mysqld]
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
query_cache_size = 64M
query_cache_limit = 2M
```

Restart MySQL:
```bash
sudo systemctl restart mysql
```

### 3. Enable Caching

In `config/app_config.php`:
```php
'cache' => [
    'enabled' => true,
    'ttl' => 3600,
],
```

### 4. Use CDN (Production)

Configure CDN for static assets:
1. Upload assets to CDN
2. Update asset URLs in templates
3. Configure CDN CORS headers

## Maintenance

### Regular Backups

```bash
# Database backup
mysqldump -u streamhub_user -p streaming_platform > backup_$(date +%Y%m%d).sql

# Files backup
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/uploads/

# Automated backup script
crontab -e
# Add: 0 2 * * * /path/to/backup_script.sh
```

### Log Rotation

```bash
sudo nano /etc/logrotate.d/streamhub
```

```
/var/www/streamhub/storage/logs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

### Updates

```bash
# Backup first!
git pull origin main
# Or download new version

# Run migrations if any
mysql -u streamhub_user -p streaming_platform < database/migrations/update_xxx.sql

# Clear cache
rm -rf storage/cache/*
```

## Security Checklist

- [ ] Changed default admin password
- [ ] Generated strong JWT secret
- [ ] Configured HTTPS/SSL
- [ ] Disabled directory listing
- [ ] Set proper file permissions
- [ ] Configured firewall
- [ ] Installed Fail2ban
- [ ] Regular security updates
- [ ] Database backups configured
- [ ] Monitoring set up

## Getting Help

- **Documentation:** Check README.md
- **Issues:** GitHub Issues
- **Email:** support@streamhub.com
- **Community:** [Discord/Forum link]

## Next Steps

After successful installation:

1. Change admin password
2. Configure TMDB and YouTube API keys
3. Add content via Admin Panel
4. Test streaming functionality
5. Configure backup system
6. Set up monitoring
7. Review security settings

Congratulations! Your StreamHub platform is now ready to use! 🎉
