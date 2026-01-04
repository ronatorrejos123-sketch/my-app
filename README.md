# Car Rental Management System

A comprehensive, production-ready car rental management system built with PHP 8.0+ and MySQL 8.0+. This system provides complete functionality for managing car rentals, including fleet management, booking system, payment processing, driver management, and administrative controls.

## 🚗 Features

### Core Functionality
- **Fleet Management**: Complete CRUD operations for vehicles with image uploads
- **Advanced Booking System**: Multi-step booking process with real-time availability
- **Payment Integration**: Support for GCash, PayMaya, PayPal, Bank Transfer, and Cash
- **Driver Management**: Driver profiles, licensing, and performance tracking
- **Customer Management**: Customer profiles with booking history
- **Financial Management**: Invoice generation, payment tracking, expense management
- **Real-time Dashboard**: Statistics, charts, and activity monitoring

### Administrative Features
- **Role-based Access Control**: Super Admin, Admin, Manager, Staff, Driver, Customer roles
- **Comprehensive Analytics**: Revenue tracking, car utilization, driver performance
- **Maintenance Management**: Service scheduling, cost tracking, maintenance logs
- **Activity Logging**: Complete audit trail of all system activities
- **Automated Notifications**: Email confirmations, maintenance alerts

### Security & Performance
- **CSRF Protection**: All forms protected against CSRF attacks
- **SQL Injection Prevention**: Prepared statements for all database operations
- **XSS Protection**: Input sanitization and output encoding
- **Secure Authentication**: Password hashing with bcrypt
- **Session Management**: Secure session handling with timeout
- **File Upload Security**: MIME type validation and size restrictions

### User Experience
- **Responsive Design**: Mobile-first approach with CSS Grid and Flexbox
- **Touch-Friendly Interface**: Minimum 44px touch targets
- **Progressive Web App**: Optimized for mobile devices
- **Real-time Updates**: AJAX-based interactions
- **Accessibility**: WCAG compliant design patterns

## 📋 Requirements

### Server Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or higher (or MariaDB 10.5+)
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **SSL Certificate**: Recommended for production

### PHP Extensions
- PDO MySQL
- GD Library (for image processing)
- cURL (for payment gateways)
- OpenSSL (for secure communications)
- File Upload support
- Session support

### Recommended Configuration
- **Memory Limit**: 256MB or higher
- **Upload Max Filesize**: 50MB
- **Max Execution Time**: 60 seconds
- **Timezone**: Asia/Manila (or your local timezone)

## 🛠️ Installation

### 1. Download and Extract
```bash
# Download the system files
# Extract to your web server directory
cd /var/www/html/
unzip car-rental-system.zip
```

### 2. Set Permissions
```bash
# Set proper file permissions
chmod -R 755 car-rental-system/
chmod -R 777 car-rental-system/uploads/
chmod -R 777 car-rental-system/assets/
```

### 3. Run Installation Wizard
1. Open your browser and navigate to: `http://your-domain.com/car-rental-system/install.php`
2. Follow the installation wizard steps:
   - **Step 1**: System requirements check
   - **Step 2**: Database configuration
   - **Step 3**: Database schema creation
   - **Step 4**: Site configuration
   - **Step 5**: Installation complete

### 4. Configure Database
During installation, provide:
- Database host (usually `localhost`)
- Database name (e.g., `car_rental_system`)
- Database username and password
- Admin email and password

### 5. Post-Installation Setup
1. **Delete installation files**:
   ```bash
   rm install.php
   rm -rf database/
   ```

2. **Configure payment gateways** in Admin Panel → Settings

3. **Set up SSL certificate** for production use

4. **Configure email settings** for notifications

## 🎯 Usage

### For Customers
1. **Registration**: Create account with email and password
2. **Browse Fleet**: View available vehicles with filters
3. **Make Booking**: Select car, dates, and payment method
4. **Track Bookings**: View booking history and status

### For Administrators
1. **Dashboard**: Overview of system statistics and activities
2. **Car Management**: Add, edit, and manage fleet vehicles
3. **Booking Management**: Process bookings, check-ins, and check-outs
4. **Payment Processing**: Handle payments and refunds
5. **Driver Management**: Manage driver profiles and assignments
6. **Reports**: Generate financial and operational reports

### API Endpoints
The system provides REST API endpoints for:
- `/api/cars.php` - Car management
- `/api/bookings.php` - Booking operations
- `/api/payments.php` - Payment processing
- `/api/auth.php` - Authentication

## 🏗️ Architecture

### Database Schema
```
users (authentication and roles)
├── customers (customer-specific data)
├── drivers (driver-specific data)
└── activity_logs (audit trail)

cars (vehicle information)
├── car_categories (vehicle types)
├── car_images (vehicle photos)
└── maintenance_logs (service history)

bookings (rental reservations)
├── payments (payment transactions)
├── invoices (billing documents)
└── payment_methods (supported payment types)

system_settings (configuration)
expenses (operational costs)
```

### MVC Structure
```
/app
├── controllers/ (business logic)
├── models/ (data access)
├── views/ (presentation layer)
└── includes/ (shared functionality)

/public
├── index.php (main entry point)
├── assets/ (CSS, JS, images)
└── uploads/ (user files)

/admin
├── dashboard.php (admin interface)
├── cars/ (car management)
├── drivers/ (driver management)
└── bookings/ (booking management)
```

## 💳 Payment Integration

### Supported Payment Methods
- **GCash**: QR code payments with merchant integration
- **PayMaya**: Checkout API integration
- **PayPal**: REST API for international payments
- **Bank Transfer**: Manual verification with receipt upload
- **Cash**: In-person payment tracking

### Configuration
Payment gateways can be configured in Admin Panel → Settings → Payment Methods:
1. Enter API keys and credentials
2. Set webhook URLs for payment confirmations
3. Configure payment success/failure pages
4. Test payments in sandbox mode

## 🔧 Configuration

### Environment Variables
Create a `.env` file in the root directory:
```env
DB_HOST=localhost
DB_NAME=car_rental_system
DB_USER=your_username
DB_PASS=your_password

SITE_URL=https://your-domain.com
SITE_NAME=Car Rental System
ADMIN_EMAIL=admin@your-domain.com

# Payment Gateway Settings
GCASH_MERCHANT_ID=your_gcash_merchant_id
GCASH_API_KEY=your_gcash_api_key

PAYMAYA_PUBLIC_KEY=your_paymaya_public_key
PAYMAYA_SECRET_KEY=your_paymaya_secret_key

PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_CLIENT_SECRET=your_paypal_client_secret
PAYPAL_SANDBOX=true
```

### System Settings
Key settings that can be configured:
- Company information and branding
- Tax rates and currency
- Booking policies and cancellation fees
- Email notification settings
- Maintenance reminder intervals
- Driver commission rates

## 📊 Performance Optimization

### Database Optimization
- Proper indexing on frequently queried fields
- Query optimization for large datasets
- Database connection pooling
- Regular database maintenance

### Caching Strategy
- Static asset caching
- Database query caching
- Session storage optimization
- CDN integration for media files

### Image Optimization
- Automatic WebP conversion
- Lazy loading implementation
- Responsive image serving
- CDN integration

## 🔒 Security

### Authentication Security
- bcrypt password hashing
- Session hijacking prevention
- Remember me token security
- Account lockout after failed attempts

### Data Protection
- SQL injection prevention
- XSS attack protection
- CSRF token validation
- File upload security
- Input sanitization

### Access Control
- Role-based permissions
- API endpoint protection
- Admin area access restrictions
- Activity monitoring and logging

## 📱 Mobile Support

### Responsive Design
- Mobile-first CSS approach
- Touch-optimized interface
- Responsive images and layouts
- Progressive Web App features

### Mobile Features
- Mobile booking flow
- Touch-friendly controls
- Swipe gestures support
- Offline capability (PWA)

## 🛡️ Backup & Recovery

### Automated Backups
- Daily database backups
- File system backups
- Configuration backups
- Backup retention policies

### Recovery Procedures
- Database restoration
- File restoration
- Configuration restoration
- Disaster recovery plan

## 🐛 Troubleshooting

### Common Issues

**Database Connection Errors**
- Verify database credentials
- Check database server status
- Ensure proper permissions

**File Upload Issues**
- Check upload directory permissions
- Verify PHP upload limits
- Check available disk space

**Payment Gateway Errors**
- Verify API credentials
- Check network connectivity
- Review gateway logs

**Performance Issues**
- Check database indexes
- Monitor server resources
- Optimize queries

### Log Files
- Application logs: `/logs/app.log`
- Error logs: `/logs/error.log`
- Payment logs: `/logs/payment.log`
- Access logs: `/logs/access.log`

## 📞 Support

### Documentation
- User manual: `/docs/user-manual.pdf`
- API documentation: `/docs/api-reference.html`
- Installation guide: `/docs/installation.html`

### Contact Information
- Email: support@your-domain.com
- Phone: +63 2 8123 4567
- Website: https://your-domain.com

## 📄 License

This Car Rental Management System is proprietary software. All rights reserved.

### Copyright Notice
```
Copyright (c) 2024 Car Rental Management System
All rights reserved.
```

### Commercial License
This software is licensed for commercial use. Contact us for licensing information.

## 🚀 Future Enhancements

### Planned Features
- **Mobile App**: Native iOS and Android applications
- **GPS Tracking**: Real-time vehicle tracking
- **AI Pricing**: Dynamic pricing based on demand
- **Integration APIs**: Third-party service integrations
- **Multi-language Support**: Internationalization
- **Advanced Analytics**: Machine learning insights

### System Updates
- Regular security patches
- Feature updates and improvements
- Performance optimizations
- Bug fixes and stability improvements

---

## Quick Start Checklist

- [ ] Server requirements met (PHP 8.0+, MySQL 8.0+)
- [ ] Files extracted and permissions set
- [ ] Database created and configured
- [ ] Installation wizard completed
- [ ] Admin account created
- [ ] Payment gateways configured
- [ ] Email settings configured
- [ ] SSL certificate installed
- [ ] Backup system configured
- [ ] System tested and ready for use

For detailed installation instructions, refer to the Installation Guide in the documentation folder.