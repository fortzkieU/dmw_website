<?php
// 1. DATABASE & SESSION START
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

$username = $_SESSION['username'];
$update_success = false;

// 2. SAVE & UPLOAD LOGIC
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $full_name   = $_POST['full_name'] ?? '';
    $address     = $_POST['address'] ?? '';
    $sex         = $_POST['sex'] ?? '';
    $age         = !empty($_POST['age']) ? (int)$_POST['age'] : 0;
    $zip_code    = $_POST['zip_code'] ?? '';
    $profile_pic = $_POST['current_pic'] ?? ''; 

    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
        $new_filename = $username . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            $profile_pic = $target_file;
        }
    }

    $update_sql = "UPDATE users SET full_name=?, address=?, sex=?, age=?, zip_code=?, profile_pic=? WHERE username=?";
    if ($stmt = $conn->prepare($update_sql)) {
        $types = "sssisss"; 
        $stmt->bind_param($types, $full_name, $address, $sex, $age, $zip_code, $profile_pic, $username);
        if ($stmt->execute()) { $update_success = true; }
        $stmt->close();
    }
}

// 3. FETCH DATA
$sql = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$display_pic = (!empty($user_data['profile_pic']) && file_exists($user_data['profile_pic'])) 
               ? $user_data['profile_pic'] 
               : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

$display_name = !empty($user_data['full_name']) ? $user_data['full_name'] : $username;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DMW Dashboard - Document Management</title>
    <style>
        /* BASE LAYOUT */
        html, body { height: 100%; margin: 0; display: flex; flex-direction: column; font-family: Arial, sans-serif; background-color: #f4f4f4; }
        .main-content { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; }

        /* DMW HEADER */
        .dmw-header {
            background-color: #004d99; color: white; padding: 10px 40px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
        .pill-name { color: white; margin-right: 10px; font-weight: bold; font-size: 0.9em; }
        .pill-img { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 1px solid white; }

        /* DASHBOARD CARD */
        .dashboard-container {
            background: white; padding: 40px; border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); width: 100%; max-width: 450px; text-align: center;
        }
        h1 { color: #cc0000; margin-bottom: 25px; font-size: 1.8em; }
        
        select, .btn-proceed { width: 100%; padding: 14px; margin-bottom: 20px; border-radius: 6px; box-sizing: border-box; font-size: 1em; }
        select { border: 1px solid #ccc; background-color: #fff; }
        .btn-proceed { background-color: #28a745; color: white; border: none; cursor: pointer; font-weight: bold; transition: background 0.2s; }
        .btn-proceed:hover { background-color: #218838; }

        /* MODAL STYLES */
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 25px; border-radius: 12px; width: 340px; text-align: center; position: relative; border-top: 5px solid #004d99; }
        .avatar-preview { width: 90px; height: 90px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid #004d99; }
        #menu-view, #display-view, #edit-view { display: none; }
        
        .menu-btn { display: block; width: 100%; padding: 12px; margin: 10px 0; border-radius: 5px; font-weight: bold; border: none; cursor: pointer; text-decoration: none; font-size: 0.9em; }
        .btn-view-trigger { background: #17a2b8; color: white; }
        .btn-edit-trigger { background: #007bff; color: white; }
        .btn-logout-trigger { background: #dc3545; color: white; }
        
        .form-group { text-align: left; margin-bottom: 12px; }
        .form-group label { font-size: 0.8em; font-weight: bold; color: #555; display: block; margin-bottom: 4px; }
        .form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        
        .btn-save { background: #28a745; color: white; width: 100%; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        .btn-back { background: #eee; color: #333; width: 100%; padding: 10px; border: none; border-radius: 4px; margin-top: 8px; cursor: pointer; }
        .close-btn { position: absolute; top: 10px; right: 15px; font-size: 24px; cursor: pointer; color: #aaa; }

        /* FUNCTIONAL FOOTER */
        .dmw-footer-short { 
            background-color: #1a1a1a; color: #999; padding: 15px 40px; 
            font-size: 12px; display: flex; justify-content: space-between; 
            align-items: center; border-top: 3px solid #004d99; 
        }
        .footer-links-inline { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        .footer-links-inline a { color: #ccc; text-decoration: none; transition: 0.2s; }
        .footer-links-inline a:hover { color: #fff; text-decoration: underline; }
    </style>
</head>
<body>

    <?php if ($update_success): ?>
        <script>alert("Profile updated!"); window.location.href='welcome.php';</script>
    <?php endif; ?>

    <header class="dmw-header">
        <div class="header-logo-group">
            <img src="dmw_logo.png" alt="DMW" class="dmw-logo">
            <h1 class="header-title">DEPARTMENT OF MIGRANT WORKERS</h1>
        </div>
        <div class="profile-pill" onclick="openModal()">
            <span class="pill-name"><?php echo htmlspecialchars($display_name); ?></span>
            <img src="<?php echo $display_pic; ?>" class="pill-img" alt="Profile">
        </div>
    </header>

    <main class="main-content">
        <div class="dashboard-container">
            <h1>DMW Dashboard</h1>
            <form action="handle_selection.php" method="POST">
                <select name="doc_type" required>
                    <option value="" disabled selected>--- Choose a Document Type ---</option>
                    <option value="IncomingInternal">Incoming Internal</option>
                    <option value="IncomingExternal">Incoming External</option>
                    <option value="OutgoingInternal">Outgoing Internal</option>
                    <option value="OutgoingExternal">Outgoing External</option>
                </select>
                <input type="submit" value="Proceed" class="btn-proceed">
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

    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            
            <div id="menu-view">
                <img src="<?php echo $display_pic; ?>" class="avatar-preview">
                <h3 style="margin:10px 0; color:#004d99;"><?php echo htmlspecialchars($display_name); ?></h3>
                <button class="menu-btn btn-view-trigger" onclick="showView('display-view')">👁️ View Profile</button>
                <button class="menu-btn btn-edit-trigger" onclick="showView('edit-view')">✏️ Edit Profile</button>
                <a href="logout.php" class="menu-btn btn-logout-trigger">🚪 Log Out</a>
            </div>

            <div id="display-view">
                <img src="<?php echo $display_pic; ?>" class="avatar-preview">
                <div style="text-align:left; margin:15px 0; font-size: 0.9em; line-height: 1.6;">
                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user_data['full_name'] ?: '---'); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($user_data['address'] ?: '---'); ?></p>
                    <p><strong>Gender:</strong> <?php echo htmlspecialchars($user_data['sex'] ?: '---'); ?></p>
                    <p><strong>Age:</strong> <?php echo htmlspecialchars($user_data['age'] ?: '---'); ?></p>
                </div>
                <button type="button" class="btn-back" onclick="showView('menu-view')">Back</button>
            </div>

            <div id="edit-view">
                <h3 style="color:#004d99; margin-bottom:15px;">Edit Profile</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="current_pic" value="<?php echo htmlspecialchars($user_data['profile_pic'] ?? ''); ?>">
                    <div class="form-group"><label>Upload Photo</label><input type="file" name="profile_image" accept="image/*"></div>
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>" required></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address" value="<?php echo htmlspecialchars($user_data['address'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Gender</label>
                        <select name="sex">
                            <option value="Male" <?php echo (($user_data['sex'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (($user_data['sex'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                    <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
                    <button type="button" class="btn-back" onclick="showView('menu-view')">Back</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openModal() { document.getElementById("profileModal").style.display = "flex"; showView('menu-view'); }
        function closeModal() { document.getElementById("profileModal").style.display = "none"; }
        function showView(v) {
            document.getElementById('menu-view').style.display='none';
            document.getElementById('display-view').style.display='none';
            document.getElementById('edit-view').style.display='none';
            document.getElementById(v).style.display='block';
        }
        window.onclick = function(e) { if(e.target == document.getElementById("profileModal")) closeModal(); }
    </script>
</body>
</html>