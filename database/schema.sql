-- Car Rental Management System Database Schema
-- Version: 1.0.0

SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS `car_rental_system`;
CREATE DATABASE `car_rental_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `car_rental_system`;

-- Users table for authentication and roles
CREATE TABLE `users` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL,
    `email` varchar(100) NOT NULL UNIQUE,
    `password_hash` varchar(255) NOT NULL,
    `first_name` varchar(50) DEFAULT NULL,
    `last_name` varchar(50) DEFAULT NULL,
    `phone` varchar(20) DEFAULT NULL,
    `address` text DEFAULT NULL,
    `role` enum('super_admin','admin','manager','staff','driver','customer') NOT NULL DEFAULT 'customer',
    `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
    `avatar` varchar(255) DEFAULT NULL,
    `email_verified_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login` timestamp NULL DEFAULT NULL,
    `remember_token` varchar(100) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_username` (`username`),
    KEY `idx_email` (`email`),
    KEY `idx_role` (`role`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Car categories
CREATE TABLE `car_categories` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(50) NOT NULL,
    `description` text DEFAULT NULL,
    `daily_rate` decimal(10,2) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cars table
CREATE TABLE `cars` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `make` varchar(50) NOT NULL,
    `model` varchar(50) NOT NULL,
    `year` year NOT NULL,
    `category_id` int(11) NOT NULL,
    `license_plate` varchar(20) NOT NULL UNIQUE,
    `vin` varchar(17) NOT NULL UNIQUE,
    `color` varchar(30) DEFAULT NULL,
    `mileage` int(11) DEFAULT 0,
    `fuel_type` enum('gasoline','diesel','electric','hybrid') NOT NULL DEFAULT 'gasoline',
    `transmission` enum('manual','automatic') NOT NULL DEFAULT 'automatic',
    `seats` int(2) NOT NULL DEFAULT 4,
    `doors` int(1) NOT NULL DEFAULT 4,
    `daily_rate` decimal(10,2) NOT NULL,
    `weekly_rate` decimal(10,2) DEFAULT NULL,
    `monthly_rate` decimal(10,2) DEFAULT NULL,
    `status` enum('available','rented','maintenance','out_of_service') NOT NULL DEFAULT 'available',
    `description` text DEFAULT NULL,
    `features` text DEFAULT NULL COMMENT 'JSON array of features',
    `insurance_provider` varchar(100) DEFAULT NULL,
    `insurance_policy` varchar(100) DEFAULT NULL,
    `insurance_expiry` date DEFAULT NULL,
    `registration_expiry` date DEFAULT NULL,
    `last_maintenance` date DEFAULT NULL,
    `next_maintenance` date DEFAULT NULL,
    `gps_device_id` varchar(50) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_license_plate` (`license_plate`),
    UNIQUE KEY `idx_vin` (`vin`),
    KEY `idx_make_model` (`make`, `model`),
    KEY `idx_category` (`category_id`),
    KEY `idx_status` (`status`),
    KEY `idx_year` (`year`),
    CONSTRAINT `fk_cars_category` FOREIGN KEY (`category_id`) REFERENCES `car_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Car images
CREATE TABLE `car_images` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `car_id` int(11) NOT NULL,
    `filename` varchar(255) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `file_size` int(11) NOT NULL,
    `mime_type` varchar(50) NOT NULL,
    `is_primary` tinyint(1) NOT NULL DEFAULT 0,
    `sort_order` int(3) NOT NULL DEFAULT 0,
    `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_car_id` (`car_id`),
    KEY `idx_is_primary` (`is_primary`),
    CONSTRAINT `fk_car_images_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Drivers table
CREATE TABLE `drivers` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `license_number` varchar(50) NOT NULL UNIQUE,
    `license_type` varchar(10) NOT NULL DEFAULT 'B',
    `license_expiry` date NOT NULL,
    `license_state` varchar(50) DEFAULT NULL,
    `hire_date` date DEFAULT NULL,
    `commission_rate` decimal(5,2) DEFAULT NULL COMMENT 'Percentage or fixed amount',
    `commission_type` enum('percentage','fixed') DEFAULT 'percentage',
    `rating` decimal(3,2) DEFAULT 0.00,
    `total_trips` int(11) DEFAULT 0,
    `total_earnings` decimal(10,2) DEFAULT 0.00,
    `emergency_contact_name` varchar(100) DEFAULT NULL,
    `emergency_contact_phone` varchar(20) DEFAULT NULL,
    `medical_certificate` date DEFAULT NULL,
    `background_check` date DEFAULT NULL,
    `status` enum('active','inactive','suspended','pending') NOT NULL DEFAULT 'pending',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_license_number` (`license_number`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status` (`status`),
    CONSTRAINT `fk_drivers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Driver documents
CREATE TABLE `driver_documents` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `driver_id` int(11) NOT NULL,
    `document_type` varchar(50) NOT NULL,
    `filename` varchar(255) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `expiry_date` date DEFAULT NULL,
    `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_driver_id` (`driver_id`),
    KEY `idx_document_type` (`document_type`),
    CONSTRAINT `fk_driver_documents_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers table
CREATE TABLE `customers` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `company_name` varchar(100) DEFAULT NULL,
    `tax_id` varchar(50) DEFAULT NULL,
    `license_number` varchar(50) DEFAULT NULL,
    `license_expiry` date DEFAULT NULL,
    `license_state` varchar(50) DEFAULT NULL,
    `date_of_birth` date DEFAULT NULL,
    `preferred_car_type` varchar(50) DEFAULT NULL,
    `credit_limit` decimal(10,2) DEFAULT 0.00,
    `total_bookings` int(11) DEFAULT 0,
    `total_spent` decimal(10,2) DEFAULT 0.00,
    `average_rating` decimal(3,2) DEFAULT 0.00,
    `blacklisted` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_user_id` (`user_id`),
    KEY `idx_license_number` (`license_number`),
    KEY `idx_blacklisted` (`blacklisted`),
    CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings table
CREATE TABLE `bookings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `booking_number` varchar(20) NOT NULL UNIQUE,
    `customer_id` int(11) NOT NULL,
    `car_id` int(11) DEFAULT NULL,
    `driver_id` int(11) DEFAULT NULL,
    `pickup_date` datetime NOT NULL,
    `return_date` datetime NOT NULL,
    `pickup_location` varchar(255) DEFAULT NULL,
    `return_location` varchar(255) DEFAULT NULL,
    `pickup_notes` text DEFAULT NULL,
    `return_notes` text DEFAULT NULL,
    `status` enum('pending','confirmed','picked_up','in_progress','returned','cancelled','completed') NOT NULL DEFAULT 'pending',
    `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
    `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
    `discount_amount` decimal(10,2) DEFAULT 0.00,
    `tax_amount` decimal(10,2) DEFAULT 0.00,
    `fuel_level_pickup` enum('empty','quarter','half','three_quarter','full') DEFAULT NULL,
    `fuel_level_return` enum('empty','quarter','half','three_quarter','full') DEFAULT NULL,
    `mileage_pickup` int(11) DEFAULT NULL,
    `mileage_return` int(11) DEFAULT NULL,
    `damage_notes` text DEFAULT NULL,
    `cancellation_reason` text DEFAULT NULL,
    `cancellation_fee` decimal(10,2) DEFAULT 0.00,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_by` int(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_booking_number` (`booking_number`),
    KEY `idx_customer_id` (`customer_id`),
    KEY `idx_car_id` (`car_id`),
    KEY `idx_driver_id` (`driver_id`),
    KEY `idx_status` (`status`),
    KEY `idx_pickup_date` (`pickup_date`),
    KEY `idx_return_date` (`return_date`),
    CONSTRAINT `fk_bookings_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment methods
CREATE TABLE `payment_methods` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(50) NOT NULL,
    `type` enum('cash','card','bank_transfer','gcash','paymaya','paypal','coinsph') NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `sort_order` int(3) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_type` (`type`),
    KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments table
CREATE TABLE `payments` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `booking_id` int(11) NOT NULL,
    `payment_method_id` int(11) NOT NULL,
    `amount` decimal(10,2) NOT NULL,
    `currency` varchar(3) NOT NULL DEFAULT 'PHP',
    `status` enum('pending','processing','completed','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
    `transaction_id` varchar(100) DEFAULT NULL,
    `reference_number` varchar(100) DEFAULT NULL,
    `gateway_response` text DEFAULT NULL COMMENT 'JSON response from payment gateway',
    `processed_at` timestamp NULL DEFAULT NULL,
    `refunded_at` timestamp NULL DEFAULT NULL,
    `refund_amount` decimal(10,2) DEFAULT 0.00,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_booking_id` (`booking_id`),
    KEY `idx_payment_method_id` (`payment_method_id`),
    KEY `idx_status` (`status`),
    KEY `idx_transaction_id` (`transaction_id`),
    CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_method` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices table
CREATE TABLE `invoices` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `invoice_number` varchar(20) NOT NULL UNIQUE,
    `booking_id` int(11) NOT NULL,
    `customer_id` int(11) NOT NULL,
    `issue_date` date NOT NULL,
    `due_date` date DEFAULT NULL,
    `subtotal` decimal(10,2) NOT NULL,
    `tax_rate` decimal(5,2) DEFAULT 0.00,
    `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
    `discount_amount` decimal(10,2) DEFAULT 0.00,
    `total_amount` decimal(10,2) NOT NULL,
    `paid_amount` decimal(10,2) DEFAULT 0.00,
    `balance_amount` decimal(10,2) DEFAULT 0.00,
    `status` enum('draft','sent','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
    `notes` text DEFAULT NULL,
    `pdf_file` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_invoice_number` (`invoice_number`),
    KEY `idx_booking_id` (`booking_id`),
    KEY `idx_customer_id` (`customer_id`),
    KEY `idx_status` (`status`),
    KEY `idx_issue_date` (`issue_date`),
    CONSTRAINT `fk_invoices_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_invoices_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Maintenance logs
CREATE TABLE `maintenance_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `car_id` int(11) NOT NULL,
    `service_type` varchar(100) NOT NULL,
    `description` text DEFAULT NULL,
    `service_date` date NOT NULL,
    `mileage` int(11) DEFAULT NULL,
    `cost` decimal(10,2) DEFAULT 0.00,
    `provider` varchar(100) DEFAULT NULL,
    `provider_contact` varchar(100) DEFAULT NULL,
    `next_service_date` date DEFAULT NULL,
    `next_service_mileage` int(11) DEFAULT NULL,
    `status` enum('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    `notes` text DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_by` int(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_car_id` (`car_id`),
    KEY `idx_service_date` (`service_date`),
    KEY `idx_status` (`status`),
    CONSTRAINT `fk_maintenance_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_maintenance_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expenses table
CREATE TABLE `expenses` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `car_id` int(11) DEFAULT NULL,
    `category` varchar(50) NOT NULL,
    `description` varchar(255) NOT NULL,
    `amount` decimal(10,2) NOT NULL,
    `vendor` varchar(100) DEFAULT NULL,
    `expense_date` date NOT NULL,
    `receipt_file` varchar(255) DEFAULT NULL,
    `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_by` int(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_car_id` (`car_id`),
    KEY `idx_category` (`category`),
    KEY `idx_expense_date` (`expense_date`),
    CONSTRAINT `fk_expenses_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings
CREATE TABLE `system_settings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `setting_key` varchar(100) NOT NULL UNIQUE,
    `setting_value` text DEFAULT NULL,
    `setting_type` enum('string','integer','boolean','json') NOT NULL DEFAULT 'string',
    `description` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs
CREATE TABLE `activity_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `action` varchar(100) NOT NULL,
    `table_name` varchar(50) DEFAULT NULL,
    `record_id` int(11) DEFAULT NULL,
    `old_values` json DEFAULT NULL,
    `new_values` json DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` text DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_table_record` (`table_name`, `record_id`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table
CREATE TABLE `user_sessions` (
    `id` varchar(128) NOT NULL,
    `user_id` int(11) NOT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` text DEFAULT NULL,
    `payload` longtext NOT NULL,
    `last_activity` int(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_last_activity` (`last_activity`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password resets
CREATE TABLE `password_resets` (
    `email` varchar(255) NOT NULL,
    `token` varchar(255) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`email`, `token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;