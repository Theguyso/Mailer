<?php
require '../config.php';

$message = '';
$messageType = '';

// 1. Handle "Send Now" Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_now'])) {
    $id = (int)$_POST['id'];
    // Update status to scheduled and set time to NOW() to ensure immediate pickup
    $stmt = $db->prepare("UPDATE announcements SET status='scheduled', scheduled_at=NOW() WHERE id=? AND status='draft'");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Campaign queued for immediate sending!";
        $messageType = "success";
    } else {
        $message = "Could not queue campaign (it might already be sending).";
        $messageType = "error";
    }
    $stmt->close();
}

// 2. Handle Saving New Announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $subject = trim($_POST['subject']);
    $html = trim($_POST['html_body']);
    $schedule = !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : NULL;

    if (empty($subject) || empty($html)) {
        $message = "Subject and Content are required.";
        $messageType = "error";
    } else {
        // Default to 'draft' so it doesn't send until 'Send Now' is clicked or time is reached
        $stmt = $db->prepare("INSERT INTO announcements (subject, html_body, scheduled_at, status) VALUES (?, ?, ?, 'draft')");
        $stmt->bind_param("sss", $subject, $html, $schedule);
        
        if ($stmt->execute()) {
            $message = "Announcement saved as Draft!";
            $messageType = "success";
        } else {
            $message = "Database error: " . $db->error;
            $messageType = "error";
        }
        $stmt->close();
    }
}

// 3. Fetch Recent Announcements
$recent_announcements = [];
$result = $db->query("SELECT * FROM announcements ORDER BY id DESC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_announcements[] = $row;
    }
}

// 4. Get Stats
$stats = $db->query("SELECT 
    (SELECT COUNT(*) FROM subscribers WHERE is_subscribed=1) as active_subs,
    (SELECT COUNT(*) FROM announcements WHERE status='sent') as sent_campaigns
")->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mailer Dashboard</title>
    <style>
        :root { --primary: #4f46e5; --bg: #f3f4f6; --text: #1f2937; }
        body { font-family: sans-serif; background: var(--bg); color: var(--text); padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; display: grid; gap: 20px; grid-template-columns: 1fr 1fr; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .full-width { grid-column: 1 / -1; }
        h1, h2 { margin-top: 0; }
        input, textarea, button { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: var(--primary); color: white; border: none; cursor: pointer; font-weight: bold; }
        button:hover { opacity: 0.9; }
        .status-badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; text-transform: uppercase; font-weight: bold; }
        .status-draft { background: #e5e7eb; color: #374151; }
        .status-sending { background: #fef3c7; color: #92400e; }
        .status-scheduled { background: #dbeafe; color: #1e40af; }
        .status-sent { background: #d1fae5; color: #065f46; }
        .alert { padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #991b1b; }
        
        .list-item { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding: 10px 0; }
        .actions { display: flex; gap: 5px; }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; width: auto; margin: 0; border-radius: 4px; cursor: pointer; border: none; }
        .btn-preview { background: #f3f4f6; color: #374151; text-decoration: none; display: inline-block; }
        .btn-send { background: #059669; color: white; }
        .btn-test { background: #4b5563; color: white; }
        
        .header-btn { text-decoration: none; background: white; color: var(--primary); border: 1px solid var(--primary); padding: 8px 16px; border-radius: 4px; font-weight: bold; font-size: 0.9rem; }
        .header-btn:hover { background: #f0f0ff; }
    </style>
</head>
<body>

<div class="container">
    <div class="card full-width">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h1 style="margin-bottom:5px;">Dashboard</h1>
                <div style="font-size: 0.9rem; color: #666;">
                    <strong><?php echo $stats['active_subs']; ?></strong> Active Subscribers | 
                    <strong><?php echo $stats['sent_campaigns']; ?></strong> Campaigns Sent
                </div>
            </div>
            <div>
                <a href="subscribers.php" class="header-btn">Manage Subscribers</a>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="card">
        <h2>Compose Email</h2>
        <?php if ($message): ?>
            <div class="alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <label>Subject</label>
            <input type="text" name="subject" required placeholder="Newsletter Subject">

            <label>HTML Content</label>
            <textarea name="html_body" rows="12" required placeholder="<html>...</html>"></textarea>

            <label>Schedule (Optional)</label>
            <input type="datetime-local" name="scheduled_at">

            <button type="submit" name="save">Save as Draft</button>
        </form>
    </div>

    <!-- Recent List -->
    <div class="card">
        <h2>Recent Campaigns</h2>
        <?php foreach ($recent_announcements as $a): ?>
            <div class="list-item">
                <div style="max-width: 50%;">
                    <strong><?php echo htmlspecialchars($a['subject']); ?></strong><br>
                    <small>
                        ID: <?php echo $a['id']; ?> | 
                        <?php echo $a['scheduled_at'] ? date('M j, g:i a', strtotime($a['scheduled_at'])) : 'Unscheduled'; ?>
                    </small>
                </div>
                <div style="text-align:right;">
                    <div style="margin-bottom:5px;">
                        <span class="status-badge status-<?php echo strtolower($a['status']); ?>">
                            <?php echo $a['status']; ?>
                        </span>
                    </div>
                    
                    <div class="actions">
                        <!-- Preview Button -->
                        <a href="preview.php?id=<?php echo $a['id']; ?>" target="_blank" class="btn-sm btn-preview">Preview</a>
                        
                        <!-- Test Send Form -->
                        <form action="send_test.php" method="POST" style="display:inline; margin:0;" target="_blank">
                            <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                            <input type="email" name="test_email" placeholder="Test Email" style="width: 100px; padding: 5px; font-size: 11px; margin:0;" required>
                            <button type="submit" class="btn-sm btn-test">Test</button>
                        </form>

                        <!-- Send Now Button (Only for Drafts) -->
                        <?php if ($a['status'] === 'draft'): ?>
                            <form method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Start sending this campaign to all subscribers?');">
                                <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                <button type="submit" name="send_now" class="btn-sm btn-send">Send Now</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>