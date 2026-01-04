# Car Rental Management System - Documentation

## 1. Installation Guide
### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx with mod_rewrite enabled
- OpenSSL, PDO, and MBString extensions

### Setup Steps
1. Upload all files to your web server.
2. Ensure the `config/` and `uploads/` directories are writable (`chmod 755`).
3. Navigate to `http://yourdomain.com/install.php` in your browser.
4. Follow the installation wizard steps:
   - System requirement check.
   - Database configuration (Host, Name, User, Password).
   - Admin account creation.
5. Once complete, **delete the `install.php` file** for security.

## 2. Database Schema
- **users**: Stores admin and staff credentials with RBAC.
- **cars**: Main vehicle inventory with specs and status.
- **drivers**: Driver profiles, licensing info, and availability.
- **bookings**: Core transactional table linking users, cars, and drivers.
- **payments**: Transaction history for various gateways (GCash, PayPal, etc.).
- **maintenance_logs**: Tracking vehicle health and expenses.

## 3. Security Checklist
- [x] Prepared statements for all SQL queries (PDO).
- [x] Password hashing using `password_hash()` with BCRYPT.
- [x] CSRF protection on all forms.
- [x] XSS protection via `htmlspecialchars()` on output.
- [x] Role-Based Access Control (RBAC) enforced in controllers.
- [x] Secure file upload validation (MIME type & extension check).
- [x] Session security (HttpOnly, Secure flags).

## 4. Payment Integration API
### PayPal
- Mode: Sandbox/Live
- Endpoint: `api/payments.php`
- Flow: Create Order -> Redirect to PayPal -> Capture on Return

### Local Payments (GCash/PayMaya)
- Integrated via PayMaya Checkout or GCash QR API.
- Webhook support for asynchronous payment confirmation.
