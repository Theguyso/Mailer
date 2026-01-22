<?php
require '../config.php';

$message = '';
$messageType = '';

// 1. Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("DELETE FROM subscribers WHERE id=$id");
    $message = "Subscriber deleted.";
    $messageType = "success";
}

// 2. Handle Single Add
if (isset($_POST['add_single'])) {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    if ($email) {
        $stmt = $db->prepare("INSERT INTO subscribers (email, is_subscribed) VALUES (?, 1) ON DUPLICATE KEY UPDATE is_subscribed=1");
        $stmt->bind_param("s", $email);
        if ($stmt->execute()) {
            $message = "Subscriber added successfully.";
            $messageType = "success";
        } else {
            $message = "Error adding subscriber.";
            $messageType = "error";
        }
    } else {
        $message = "Invalid email address.";
        $messageType = "error";
    }
}

// 3. Handle CSV Import
if (isset($_POST['import_csv'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        
        if ($handle) {
            $imported = 0;
            $stmt = $db->prepare("INSERT INTO subscribers (email, is_subscribed) VALUES (?, 1) ON DUPLICATE KEY UPDATE is_subscribed=1");
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Assuming email is in the first column
                $email = filter_var(trim($data[0]), FILTER_VALIDATE_EMAIL);
                if ($email) {
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) $imported++;
                }
            }
            fclose($handle);
            $message = "Import process finished. Updated/Added $imported contacts.";
            $messageType = "success";
        }
    } else {
        $message = "Please upload a valid CSV file.";
        $messageType = "error";
    }
}

// 4. Handle Search & Fetch Subscribers
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$subscribers = [];

if ($search) {
    // Search query with prepared statement
    $stmt = $db->prepare("SELECT * FROM subscribers WHERE email LIKE ? ORDER BY id DESC LIMIT 100");
    $likeSearch = "%" . $search . "%";
    $stmt->bind_param("s", $likeSearch);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    // Default query
    $res = $db->query("SELECT * FROM subscribers ORDER BY id DESC LIMIT 100");
}

while ($row = $res->fetch_assoc()) {
    $subscribers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscribers</title>
    <style>
        :root { --primary: #4f46e5; --bg: #f3f4f6; --text: #1f2937; --danger: #ef4444; }
        body { font-family: sans-serif; background: var(--bg); color: var(--text); padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        h1, h2 { margin: 0; }
        .btn { display: inline-block; padding: 10px 15px; background: var(--primary); color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; font-size: 14px; }
        .btn-outline { background: transparent; border: 1px solid #ccc; color: #333; }
        .btn-danger { background: var(--danger); }
        .alert { padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #991b1b; }
        
        /* Grid for forms */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        input[type="text"], input[type="file"] { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; margin-bottom: 10px; }
        
        /* Search Form */
        .search-form { display: flex; gap: 10px; margin-bottom: 0; }
        .search-form input { margin-bottom: 0; }
        
        /* Table */
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
        th { color: #666; font-size: 0.9em; text-transform: uppercase; }
        .actions { text-align: right; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Subscribers</h1>
        <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <!-- Manual Add -->
        <div class="card">
            <h2>Add Single</h2>
            <p style="color:#666; font-size:0.9rem; margin-bottom:10px;">Enter one email address.</p>
            <form method="POST">
                <input type="text" name="email" placeholder="user@example.com" required>
                <button type="submit" name="add_single" class="btn">Add Subscriber</button>
            </form>
        </div>

        <!-- CSV Import -->
        <div class="card">
            <h2>Import CSV</h2>
            <p style="color:#666; font-size:0.9rem; margin-bottom:10px;">Upload a CSV file with emails in the first column.</p>
            <form method="POST" enctype="multipart/form-data">
                <input type="file" name="csv_file" accept=".csv" required>
                <button type="submit" name="import_csv" class="btn">Upload & Import</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
            <h2>Subscriber List</h2>
            
            <!-- Search Form -->
            <form method="GET" class="search-form" style="flex-grow:1; max-width:400px; justify-content: flex-end;">
                <input type="text" name="search" placeholder="Search email..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn">Search</button>
                <?php if ($search): ?>
                    <a href="subscribers.php" class="btn btn-outline" style="padding: 10px; line-height: 1.2;">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($subscribers) > 0): ?>
                    <?php foreach ($subscribers as $s): ?>
                    <tr>
                        <td><?php echo $s['id']; ?></td>
                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                        <td>
                            <?php if($s['is_subscribed']): ?>
                                <span style="color:green">Subscribed</span>
                            <?php else: ?>
                                <span style="color:red">Unsubscribed</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="?delete=<?php echo $s['id']; ?>" class="btn btn-danger" style="padding:4px 8px; font-size:12px;" onclick="return confirm('Are you sure?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:#666; padding: 20px;">
                            <?php echo $search ? "No subscribers found matching '$search'" : "No subscribers yet."; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>