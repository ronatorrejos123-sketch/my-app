# Security & Deployment Guide

## 1. Production Security Checklist
- [ ] **HTTPS**: Ensure the site is served over SSL/TLS.
- [ ] **Database Credentials**: Move database credentials to environment variables or a secure file outside the web root.
- [ ] **Error Reporting**: Disable `display_errors` in `php.ini` and use logging instead.
- [ ] **File Permissions**:
    - Web root: 755 for directories, 644 for files.
    - `uploads/`: Ensure the web server has write access but **disable PHP execution** in this directory.
- [ ] **Session Security**: Set `session.cookie_httponly = 1` and `session.cookie_secure = 1`.
- [ ] **Input Sanitization**: Always use `htmlspecialchars()` when outputting user-provided data.
- [ ] **Upload Validation**: Always check MIME types and use `move_uploaded_file()` with a generated filename.

## 2. Deployment Steps
1. Clone the repository to the production server.
2. Run `composer install` (if libraries like TCPDF were added).
3. Configure the virtual host to point to the `public/` directory.
4. Run the `install.php` script once.
5. **CRITICAL**: Delete `install.php` and `documentation/schema.sql` from the production server.
6. Set up a Cron Job for automated database backups:
   ```bash
   0 0 * * * mysqldump -u [user] -p[pass] [db_name] > /path/to/backups/backup_$(date +\%F).sql
   ```

## 3. Environment Optimization
- Use PHP OPcache for better performance.
- Enable Gzip/Brotli compression in Nginx/Apache.
- Use a CDN for static assets (CSS, JS, Images).
- Optimize MySQL queries using EXPLAIN and ensure proper indexing on large tables.
