<?php
// reset_password_final.php
session_start();
require_once 'db_connect.php'; 

$password_err = $confirm_password_err = "";

// 1. Check if the user has confirmed the OTP (session flag)
if (!isset($_SESSION['can_reset']) || $_SESSION['can_reset'] !== true || !isset($_SESSION['reset_user_id'])) {
    header("location: forgot_password.php"); // Block direct access
    exit;
}

$user_id = $_SESSION['reset_user_id'];

// 2. Handle new password submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password_raw = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);

    // Password Validation (reusing the complex validation for security)
    if (empty($password_raw)) {
        $password_err = "Please enter a password.";
    } elseif (strlen($password_raw) < 6) {
        $password_err = "Password must have at least 6 characters.";
    } elseif (!preg_match('/[A-Za-z]/', $password_raw) || 
              !preg_match('/[0-9]/', $password_raw) || 
              !preg_match('/[^A-Za-z0-9]/', $password_raw)) {
        $password_err = "Password must include letters, numbers, and symbols.";
    }

    // Confirm Password Validation
    if (empty($confirm_password)) {
        $confirm_password_err = "Please confirm the password.";
    } elseif ($password_raw != $confirm_password) {
        $confirm_password_err = "Passwords did not match.";
    }

    // 3. Update password if no errors
    if (empty($password_err) && empty($confirm_password_err)) {
        
        // Hash the new password
        $new_password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

        // Update password in the database
        $sql_update = "UPDATE users SET password = ? WHERE id = ?";
        
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_password_hash, $user_id);
            
            if ($stmt_update->execute()) {
                // Clear session variables after successful reset
                unset($_SESSION['can_reset']);
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_email']);

                // Redirect to login page with success message
                header("location: index.php?reset=success");
                exit;
            } else {
                $error = "Error resetting password. Please try again.";
            }
            $stmt_update->close();
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set New Password</title>
    <style>
        /* Shared styles */
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e0f2f7 0%, #c2e0f2 100%); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 20px rgba(0, 0, 0, 0.15); width: 350px; }
        h2 { text-align: center; color: #004d99; margin-bottom: 25px; font-size: 1.4em; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="password"] { width: 100%; padding: 12px; border: 1px solid #a8d5ed; border-radius: 4px; box-sizing: border-box; }
        .help-block { color: #cc0000; font-size: 0.9em; margin-top: 5px;}
        small { display: block; margin-top: -10px; margin-bottom: 10px; color: #6c757d; font-size: 0.8em;}
        input[type="submit"] { background-color: #28a745; color: white; padding: 12px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 1.1em;}
        input[type="submit"]:hover { background-color: #1e7e34; }
        .link-back { text-align: center; margin-top: 20px; font-size: 0.95em; }
        .link-back a { color: #004d99; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Set New Password</h2>
        
        <p>Enter and confirm your new password below.</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>New Password</label>
                <input type="password" name="password">
                
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            
            <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password">
                <span class="help-block"><?php echo $confirm_password_err; ?></span>
            </div>
            
            <div class="form-group">
                <input type="submit" value="Reset Password">
            </div>
        </form>
        
        <div class="link-back">
            <a href="index.php">Back to Login</a>
        </div>
    </div>
</body>
</html>