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

// --- FILTER LOGIC ---
$search_term = $_GET['search'] ?? '';
$filter_month = $_GET['month'] ?? '';
$filter_date = $_GET['date'] ?? '';

$sql = "SELECT * FROM outgoing_internal";
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search_term)) {
    $where_clauses[] = "(tracking_number LIKE ? OR office_type LIKE ? OR particulars LIKE ? OR received_by LIKE ? OR logged_by LIKE ?)";
    $pattern = "%$search_term%";
    for($i=0; $i<5; $i++) { $params[] = $pattern; $types .= "s"; }
}
if (!empty($filter_month)) {
    $where_clauses[] = "MONTH(document_date) = ?";
    $params[] = $filter_month; $types .= "i";
}
if (!empty($filter_date)) {
    $where_clauses[] = "DATE(document_date) = ?";
    $params[] = $filter_date; $types .= "s";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY log_timestamp DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department of Migrant Workers</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: white; color: #333; display: flex; flex-direction: column; min-height: 100vh; }
        .main-wrapper { flex: 1; }
        
        /* Blue Header matching original design */
        .dmw-header { 
            background-color: #004d99; color: white; padding: 10px 25px; 
            display: flex; justify-content: space-between; align-items: center; 
        }
        .header-left { display: flex; align-items: center; gap: 10px; }
        .dmw-logo { height: 45px; }
        .header-title { font-weight: bold; font-size: 1.2em; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Profile Pill matching original design */
        .profile-pill { 
            display: flex; align-items: center; background: rgba(255, 255, 255, 0.1); 
            padding: 5px 15px; border-radius: 25px; border: 1px solid rgba(255,255,255,0.4);
            color: white; cursor: pointer; font-size: 0.9em;
        }
        .pill-img { width: 32px; height: 32px; border-radius: 50%; margin-left: 10px; border: 1px solid white; object-fit: cover; }

        .container { padding: 20px 30px; }

        /* Action Buttons Row with PDF option */
        .action-bar { display: flex; gap: 12px; margin-bottom: 25px; }
        .btn { 
            text-decoration: none; color: white; padding: 9px 22px; border-radius: 6px; 
            font-size: 0.9em; font-weight: bold; border: none; cursor: pointer; display: flex; align-items: center; gap: 6px;
        }
        .btn-blue { background-color: #0056b3; }
        .btn-grey { background-color: #5a5a5a; }
        .btn-green { background-color: #28a745; }
        .btn-orange { background-color: #f39c12; }
        .btn-pdf { background-color: #d32f2f; }

        /* Filter Section matching image_f032fd.png */
        .filter-section { 
            background: #fff; border: 1px solid #ddd; padding: 20px; 
            border-radius: 10px; margin-bottom: 25px; display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .filter-group { display: flex; flex-direction: column; gap: 6px; }
        .filter-group label { font-size: 0.85em; font-weight: bold; color: #444; }
        .filter-group input, .filter-group select { padding: 9px; border: 1px solid #ccc; border-radius: 5px; font-size: 0.95em; min-width: 180px; }

        /* Table Design matching image_f03d86.png */
        .table-wrapper { border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; background: white; font-size: 0.88em; }
        th { background-color: #f1f3f5; color: #333; padding: 12px 10px; border: 1px solid #ddd; text-align: left; font-weight: bold; }
        td { padding: 12px 10px; border: 1px solid #ddd; vertical-align: top; line-height: 1.4; }
        tr:nth-child(even) { background-color: #fafafa; }

        /* Action Links matching image_f09b7d.png */
        .link-view { color: #28a745; border: 1px solid #28a745; padding: 3px 10px; border-radius: 4px; text-decoration: none; font-weight: bold; display: block; text-align: center; margin-bottom: 5px; }
        .link-edit { color: #0056b3; border: 1px solid #0056b3; padding: 3px 10px; border-radius: 4px; text-decoration: none; font-weight: bold; display: block; text-align: center; }

        /* System Log formatting */
        .sys-user { font-weight: bold; display: block; }
        .sys-time { color: #555; font-size: 0.85em; display: block; margin-top: 2px; }

        /* Footer matching image_f032fd.png */
        .dmw-footer { 
            background-color: #1a1a1a; color: #999; padding: 18px 40px; 
            font-size: 0.82em; display: flex; justify-content: space-between; border-top: 3px solid #004d99;
        }
        .footer-links { display: flex; align-items: center; gap: 15px; }
        .footer-links a { color: #ccc; text-decoration: none; }
        .footer-divider { color: #555; }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <header class="dmw-header">
            <div class="header-left">
                <img src="dmw_logo.png" alt="Logo" class="dmw-logo">
                <span class="header-title">Department of Migrant Workers</span>
            </div>
            <div class="profile-pill" onclick="toggleModal()">
                <span><?php echo htmlspecialchars($display_name); ?></span>
                <img src="<?php echo $display_pic; ?>" class="pill-img">
            </div>
        </header>

        <div class="container">
            <div class="action-bar">
                <a href="welcome.php" class="btn btn-blue">← Back</a>
                <a href="outgoing_internal.php" class="btn btn-blue">New Document</a>
                <button onclick="window.print()" class="btn btn-grey">🖨️ Print Report</button>
                <a href="generate_pdf.php?<?php echo $_SERVER['QUERY_STRING']; ?>" class="btn btn-pdf">📄 Download PDF</a>
            </div>

            <form method="GET" class="filter-section">
                <div class="filter-group">
                    <label>Search (Text, Month, or Year)</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Memo">
                </div>
                <div class="filter-group">
                    <label>Calendar Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                </div>
                <div class="filter-group">
                    <label>Quick Month Selection</label>
                    <select name="month">
                        <option value="">-- All Months --</option>
                        <?php
                        $months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                        foreach ($months as $idx => $m) {
                            $v = $idx + 1;
                            echo "<option value='$v' ".($filter_month == $v ? 'selected' : '').">$m</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-green">Apply Filters</button>
                <a href="view_outgoing_internal.php" class="btn btn-orange">Clear Filters</a>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tracking Number</th>
                            <th>Office Type</th>
                            <th style="width: 20%;">Particulars</th>
                            <th>Received By</th>
                            <th>Document Date</th>
                            <th style="width: 15%;">Remarks</th>
                            <th>System Log</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logs): foreach ($logs as $log): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($log['tracking_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($log['office_type']); ?></td>
                            <td><?php echo htmlspecialchars($log['particulars']); ?></td>
                            <td><?php echo htmlspecialchars($log['received_by']); ?></td>
                            <td><?php echo date("Y-m-d g:i A", strtotime($log['document_date'])); ?></td>
                            <td><?php echo htmlspecialchars($log['remarks'] ?? ''); ?></td>
                            <td>
                                <span class="sys-user"><?php echo htmlspecialchars($log['logged_by']); ?></span>
                                <span class="sys-time"><?php echo date("Y-m-d g:i A", strtotime($log['log_timestamp'])); ?></span>
                            </td>
                            <td>
                                <a href="view_single_outgoing.php?id=<?php echo $log['id']; ?>" class="link-view">View</a>
                                <a href="edit_outgoing_internal.php?id=<?php echo $log['id']; ?>" class="link-edit">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="8" style="text-align:center; padding: 30px; color: #999;">No records found.</td></tr>
                        <?php endif; ?>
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
            <span class="footer-divider">|</span>
            <a href="https://peos.dmw.gov.ph/" target="_blank">PEOS</a>
            <a href="https://onlineservices.dmw.gov.ph/" target="_blank">Online Services</a>
        </div>
        <div>Hotline: 8722-1144</div>
    </footer>

    <script>
        function toggleModal() {
            if(confirm("Do you want to log out?")) {
                window.location.href = "logout.php";
            }
        }
    </script>
</body>
</html>