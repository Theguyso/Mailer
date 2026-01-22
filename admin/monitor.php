<?php
require '../config.php';

// 1. Get the active campaign (Sending, or Scheduled in the past)
$res = $db->query("SELECT * FROM announcements WHERE status IN ('sending', 'scheduled') ORDER BY scheduled_at ASC LIMIT 1");
$campaign = $res->fetch_assoc();

// If no active campaign, check for the most recently finished one
if (!$campaign) {
    $res = $db->query("SELECT * FROM announcements WHERE status = 'sent' ORDER BY id DESC LIMIT 1");
    $campaign = $res->fetch_assoc();
    $isActive = false;
} else {
    $isActive = true;
}

$stats = [
    'total' => 0,
    'sent' => 0,
    'failed' => 0,
    'percent' => 0
];

if ($campaign) {
    // Total subscribers active
    $stats['total'] = $db->query("SELECT COUNT(*) FROM subscribers WHERE is_subscribed=1")->fetch_row()[0];
    
    // Sent/Failed for this specific campaign
    $logRes = $db->query("SELECT status, COUNT(*) FROM email_log WHERE announcement_id = {$campaign['id']} GROUP BY status");
    while($row = $logRes->fetch_row()) {
        if ($row[0] == 'sent') $stats['sent'] = $row[1];
        if ($row[0] == 'failed') $stats['failed'] = $row[1];
    }
    
    if ($stats['total'] > 0) {
        $stats['percent'] = round(($stats['sent'] / $stats['total']) * 100);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Campaign Monitor</title>
    <style>
        body { font-family: sans-serif; background: #f3f4f6; padding: 20px; }
        .card { background: white; max-width: 600px; margin: 0 auto; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .progress-track { background: #e5e7eb; height: 20px; border-radius: 10px; overflow: hidden; margin: 20px 0; }
        .progress-fill { background: #4f46e5; height: 100%; width: <?php echo $stats['percent']; ?>%; transition: width 0.5s; }
        .stat-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-top: 20px; }
        .stat-box { background: #f9fafb; padding: 10px; border-radius: 4px; border: 1px solid #e5e7eb; }
        .btn { background: #4f46e5; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; display: inline-block; margin-top: 20px; cursor: pointer; border: none; font-size: 16px; font-weight: bold; }
        .btn:hover { background: #4338ca; }
        .status { font-weight: bold; text-transform: uppercase; color: #666; font-size: 0.9em; }
        .pulse { animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    </style>
    
    <?php if($isActive): ?>
    <script>
        // Auto-refresh every 5 seconds to show progress
        setTimeout(function(){
            window.location.reload();
        }, 5000);
    </script>
    <?php endif; ?>
</head>
<body>

<div class="card">
    <?php if ($campaign): ?>
        <p class="status">Status: <span class="<?php echo $isActive ? 'pulse' : ''; ?>"><?php echo $campaign['status']; ?></span></p>
        <h2><?php echo htmlspecialchars($campaign['subject']); ?></h2>
        
        <div class="progress-track">
            <div class="progress-fill"></div>
        </div>
        
        <div class="stat-grid">
            <div class="stat-box">
                <strong><?php echo $stats['percent']; ?>%</strong><br>
                <small>Complete</small>
            </div>
            <div class="stat-box">
                <strong><?php echo $stats['sent']; ?> / <?php echo $stats['total']; ?></strong><br>
                <small>Sent</small>
            </div>
            <div class="stat-box">
                <strong><?php echo $stats['failed']; ?></strong><br>
                <small>Failed</small>
            </div>
        </div>

        <?php if($isActive): ?>
            <div style="margin-top:25px; padding:15px; background:#fffbeb; border:1px solid #fcd34d; border-radius:4px; color:#92400e; text-align: left;">
                <strong>⚠️ Why isn't it moving?</strong><br>
                If the progress bar is stuck, your server isn't automatically running the sender script. You must click the button below manually.
            </div>
            
            <!-- This button opens the sender script in a new tab to process a batch -->
            <a href="../cron/send_batch_bcc.php" target="_blank" class="btn">🚀 Trigger Next Batch (Send 50)</a>
            <p style="font-size:12px; color:#666; margin-top:10px;">Click this button repeatedly until the campaign is done.</p>
        
        <?php else: ?>
            <div style="margin-top:20px; color: green; font-weight: bold;">
                ✅ Campaign Completed Successfully
            </div>
            <a href="dashboard.php" style="margin-top:20px; display:inline-block; color: #4f46e5;">Back to Dashboard</a>
        <?php endif; ?>

    <?php else: ?>
        <h2>No Active Campaigns</h2>
        <a href="dashboard.php" class="btn">Create New</a>
    <?php endif; ?>
</div>

</body>
</html>