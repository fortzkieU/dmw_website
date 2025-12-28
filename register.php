<?php
// 1. Start session and include database connection
require_once 'db_connect.php'; 
session_start();

// Prevent already logged-in users from accessing the register page
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === TRUE) {
    header("location: welcome.php");
    exit;
}

// Initialize variables for form data and errors
// Restored default values based on previous request
$username = "dmw143"; 
$email = "dmw143@gmail.com";
$password = $confirm_password = "";
$username_err = $email_err = $password_err = $confirm_password_err = "";

// 2. Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // A. Validate Username (5-20 characters, alphanumeric only)
    $username_input = trim($_POST["username"]);
    
    if (empty($username_input)) {
        $username_err = "Please enter a username.";
    } elseif (strlen($username_input) < 5) {
        $username_err = "Username must be at least 5 characters long.";
    } elseif (strlen($username_input) > 20) {
        $username_err = "Username cannot be more than 20 characters long.";
    } elseif (!ctype_alnum($username_input)) {
        $username_err = "Username can only contain letters and numbers.";
    } else {
        // Check if the submitted username already exists
        $sql = "SELECT id FROM users WHERE username = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = $username_input;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $username_err = "This username is already taken.";
                } else {
                    $username = $username_input; // Set for re-display
                }
            } else {
                $error = "Oops! Something went wrong. Please try again later.";
            }
            $stmt->close();
        }
    }

    // B. Validate Email
    $email_input = trim($_POST["email"]);

    if (empty($email_input)) {
        $email_err = "Please enter an email address.";
    } elseif (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $email_err = "Invalid email format.";
    } else {
        // Check if email already exists
        $sql = "SELECT id FROM users WHERE email = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_email);
            $param_email = $email_input;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = $email_input; // Set for re-display
                }
            } else {
                $error = "Oops! Something went wrong. Please try again later.";
            }
            $stmt->close();
        }
    }


    // C. Validate Password (Minimum 6 characters, must include letters, numbers, and symbols)
    $password_raw = trim($_POST["password"]);
    
    if (empty($password_raw)) {
        $password_err = "Please enter a password.";
    } elseif (strlen($password_raw) < 6) {
        $password_err = "Password must have at least 6 characters.";
    } elseif (!preg_match('/[A-Za-z]/', $password_raw) || 
              !preg_match('/[0-9]/', $password_raw) || 
              !preg_match('/[^A-Za-z0-9]/', $password_raw)) {
        $password_err = "Password must include letters, numbers, and symbols.";
    } else {
        $password = $password_raw;
    }


    // D. Validate Confirm Password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm the password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Passwords did not match.";
        }
    }
    
    // 3. Check for errors before inserting into database
    if (empty($username_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)) {
        
        // Prepare an insert statement
        $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
         
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sss", $param_username, $param_email, $param_password);
            
            // Set final parameters for insertion
            $param_username = $username;
            $param_email = $email;
            
            // CRITICAL STEP: Hash the password
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            
            if ($stmt->execute()) {
                // Registration successful, redirect to login page
                header("location: index.php?registration=success");
                exit; 
            } else {
                $error = "Something went wrong during registration. Please try again later.";
            }

            $stmt->close();
        }        
    }
    
    // 4. Close database connection
    if (isset($conn) && $conn) {
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DMW Create Account</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #e0f2f7 0%, #c2e0f2 100%); 
            /* Changed centering to column to align H1 and container */
            display: flex; 
            flex-direction: column;
            justify-content: center; 
            align-items: center; /* Centers both H1 and container horizontally */
            height: 100vh; 
            margin: 0; 
        }
        .register-container { 
            background-color: white; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.15); 
            width: 350px; 
        }
        /* Style for H1 (now outside the container) */
        h2 {
            color: #eb130cff; /* DMW blue */
            
            margin: 0 0 10px 0; /* Add margin below H1, but none above */
            text-align: center; /* Ensure text is centered if it wraps */
            width: 429.97px; /* Match container width for perfect alignment */
        }
        h4 { 
            text-align: center; 
            color: #004d99; /* DMW blue */
            margin-bottom: 25px; 
            font-size: 1.4em;
            margin-top: 0; /* Ensures no extra space at the top of the container */
        }
        /* REMOVED: .logo-container and its styling */
        
        .form-group { 
            margin-bottom: 15px; 
        }
        label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold; 
        }
        input[type="text"], input[type="password"], input[type="email"] { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #a8d5ed; 
            border-radius: 4px; 
            box-sizing: border-box; 
        }
        .help-block { 
            color: #cc0000; 
            font-size: 0.9em; 
            margin-top: 5px;
        }
        /* Style for the new password requirement hint */
        small {
            display: block;
            margin-top: -10px;
            margin-bottom: 10px;
            color: #6c757d;
            font-size: 0.8em;
        }
        input[type="submit"] { 
            background-color: #28a745; /* Success Green */
            color: white; 
            padding: 12px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            width: 100%; 
            font-size: 1.1em;
        }
        input[type="submit"]:hover { 
            background-color: #1e7e34; 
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
    
    <h2>Department of Migrant Workers</h2>
    
    <div class="register-container">
        
        <h4>Create a new account</h4>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="e.g. dmw143">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>    
            
            <div class="form-group <?php echo (!empty($email_err)) ? 'has-error' : ''; ?>">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="e.g. dmw143@gmail.com">
                <span class="help-block"><?php echo $email_err; ?></span>
            </div>
            
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Password</label>
                <input type="password" name="password" placeholder="dmw143!@#">
                
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            
            <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="dmw143!@#">
                <span class="help-block"><?php echo $confirm_password_err; ?></span>
            </div>
            
            <div class="form-group">
                <input type="submit" value="Register">
            </div>
            
            <div class="link-back">
                Already have an account? <a href="index.php">Login</a>.
            </div>
        </form>
    </div>    
</body>
</html>