<?php
// confirm_otp.php
session_start();
require_once 'db_connect.php'; 

$email = isset($_GET['email']) ? $_GET['email'] : (isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '');
$otp = "";
$message = "";

// Ensure email is set either from GET (initial redirect) or SESSION (after form submission)
if (empty($email)) {
    header("location: forgot_password.php");
    exit;
}
$_SESSION['reset_email'] = $email; // Store email in session for later use

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = trim($_POST["otp_code"]);

    if (empty($otp) || strlen($otp) != 6 || !ctype_digit($otp)) {
        $message = "Please enter a valid 6-digit OTP code.";
    } else {
        // 1. Fetch user by email and check OTP and expiry
        $sql = "SELECT id FROM users WHERE email = ? AND otp_code = ? AND otp_expires_at > NOW()";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $email, $otp);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows == 1) {
                $stmt->bind_result($user_id);
                $stmt->fetch();
                $stmt->close();
                
                // Success! Set a session flag to allow access to the final reset form
                $_SESSION['can_reset'] = true;
                $_SESSION['reset_user_id'] = $user_id;

                // Clear the OTP fields in the database immediately for security
                $sql_clear = "UPDATE users SET otp_code = NULL, otp_expires_at = NULL WHERE id = ?";
                if ($stmt_clear = $conn->prepare($sql_clear)) {
                    $stmt_clear->bind_param("i", $user_id);
                    $stmt_clear->execute();
                    $stmt_clear->close();
                }

                // Redirect to the final password reset form
                header("location: reset_password_final.php");
                exit;

            } else {
                $message = "Invalid or expired OTP code. Please try again or request a new one.";
            }
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm OTP</title>
    <style>
        /* Shared styles */
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e0f2f7 0%, #c2e0f2 100%); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 20px rgba(0, 0, 0, 0.15); width: 320px; }
        h2 { text-align: center; color: #004d99; margin-bottom: 25px; font-size: 1.4em;}
        label, input[type="text"], input[type="submit"] { display: block; width: 100%; margin-bottom: 15px; }
        input[type="text"] { padding: 12px; border: 1px solid #a8d5ed; border-radius: 4px; box-sizing: border-box; text-align: center; font-size: 1.2em; letter-spacing: 5px;}
        input[type="submit"] { background-color: #28a745; color: white; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 1.1em; }
        input[type="submit"]:hover { background-color: #1e7e34; }
        .message { color: #cc0000; background-color: #fce4e4; padding: 10px; border-radius: 4px; text-align: center; margin-bottom: 15px; font-weight: bold; }
        .link-back { text-align: center; margin-top: 20px; font-size: 0.95em; }
        .link-back a { color: #004d99; text-decoration: none; font-weight: bold; }
        .link-back a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Confirm Code</h2>
        
        <?php if (!empty($message)) { echo '<div class="message">' . $message . '</div>'; } ?>

        <p>A 6-digit code has been sent to **<?php echo htmlspecialchars($email); ?>**.</p>
        <p>Please enter the code below:</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <label for="otp_code">OTP Code</label>
            <input type="text" name="otp_code" id="otp_code" maxlength="6" required>
            <input type="submit" value="Confirm Code">
        </form>

        <div class="link-back">
            <a href="forgot_password.php">Request New Code</a>
        </div>
    </div>
</body>
</html>