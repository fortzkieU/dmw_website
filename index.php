<?php
session_start();
// This file is assumed to contain your $conn = new mysqli(...) setup
require_once 'db_connect.php'; 

// Initialize variables
$username = $password = "";
$error = ''; 

// If the user is already logged in, redirect them to the welcome page
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === TRUE) {
    header("location: welcome.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Check for empty inputs
    if (empty(trim($_POST['username'])) || empty(trim($_POST['password']))) {
        $error = "Please enter both username and password.";
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password']; // Password remains plain text until verification

        // 2. Prepare statement to fetch the user's secure hash
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // 3. SECURE VERIFICATION: Use password_verify to check the plain password against the secure hash
            if (password_verify($password, $user['password'])) {
                
                // Login successful!
                $_SESSION['loggedin'] = TRUE;
                $_SESSION['id'] = $user['id'];
                $_SESSION['username'] = $user['username']; 
                
                header("location: welcome.php");
                exit;
            } else {
                // Password verification failed
                $error = "Invalid username or password.";
            }
        } else {
            // Username not found
            $error = "Invalid username or password.";
        }

        $stmt->close();
    }
}
// 4. Close connection (essential for good practice)
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DMW User Login</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            /* Soft blue gradient background */
            background: linear-gradient(135deg, #e0f2f7 0%, #c2e0f2 100%); 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .login-container { 
            background-color: white; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.15); 
            width: 320px; 
        }
        h2 { 
            text-align: center; 
            color: #eb130cff; /* DMW blue */
            margin-bottom: 25px; 
            font-size: 1.4em;
        }
        .logo-container { 
            text-align: center; 
            margin-bottom: 25px; 
        }
        .logo-container img { 
            max-width: 120px; 
            height: auto; 
            border-radius: 50%; 
            border: 2px solid #004d99; 
        }
        label, input { 
            display: block; 
            width: 100%; 
            margin-bottom: 15px; 
        }
        input[type="text"], input[type="password"] { 
            padding: 12px; 
            border: 1px solid #a8d5ed; 
            border-radius: 4px; 
            box-sizing: border-box; 
        }
        input[type="submit"] { 
            background-color: #004d99; /* DMW Blue */
            color: white; 
            padding: 12px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 1.1em; 
        }
        input[type="submit"]:hover { 
            background-color: #003a7a; 
        }
        .error { 
            color: #cc0000; 
            background-color: #fce4e4;
            padding: 10px;
            border-radius: 4px;
            text-align: center; 
            margin-bottom: 15px; 
            font-weight: bold; 
        }
        .link-back {
            text-align: center; 
            margin-top: 20px; 
            font-size: 0.95em;
        }
        .link-back a {
            color: #004d99; 
            text-decoration: none;
            font-weight: bold;
        }
        .link-back a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-container">
            <img src="dmw_logo.png" alt="Department of Migrant Workers Logo">
        </div>
        <h2>Department of Migrant Workers</h2>
        
        <?php if (!empty($error)) { echo '<div class="error">' . $error . '</div>'; } ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <label for="username">Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="e.g. dmw143" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" required placeholder="dmw143!@#">

            <input type="submit" value="Log In">
        </form>

        <div class="link-back">
            Don't have an account? <a href="register.php">Sign up</a>.
            <br>
            <a href="forgot_password.php">Forgot Password?</a>
        </div>
    </div>
</body>
</html>