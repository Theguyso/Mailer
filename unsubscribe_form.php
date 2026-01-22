<?php
// Handles the unsubscribe request from the form
if (isset($_GET['email'])) {
    header("Location: unsubscribe.php?email=" . urlencode($_GET['email']));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe</title>
    <style>
        body { font-family: sans-serif; background: #f3f4f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        input { width: 100%; padding: 10px; margin: 15px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #ef4444; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; width: 100%; }
        button:hover { background: #dc2626; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Unsubscribe</h2>
        <p style="color: #666; font-size: 0.9rem;">We're sorry to see you go. Enter your email address below to be removed from our mailing list.</p>
        
        <form action="" method="GET">
            <input type="email" name="email" placeholder="Enter your email address" required>
            <button type="submit">Unsubscribe</button>
        </form>
    </div>
</body>
</html>