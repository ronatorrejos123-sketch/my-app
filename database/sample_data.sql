-- Car Rental Management System Sample Data
-- Version: 1.0.0

USE `car_rental_system`;

-- Insert car categories
INSERT INTO `car_categories` (`name`, `description`, `daily_rate`) VALUES
('Economy', 'Fuel-efficient compact cars perfect for city driving', 1500.00),
('Compact', 'Small cars with good fuel economy and easy parking', 2000.00),
('Mid-size', 'Comfortable cars for medium distance trips', 2500.00),
('Full-size', 'Spacious cars with premium features', 3500.00),
('Premium', 'Luxury vehicles with top-tier amenities', 5000.00),
('SUV', 'Sport Utility Vehicles with high seating and cargo space', 4000.00),
('Van', 'Multi-passenger vehicles for large groups', 4500.00);

-- Insert admin users
INSERT INTO `users` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role`, `status`) VALUES
('admin', 'admin@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super', 'Admin', 'super_admin', 'active'),
('manager', 'manager@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Manager', 'admin', 'active'),
('staff', 'staff@rental.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Staff', 'manager', 'active');

-- Insert sample customers
INSERT INTO `users` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `role`, `status`) VALUES
('john_doe', 'john.doe@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', '+639123456789', 'customer', 'active'),
('jane_smith', 'jane.smith@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', '+639234567890', 'customer', 'active'),
('mike_wilson', 'mike.wilson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike', 'Wilson', '+639345678901', 'customer', 'active'),
('sarah_johnson', 'sarah.johnson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Johnson', '+639456789012', 'customer', 'active'),
('david_brown', 'david.brown@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Brown', '+639567890123', 'customer', 'active');

-- Insert customer records
INSERT INTO `customers` (`user_id`, `company_name`, `license_number`, `license_expiry`, `license_state`, `date_of_birth`, `preferred_car_type`) VALUES
(4, NULL, 'DL001234567', '2025-12-31', 'Manila', '1990-05-15', 'compact'),
(5, NULL, 'DL007890123', '2025-08-20', 'Quezon City', '1985-11-22', 'mid-size'),
(6, 'Wilson Enterprises', 'DL001112233', '2026-03-15', 'Makati', '1978-09-10', 'premium'),
(7, NULL, 'DL003344556', '2025-11-05', 'Taguig', '1992-02-28', 'suv'),
(8, 'Brown Construction', 'DL005566778', '2026-07-30', 'Pasig', '1983-06-12', 'van');

-- Insert driver users
INSERT INTO `users` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `role`, `status`) VALUES
('driver1', 'alex.driver@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alex', 'Garcia', '+639123111222', 'driver', 'active'),
('driver2', 'maria.driver@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria', 'Santos', '+639234222333', 'driver', 'active'),
('driver3', 'robert.driver@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Mendoza', '+639345333444', 'driver', 'active'),
('driver4', 'lisa.driver@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa', 'Cruz', '+639456444555', 'driver', 'active'),
('driver5', 'carlos.driver@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos', 'Reyes', '+639567555666', 'driver', 'active');

-- Insert driver records
INSERT INTO `drivers` (`user_id`, `license_number`, `license_type`, `license_expiry`, `hire_date`, `commission_rate`, `commission_type`, `rating`, `total_trips`, `emergency_contact_name`, `emergency_contact_phone`) VALUES
(9, 'DRV001234567', 'B', '2026-01-15', '2023-01-10', 15.00, 'percentage', 4.8, 45, 'Maria Garcia', '+639123000111'),
(10, 'DRV007890123', 'B', '2025-11-30', '2023-03-20', 12.50, 'percentage', 4.6, 38, 'Juan Santos', '+639234000222'),
(11, 'DRV001112233', 'B', '2026-05-22', '2022-11-05', 18.00, 'percentage', 4.9, 62, 'Elena Mendoza', '+639345000333'),
(12, 'DRV003344556', 'B', '2025-09-18', '2023-08-15', 14.00, 'percentage', 4.7, 29, 'Pedro Cruz', '+639456000444'),
(13, 'DRV005566778', 'B', '2026-12-03', '2023-02-28', 16.50, 'percentage', 4.5, 34, 'Ana Reyes', '+639567000555');

-- Insert sample cars (10 cars)
INSERT INTO `cars` (`make`, `model`, `year`, `category_id`, `license_plate`, `vin`, `color`, `mileage`, `fuel_type`, `transmission`, `seats`, `doors`, `daily_rate`, `weekly_rate`, `monthly_rate`, `status`, `description`, `features`) VALUES
('Toyota', 'Vios', 2022, 1, 'ABC123', 'JTDBU4BE0N9123456', 'White', 15000, 'gasoline', 'automatic', 5, 4, 1500.00, 9000.00, 35000.00, 'available', 'Fuel-efficient compact sedan perfect for city driving', '["Air Conditioning", "Power Steering", "Radio", "USB Port"]'),
('Honda', 'City', 2023, 1, 'DEF456', 'MRHFC3650N8123456', 'Silver', 8500, 'gasoline', 'automatic', 5, 4, 1800.00, 10800.00, 42000.00, 'available', 'Modern compact sedan with excellent fuel economy', '["Air Conditioning", "Power Windows", "Bluetooth", "Backup Camera"]'),
('Nissan', 'Almera', 2022, 2, 'GHI789', '3N1AB7AP4FY345678', 'Black', 22000, 'gasoline', 'automatic', 5, 4, 2000.00, 12000.00, 48000.00, 'available', 'Spacious compact car with modern features', '["Air Conditioning", "Power Steering", "Central Locking", "CD Player"]'),
('Toyota', 'Corolla', 2023, 2, 'JKL012', '2T1BURHE0NC876543', 'Blue', 12000, 'gasoline', 'automatic', 5, 4, 2200.00, 13200.00, 55000.00, 'rented', 'Reliable mid-size sedan with advanced safety features', '["Air Conditioning", "Power Windows", "ABS", "Airbags", "Cruise Control"]'),
('Honda', 'Accord', 2022, 3, 'MNO345', '1HGCR2F5XMA123456', 'Gray', 28000, 'gasoline', 'automatic', 5, 4, 2800.00, 16800.00, 70000.00, 'available', 'Premium mid-size sedan with luxury features', '["Dual Air Conditioning", "Leather Seats", "Sunroof", "Navigation System"]'),
('BMW', '3 Series', 2021, 4, 'PQR678', 'WBA3B5G50MNU12345', 'Black', 35000, 'gasoline', 'automatic', 5, 4, 4500.00, 27000.00, 110000.00, 'maintenance', 'Luxury sedan with premium interior and performance', '["Dual Air Conditioning", "Leather Seats", "Premium Audio", "GPS Navigation"]'),
('Toyota', 'Fortuner', 2023, 6, 'STU901', 'MR0FB22G0N1987654', 'White', 5500, 'diesel', 'automatic', 7, 5, 4000.00, 24000.00, 95000.00, 'available', 'Spacious SUV perfect for family trips and adventures', '["Air Conditioning", "Power Windows", "4WD", "Roof Rack", "USB Ports"]'),
('Mitsubishi', 'Montero', 2022, 6, 'VWX234', 'JA4J24G52NZ012345', 'Red', 18000, 'diesel', 'automatic', 7, 5, 3800.00, 22800.00, 90000.00, 'available', 'Durable SUV with off-road capabilities', '["Air Conditioning", "Power Steering", "4WD", "Tow Hook", "Bluetooth"]'),
('Toyota', 'Hiace', 2023, 7, 'YZA567', 'JT7210HH0N8765432', 'White', 2500, 'diesel', 'manual', 15, 4, 4200.00, 25200.00, 100000.00, 'available', 'Large van perfect for group transportation', '["Air Conditioning", "Power Steering", "Radio", "Spacious Interior"]'),
('Mercedes', 'Sprinter', 2021, 7, 'BCD890', 'WDAPF4CD5N1234567', 'Silver', 42000, 'diesel', 'automatic', 12, 3, 5000.00, 30000.00, 120000.00, 'rented', 'Premium van with luxury seating for VIP transport', '["Dual Air Conditioning", "Leather Seats", "Premium Audio", "Individual Seats"]');

-- Insert payment methods
INSERT INTO `payment_methods` (`name`, `type`, `is_active`, `sort_order`) VALUES
('Cash', 'cash', 1, 1),
('Credit Card', 'card', 1, 2),
('Bank Transfer', 'bank_transfer', 1, 3),
('GCash', 'gcash', 1, 4),
('PayMaya', 'paymaya', 1, 5),
('PayPal', 'paypal', 1, 6),
('Coins.ph', 'coinsph', 1, 7);

-- Insert sample bookings
INSERT INTO `bookings` (`booking_number`, `customer_id`, `car_id`, `driver_id`, `pickup_date`, `return_date`, `pickup_location`, `return_location`, `status`, `total_amount`, `paid_amount`, `fuel_level_pickup`, `mileage_pickup`, `created_at`) VALUES
('BK001', 1, 4, 1, '2024-01-15 08:00:00', '2024-01-17 18:00:00', 'Manila Airport', 'Makati City', 'completed', 4400.00, 4400.00, 'full', 12000, '2024-01-10 14:30:00'),
('BK002', 2, 1, 2, '2024-01-20 09:00:00', '2024-01-22 17:00:00', 'SM Mall of Asia', 'SM North EDSA', 'completed', 3000.00, 3000.00, 'three_quarter', 15000, '2024-01-18 10:15:00'),
('BK003', 3, 7, 3, '2024-01-25 07:00:00', '2024-01-28 19:00:00', 'Clark Freeport Zone', 'NAIA Terminal 3', 'in_progress', 12000.00, 6000.00, 'full', 5500, '2024-01-22 16:45:00'),
('BK004', 4, 9, 4, '2024-02-01 06:00:00', '2024-02-05 20:00:00', 'Cebu City', 'Davao City', 'confirmed', 16800.00, 0.00, 'full', 2500, '2024-01-28 09:20:00'),
('BK005', 5, 2, 5, '2024-02-10 08:30:00', '2024-02-12 18:30:00', 'BGC', 'Alabang Town Center', 'pending', 3600.00, 0.00, NULL, NULL, '2024-02-05 11:10:00');

-- Insert payments for completed bookings
INSERT INTO `payments` (`booking_id`, `payment_method_id`, `amount`, `status`, `processed_at`) VALUES
(1, 1, 4400.00, 'completed', '2024-01-15 08:30:00'),
(2, 2, 3000.00, 'completed', '2024-01-20 09:15:00'),
(3, 4, 6000.00, 'completed', '2024-01-25 07:30:00');

-- Insert invoices for bookings
INSERT INTO `invoices` (`invoice_number`, `booking_id`, `customer_id`, `issue_date`, `due_date`, `subtotal`, `tax_rate`, `tax_amount`, `total_amount`, `paid_amount`, `status`) VALUES
('INV001', 1, 1, '2024-01-17', '2024-02-16', 4000.00, 10.00, 400.00, 4400.00, 4400.00, 'paid'),
('INV002', 2, 2, '2024-01-22', '2024-02-21', 2727.27, 10.00, 272.73, 3000.00, 3000.00, 'paid'),
('INV003', 3, 3, '2024-01-28', '2024-02-27', 10909.09, 10.00, 1090.91, 12000.00, 6000.00, 'sent'),
('INV004', 4, 4, '2024-02-05', '2024-03-06', 15272.73, 10.00, 1527.27, 16800.00, 0.00, 'sent'),
('INV005', 5, 5, '2024-02-12', '2024-03-13', 3272.73, 10.00, 327.27, 3600.00, 0.00, 'draft');

-- Insert maintenance logs
INSERT INTO `maintenance_logs` (`car_id`, `service_type`, `description`, `service_date`, `mileage`, `cost`, `provider`, `provider_contact`, `next_service_date`, `next_service_mileage`, `status`) VALUES
(1, 'Regular Service', 'Oil change and filter replacement', '2024-01-05', 14000, 2500.00, 'Toyota Service Center', '+6328123456', '2024-04-05', 19000, 'completed'),
(2, 'Tire Rotation', 'Rotate all tires for even wear', '2024-01-10', 8000, 800.00, 'Honda Service', '+6327234567', '2024-04-10', 13000, 'completed'),
(3, 'Brake Inspection', 'Check brake pads and fluid', '2024-01-12', 21500, 1200.00, 'Nissan Service Center', '+6326345678', '2024-07-12', 26500, 'completed'),
(4, 'Scheduled Maintenance', 'Full service including spark plugs', '2023-12-20', 11500, 3500.00, 'Toyota Service', '+6328123456', '2024-03-20', 16500, 'completed'),
(5, 'Air Conditioning Service', 'AC system check and recharge', '2024-01-08', 27500, 1800.00, 'Honda Service', '+6327234567', '2024-07-08', 32500, 'completed'),
(6, 'Engine Diagnostic', 'Check engine light diagnostic', '2024-01-15', 34500, 2200.00, 'BMW Service Center', '+6325456789', NULL, NULL, 'in_progress');

-- Insert expenses
INSERT INTO `expenses` (`car_id`, `category`, `description`, `amount`, `vendor`, `expense_date`, `created_by`) VALUES
(1, 'Fuel', 'Weekly fuel refill', 2500.00, 'Shell Station', '2024-01-10', 2),
(2, 'Insurance', 'Monthly insurance premium', 8500.00, 'Insure Co.', '2024-01-01', 1),
(3, 'Maintenance', 'Oil change service', 2500.00, 'Toyota Service', '2024-01-12', 2),
(4, 'Parking', 'Monthly parking fee', 2500.00, 'Parking Corp', '2024-01-01', 1),
(5, 'Fuel', 'Fuel for long trip', 4000.00, 'Petron Station', '2024-01-20', 3),
(6, 'Insurance', 'Premium vehicle insurance', 15000.00, 'Premium Insurance', '2024-01-01', 1);

-- Insert system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', 'Car Rental Management System', 'string', 'Website name'),
('company_name', 'Premium Car Rental Services', 'string', 'Company name'),
('company_address', '123 Business District, Manila, Philippines', 'string', 'Company address'),
('company_phone', '+63 2 8123 4567', 'string', 'Company phone number'),
('company_email', 'info@rental.com', 'string', 'Company email'),
('tax_rate', '10', 'integer', 'Default tax rate percentage'),
('currency', 'PHP', 'string', 'Default currency'),
('timezone', 'Asia/Manila', 'string', 'System timezone'),
('booking_confirmation_email', 'true', 'boolean', 'Send email confirmations for bookings'),
('maintenance_reminder_days', '30', 'integer', 'Days before maintenance due to send reminder'),
('max_upload_size', '5242880', 'integer', 'Maximum file upload size in bytes'),
('session_timeout', '7200', 'integer', 'Session timeout in seconds'),
('backup_retention_days', '30', 'integer', 'Number of days to retain database backups'),
('default_commission_rate', '15', 'integer', 'Default driver commission rate percentage'),
('minimum_booking_hours', '2', 'integer', 'Minimum booking duration in hours'),
('booking_advance_days', '1', 'integer', 'Minimum days in advance for booking');

-- Insert activity logs
INSERT INTO `activity_logs` (`user_id`, `action`, `table_name`, `record_id`, `ip_address`, `user_agent`) VALUES
(1, 'create', 'cars', 1, '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'update', 'bookings', 3, '192.168.1.101', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(1, 'create', 'drivers', 1, '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(3, 'update', 'customers', 2, '192.168.1.102', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36'),
(2, 'create', 'bookings', 5, '192.168.1.101', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36');