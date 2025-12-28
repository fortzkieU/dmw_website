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

// --- SEARCH & FILTER LOGIC ---
$sort_by = $_GET['sort'] ?? 'log_timestamp';
$sort_order = $_GET['order'] ?? 'DESC';
$search_term = $_GET['search'] ?? '';
$filter_date = $_GET['filter_date'] ?? ''; 
$filter_month = $_GET['filter_month'] ?? ''; 

$allowed_columns = ['doc_type', 'agency', 'received_by', 'date_received', 'logged_by', 'log_timestamp'];
$sort_by = in_array($sort_by, $allowed_columns) ? $sort_by : 'log_timestamp';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$sql = "SELECT * FROM incoming_external";
$where_clauses = [];
$bind_params = [];
$bind_types = '';

if (!empty($search_term)) {
    $search_pattern = "%" . $search_term . "%";
    $search_query = "(doc_type LIKE ? OR agency LIKE ? OR particulars LIKE ? OR received_by LIKE ? OR logged_by LIKE ? OR remarks LIKE ? OR action_taken LIKE ?)";
    $bind_types .= 'sssssss';
    array_push($bind_params, $search_pattern, $search_pattern, $search_pattern, $search_pattern, $search_pattern, $search_pattern, $search_pattern);
    if (is_numeric($search_term) && strlen($search_term) == 4) {
        $search_query .= " OR YEAR(date_received) = ?";
        $bind_types .= 'i';
        $bind_params[] = (int)$search_term;
    }
    $month_num = date('n', strtotime($search_term));
    if ($month_num && !is_numeric($search_term)) {
        $search_query .= " OR MONTHNAME(date_received) = ?";
        $bind_types .= 's';
        $bind_params[] = $search_term;
    }
    $where_clauses[] = "(" . $search_query . ")";
}
if (!empty($filter_date)) { $where_clauses[] = "date_received = ?"; $bind_types .= 's'; $bind_params[] = $filter_date; }
if (!empty($filter_month)) { $where_clauses[] = "MONTH(date_received) = ?"; $bind_types .= 'i'; $bind_params[] = (int)$filter_month; }
if (!empty($where_clauses)) { $sql .= " WHERE " . implode(" AND ", $where_clauses); }

$sql .= " ORDER BY {$sort_by} {$sort_order}";
$stmt = $conn->prepare($sql);
if (!empty($bind_params)) { $stmt->bind_param($bind_types, ...$bind_params); }
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function get_sort_link($column, $current_sort, $current_order, $search_term, $filter_date, $filter_month) {
    $order = $current_order === 'ASC' ? 'DESC' : 'ASC';
    if ($column !== $current_sort) { $order = 'ASC'; }
    $query = http_build_query(['sort' => $column, 'order' => $order, 'search' => $search_term, 'filter_date' => $filter_date, 'filter_month' => $filter_month]);
    $arrow = ($column === $current_sort) ? ($current_order === 'ASC' ? ' ↓' : ' ↑') : '';
    return "<a href=\"?{$query}\" style='text-decoration:none; color:inherit;'>" . ucwords(str_replace('_', ' ', $column)) . $arrow . "</a>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Incoming External Document Logs</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; display: flex; flex-direction: column; min-height: 100vh; }
        .main-content { flex: 1; }
        
        /* HEADER */
        .dmw-header { background-color: #004d99; color: white; padding: 10px 40px; display: flex; justify-content: space-between; align-items: center; }
        .header-logo-group { display: flex; align-items: center; gap: 15px; }
        .dmw-logo { height: 45px; }
        .profile-pill { cursor: pointer; display: flex; align-items: center; background: rgba(255, 255, 255, 0.1); padding: 5px 15px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.3); }
        .pill-img { width: 30px; height: 30px; border-radius: 50%; margin-left: 10px; border: 1px solid white; }

        .container { max-width: 1650px; margin: 20px auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }

        /* TOP BUTTONS */
        .top-buttons { display: flex; gap: 10px; margin-bottom: 20px; }
        .btn-blue { background-color: #0056b3; color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-dark { background-color: #555; color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }

        /* FILTER SECTION */
        .filter-section { background-color: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: flex-end; gap: 20px; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-weight: bold; font-size: 13px; color: #333; }
        .filter-group input, .filter-group select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 180px; }
        .btn-apply { background-color: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-orange { background-color: #f39c12; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-weight: bold; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background-color: #eef2f7; border: 1px solid #ddd; padding: 10px; text-align: left; color: #333; }
        td { border: 1px solid #ddd; padding: 10px; vertical-align: top; }
        .btn-action-view { color: green; border: 1px solid green; text-decoration: none; padding: 2px 8px; display: block; text-align: center; margin-bottom: 3px; border-radius: 3px; }
        .btn-action-edit { color: blue; border: 1px solid blue; text-decoration: none; padding: 2px 8px; display: block; text-align: center; border-radius: 3px; }

        /* FUNCTIONAL SHORT FOOTER */
        .dmw-footer-short { background-color: #1a1a1a; color: #999; padding: 15px 40px; font-size: 12px; display: flex; justify-content: space-between; align-items: center; border-top: 3px solid #004d99; }
        .footer-links-inline { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        .footer-links-inline a { color: #ccc; text-decoration: none; transition: 0.2s; }
        .footer-links-inline a:hover { color: #fff; text-decoration: underline; }
        .footer-copy { font-weight: bold; color: #666; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 20px; border-radius: 8px; width: 250px; text-align: center; }
        
        @media print { .dmw-header, .dmw-footer-short, .filter-section, .top-buttons, .btn-action-view, .btn-action-edit { display: none !important; } }
    </style>
</head>
<body>

<div class="main-content">
    <header class="dmw-header">
        <div class="header-logo-group">
            <img src="dmw_logo.png" alt="DMW" class="dmw-logo">
            <h1 style="margin:0; font-size: 1.2em;">DEPARTMENT OF MIGRANT WORKERS</h1>
        </div>
        <div class="profile-pill" onclick="toggleModal()">
            <span><?php echo htmlspecialchars($display_name); ?></span>
            <img src="<?php echo $display_pic; ?>" class="pill-img">
        </div>
    </header>

    <div class="container">
        <div class="top-buttons">
            <a href="welcome.php" class="btn-blue">← Back</a>
            <a href="incoming_external.php" class="btn-blue">New Document</a>
            <button onclick="window.print()" class="btn-dark">🖨️ Print Report</button>
        </div>

        <form method="GET" class="filter-section">
            <div class="filter-group">
                <label>Search (Text, Month, or Year)</label>
                <input type="text" name="search" placeholder="e.g. December" value="<?php echo htmlspecialchars($search_term); ?>">
            </div>
            <div class="filter-group">
                <label>Calendar Date</label>
                <input type="date" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
            </div>
            <div class="filter-group">
                <label>Quick Month Selection</label>
                <select name="filter_month">
                    <option value="">-- All Months --</option>
                    <?php for ($m = 1; $m <= 12; $m++) {
                        echo "<option value='$m' ".($filter_month == $m ? 'selected' : '').">".date('F', mktime(0,0,0,$m,1))."</option>";
                    } ?>
                </select>
            </div>
            <button type="submit" class="btn-apply">Apply Filters</button>
            <a href="view_incoming_external.php" class="btn-orange">Clear Filters</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th style="width: 8%;"><?php echo get_sort_link('doc_type', $sort_by, $sort_order, $search_term, $filter_date, $filter_month); ?></th>
                    <th style="width: 10%;"><?php echo get_sort_link('agency', $sort_by, $sort_order, $search_term, $filter_date, $filter_month); ?></th>
                    <th>Signatories</th>
                    <th style="width: 18%;">Particulars</th>
                    <th style="width: 10%;">Received By</th>
                    <th style="width: 12%;">Date Received</th>
                    <th>Action Taken</th>
                    <th>Remarks</th>
                    <th style="width: 10%;">System Log</th>
                    <th style="width: 5%;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs): ?>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($log['doc_type']); ?></td>
                        <td><?php echo htmlspecialchars($log['agency']); ?></td>
                        <td><?php echo htmlspecialchars($log['signatories']); ?></td>
                        <td><?php echo htmlspecialchars($log['particulars']); ?></td>
                        <td><?php echo htmlspecialchars($log['received_by']); ?></td>
                        <td><?php echo date("Y-m-d g:i A", strtotime($log['date_received'] . ' ' . $log['time_received'])); ?></td>
                        <td><?php echo htmlspecialchars($log['action_taken']); ?></td>
                        <td><?php echo htmlspecialchars($log['remarks']); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($log['logged_by']); ?></strong><br>
                            <small><?php echo date("Y-m-d g:i A", strtotime($log['log_timestamp'])); ?></small>
                        </td>
                        <td>
                            <a href="view_single_incoming.php?id=<?php echo $log['id']; ?>" class="btn-action-view">View</a>
                            <a href="edit_incoming_external.php?id=<?php echo $log['id']; ?>" class="btn-action-edit">Edit</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" style="text-align:center; padding:30px; color:#999;">No records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<footer class="dmw-footer-short">
    <div class="footer-copy">
        &copy; <?php echo date("Y"); ?> DMW.gov.ph
    </div>
    <ul class="footer-links-inline">
        <li><a href="https://www.dmw.gov.ph/job-opportunities" target="_blank">Jobs</a></li>
        <li><a href="https://www.dmw.gov.ph/licensed-recruitment-agencies" target="_blank">Agencies</a></li>
        <li>|</li>
        <li><a href="https://peos.dmw.gov.ph" target="_blank">PEOS</a></li>
        <li><a href="https://onlineservices.dmw.gov.ph" target="_blank">Online Services</a></li>
    </ul>
    <div style="color: #888;">
        Hotline: 8722-1144
    </div>
</footer>

<div id="userModal" class="modal" onclick="toggleModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <img src="<?php echo $display_pic; ?>" style="width:70px; border-radius:50%; margin-bottom:10px; border: 2px solid #004d99;">
        <h3 style="margin:0; font-size:16px;"><?php echo htmlspecialchars($display_name); ?></h3>
        <p style="font-size:12px; color:#666; margin-bottom:15px;"><?php echo htmlspecialchars($username); ?></p>
        <hr style="border:0; border-top:1px solid #eee;">
        <a href="logout.php" style="color:#dc3545; font-weight:bold; text-decoration:none; font-size:14px; display:block; padding-top:10px;">Log Out</a>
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