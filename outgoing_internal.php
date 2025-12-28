<?php
// 1. Include the database connection file
require_once 'db_connect.php'; 
session_start();

// Redirect user to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// --- FETCH USER DATA FOR PROFILE PILL ---
$username = $_SESSION['username'];
$user_sql = "SELECT full_name, profile_pic FROM users WHERE username = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("s", $username);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$display_pic = (!empty($user_data['profile_pic']) && file_exists($user_data['profile_pic'])) 
                ? $user_data['profile_pic'] 
                : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
$display_name = !empty($user_data['full_name']) ? $user_data['full_name'] : $username;

// Variables to hold submitted data 
$tracking_number = $particulars = $office_type = $received_by = $document_date = $document_time = $remarks = "";
$message = "";

$default_date = date('Y-m-d');
$default_time = date('H:i');

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tracking_number = trim($_POST['tracking_number'] ?? '');
    $particulars = trim($_POST['particulars'] ?? '');
    $office_type = trim($_POST['office_type'] ?? '');
    $received_by = trim($_POST['received_by'] ?? '');
    $document_date = trim($_POST['document_date'] ?? '');
    $document_time = trim($_POST['document_time'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $logged_by = $_SESSION['username']; 
    
    if (empty($tracking_number) || empty($particulars) || empty($office_type) || empty($received_by)) {
        $message = '<div class="error">Please fill in all required fields.</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO outgoing_internal (tracking_number, particulars, office_type, received_by, document_date, document_time, remarks, logged_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $tracking_number, $particulars, $office_type, $received_by, $document_date, $document_time, $remarks, $logged_by);

        if ($stmt->execute()) {
            $message = '<div class="success">✅ Document successfully logged!</div>';
            // Clear fields after success
            $tracking_number = $particulars = $office_type = $received_by = $remarks = "";
        } else {
            $message = '<div class="error">Database error occurred: ' . $conn->error . '</div>';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outgoing Internal - DMW</title>
    <style>
        /* BASE LAYOUT */
        html, body { height: 100%; margin: 0; display: flex; flex-direction: column; font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f4f4; }
        .main-content { flex: 1; display: flex; flex-direction: column; align-items: center; padding: 20px; }

        /* HEADER */
        .dmw-header {
            background-color: #004d99; color: white; padding: 10px 40px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); width: 100%; box-sizing: border-box;
        }
        .header-logo-group { display: flex; align-items: center; gap: 15px; }
        .dmw-logo { height: 45px; }
        .header-title { margin: 0; font-size: 1.2em; font-weight: bold; text-transform: uppercase; }

        /* PROFILE PILL */
        .profile-pill {
            cursor: pointer; display: flex; align-items: center; 
            background: rgba(255, 255, 255, 0.1); padding: 5px 15px;
            border-radius: 30px; border: 1px solid rgba(255,255,255,0.3);
            transition: 0.3s;
        }
        .pill-name { color: white; margin-right: 10px; font-weight: bold; font-size: 0.9em; }
        .pill-img { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 1px solid white; }

        /* TOP NAVIGATION (Styled like your image) */
        .top-nav {
            width: 100%; max-width: 550px; display: flex; justify-content: flex-start; gap: 10px;
            margin-bottom: 20px; box-sizing: border-box;
        }
        .nav-btn {
            text-decoration: none; font-weight: bold; font-size: 0.85em; 
            padding: 10px 20px; border-radius: 6px; color: white;
            transition: 0.2s; box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-back { background-color: #0056b3; } /* Matching 'Back' blue */
        .btn-back:hover { background-color: #004494; }
        
        .btn-view { background-color: #555; } /* Matching 'Print Report' grey */
        .btn-view:hover { background-color: #444; }

        /* FORM CONTAINER */
        .form-container { 
            background-color: white; padding: 30px; border-radius: 8px; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); width: 100%; max-width: 550px; 
            border-top: 5px solid #004d99; /* Blue border instead of red */
        }
        h2 { color: #cc0000; text-align: center; margin-bottom: 25px; margin-top: 0; }
        
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; font-size: 0.85em; }
        input[type="text"], input[type="date"], input[type="time"], textarea, select { 
            width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; 
            border-radius: 4px; box-sizing: border-box; font-size: 1em;
        }
        
        /* Layout */
        .date-time-group { display: flex; gap: 10px; }
        .date-time-group > div { flex: 1; }

        input[type="submit"] { 
            width: 100%; background-color: #004d99; color: white; 
            padding: 14px; border: none; border-radius: 4px; 
            cursor: pointer; font-size: 1.1em; font-weight: bold;
        }
        input[type="submit"]:hover { background-color: #003366; }

        /* Messages */
        .error { color: #721c24; background-color: #f8d7da; padding: 12px; margin-bottom: 15px; border-radius: 4px; text-align: center; }
        .success { color: #155724; background-color: #d4edda; padding: 15px; margin-bottom: 15px; border-radius: 4px; text-align: center; font-weight: bold; }

        /* FOOTER */
        .dmw-footer-short { 
            background-color: #1a1a1a; color: #999; padding: 20px 40px; 
            font-size: 12px; display: flex; justify-content: space-between; 
            align-items: center; border-top: 3px solid #004d99; width: 100%; box-sizing: border-box;
        }
        .footer-links-inline { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        .footer-links-inline a { color: #ccc; text-decoration: none; }
        .footer-links-inline a:hover { color: #fff; text-decoration: underline; }

        /* MODAL */
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 25px; border-radius: 12px; width: 280px; text-align: center; border-top: 5px solid #004d99; }
        .modal-avatar { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid #004d99; }
    </style>
</head>
<body>

    <header class="dmw-header">
        <div class="header-logo-group">
            <img src="dmw_logo.png" alt="DMW" class="dmw-logo">
            <h1 class="header-title">Department of Migrant Workers</h1>
        </div>
        <div class="profile-pill" onclick="toggleModal()">
            <span class="pill-name"><?php echo htmlspecialchars($display_name); ?></span>
            <img src="<?php echo $display_pic; ?>" class="pill-img">
        </div>
    </header>

    <main class="main-content">
        <nav class="top-nav">
            <a href="welcome.php" class="nav-btn btn-back">← Back</a>
            <a href="view_outgoing_internal.php" class="nav-btn btn-view">View Records</a>
        </nav>

        <div class="form-container">
            <h2>Outgoing Internal Entry</h2>
            <?php echo $message; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                
                <label for="tracking_number">Tracking Number:</label>
                <input type="text" name="tracking_number" id="tracking_number" 
                       value="<?php echo htmlspecialchars($tracking_number); ?>" 
                       placeholder="e.g. DMW-2024-XXXX" required>

                <label for="particulars">Particulars (Brief Description):</label>
                <textarea name="particulars" id="particulars" placeholder="Enter document description..." required><?php echo htmlspecialchars($particulars); ?></textarea>

                <label for="office_type">Office Type (Recipient):</label>
                <select name="office_type" id="office_type" required>
                    <option value="" disabled <?php echo empty($office_type) ? 'selected' : ''; ?>>--- Select DMW Office ---</option>
                    <option value="FAD" <?php echo ($office_type == 'FAD') ? 'selected' : ''; ?>>FAD</option>
                    <option value="ORD" <?php echo ($office_type == 'ORD') ? 'selected' : ''; ?>>ORD</option>
                    <option value="MWPSD" <?php echo ($office_type == 'MWPSD') ? 'selected' : ''; ?>>MWPSD</option>
                    <option value="PROTECTION" <?php echo ($office_type == 'PROTECTION') ? 'selected' : ''; ?>>PROTECTION</option>
                    <option value="WELFARE" <?php echo ($office_type == 'WELFARE') ? 'selected' : ''; ?>>WELFARE</option>
                </select>
                
                <hr style="border:0; border-top:1px solid #eee; margin-bottom:15px;">
                
                <label for="received_by">NAME (Received by):</label>
                <input type="text" name="received_by" id="received_by" 
                       value="<?php echo htmlspecialchars($received_by); ?>" 
                       placeholder="Full name of receiver" required>
                
                <div class="date-time-group">
                    <div>
                        <label for="document_date">Date:</label>
                        <input type="date" name="document_date" id="document_date" value="<?php echo htmlspecialchars($document_date ?: $default_date); ?>" required>
                    </div>
                    <div>
                        <label for="document_time">Time:</label>
                        <input type="time" name="document_time" id="document_time" value="<?php echo htmlspecialchars($document_time ?: $default_time); ?>" required>
                    </div>
                </div>

                <label for="remarks">Remarks (Optional):</label>
                <textarea name="remarks" id="remarks" placeholder="Any additional notes..."><?php echo htmlspecialchars($remarks); ?></textarea>

                <input type="submit" value="Submit Document Entry">
            </form>
        </div>
    </main>

    <footer class="dmw-footer-short">
        <div>&copy; <?php echo date("Y"); ?> DMW.gov.ph</div>
        <ul class="footer-links-inline">
            <li><a href="https://www.dmw.gov.ph/job-opportunities" target="_blank">Jobs</a></li>
            <li><a href="https://www.dmw.gov.ph/licensed-recruitment-agencies" target="_blank">Agencies</a></li>
            <li>|</li>
            <li><a href="https://peos.dmw.gov.ph" target="_blank">PEOS</a></li>
            <li><a href="https://onlineservices.dmw.gov.ph" target="_blank">Online Services</a></li>
        </ul>
        <div>Hotline: 8722-1144</div>
    </footer>

    <div id="userModal" class="modal" onclick="toggleModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <img src="<?php echo $display_pic; ?>" class="modal-avatar">
            <h3 style="margin:0; font-size:1.1em;"><?php echo htmlspecialchars($display_name); ?></h3>
            <p style="color:#666; font-size:0.8em; margin-bottom:15px;"><?php echo htmlspecialchars($username); ?></p>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <a href="profile.php" style="text-decoration:none; color:#333; font-weight:bold; padding:10px; border:1px solid #eee; border-radius:5px;">Profile</a>
                <a href="logout.php" style="text-decoration:none; color:white; background:#dc3545; padding:10px; border-radius:5px; font-weight:bold;">Log Out</a>
            </div>
        </div>
    </div>

    <script>
        function toggleModal() {
            var modal = document.getElementById("userModal");
            modal.style.display = (modal.style.display === "flex") ? "none" : "flex";
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>