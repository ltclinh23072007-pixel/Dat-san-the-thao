<?php
/**
 * SportBook — Trình gửi hóa đơn qua Email & lưu bản sao hóa đơn trên hệ thống
 * Hỗ trợ chạy mượt trên cả XAMPP localhost lẫn hosting có SMTP/mail().
 */

function send_invoice_email_via_mailer(string $toEmail, string $subject, string $htmlBody, string $invoiceCode): string
{
    // 1. Lưu bản sao hóa đơn HTML vào storage/invoices/ để xem/tải trực tiếp trên web
    $invoiceDir = ROOT_PATH . '/storage/invoices';
    if (!is_dir($invoiceDir)) {
        @mkdir($invoiceDir, 0775, true);
    }
    $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $invoiceCode);
    @file_put_contents($invoiceDir . '/' . $safeCode . '.html', $htmlBody);

    // 2. Gửi email chuẩn PHP mail() với tiêu đề UTF-8
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: SportBook <no-reply@sportbook.vn>\r\n";
    $headers .= "Reply-To: support@sportbook.vn\r\n";

    $sent = false;
    if (filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        // Trên localhost không có SMTP server, @mail() trả về false an toàn mà không dừng trang
        $sent = @mail($toEmail, $encodedSubject, $htmlBody, $headers);
    }

    return $sent ? 'sent' : 'saved_local';
}
