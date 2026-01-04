<?php
/**
 * API Payments Endpoint
 * Car Rental Management System
 * Supports GCash, PayMaya, PayPal, Bank Transfer, and Cash payments
 */

require_once '../includes/functions.php';
require_once '../models/Booking.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$bookingModel = new Booking();

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
        handlePost();
        break;
    default:
        createErrorResponse('Method not allowed', 405);
        break;
}

function handleGet() {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Require authentication
            Auth::requireAuth();
            
            $bookingId = (int)($_GET['booking_id'] ?? 0);
            $limit = min(50, (int)($_GET['limit'] ?? 20));
            $offset = (int)($_GET['offset'] ?? 0);
            
            try {
                $db = Database::getInstance();
                
                // Build query based on user permissions
                $currentUser = Auth::getCurrentUser();
                $whereClause = "1=1";
                $params = [];
                
                if ($currentUser['role'] === 'customer') {
                    // Customers can only see their own payments
                    $customer = $db->fetch("SELECT id FROM customers WHERE user_id = ?", [$currentUser['id']]);
                    if ($customer) {
                        $whereClause .= " AND b.customer_id = ?";
                        $params[] = $customer['id'];
                    }
                }
                
                if ($bookingId) {
                    $whereClause .= " AND p.booking_id = ?";
                    $params[] = $bookingId;
                }
                
                $sql = "SELECT p.*, b.booking_number, pm.name as payment_method_name,
                               u.first_name, u.last_name
                        FROM payments p
                        LEFT JOIN bookings b ON p.booking_id = b.id
                        LEFT JOIN payment_methods pm ON p.payment_method_id = pm.id
                        LEFT JOIN customers cs ON b.customer_id = cs.id
                        LEFT JOIN users u ON cs.user_id = u.id
                        WHERE $whereClause
                        ORDER BY p.created_at DESC
                        LIMIT ? OFFSET ?";
                
                $params[] = $limit;
                $params[] = $offset;
                
                $payments = $db->fetchAll($sql, $params);
                createSuccessResponse(['payments' => $payments]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch payments: ' . $e->getMessage());
            }
            break;
            
        case 'methods':
            try {
                $db = Database::getInstance();
                $methods = $db->fetchAll("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY sort_order");
                createSuccessResponse(['methods' => $methods]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch payment methods: ' . $e->getMessage());
            }
            break;
            
        case 'statistics':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('view_reports');
            
            $dateFrom = $_GET['date_from'] ?? null;
            $dateTo = $_GET['date_to'] ?? null;
            
            try {
                $db = Database::getInstance();
                
                $whereClause = "1=1";
                $params = [];
                
                if ($dateFrom) {
                    $whereClause .= " AND DATE(p.created_at) >= ?";
                    $params[] = $dateFrom;
                }
                
                if ($dateTo) {
                    $whereClause .= " AND DATE(p.created_at) <= ?";
                    $params[] = $dateTo;
                }
                
                // Total payments
                $totalPayments = $db->fetch("SELECT COUNT(*) as count, SUM(amount) as total FROM payments p WHERE $whereClause AND p.status = 'completed'", $params);
                
                // Payments by method
                $byMethod = $db->fetchAll("
                    SELECT pm.name, pm.type, COUNT(*) as count, SUM(p.amount) as total
                    FROM payments p
                    LEFT JOIN payment_methods pm ON p.payment_method_id = pm.id
                    WHERE $whereClause AND p.status = 'completed'
                    GROUP BY pm.id, pm.name, pm.type
                    ORDER BY total DESC
                ", $params);
                
                // Monthly trend
                $monthly = $db->fetchAll("
                    SELECT DATE_FORMAT(p.created_at, '%Y-%m') as month,
                           COUNT(*) as count,
                           SUM(p.amount) as total
                    FROM payments p
                    WHERE $whereClause AND p.status = 'completed'
                    AND p.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                    GROUP BY DATE_FORMAT(p.created_at, '%Y-%m')
                    ORDER BY month ASC
                ", $params);
                
                createSuccessResponse([
                    'total_payments' => $totalPayments['count'],
                    'total_amount' => $totalPayments['total'],
                    'by_method' => $byMethod,
                    'monthly_trend' => $monthly
                ]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch payment statistics: ' . $e->getMessage());
            }
            break;
            
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function handlePost() {
    $action = $_POST['action'] ?? 'process';
    
    switch ($action) {
        case 'process':
            processPayment();
            break;
        case 'refund':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('manage_payments');
            processRefund();
            break;
        case 'verify_bank_transfer':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('manage_payments');
            verifyBankTransfer();
            break;
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function processPayment() {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $bookingData = json_decode($_POST['booking_data'] ?? '{}', true);
    
    if (!$bookingId || !$paymentMethodId || !$amount) {
        createErrorResponse('Booking ID, payment method, and amount are required');
    }
    
    try {
        $db = Database::getInstance();
        
        // Get booking details
        $booking = $db->fetch("
            SELECT b.*, c.make, c.model, c.daily_rate,
                   cs.user_id, u.email, u.first_name, u.last_name
            FROM bookings b
            LEFT JOIN cars c ON b.car_id = c.id
            LEFT JOIN customers cs ON b.customer_id = cs.id
            LEFT JOIN users u ON cs.user_id = u.id
            WHERE b.id = ?
        ", [$bookingId]);
        
        if (!$booking) {
            createErrorResponse('Booking not found');
        }
        
        // Get payment method
        $paymentMethod = $db->fetch("SELECT * FROM payment_methods WHERE id = ?", [$paymentMethodId]);
        if (!$paymentMethod) {
            createErrorResponse('Payment method not found');
        }
        
        // Validate amount
        if ($amount <= 0 || $amount > $booking['total_amount']) {
            createErrorResponse('Invalid payment amount');
        }
        
        // Create payment record
        $db->beginTransaction();
        
        $stmt = $db->prepare("
            INSERT INTO payments (booking_id, payment_method_id, amount, currency, status, created_at)
            VALUES (?, ?, ?, 'PHP', 'pending', NOW())
        ");
        $stmt->execute([$bookingId, $paymentMethodId, $amount]);
        $paymentId = $db->lastInsertId();
        
        // Process payment based on method
        $result = processPaymentByMethod($paymentId, $paymentMethod, $booking, $_POST);
        
        if ($result['success']) {
            // Update payment status
            $db->query("UPDATE payments SET status = ?, processed_at = NOW() WHERE id = ?", [
                $result['status'], $paymentId
            ]);
            
            // Update booking paid amount
            $db->query("UPDATE bookings SET paid_amount = paid_amount + ? WHERE id = ?", [
                $amount, $bookingId
            ]);
            
            $db->commit();
            
            createSuccessResponse([
                'payment_id' => $paymentId,
                'transaction_id' => $result['transaction_id'] ?? null,
                'message' => $result['message']
            ]);
        } else {
            $db->rollback();
            createErrorResponse($result['message']);
        }
        
    } catch (Exception $e) {
        $db->rollback();
        createErrorResponse('Payment processing failed: ' . $e->getMessage());
    }
}

function processPaymentByMethod($paymentId, $paymentMethod, $booking, $postData) {
    switch ($paymentMethod['type']) {
        case 'gcash':
            return processGCashPayment($paymentId, $booking, $postData);
        case 'paymaya':
            return processPayMayaPayment($paymentId, $booking, $postData);
        case 'paypal':
            return processPayPalPayment($paymentId, $booking, $postData);
        case 'bank_transfer':
            return processBankTransferPayment($paymentId, $booking, $postData);
        case 'cash':
            return processCashPayment($paymentId, $booking, $postData);
        default:
            return ['success' => false, 'message' => 'Unsupported payment method'];
    }
}

function processGCashPayment($paymentId, $booking, $postData) {
    // Get GCash configuration
    $gcashConfig = getSystemSetting('gcash_config', []);
    
    if (empty($gcashConfig['merchant_id']) || empty($gcashConfig['api_key'])) {
        return ['success' => false, 'message' => 'GCash payment gateway not configured'];
    }
    
    // Generate QR code for payment
    $qrData = generateGCashQRCode($paymentId, $booking);
    
    if ($qrData) {
        return [
            'success' => true,
            'status' => 'processing',
            'transaction_id' => $qrData['transaction_id'],
            'message' => 'GCash QR code generated. Please scan to pay.'
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to generate GCash QR code'];
}

function processPayMayaPayment($paymentId, $booking, $postData) {
    // Get PayMaya configuration
    $paymayaConfig = getSystemSetting('paymaya_config', []);
    
    if (empty($paymayaConfig['public_key']) || empty($paymayaConfig['secret_key'])) {
        return ['success' => false, 'message' => 'PayMaya payment gateway not configured'];
    }
    
    // Create PayMaya checkout
    $checkoutData = createPayMayaCheckout($paymentId, $booking);
    
    if ($checkoutData) {
        return [
            'success' => true,
            'status' => 'processing',
            'transaction_id' => $checkoutData['id'],
            'redirect_url' => $checkoutData['redirect']['checkout_url'],
            'message' => 'PayMaya checkout created. Redirecting to payment...'
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create PayMaya checkout'];
}

function processPayPalPayment($paymentId, $booking, $postData) {
    // Get PayPal configuration
    $paypalConfig = getSystemSetting('paypal_config', []);
    
    if (empty($paypalConfig['client_id']) || empty($paypalConfig['client_secret'])) {
        return ['success' => false, 'message' => 'PayPal payment gateway not configured'];
    }
    
    // Create PayPal payment
    $paymentData = createPayPalPayment($paymentId, $booking, $paypalConfig);
    
    if ($paymentData) {
        return [
            'success' => true,
            'status' => 'processing',
            'transaction_id' => $paymentData['id'],
            'approval_url' => $paymentData['approval_url'],
            'message' => 'PayPal payment created. Redirecting to PayPal...'
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create PayPal payment'];
}

function processBankTransferPayment($paymentId, $booking, $postData) {
    // For bank transfer, we just mark as pending verification
    return [
        'success' => true,
        'status' => 'pending',
        'transaction_id' => 'BANK_' . $paymentId,
        'message' => 'Bank transfer payment recorded. Please upload receipt for verification.'
    ];
}

function processCashPayment($paymentId, $booking, $postData) {
    // For cash payments, we mark as completed immediately
    return [
        'success' => true,
        'status' => 'completed',
        'transaction_id' => 'CASH_' . $paymentId,
        'message' => 'Cash payment recorded successfully.'
    ];
}

function processRefund() {
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $refundAmount = (float)($_POST['refund_amount'] ?? 0);
    $reason = sanitize($_POST['reason'] ?? '');
    
    if (!$paymentId || !$refundAmount || !$reason) {
        createErrorResponse('Payment ID, refund amount, and reason are required');
    }
    
    try {
        $db = Database::getInstance();
        
        // Get payment details
        $payment = $db->fetch("
            SELECT p.*, b.booking_number, b.total_amount, b.paid_amount
            FROM payments p
            LEFT JOIN bookings b ON p.booking_id = b.id
            WHERE p.id = ?
        ", [$paymentId]);
        
        if (!$payment) {
            createErrorResponse('Payment not found');
        }
        
        if ($payment['status'] !== 'completed') {
            createErrorResponse('Only completed payments can be refunded');
        }
        
        if ($refundAmount > $payment['amount']) {
            createErrorResponse('Refund amount cannot exceed original payment amount');
        }
        
        // Process refund based on payment method
        $refundResult = processRefundByMethod($payment, $refundAmount);
        
        if ($refundResult['success']) {
            // Update payment status
            $db->query("UPDATE payments SET status = 'refunded', refunded_at = NOW(), refund_amount = ? WHERE id = ?", [
                $refundAmount, $paymentId
            ]);
            
            // Update booking paid amount
            $newPaidAmount = $payment['paid_amount'] - $refundAmount;
            $db->query("UPDATE bookings SET paid_amount = ? WHERE id = ?", [
                $newPaidAmount, $payment['booking_id']
            ]);
            
            createSuccessResponse([
                'refund_id' => $refundResult['refund_id'],
                'message' => 'Refund processed successfully'
            ]);
        } else {
            createErrorResponse($refundResult['message']);
        }
 (Exception $e        
    } catch) {
        createErrorResponse('Refund processing failed: ' . $e->getMessage());
    }
}

function verifyBankTransfer() {
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $status = $_POST['status'] ?? ''; // 'verified' or 'rejected'
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!$paymentId || !in_array($status, ['verified', 'rejected'])) {
        createErrorResponse('Valid payment ID and status are required');
    }
    
    try {
        $db = Database::getInstance();
        
        // Update payment status
        $newStatus = $status === 'verified' ? 'completed' : 'failed';
        $db->query("UPDATE payments SET status = ?, processed_at = NOW() WHERE id = ?", [
            $newStatus, $paymentId
        ]);
        
        if ($newStatus === 'completed') {
            // Update booking paid amount
            $payment = $db->fetch("SELECT amount, booking_id FROM payments WHERE id = ?", [$paymentId]);
            $db->query("UPDATE bookings SET paid_amount = paid_amount + ? WHERE id = ?", [
                $payment['amount'], $payment['booking_id']
            ]);
        }
        
        createSuccessResponse(null, "Bank transfer payment {$status} successfully");
        
    } catch (Exception $e) {
        createErrorResponse('Bank transfer verification failed: ' . $e->getMessage());
    }
}

function processRefundByMethod($payment, $refundAmount) {
    // Get payment method details
    $db = Database::getInstance();
    $paymentMethod = $db->fetch("SELECT * FROM payment_methods WHERE id = ?", [$payment['payment_method_id']]);
    
    switch ($paymentMethod['type']) {
        case 'gcash':
            return processGCashRefund($payment, $refundAmount);
        case 'paymaya':
            return processPayMayaRefund($payment, $refundAmount);
        case 'paypal':
            return processPayPalRefund($payment, $refundAmount);
        case 'bank_transfer':
            return ['success' => true, 'refund_id' => 'BANK_REFUND_' . $payment['id']];
        case 'cash':
            return ['success' => true, 'refund_id' => 'CASH_REFUND_' . $payment['id']];
        default:
            return ['success' => false, 'message' => 'Refund not supported for this payment method'];
    }
}

// Helper functions for payment gateway integrations
function generateGCashQRCode($paymentId, $booking) {
    // This would integrate with actual GCash API
    // For now, return mock data
    return [
        'transaction_id' => 'GCASH_' . $paymentId,
        'qr_code' => base64_encode('mock_qr_code_data'),
        'amount' => $booking['total_amount']
    ];
}

function createPayMayaCheckout($paymentId, $booking) {
    // This would integrate with actual PayMaya API
    // For now, return mock data
    return [
        'id' => 'PAYMAYA_' . $paymentId,
        'redirect' => [
            'checkout_url' => 'https://sandbox.paymaya.com/checkout/' . $paymentId
        ]
    ];
}

function createPayPalPayment($paymentId, $booking, $config) {
    // This would integrate with actual PayPal API
    // For now, return mock data
    return [
        'id' => 'PAYPAL_' . $paymentId,
        'approval_url' => 'https://sandbox.paypal.com/checkoutnow?token=mock_token'
    ];
}

function processGCashRefund($payment, $amount) {
    // Process GCash refund
    return ['success' => true, 'refund_id' => 'GCASH_REFUND_' . $payment['id']];
}

function processPayMayaRefund($payment, $amount) {
    // Process PayMaya refund
    return ['success' => true, 'refund_id' => 'PAYMAYA_REFUND_' . $payment['id']];
}

function processPayPalRefund($payment, $amount) {
    // Process PayPal refund
    return ['success' => true, 'refund_id' => 'PAYPAL_REFUND_' . $payment['id']];
}