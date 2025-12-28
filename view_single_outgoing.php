<?php
require_once 'db_connect.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// --- FETCH USER DATA ---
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

// --- FETCH RECORD DATA ---
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: view_outgoing_internal.php");
    exit;
}

$id = $_GET['id'];
$sql = "SELECT * FROM outgoing_internal WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Record not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DMW - View Document</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: white; color: #333; display: flex; flex-direction: column; min-height: 100vh; }
        .main-wrapper { flex: 1; }
        
        /* Blue Header matching image_f032fd.png */
        .dmw-header { 
            background-color: #004d99; color: white; padding: 10px 25px; 
            display: flex; justify-content: space-between; align-items: center; 
        }
        .header-left { display: flex; align-items: center; gap: 10px; }
        .dmw-logo { height: 45px; }
        .header-title { font-weight: bold; font-size: 1.2em; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Profile Pill matching image_f032fd.png */
        .profile-pill { 
            display: flex; align-items: center; background: rgba(255, 255, 255, 0.1); 
            padding: 5px 15px; border-radius: 25px; border: 1px solid rgba(255,255,255,0.4);
            color: white; font-size: 0.9em;
        }
        .pill-img { width: 32px; height: 32px; border-radius: 50%; margin-left: 10px; border: 1px solid white; object-fit: cover; }

        .container { padding: 20px 30px; }

        /* Action Buttons Row */
        .action-bar { display: flex; gap: 12px; margin-bottom: 25px; }
        .btn { 
            text-decoration: none; color: white; padding: 9px 22px; border-radius: 6px; 
            font-size: 0.9em; font-weight: bold; border: none; cursor: pointer; display: flex; align-items: center; gap: 6px;
        }
        .btn-blue { background-color: #0056b3; }
        .btn-grey { background-color: #5a5a5a; }
        .btn-pdf { background-color: #d32f2f; }

        /* Table Design matching image_fc70e3.png */
        .table-wrapper { border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; background: white; font-size: 0.9em; }
        th { background-color: #f1f3f5; color: #333; padding: 12px 10px; border: 1px solid #ddd; text-align: left; font-weight: bold; }
        td { padding: 15px 10px; border: 1px solid #ddd; vertical-align: top; line-height: 1.4; }

        .tracking-bold { font-weight: bold; font-size: 1.1em; }
        .sys-user { font-weight: bold; display: block; }
        .sys-time { color: #555; font-size: 0.85em; display: block; margin-top: 2px; }

        /* Footer matching image_f032fd.png */
        .dmw-footer { 
            background-color: #1a1a1a; color: #999; padding: 18px 40px; 
            font-size: 0.82em; display: flex; justify-content: space-between; border-top: 3px solid #004d99;
        }
        .footer-links { display: flex; align-items: center; gap: 15px; }
        .footer-links a { color: #ccc; text-decoration: none; }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <header class="dmw-header">
            <div class="header-left">
                <img src="dmw_logo.png" alt="Logo" class="dmw-logo">
                <span class="header-title">Department of Migrant Workers</span>
            </div>
            <div class="profile-pill">
                <span><?php echo htmlspecialchars($display_name); ?></span>
                <img src="<?php echo $display_pic; ?>" class="pill-img">
            </div>
        </header>

        <div class="container">
            <div class="action-bar">
                <a href="view_outgoing_internal.php" class="btn btn-blue">← Back</a>
                <a href="edit_outgoing_internal.php?id=<?php echo $id; ?>" class="btn btn-blue">Edit Record</a>
                <button onclick="window.print()" class="btn btn-grey">🖨️ Print Report</button>
                <a href="generate_single_pdf.php?id=<?php echo $id; ?>" class="btn btn-pdf">📄 Download PDF</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tracking Number</th>
                            <th>Office Type</th>
                            <th style="width: 25%;">Particulars</th>
                            <th>Received By</th>
                            <th>Document Date</th>
                            <th>Remarks</th>
                            <th>System Log</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="tracking-bold"><?php echo htmlspecialchars($data['tracking_number']); ?></td>
                            <td><?php echo htmlspecialchars($data['office_type']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($data['particulars'])); ?></td>
                            <td><?php echo htmlspecialchars($data['received_by']); ?></td>
                            <td><?php echo date("Y-m-d g:i A", strtotime($data['document_date'])); ?></td>
                            <td><?php echo htmlspecialchars($data['remarks'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="sys-user"><?php echo htmlspecialchars($data['logged_by']); ?></span>
                                <span class="sys-time"><?php echo date("Y-m-d g:i A", strtotime($data['log_timestamp'])); ?></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="dmw-footer">
        <div>© <?php echo date("Y"); ?> DMW.gov.ph</div>
        <div class="footer-links">
            <a href="https://www.dmw.gov.ph/job-opportunities" target="_blank">Jobs</a>
            <a href="https://www.dmw.gov.ph/licensed-agencies" target="_blank">Agencies</a>
            <span>|</span>
            <a href="https://peos.dmw.gov.ph/" target="_blank">PEOS</a>
            <a href="https://onlineservices.dmw.gov.ph/" target="_blank">Online Services</a>
        </div>
        <div>Hotline: 8722-1144</div>
    </footer>

</body>
</html>