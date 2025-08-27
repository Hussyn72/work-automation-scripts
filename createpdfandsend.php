<?php

// Step 1: Generate PDF Content
$pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Contents 4 0 R >>\nendobj\n4 0 obj\n<< /Length 55 >>\nstream\nBT\n/F1 24 Tf\n10 10 Td\n(Hello, PDF!) Tj\nET\nendstream\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

// Step 2: Save PDF File
$pdfFilePath = '/tmp/example.pdf';
file_put_contents($pdfFilePath, $pdfContent);

// Step 3: Prepare Email with Attachment
$to = "husain@staff.ownmail.com";
$from = "services@tsim.mobi";
$subject = "Your PDF Attachment";

// Email body message
$message = "Hello,\n\nPlease find the attached PDF.\n\nRegards,\nTSIM Team";

// Read the PDF file content
$file = file_get_contents($pdfFilePath);
$fileSize = filesize($pdfFilePath);
$fileName = "Attachment.pdf";
$fileType = "application/pdf";

// Generate a boundary
$boundary = md5(time());

// Email headers
$headers = "From: $from\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

// MIME structure
$emailBody = "--$boundary\r\n";
$emailBody .= "Content-Type: text/plain; charset=\"UTF-8\"\r\n";
$emailBody .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
$emailBody .= $message . "\r\n";
$emailBody .= "--$boundary\r\n";
$emailBody .= "Content-Type: $fileType; name=\"$fileName\"\r\n";
$emailBody .= "Content-Transfer-Encoding: base64\r\n";
$emailBody .= "Content-Disposition: attachment; filename=\"$fileName\"\r\n\r\n";
$emailBody .= chunk_split(base64_encode($file)) . "\r\n";
$emailBody .= "--$boundary--";

// Send the email
if (mail($to, $subject, $emailBody, $headers)) {
    echo "Email sent successfully!";
} else {
    echo "Failed to send email.";
}

// Clean up: Delete the PDF file
unlink($pdfFilePath);

?>

