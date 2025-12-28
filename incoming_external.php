<?php
// 1. DATABASE & SESSION START
require_once 'db_connect.php'; 
session_start();

// Protection: Redirect user to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// 2. FETCH USER DATA FOR PROFILE PILL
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

// 3. FORM PROCESSING LOGIC
$doc_type = $agency = $signatories = $particulars = $received_by = $date_received = $time_received = $action_taken = $remarks = "";
$message = "";
$default_date = date('Y-m-d');
$default_time = date('H:i');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $doc_type       = trim($_POST['doc_type'] ?? '');
    $agency         = trim($_POST['agency'] ?? '');
    $signatories    = trim($_POST['signatories'] ?? '');
    $particulars    = trim($_POST['particulars'] ?? '');
    $received_by    = trim($_POST['received_by'] ?? '');
    $date_received  = trim($_POST['date_received'] ?? '');
    $time_received  = trim($_POST['time_received'] ?? '');
    $action_taken   = trim($_POST['action_taken'] ?? '');
    $remarks        = trim($_POST['remarks'] ?? '');
    $logged_by      = $_SESSION['username']; 

    if (empty($doc_type) || empty($agency) || empty($particulars) || empty($received_by) || empty($date_received) || empty($time_received)) {
        $message = '<div class="error">Please fill in all required fields.</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO incoming_external (doc_type, agency, signatories, particulars, received_by, date_received, time_received, action_taken, remarks, logged_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", $doc_type, $agency, $signatories, $particulars, $received_by, $date_received, $time_received, $action_taken, $remarks, $logged_by);

        if ($stmt->execute()) {
            $message = '<div class="success">✅ Incoming External document logged successfully!</div>';
            // Clear fields after success
            $doc_type = $agency = $signatories = $particulars = $received_by = $date_received = $time_received = $action_taken = $remarks = "";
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
    <title>Incoming External Entry - DMW</title>
    <style>
        /* BASE LAYOUT & STICKY FOOTER */
        html, body { height: 100%; margin: 0; display: flex; flex-direction: column; font-family: Arial, sans-serif; background-color: #f4f4f4; }
        .main-content { flex: 1; display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }

        /* DMW HEADER */
        .dmw-header {
            background-color: #004d99; color: white; padding: 10px 40px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); width: 100%; box-sizing: border-box;
        }
        .header-logo-group { display: flex; align-items: center; gap: 15px; }
        .dmw-logo { height: 45px; }
        .header-title { margin: 0; font-size: 1.2em; font-weight: bold; }

        /* PROFILE PILL */
        .profile-pill {
            cursor: pointer; display: flex; align-items: center; 
            background: rgba(255, 255, 255, 0.1); padding: 5px 15px;
            border-radius: 30px; border: 1px solid rgba(255,255,255,0.3);
            transition: background 0.3s;
        }
        .profile-pill:hover { background: rgba(255, 255, 255, 0.2); }
        .pill-name { color: white; margin-right: 10px; font-weight: bold; font-size: 0.95em; }
        .pill-img { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 1px solid white; }

        /* FORM CONTAINER */
        .form-container { 
            background-color: white; padding: 35px; border-radius: 8px; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); width: 100%; max-width: 600px; 
        }
        h2 { color: #cc0000; text-align: center; margin-bottom: 25px; margin-top: 0; font-size: 1.5em; }
        
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; font-size: 0.9em; }
        input[type="text"], input[type="date"], input[type="time"], textarea, select { 
            width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; 
            border-radius: 4px; box-sizing: border-box; font-size: 0.95em;
        }
        textarea { resize: vertical; height: 80px; }
        
        /* STATUS MESSAGES */
        .error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 12px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
        .success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin-bottom: 20px; border-radius: 4px; text-align: center; font-weight: bold;}
        
        .date-time-group { display: flex; gap: 15px; }
        .date-time-group > div { flex: 1; }

        /* BUTTONS */
        .btn-submit { 
            width: 100%; background-color: #0056b3; color: white; border: none; 
            padding: 15px; border-radius: 4px; cursor: pointer; font-weight: bold; 
            font-size: 1em; transition: 0.2s;
        }
        .btn-submit:hover { background-color: #004494; }

        .top-nav { margin-bottom: 20px; display: flex; gap: 10px; width: 100%; max-width: 600px; }
        .btn-back { text-decoration: none; background: #6c757d; color: white; padding: 8px 15px; border-radius: 4px; font-size: 0.85em; font-weight: bold; }

        /* DMW FOOTER */
        .dmw-footer-short { 
            background-color: #1a1a1a; color: #999; padding: 15px 40px; 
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
        .modal-menu { display: flex; flex-direction: column; gap: 10px; margin-top: 15px; }
        .modal-menu a { text-decoration: none; color: #333; padding: 10px; border: 1px solid #eee; border-radius: 6px; font-weight: bold; }
        .modal-menu a.logout-link { background: #dc3545; color: white; border: none; }
    </style>
</head>
<body>

    <header class="dmw-header">
        <div class="header-logo-group">
            <img src="dmw_logo.png" alt="DMW Logo" class="dmw-logo">
            <h1 class="header-title">DEPARTMENT OF MIGRANT WORKERS</h1>
        </div>
        <div class="profile-pill" onclick="toggleModal()">
            <span class="pill-name"><?php echo htmlspecialchars($display_name); ?></span>
            <img src="<?php echo $display_pic; ?>" class="pill-img" alt="User">
        </div>
    </header>

    <main class="main-content">
        <div class="top-nav">
            <a href="welcome.php" class="btn-back">← Back to Dashboard</a>
            <a href="view_incoming_external.php" class="btn-back" style="background: #004d99;">View Records</a>
        </div>

        <div class="form-container">
            <h2>Incoming External Document Entry</h2>

            <?php echo $message; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <label for="doc_type">Type of Document:</label>
                <input type="text" name="doc_type" id="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>" required placeholder="e.g. Memo, Letter, Special Order">

                <label for="agency">Agency/Institution (Sender):</label>
                <input type="text" name="agency" id="agency" value="<?php echo htmlspecialchars($agency); ?>" required placeholder="e.g. DFA, POEA, OWWA">

                <label for="signatories">Signatories (Name/Title):</label>
                <input type="text" name="signatories" id="signatories" value="<?php echo htmlspecialchars($signatories); ?>" placeholder="Who signed the document?">

                <label for="particulars">Particulars (Brief Description):</label>
                <textarea name="particulars" id="particulars" required placeholder="Subject or summary of the document..."><?php echo htmlspecialchars($particulars); ?></textarea>
                
                <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 20px;">
                
                <label for="received_by">Received By (DMW Staff):</label>
                <input type="text" name="received_by" id="received_by" value="<?php echo htmlspecialchars($received_by); ?>" required>
                
                <div class="date-time-group">
                    <div>
                        <label for="date_received">Date Received:</label>
                        <input type="date" name="date_received" id="date_received" value="<?php echo htmlspecialchars($date_received ?: $default_date); ?>" required>
                    </div>
                    <div>
                        <label for="time_received">Time Received:</label>
                        <input type="time" name="time_received" id="time_received" value="<?php echo htmlspecialchars($time_received ?: $default_time); ?>" required>
                    </div>
                </div>

                <label for="action_taken">Action Taken / Endorsed To:</label>
                <textarea name="action_taken" id="action_taken"><?php echo htmlspecialchars($action_taken); ?></textarea>

                <label for="remarks">Remarks (Internal Notes):</label>
                <textarea name="remarks" id="remarks"><?php echo htmlspecialchars($remarks); ?></textarea>

                <input type="submit" value="Submit Document Entry" class="btn-submit">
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
            <h3 style="margin:0;"><?php echo htmlspecialchars($display_name); ?></h3>
            <p style="color: #666; font-size: 0.85em; margin-bottom: 15px;"><?php echo htmlspecialchars($username); ?></p>
            <div class="modal-menu">
                <a href="profile.php">My Profile</a>
                <a href="edit_profile.php">Account Settings</a>
                <a href="logout.php" class="logout-link">Sign Out</a>
            </div>
            <button onclick="toggleModal()" style="margin-top:15px; border:none; background:none; cursor:pointer; color:#aaa; font-size: 0.8em;">Close</button>
        </div>
    </div>

    <script>
        function toggleModal() {
            var modal = document.getElementById("userModal");
            modal.style.display = (modal.style.display === "flex") ? "none" : "flex";
        }
        // Close modal if clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById("userModal");
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>