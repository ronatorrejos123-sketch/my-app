# StreamHub - Professional Streaming Platform

A comprehensive, production-ready streaming platform built with pure PHP and MySQL following MVC architecture. Supports movies, TV series, and live TV with a complete administrative management system.

## Features

### Frontend
- ✅ Responsive modern UI with CSS Grid/Flexbox
- ✅ Movie, TV Series, and Live TV streaming
- ✅ User authentication and profile management
- ✅ Advanced search with multiple filters
- ✅ Video player integration (Plyr.io & Shaka Player)
- ✅ M3U8 support for live TV
- ✅ Watchlist and viewing history
- ✅ User ratings and reviews

### Backend Admin Panel
- ✅ Complete CRUD operations for all content types
- ✅ Bulk import functionality (CSV/JSON)
- ✅ Media file upload system
- ✅ Direct streaming URL management
- ✅ User role management (Admin, Moderator, User)
- ✅ Viewing analytics and engagement metrics
- ✅ Activity logs and moderation tools

### API Integrations
- ✅ TMDB API for movie/TV metadata
- ✅ YouTube API for trailers
- ✅ VidSrc automatic streaming URL generation

### Security
- ✅ PDO with prepared statements
- ✅ CSRF token protection
- ✅ bcrypt password hashing
- ✅ JWT session management
- ✅ Rate limiting
- ✅ Input validation and sanitization
- ✅ Role-based access control

## Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Apache/Nginx web server
- mod_rewrite enabled (for Apache)
- cURL extension
- PDO MySQL extension
- GD or Imagick extension (for image processing)

## Installation

### 1. Clone or Download

```bash
git clone https://github.com/yourusername/streamhub.git
cd streamhub
```

### 2. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` and configure your settings:

```ini
APP_NAME=StreamHub
APP_URL=http://localhost
APP_ENV=development

DB_HOST=localhost
DB_PORT=3306
DB_NAME=streaming_platform
DB_USER=root
DB_PASS=your_password

JWT_SECRET=your_super_secret_jwt_key_here
TMDB_API_KEY=your_tmdb_api_key
YOUTUBE_API_KEY=your_youtube_api_key
```

### 3. Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE streaming_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 4. Import Database Schema

```bash
mysql -u root -p streaming_platform < database/schema.sql
mysql -u root -p streaming_platform < database/seed_data.sql
```

### 5. Set Permissions

```bash
chmod 755 public/uploads
chmod 755 storage/cache
chmod 755 storage/logs
```

### 6. Configure Web Server

#### Apache (.htaccess)

Create `/public/.htaccess`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [QSA,L]
</IfModule>
```

Configure virtual host:

```apache
<VirtualHost *:80>
    ServerName streamhub.local
    DocumentRoot /path/to/streamhub/public
    
    <Directory /path/to/streamhub/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/streamhub-error.log
    CustomLog ${APACHE_LOG_DIR}/streamhub-access.log combined
</VirtualHost>
```

#### Nginx

```nginx
server {
    listen 80;
    server_name streamhub.local;
    root /path/to/streamhub/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7. Get API Keys

#### TMDB API Key
1. Go to https://www.themoviedb.org/
2. Create account and verify email
3. Go to Settings > API
4. Request API key (choose Developer)
5. Add key to `.env`

#### YouTube API Key
1. Go to https://console.cloud.google.com/
2. Create new project
3. Enable YouTube Data API v3
4. Create credentials (API key)
5. Add key to `.env`

## Default Login Credentials

After importing seed data:

**Admin Account:**
- Email: admin@streamhub.com
- Password: admin123

**Moderator Account:**
- Email: mod@streamhub.com
- Password: admin123

**User Account:**
- Email: user@example.com
- Password: admin123

**⚠️ IMPORTANT: Change these passwords immediately in production!**

## Usage

### Admin Panel

Access admin panel at: `http://yourdomain.com/admin`

**Features:**
- Dashboard with analytics
- Content management (Movies, TV Series, Live Channels)
- Bulk import from TMDB
- User management
- Activity logs
- Settings

### Adding Content

#### Method 1: Search TMDB
1. Go to Admin > Movies/TV Series
2. Click "Import from TMDB"
3. Search for title
4. Select and import

#### Method 2: Manual Entry
1. Go to Admin > Add Movie/Series
2. Fill in details manually
3. Upload poster/backdrop images
4. Add streaming URL or TMDB ID

#### Method 3: Bulk Import
1. Prepare CSV/JSON file with content
2. Go to Admin > Bulk Import
3. Upload file
4. Review and confirm

### Streaming URLs

**VidSrc (Automatic):**
- Just add TMDB ID to content
- System generates streaming URLs automatically
- Format: `https://vidsrc.to/embed/movie/{tmdb_id}`

**Custom URLs:**
- Add direct streaming URLs (MP4, M3U8, MPD)
- Supports embed codes

### Live TV Channels

**M3U8 Streams:**
1. Go to Admin > Live Channels
2. Add channel name and details
3. Enter M3U8 stream URL
4. Set category and country

**Bulk Import M3U:**
1. Prepare M3U playlist
2. Go to Admin > Import M3U
3. Upload file
4. System parses and adds channels

## File Structure

```
streamhub/
├── app/
│   ├── Controllers/      # Application controllers
│   ├── Models/           # Database models
│   ├── Views/            # View templates
│   └── Core/             # Core framework classes
├── config/               # Configuration files
├── database/             # SQL schema and migrations
├── includes/             # Helper functions and utilities
├── public/               # Public web directory
│   ├── assets/           # CSS, JS, images
│   ├── uploads/          # User uploads
│   └── index.php         # Application entry point
├── storage/
│   ├── cache/            # Cache files
│   └── logs/             # Log files
├── .env.example          # Environment variables template
└── README.md             # This file
```

## API Integration Examples

### Fetch Movie from TMDB

```php
$tmdb = $apis['tmdb'];
$movie = $tmdb->getMovieDetails(278); // The Shawshank Redemption

// Save to database
$movieModel = new App\Models\Movie();
$movieModel->createMovie([
    'tmdb_id' => $movie['id'],
    'title' => $movie['title'],
    'description' => $movie['overview'],
    'poster_url' => $tmdb->getImageUrl($movie['poster_path']),
    'release_date' => $movie['release_date'],
    'rating' => $movie['vote_average'],
    'genre_ids' => array_column($movie['genres'], 'id'),
    'status' => 'published'
]);
```

### Generate Streaming URL

```php
$vidsrc = $apis['vidsrc'];

// Movie
$streamUrl = $vidsrc->getMovieUrl(278); // TMDB ID

// TV Episode
$streamUrl = $vidsrc->getTVUrl(1396, 1, 1); // Breaking Bad S01E01
```

## Troubleshooting

### Database Connection Failed
- Check MySQL service is running
- Verify database credentials in `.env`
- Ensure database exists

### 404 Errors on All Pages
- Check mod_rewrite is enabled (Apache)
- Verify .htaccess file exists in /public
- Check DocumentRoot points to /public directory

### Images Not Loading
- Check upload directory permissions (755)
- Verify file paths in database
- Check PHP file_uploads is enabled

### API Errors
- Verify API keys in `.env`
- Check rate limits (TMDB: 40 req/10s)
- Ensure cURL extension is enabled

## Performance Optimization

### Caching
- Enable cache in `config/app_config.php`
- API responses cached for 1 hour
- Use Redis/Memcached for production

### Database
- Add indexes on frequently searched fields
- Use query caching
- Implement pagination for large datasets

### CDN
- Serve static assets from CDN
- Use image optimization (WebP format)
- Enable browser caching

## Security Best Practices

1. **Change default passwords immediately**
2. **Use strong JWT secret** (32+ characters)
3. **Enable HTTPS in production**
4. **Set proper file permissions** (files: 644, directories: 755)
5. **Regular security updates**
6. **Backup database regularly**
7. **Monitor activity logs**
8. **Implement firewall rules**

## Development

### Adding New Routes

Edit `public/index.php`:

```php
case preg_match('#^/custom-route/([a-z0-9\-]+)$#', $requestUri, $matches):
    $controller = new App\Controllers\CustomController();
    $controller->customMethod($matches[1]);
    break;
```

### Creating New Controller

```php
<?php
namespace App\Controllers;

class CustomController
{
    public function customMethod($param)
    {
        // Your logic here
        $this->view('custom/view', ['data' => $param]);
    }
    
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        require APP_ROOT . '/app/Views/layouts/header.php';
        require APP_ROOT . '/app/Views/' . $view . '.php';
        require APP_ROOT . '/app/Views/layouts/footer.php';
    }
}
```

## Support

For issues, questions, or contributions:
- GitHub Issues: https://github.com/yourusername/streamhub/issues
- Documentation: https://docs.streamhub.com
- Email: support@streamhub.com

## License

This project is licensed under the MIT License - see LICENSE file for details.

## Credits

- **TMDB** - Movie/TV metadata
- **Plyr.io** - Video player
- **Shaka Player** - Adaptive streaming
- **VidSrc** - Streaming sources

## Changelog

### Version 1.0.0 (2024)
- Initial release
- Complete streaming platform
- Admin panel
- API integrations
- User management
- Security features

---

Built with ❤️ by the StreamHub Team
