/**
 * Car Rental Management System - Main JavaScript
 * Handles all client-side functionality
 */

class CarRentalSystem {
    constructor() {
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.initializeComponents();
        this.setupNotifications();
    }
    
    setupEventListeners() {
        // Mobile menu toggle
        document.addEventListener('click', (e) => {
            if (e.target.closest('.mobile-menu-toggle')) {
                this.toggleMobileMenu();
            }
        });
        
        // Form submissions
        document.addEventListener('submit', (e) => {
            if (e.target.matches('#loginForm')) {
                e.preventDefault();
                this.handleLogin(e.target);
            } else if (e.target.matches('#registerForm')) {
                e.preventDefault();
                this.handleRegister(e.target);
            }
        });
        
        // Close modals when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal(e.target);
            }
        });
        
        // Escape key to close modals
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });
    }
    
    initializeComponents() {
        // Initialize car filters if on cars page
        if (document.getElementById('carsContainer')) {
            this.initializeCarFilters();
        }
        
        // Initialize booking system if on booking page
        if (document.getElementById('bookingContent')) {
            this.initializeBooking();
        }
        
        // Initialize date pickers
        this.initializeDatePickers();
        
        // Initialize tooltips
        this.initializeTooltips();
    }
    
    setupNotifications() {
        // Show notifications if any
        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const type = urlParams.get('type') || 'info';
        
        if (message) {
            this.showNotification(message, type);
            // Clean up URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    }
    
    // Authentication Methods
    handleLogin(form) {
        const formData = new FormData(form);
        formData.append('action', 'login');
        
        this.showLoading(form.querySelector('button[type="submit"]'));
        
        fetch('api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            this.hideLoading(form.querySelector('button[type="submit"]'));
            
            if (data.success) {
                this.showNotification('Login successful!', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || 'index.php';
                }, 1000);
            } else {
                this.showNotification(data.message || 'Login failed', 'error');
            }
        })
        .catch(error => {
            this.hideLoading(form.querySelector('button[type="submit"]'));
            this.showNotification('Network error. Please try again.', 'error');
        });
    }
    
    handleRegister(form) {
        // Validate passwords match
        const password = form.querySelector('#password').value;
        const confirmPassword = form.querySelector('#confirm_password').value;
        
        if (password !== confirmPassword) {
            this.showNotification('Passwords do not match', 'error');
            return;
        }
        
        // Validate password strength
        if (!this.isPasswordStrong(password)) {
            this.showNotification('Password must be at least 8 characters with uppercase, lowercase, and number', 'error');
            return;
        }
        
        const formData = new FormData(form);
        formData.append('action', 'register');
        
        this.showLoading(form.querySelector('button[type="submit"]'));
        
        fetch('api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            this.hideLoading(form.querySelector('button[type="submit"]'));
            
            if (data.success) {
                this.showNotification('Registration successful! Please login.', 'success');
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 2000);
            } else {
                this.showNotification(data.message || 'Registration failed', 'error');
            }
        })
        .catch(error => {
            this.hideLoading(form.querySelector('button[type="submit"]'));
            this.showNotification('Network error. Please try again.', 'error');
        });
    }
    
    isPasswordStrong(password) {
        return password.length >= 8 && 
               /[A-Z]/.test(password) && 
               /[a-z]/.test(password) && 
               /\d/.test(password);
    }
    
    // Car Management
    loadCars(filters = {}) {
        const params = new URLSearchParams(filters);
        
        fetch(`api/cars.php?${params}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.renderCars(data.cars);
                } else {
                    this.showNotification('Failed to load cars', 'error');
                }
            })
            .catch(error => {
                this.showNotification('Error loading cars', 'error');
            });
    }
    
    renderCars(cars) {
        const container = document.getElementById('carsContainer');
        if (!container) return;
        
        if (cars.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <h3>No cars found</h3>
                    <p>Try adjusting your filters or search criteria.</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = cars.map(car => `
            <div class="car-card">
                <div class="car-image">
                    ${car.primary_image ? 
                        `<img src="${car.primary_image}" alt="${car.make} ${car.model}">` : 
                        '<div class="no-image">No Image</div>'
                    }
                </div>
                <div class="car-info">
                    <h3>${car.make} ${car.model}</h3>
                    <div class="car-details">
                        <span class="year">${car.year}</span>
                        <span class="category">${car.category_name}</span>
                        <span class="transmission">${car.transmission}</span>
                    </div>
                    <div class="car-features">
                        ${car.features ? car.features.map(feature => 
                            `<span class="feature">${feature}</span>`
                        ).join('') : ''}
                    </div>
                    <div class="car-pricing">
                        <div class="price">${this.formatCurrency(car.daily_rate)}</div>
                        <div class="period">per day</div>
                    </div>
                    <div class="car-actions">
                        <button onclick="carRentalSystem.selectCar(${car.id})" class="btn btn-primary">
                            Select Car
                        </button>
                        <button onclick="carRentalSystem.viewCarDetails(${car.id})" class="btn btn-outline">
                            Details
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    initializeCarFilters() {
        const filterForm = document.getElementById('carFilters');
        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const filters = Object.fromEntries(new FormData(filterForm));
                this.loadCars(filters);
            });
        }
        
        // Initial load
        this.loadCars();
    }
    
    selectCar(carId) {
        // Store selected car and redirect to booking
        localStorage.setItem('selectedCarId', carId);
        window.location.href = `booking.php?car_id=${carId}`;
    }
    
    viewCarDetails(carId) {
        // Open car details modal or redirect
        window.location.href = `car-details.php?id=${carId}`;
    }
    
    // Booking System
    initializeBooking() {
        this.currentStep = 1;
        this.bookingData = {};
        
        // Load available cars if car not pre-selected
        const urlParams = new URLSearchParams(window.location.search);
        const carId = urlParams.get('car_id');
        
        if (carId) {
            this.loadCarDetails(carId);
            this.goToStep(2);
        } else {
            this.goToStep(1);
            this.loadAvailableCars();
        }
    }
    
    loadAvailableCars() {
        fetch('api/cars.php?available=true')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.renderAvailableCars(data.cars);
                } else {
                    this.showNotification('Failed to load available cars', 'error');
                }
            });
    }
    
    renderAvailableCars(cars) {
        const container = document.getElementById('availableCars');
        if (!container) return;
        
        container.innerHTML = cars.map(car => `
            <div class="car-option ${this.bookingData.car_id === car.id ? 'selected' : ''}" 
                 onclick="carRentalSystem.selectCarForBooking(${car.id})">
                <div class="car-image">
                    ${car.primary_image ? 
                        `<img src="${car.primary_image}" alt="${car.make} ${car.model}">` : 
                        '<div class="no-image">No Image</div>'
                    }
                </div>
                <div class="car-details">
                    <h4>${car.make} ${car.model}</h4>
                    <p>${car.category_name} • ${car.transmission} • ${car.seats} seats</p>
                    <div class="price">${this.formatCurrency(car.daily_rate)}/day</div>
                </div>
            </div>
        `).join('');
    }
    
    selectCarForBooking(carId) {
        this.bookingData.car_id = carId;
        this.goToStep(2);
    }
    
    goToStep(step) {
        this.currentStep = step;
        
        // Update step indicators
        document.querySelectorAll('.step').forEach((stepEl, index) => {
            stepEl.classList.toggle('active', index + 1 === step);
            stepEl.classList.toggle('completed', index + 1 < step);
        });
        
        // Load step content
        this.loadStepContent(step);
    }
    
    loadStepContent(step) {
        const content = document.getElementById('bookingContent');
        if (!content) return;
        
        switch (step) {
            case 1:
                content.innerHTML = this.getStep1Content();
                this.initializeDatePickers();
                this.loadAvailableCars();
                break;
            case 2:
                content.innerHTML = this.getStep2Content();
                break;
            case 3:
                content.innerHTML = this.getStep3Content();
                this.initializePaymentMethods();
                break;
            case 4:
                content.innerHTML = this.getStep4Content();
                break;
        }
    }
    
    getStep1Content() {
        return `
            <div class="booking-step">
                <h2>Select Your Vehicle</h2>
                <div class="cars-selection">
                    <div id="availableCars" class="cars-grid">
                        <!-- Cars will be loaded here -->
                    </div>
                </div>
            </div>
        `;
    }
    
    getStep2Content() {
        return `
            <div class="booking-step">
                <h2>Booking Details</h2>
                <form id="bookingDetailsForm" class="booking-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pickup_date">Pickup Date & Time</label>
                            <input type="datetime-local" id="pickup_date" name="pickup_date" required>
                        </div>
                        <div class="form-group">
                            <label for="return_date">Return Date & Time</label>
                            <input type="datetime-local" id="return_date" name="return_date" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pickup_location">Pickup Location</label>
                            <select id="pickup_location" name="pickup_location" required>
                                <option value="">Select location</option>
                                <option value="airport">Airport</option>
                                <option value="hotel">Hotel</option>
                                <option value="office">Office</option>
                                <option value="home">Home</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="return_location">Return Location</label>
                            <select id="return_location" name="return_location" required>
                                <option value="">Select location</option>
                                <option value="airport">Airport</option>
                                <option value="hotel">Hotel</option>
                                <option value="office">Office</option>
                                <option value="home">Home</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Special Requests</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Any special requests or notes..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="carRentalSystem.goToStep(1)" class="btn btn-outline">Back</button>
                        <button type="submit" class="btn btn-primary">Continue to Payment</button>
                    </div>
                </form>
            </div>
        `;
    }
    
    getStep3Content() {
        return `
            <div class="booking-step">
                <h2>Payment Details</h2>
                <div class="payment-summary">
                    <h3>Booking Summary</h3>
                    <div class="summary-item">
                        <span>Car:</span>
                        <span id="summaryCar">Selected Car</span>
                    </div>
                    <div class="summary-item">
                        <span>Duration:</span>
                        <span id="summaryDuration">-</span>
                    </div>
                    <div class="summary-item">
                        <span>Subtotal:</span>
                        <span id="summarySubtotal">-</span>
                    </div>
                    <div class="summary-item">
                        <span>Tax:</span>
                        <span id="summaryTax">-</span>
                    </div>
                    <div class="summary-total">
                        <span>Total:</span>
                        <span id="summaryTotal">-</span>
                    </div>
                </div>
                
                <form id="paymentForm" class="payment-form">
                    <div class="payment-methods">
                        <h3>Payment Method</h3>
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="gcash" checked>
                                <span class="payment-icon">💳</span>
                                <span>GCash</span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="paymaya">
                                <span class="payment-icon">💳</span>
                                <span>PayMaya</span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="paypal">
                                <span class="payment-icon">🅿️</span>
                                <span>PayPal</span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="bank_transfer">
                                <span class="payment-icon">🏦</span>
                                <span>Bank Transfer</span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="cash">
                                <span class="payment-icon">💵</span>
                                <span>Cash</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="payment-details">
                        <div id="gcashDetails" class="payment-method-details">
                            <h4>GCash Payment</h4>
                            <div class="qr-code">
                                <div class="qr-placeholder">QR Code will appear here</div>
                                <p>Scan with GCash app to pay</p>
                            </div>
                        </div>
                        
                        <div id="bankTransferDetails" class="payment-method-details" style="display: none;">
                            <h4>Bank Transfer</h4>
                            <div class="bank-details">
                                <p><strong>Bank:</strong> BPI</p>
                                <p><strong>Account Name:</strong> Car Rental Services Inc.</p>
                                <p><strong>Account Number:</strong> 1234-5678-9012</p>
                                <p><strong>Amount:</strong> <span id="transferAmount">-</span></p>
                            </div>
                            <div class="form-group">
                                <label for="receipt_upload">Upload Payment Receipt</label>
                                <input type="file" id="receipt_upload" name="receipt" accept="image/*,.pdf">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="carRentalSystem.goToStep(2)" class="btn btn-outline">Back</button>
                        <button type="submit" class="btn btn-primary">Complete Booking</button>
                    </div>
                </form>
            </div>
        `;
    }
    
    getStep4Content() {
        return `
            <div class="booking-step">
                <div class="booking-confirmation">
                    <div class="success-icon">✅</div>
                    <h2>Booking Confirmed!</h2>
                    <p>Your car rental has been successfully booked.</p>
                    
                    <div class="booking-details">
                        <h3>Booking Details</h3>
                        <div class="detail-item">
                            <span>Booking Number:</span>
                            <span id="confirmationNumber">-</span>
                        </div>
                        <div class="detail-item">
                            <span>Car:</span>
                            <span id="confirmationCar">-</span>
                        </div>
                        <div class="detail-item">
                            <span>Pickup:</span>
                            <span id="confirmationPickup">-</span>
                        </div>
                        <div class="detail-item">
                            <span>Return:</span>
                            <span id="confirmationReturn">-</span>
                        </div>
                        <div class="detail-item">
                            <span>Total Amount:</span>
                            <span id="confirmationAmount">-</span>
                        </div>
                    </div>
                    
                    <div class="confirmation-actions">
                        <button onclick="window.print()" class="btn btn-outline">Print Confirmation</button>
                        <a href="index.php" class="btn btn-primary">Back to Home</a>
                    </div>
                </div>
            </div>
        `;
    }
    
    initializePaymentMethods() {
        // Handle payment method selection
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                this.showPaymentMethodDetails(e.target.value);
            });
        });
        
        // Handle payment form submission
        const paymentForm = document.getElementById('paymentForm');
        if (paymentForm) {
            paymentForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.processPayment();
            });
        }
    }
    
    showPaymentMethodDetails(method) {
        // Hide all payment method details
        document.querySelectorAll('.payment-method-details').forEach(detail => {
            detail.style.display = 'none';
        });
        
        // Show selected method details
        const selectedDetail = document.getElementById(method + 'Details');
        if (selectedDetail) {
            selectedDetail.style.display = 'block';
        }
    }
    
    processPayment() {
        const formData = new FormData(document.getElementById('paymentForm'));
        formData.append('action', 'process_payment');
        formData.append('booking_data', JSON.stringify(this.bookingData));
        
        this.showLoading(document.querySelector('#paymentForm button[type="submit"]'));
        
        fetch('api/payments.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            this.hideLoading(document.querySelector('#paymentForm button[type="submit"]'));
            
            if (data.success) {
                this.showConfirmation(data.booking);
            } else {
                this.showNotification(data.message || 'Payment failed', 'error');
            }
        })
        .catch(error => {
            this.hideLoading(document.querySelector('#paymentForm button[type="submit"]'));
            this.showNotification('Payment processing error', 'error');
        });
    }
    
    showConfirmation(booking) {
        // Fill confirmation details
        document.getElementById('confirmationNumber').textContent = booking.booking_number;
        document.getElementById('confirmationCar').textContent = booking.car_details;
        document.getElementById('confirmationPickup').textContent = this.formatDateTime(booking.pickup_date);
        document.getElementById('confirmationReturn').textContent = this.formatDateTime(booking.return_date);
        document.getElementById('confirmationAmount').textContent = this.formatCurrency(booking.total_amount);
        
        this.goToStep(4);
    }
    
    // Utility Methods
    formatCurrency(amount) {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(amount);
    }
    
    formatDateTime(dateString) {
        return new Date(dateString).toLocaleString('en-PH');
    }
    
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()">×</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    showLoading(element) {
        if (element) {
            element.dataset.originalText = element.textContent;
            element.innerHTML = '<span class="spinner"></span> Processing...';
            element.disabled = true;
        }
    }
    
    hideLoading(element) {
        if (element && element.dataset.originalText) {
            element.textContent = element.dataset.originalText;
            element.disabled = false;
            delete element.dataset.originalText;
        }
    }
    
    closeModal(modal) {
        modal.style.display = 'none';
    }
    
    closeAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }
    
    toggleMobileMenu() {
        const nav = document.querySelector('.main-nav');
        if (nav) {
            nav.classList.toggle('mobile-open');
        }
    }
    
    initializeDatePickers() {
        // Set minimum date to today
        const now = new Date();
        const today = now.toISOString().split('T')[0];
        
        document.querySelectorAll('input[type="datetime-local"]').forEach(input => {
            input.min = today;
        });
    }
    
    initializeTooltips() {
        // Add tooltip functionality
        document.querySelectorAll('[data-tooltip]').forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target, e.target.dataset.tooltip);
            });
            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }
    
    showTooltip(element, text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = rect.left + 'px';
        tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
    }
    
    hideTooltip() {
        const tooltip = document.querySelector('.tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }
}

// Initialize the system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.carRentalSystem = new CarRentalSystem();
});

// Global utility functions
window.formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amount);
};

window.formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-PH');
};

window.formatDateTime = (dateString) => {
    return new Date(dateString).toLocaleString('en-PH');
};