<?php
include('config/config.php');

// Step 1: Check if token exists in URL
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Step 2: Validate the token from DB
    $stmt = $mysqli->prepare("SELECT * FROM rpos_admin WHERE reset_token = ? AND token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();

        // Step 3: Handle form submission
        if (isset($_POST['resetPassword'])) {
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if ($new_password === $confirm_password) {
                $hashed_password = sha1(md5($new_password)); // Use your existing hash method

                // Step 4: Update password and clear token
                $update = $mysqli->prepare("UPDATE rpos_admin SET admin_password = ?, reset_token = NULL, token_expiry = NULL WHERE reset_token = ?");
                $update->bind_param("ss", $hashed_password, $token);
                $update->execute();

                echo "<p style='color: green;'>✅ Password has been reset successfully.</p>";
                echo "<a href='index.php'>Go to Login</a>";
                exit;
            } else {
                echo "<p style='color: red;'>❌ Passwords do not match.</p>";
            }
        }

        // Step 5: Show password reset form
        ?>
        <h2>Reset Your Password</h2>
        <form method="post">
            <input type="password" name="new_password" placeholder="New Password" required><br><br>
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required><br><br>
            <input type="submit" name="resetPassword" value="Reset Password">
        </form>
        <?php
    } else {
        echo "<p style='color: red;'>❌ Invalid or expired token.</p>";
    }
} else {
    echo "<p style='color: red;'>❌ No token provided.</p>";
}
?>
