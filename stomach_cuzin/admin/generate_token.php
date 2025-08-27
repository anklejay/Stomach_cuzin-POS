<?php
// Start session and include DB config
session_start();
include('config/config.php');

// Set timezone
date_default_timezone_set('UTC');

// Replace with real admin email or ID
$admin_email = 'felicia@gmail.com';

// Step 1: Check if admin exists
$stmt = $mysqli->prepare("SELECT admin_id FROM rpos_admin WHERE admin_email = ?");
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $admin = $result->fetch_assoc();
    $admin_id = $admin['admin_id'];

    // Step 2: Generate token and expiry
    $token = bin2hex(random_bytes(32)); // 64-char secure token
    $expiry = date("Y-m-d H:i:s", strtotime("+1 hour")); // Expires in 1 hour

    // Step 3: Store in database
    $update = $mysqli->prepare("UPDATE rpos_admin SET reset_token = ?, token_expiry = ? WHERE admin_id = ?");
    $update->bind_param("ssi", $token, $expiry, $admin_id);
    $update->execute();

    if ($update->affected_rows > 0) {
        echo "✅ Reset token generated successfully.<br>";
        echo "🔗 Reset link: <a href='reset_password.php?token=$token'>Click to reset password</a><br>";
        echo "🕒 Token expires at: $expiry";
    } else {
        echo "❌ Failed to update token in database.";
    }
} else {
    echo "❌ Admin not found with that email.";
}
?>
