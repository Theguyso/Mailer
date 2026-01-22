<?php
// Run this via Cron or Manual Trigger
require '../config.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Find Campaign
$sql = "SELECT * FROM announcements 
        WHERE status = 'sending' 
           OR (status IN ('draft', 'scheduled') AND (scheduled_at IS NULL OR scheduled_at <= NOW())) 
        ORDER BY status = 'sending' DESC, scheduled_at ASC 
        LIMIT 1";

$result = $db->query($sql);
$campaign = $result->fetch_assoc();

if (!$campaign) die("Nothing to send.");

$campaignId = $campaign['id'];
if ($campaign['status'] !== 'sending') {
    $db->query("UPDATE announcements SET status='sending' WHERE id=$campaignId");
}

// 2. Fetch Batch (Safe to do 50-100 at a time with BCC)
$batchSize = 50; 
$subQuery = "
    SELECT s.id, s.email 
    FROM subscribers s
    LEFT JOIN email_log el ON s.id = el.subscriber_id AND el.announcement_id = $campaignId
    WHERE s.is_subscribed = 1 
    AND el.id IS NULL 
    LIMIT $batchSize
";

$subscribers = $db->query($subQuery);
$subsList = [];
while ($row = $subscribers->fetch_assoc()) {
    $subsList[] = $row;
}

if (empty($subsList)) {
    $db->query("UPDATE announcements SET status='sent' WHERE id=$campaignId");
    die("Campaign #$campaignId finished.");
}

// 3. Prepare Email
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    // Send TO yourself (this is what recipients see in the 'To' header)
    $mail->setFrom(SMTP_USER, defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Support');
    $mail->addAddress(SMTP_USER, "Valued Subscriber"); 

    // Add everyone else to BCC (Hidden from each other)
    foreach ($subsList as $sub) {
        $mail->addBCC($sub['email']);
    }

    $mail->isHTML(true);
    $mail->Subject = $campaign['subject'];

    // 4. Handle Content & Unsubscribe
    // Since we can't have unique links per user in BCC, we point to a form
    $unsubLink = defined('BASE_URL') ? BASE_URL . "/unsubscribe_form.php" : "http://localhost/mailer/unsubscribe_form.php";
    $body = str_replace("{{unsubscribe}}", $unsubLink, $campaign['html_body']);
    $mail->Body = $body;

    // 5. Send ONE email transaction
    $mail->send();

    // 6. Log Success for ALL recipients in this batch
    foreach ($subsList as $sub) {
        $db->query("INSERT INTO email_log (subscriber_id, announcement_id, status, sent_at) VALUES ({$sub['id']}, $campaignId, 'sent', NOW())");
    }

    echo "✅ Successfully sent BCC batch to " . count($subsList) . " subscribers.";

} catch (Exception $e) {
    $errorMsg = $db->real_escape_string($mail->ErrorInfo);
    echo "❌ Failed to send batch: " . $mail->ErrorInfo;

    // Log failure for ALL recipients
    foreach ($subsList as $sub) {
        $db->query("INSERT INTO email_log (subscriber_id, announcement_id, status, error_message, sent_at) VALUES ({$sub['id']}, $campaignId, 'failed', '$errorMsg', NOW())");
    }
}
?>