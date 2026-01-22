<?php
require '../config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT html_body FROM announcements WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$campaign = $result->fetch_assoc();

if ($campaign) {
    // Replace placeholder with dummy link
    echo str_replace("{{unsubscribe}}", "#", $campaign['html_body']);
} else {
    echo "Announcement not found.";
}
?>