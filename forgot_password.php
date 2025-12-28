<?php
// forgot_password.php

require_once 'db_connect.php'; 

// Set the default timezone to Asia/Manila (Philippine Standard Time)
date_default_timezone_set('Asia/Manila');

$email = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);

    if (empty($email)) {
        $message = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } else {
        
        // 1. Check if email exists
        $sql = "SELECT id FROM users WHERE email = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows == 0) {
                // Security: Give a generic message even if email doesn't exist
                $message = "If an account with that email exists, a confirmation code has been sent.";
            } else {
                $stmt->bind_result($user_id);
                $stmt->fetch();
                $stmt->close();

                // 2. Generate a 6-digit OTP code
                $otp_code = rand(100000, 999999); 
                
                // 3. Set OTP expiry to 3 minutes from now, using PST time.
                // 60 seconds * 3 minutes = 180 seconds
                $expiry = date("Y-m-d H:i:s", time() + 60 * 3);

                // 4. Update the user's record with the OTP and expiry
                $sql_update = "UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?";
                if ($stmt_update = $conn->prepare($sql_update)) {
                    $otp_code_str = (string)$otp_code; // Ensure it's a string for binding
                    $stmt_update->bind_param("ssi", $otp_code_str, $expiry, $user_id);
                    $stmt_update->execute();
                    $stmt_update->close();

                    // 5. *** EMAIL/OTP SENDING SIMULATION ***
                    // In a real application, you would send the OTP code here.
                    
                    // Redirect to the OTP confirmation page after successful database update
                    header("location: confirm_otp.php?email=" . urlencode($email));
                    exit;

                } else {
                    $message = "Database error during OTP generation. Please try again.";
                }
            }
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <style>
        /* Shared styles from index.php/register.php for visual consistency */
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e0f2f7 0%, #c2e0f2 100%); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 20px rgba(0, 0, 0, 0.15); width: 320px; }
        h2 { text-align: center; color: #004d99; margin-bottom: 25px; font-size: 1.4em;}
        label, input[type="email"], input[type="submit"] { display: block; width: 100%; margin-bottom: 15px; }
        input[type="email"] { padding: 12px; border: 1px solid #a8d5ed; border-radius: 4px; box-sizing: border-box; }
        input[type="submit"] { background-color: #004d99; color: white; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 1.1em; }
        input[type="submit"]:hover { background-color: #003a7a; }
        .message { color: #cc0000; background-color: #fce4e4; padding: 10px; border-radius: 4px; text-align: center; margin-bottom: 15px; font-weight: bold; }
        .link-back { text-align: center; margin-top: 20px; font-size: 0.95em; }
        .link-back a { color: #004d99; text-decoration: none; font-weight: bold; }
        .link-back a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Forgot Password</h2>
        
        <?php if (!empty($message)) { echo '<div class="message">' . $message . '</div>'; } ?>

        <p>Enter your email address to begin the password reset process.</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($email); ?>">
            <input type="submit" value="Send OTP Code">
        </form>

        <div class="link-back">
            <a href="index.php">Back to Login</a>
        </div>
    </div>
</body>
</html>