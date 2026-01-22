<?php
require 'config.php';

$email = $_GET['email'] ?? '';
mysqli_query($db,
    "UPDATE subscribers SET is_subscribed=0 WHERE email='$email'"
);

echo "You have been unsubscribed.";
