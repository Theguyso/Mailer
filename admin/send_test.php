<?php
require '../config.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

// Accept both GET and POST for flexibility
$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$email = isset($_REQUEST['test_email']) ? $_REQUEST['test_email'] : '';

if (!$id || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Error: Invalid ID or Email.");
}

$stmt = $db->prepare("SELECT * FROM announcements WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$campaign = $result->fetch_assoc();

if (!$campaign) die("Campaign not found.");

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    $mail->setFrom(SMTP_USER, SMTP_FROM_NAME . " (Test)");
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = "[TEST] " . $campaign['subject'];
    
    // Add dummy unsubscribe link for preview
    $body = str_replace("{{unsubscribe}}", "#", $campaign['html_body']);
    $mail->Body = $body;

    $mail->send();
    echo "✅ Test email sent to $email";

} catch (Exception $e) {
    echo "❌ Error: " . $mail->ErrorInfo;
}
?>