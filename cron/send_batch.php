<?php
// Run this file via Cron Job every minute: * * * * * php /path/to/cron/send_batch.php
require '../config.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Find a campaign
$sql = "SELECT * FROM announcements 
        WHERE status = 'sending' 
           OR (status IN ('draft', 'scheduled') AND (scheduled_at IS NULL OR scheduled_at <= NOW())) 
        ORDER BY status = 'sending' DESC, scheduled_at ASC 
        LIMIT 1";

$result = $db->query($sql);
$campaign = $result->fetch_assoc();

if (!$campaign) {
    die("Nothing to send.");
}

$campaignId = $campaign['id'];

// 2. Mark as sending
if ($campaign['status'] !== 'sending') {
    $db->query("UPDATE announcements SET status='sending' WHERE id=$campaignId");
}

// 3. Find subscribers (REDUCED BATCH SIZE FOR SAFETY)
$batchSize = 20; // Reduced from 50 to 20 to avoid rate limits
$subQuery = "
    SELECT s.id, s.email 
    FROM subscribers s
    LEFT JOIN email_log el ON s.id = el.subscriber_id AND el.announcement_id = $campaignId
    WHERE s.is_subscribed = 1 
    AND el.id IS NULL 
    LIMIT $batchSize
";

$subscribers = $db->query($subQuery);

if ($subscribers->num_rows == 0) {
    $db->query("UPDATE announcements SET status='sent' WHERE id=$campaignId");
    die("Campaign #$campaignId finished.");
}

// 4. Initialize Mailer
$mail = new PHPMailer(true);
$errors = 0;
$sent = 0;

try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    
    // Performance: Keep connection alive
    $mail->SMTPKeepAlive = true; 
    
    $mail->setFrom(SMTP_USER, defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Support');
    
    $mail->isHTML(true);
    $mail->Subject = $campaign['subject'];

    echo "<h3>Processing Batch for Campaign: " . htmlspecialchars($campaign['subject']) . "</h3>";

    while ($sub = $subscribers->fetch_assoc()) {
        try {
            $mail->addAddress($sub['email']);

            $unsubLink = defined('BASE_URL') ? BASE_URL : 'http://localhost/mailer';
            $unsubLink .= "/unsubscribe.php?email=" . urlencode($sub['email']);
            
            $body = str_replace("{{unsubscribe}}", $unsubLink, $campaign['html_body']);
            $mail->Body = $body;

            $mail->send();
            $sent++;
            
            // Log success
            $db->query("INSERT INTO email_log (subscriber_id, announcement_id, status, sent_at) VALUES ({$sub['id']}, $campaignId, 'sent', NOW())");

            // CRITICAL: Slow down to avoid "Unusual sending activity"
            sleep(3); 

        } catch (Exception $e) {
            $errors++;
            // Show error on screen for debugging
            echo "<div style='color:red; margin-bottom:5px;'>❌ Error sending to <strong>{$sub['email']}</strong>: " . $mail->ErrorInfo . "</div>";

            // Log failure to DB
            $safeError = $db->real_escape_string($mail->ErrorInfo);
            $db->query("INSERT INTO email_log (subscriber_id, announcement_id, status, error_message, sent_at) VALUES ({$sub['id']}, $campaignId, 'failed', '$safeError', NOW())");
            
            // EMERGENCY STOP: If rate limited, stop the batch immediately to prevent a longer ban.
            if (strpos($mail->ErrorInfo, 'Unusual sending activity') !== false || strpos($mail->ErrorInfo, '550') !== false) {
                 echo "<div style='background:red; color:white; padding:10px; margin-top:10px; font-weight:bold;'>⛔ CRITICAL STOP: Server blocked sending. Stopping batch to protect account. Wait 1 hour.</div>";
                 break; // Break the loop
            }

            // Reset connection for other types of errors
            $mail->getSMTPInstance()->reset();
        }

        $mail->clearAddresses();
    }
    
    echo "<hr><strong>Batch Complete.</strong><br>✅ Sent: $sent<br>❌ Failed: $errors";

} catch (Exception $e) {
    echo "CRITICAL MAILER ERROR: " . $e->getMessage();
}

$db->close();
?>