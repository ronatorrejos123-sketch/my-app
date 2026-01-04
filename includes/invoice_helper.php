<?php
/**
 * Invoice Generation Helper
 */
class InvoiceService {
    /**
     * Generate HTML for Invoice
     */
    public static function generateHTML($booking, $payment = null) {
        ob_start();
        ?>
        <div style="font-family: sans-serif; max-width: 800px; margin: auto; padding: 20px; border: 1px solid #eee;">
            <table width="100%">
                <tr>
                    <td>
                        <h2 style="margin:0;">CarRental Pro</h2>
                        <p>123 Street Name, City, Country</p>
                    </td>
                    <td align="right">
                        <h2 style="margin:0; color: #2563eb;">INVOICE</h2>
                        <p>Invoice #: INV-<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        <p>Date: <?php echo date('Y-m-d'); ?></p>
                    </td>
                </tr>
            </table>
            
            <hr style="margin: 20px 0;">

            <table width="100%">
                <tr>
                    <td>
                        <strong>Bill To:</strong><br>
                        <?php echo htmlspecialchars($booking['full_name'] ?? 'Guest'); ?><br>
                        Phone: <?php echo htmlspecialchars($booking['phone'] ?? 'N/A'); ?>
                    </td>
                    <td align="right">
                        <strong>Booking Details:</strong><br>
                        Vehicle: <?php echo $booking['brand'] . ' ' . $booking['model']; ?><br>
                        Plate: <?php echo $booking['plate_number']; ?>
                    </td>
                </tr>
            </table>

            <table width="100%" style="margin-top: 40px; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="padding: 10px; border: 1px solid #eee; text-align: left;">Description</th>
                        <th style="padding: 10px; border: 1px solid #eee; text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 10px; border: 1px solid #eee;">Car Rental Fee</td>
                        <td style="padding: 10px; border: 1px solid #eee; text-align: right;">₱<?php echo number_format($booking['total_amount'], 2); ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td style="padding: 10px; text-align: right;"><strong>Total</strong></td>
                        <td style="padding: 10px; text-align: right;"><strong>₱<?php echo number_format($booking['total_amount'], 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>

            <div style="margin-top: 50px; font-size: 12px; color: #64748b; text-align: center;">
                Thank you for choosing CarRental Pro!
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * This would normally use TCPDF or Dompdf to generate a PDF file
     */
    public static function exportToPDF($booking) {
        $html = self::generateHTML($booking);
        // require_once('tcpdf/tcpdf.php');
        // $pdf = new TCPDF();
        // ... conversion logic ...
        return "PDF Content Binary";
    }
}
?>
