<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
?>
<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$logged_in_user_id = $_SESSION['user_id'];
$ja_department = $_SESSION['department'] ?? '';

if (empty($ja_department)) {
    die("Security Error: User department not set in session.");
}
// ADD THESE LINES HERE
$faculty_id = $_GET['faculty_id'] ?? null;
$current_page = basename($_SERVER['PHP_SELF']);
// --- Unified POST Request Handler ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
    header('Content-Type: application/json');
    $response = ['status' => 'error', 'message' => 'Invalid request'];

    $id = isset($input['id']) ? intval($input['id']) : null;
    $type = $input['type'] ?? 'assessment';
    $table = '';
    $id_field = '';

    if ($type === 'assessment') {
        $table = 'assessment_details';
        $id_field = 's_no';
    } elseif ($type === 'online') {
        $table = 'online_courses';
        $id_field = 's_no';
    } elseif ($type === 'membership') {
        $table = 'memberships';
        $id_field = 'memID';
    } elseif ($type === 'innovation') {
        $table = 'teaching_innovations';
        $id_field = 's_no';
    }

    // --- Permission check for delete, update, and action (approve/reject) ---
    if ($id && ($table !== '' || isset($input['action']))) {
        $check_permission_sql = "SELECT T1.faculty_id FROM $table AS T1 JOIN faculty AS T2 ON T1.faculty_id = T2.faculty_id WHERE T1.$id_field = ? AND T2.department = ?";
        $stmt_check = $conn->prepare($check_permission_sql);
        $stmt_check->bind_param("is", $id, $ja_department);
        $stmt_check->execute();
        $permission_result = $stmt_check->get_result();

        if ($permission_result->num_rows === 0) {
            $response = ['status' => 'error', 'message' => 'Permission denied or record not found in your department.'];
            echo json_encode($response);
            $stmt_check->close();
            exit;
        }
        $stmt_check->close();
    }

    // --- Handle Delete request ---
    if (!empty($input['delete']) && $id) {
        if ($table === '') {
            $response = ['status' => 'error', 'message' => 'Invalid type for deletion'];
        } else {
            $sql = "DELETE FROM $table WHERE $id_field = ?";
            $stmt_delete = $conn->prepare($sql);
            $stmt_delete->bind_param("i", $id);
            if ($stmt_delete->execute()) {
                $response = ['status' => 'success'];
            } else {
                $response = ['status' => 'error', 'message' => $conn->error];
            }
            $stmt_delete->close();
        }
    }
    // --- Handle Update request ---
    elseif (!empty($input['update']) && $id) {
        $updates = [];
        $params = [];
        $param_types = '';
        $fields = [];

        if ($type === 'assessment') {
            $fields = ['Course_code', 'Course_ctitle', 'course_Sem', 'iat1', 'iat2', 'sem_mark', 'feedback'];
        } elseif ($type === 'online') {
            $fields = ['c_name', 'c_org', 'c_weeks', 'c_hrs'];
        } elseif ($type === 'membership') {
            $fields = ['memname', 'memship_date'];
        }

        foreach ($fields as $field) {
            if (isset($input[$field])) {
                $updates[] = "`$field` = ?";
                $params[] = $input[$field];
                $param_types .= (is_numeric($input[$field]) && !in_array($field, ['Course_code', 'Course_ctitle'])) ? 'd' : 's';
            }
        }

        if (!empty($updates)) {
            $sql = "UPDATE $table SET " . implode(', ', $updates) . " WHERE `$id_field` = ?";
            $params[] = $id;
            $param_types .= 'i';

            $stmt_update = $conn->prepare($sql);
            if ($stmt_update) {
                $stmt_update->bind_param($param_types, ...$params);
                if ($stmt_update->execute()) {
                    $response = ['status' => 'success'];
                } else {
                    $response = ['status' => 'error', 'message' => $conn->error];
                }
                $stmt_update->close();
            } else {
                $response = ['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'No fields to update'];
        }
    }
    // --- Handle Approve/Reject action ---
    elseif (!empty($input['action']) && $id) {
        $action = $input['action'];
        $status_update = '';

        if ($action === 'approve') {
            $status_update = 'Accepted';
        } elseif ($action === 'reject') {
            $status_update = 'Rejected';
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid action'];
            echo json_encode($response);
            exit;
        }

        $sql = "UPDATE $table SET status = ? WHERE $id_field = ?";
        $stmt_action = $conn->prepare($sql);
        if (!$stmt_action) {
            $response = ['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error];
        } else {
            $stmt_action->bind_param("si", $status_update, $id);
            if ($stmt_action->execute()) {
                $response = ['status' => 'success', 'message' => 'Status updated to ' . $status_update];
            } else {
                $response = ['status' => 'error', 'message' => $conn->error];
            }
            $stmt_action->close();
        }
    }
    // --- Handle TLP Score Update ---
    elseif (!empty($input['tlp_update'])) {
        $faculty_id_to_update = $input['faculty_id'];
        $tlp_score_to_update = floatval($input['mark_TLP']);

        // Fetch other scores to recalculate total
        $current_scores_sql = "SELECT mark_iat, mark_sem, mark_feed, mark_onlinecourse, mark_mem FROM final_score WHERE faculty_id = ?";
        $stmt_scores = $conn->prepare($current_scores_sql);
        $stmt_scores->bind_param("s", $faculty_id_to_update);
        $stmt_scores->execute();
        $result_scores = $stmt_scores->get_result();
        $row_scores = $result_scores->fetch_assoc();
        $stmt_scores->close();

        if ($row_scores) {
            $partA_new = $row_scores['mark_iat'] + $row_scores['mark_sem'] + $row_scores['mark_feed'] + $row_scores['mark_onlinecourse'] + $row_scores['mark_mem'] + $tlp_score_to_update;
            $update_tlp_sql = "UPDATE final_score SET mark_TLP = ?, mark_partA = ? WHERE faculty_id = ?";
            $stmt_tlp_update = $conn->prepare($update_tlp_sql);
            $stmt_tlp_update->bind_param("dds", $tlp_score_to_update, $partA_new, $faculty_id_to_update);

            if ($stmt_tlp_update->execute()) {
                $response = ['status' => 'success', 'message' => 'TLP score updated successfully.'];
            } else {
                $response = ['status' => 'error', 'message' => 'Update failed: ' . $conn->error];
            }
            $stmt_tlp_update->close();
        } else {
            // No record, so insert a new one
            $partA_new = $tlp_score_to_update;
            $insert_tlp_sql = "INSERT INTO final_score (faculty_id, mark_iat, mark_sem, mark_feed, mark_onlinecourse, mark_mem, mark_TLP, mark_partA) VALUES (?, 0, 0, 0, 0, 0, ?, ?)";
            $stmt_tlp_insert = $conn->prepare($insert_tlp_sql);
            $stmt_tlp_insert->bind_param("sdd", $faculty_id_to_update, $tlp_score_to_update, $partA_new);

            if ($stmt_tlp_insert->execute()) {
                $response = ['status' => 'success', 'message' => 'TLP score inserted successfully.'];
            } else {
                $response = ['status' => 'error', 'message' => 'Insert failed: ' . $conn->error];
            }
            $stmt_tlp_insert->close();
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Invalid request'];
    }

    echo json_encode($response);
    exit;
}
?>

<!DOCTYPE html>
<html>

<head>
    <title class='content'>Faculty Final Score Details (<?php echo htmlspecialchars($ja_department); ?>)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .main-container {
            display: flex;
            margin: 0;
            padding: 20px;
        }

        .sidebar {
            width: 250px;
            background-color: #fff;
            padding: 20px;
            border-right: 1px solid #ddd;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100%;
            top: 0;
            left: 0;
        }

        .sidebar a {
            display: block;
            padding: 15px;
            text-decoration: none;
            color: #555;
            font-weight: bold;
            border-radius: 5px;
            margin-bottom: 10px;
            transition: background-color 0.3s, color 0.3s;
        }

        .sidebar a:hover {
            background-color: #f1f1f1;
        }

        .sidebar a.active {
            background-color: #007bff;
            color: #fff;
        }

        .content-area {
            margin-left: 270px;
            flex-grow: 1;
            padding: 0 40px;
        }

        .content h2,
        .content h3 {
            text-align: center;
            color: #222;
            margin-bottom: 15px;
        }

        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            text-align: left;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
            margin-left: 5px;
        }

        table {
            width: 100%;
            /* Make tables fill the container */
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        table td input,
        table td select,
        table td textarea {
            width: 100%;
            height: 100%;
            box-sizing: border-box;
        }

        table th {
            background-color: #007bff;
            color: white;
        }

        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        table tr:hover {
            background-color: #eef6ff;
        }

        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
        }

        .action-btn i {
            font-size: 16px;
        }

        .edit-btn i {
            color: #007bff;
        }

        .save-btn i {
            color: #28a745;
        }

        .delete-btn i {
            color: #dc3545;
        }

        .add-btn {
            float: right;
            background-color: #007bff;
            color: white;
            border: none;
            padding: 8px 14px;
            margin: 10px 0;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.2s ease;
        }

        .add-btn i {
            font-size: 14px;
        }

        .add-btn:hover {
            background-color: #0056b3;
        }

        .right-align {
            float: right;
            text-align: right;
            padding-right: 40px;
        }

        .points {
            text-align: center;
        }

        th.sno-col,
        td.sno-col {
            width: 5%;
        }

        th.total-col,
        td.total-col {
            width: 10%;
            text-align: center;
        }

        th.details {
            width: 68%;
        }

        .back-button {
            display: inline-block;
            padding: 10px 15px;
            margin-bottom: 20px;
            margin-right: 10px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.2s ease;
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .back-button:hover {
            background-color: #5a6268;
        }

        .back-button i {
            margin-left: 8px;
            /* Corrected from margin-right */
        }

        .tlp-score-input-container {
            display: flex;
            align-items: center;
            margin-top: 10px;
            gap: 10px;
        }

        .tlp-score-input-container label {
            font-weight: bold;
        }

        .tlp-score-input-container input {
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            width: 100px;
        }

        .tlp-score-input-container button {
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .status-badge.pending {
            background-color: gold;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .status-badge.accepted {
            background-color: #28a745;
            color: white;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .status-badge.rejected {
            background-color: red;
            color: white;
            padding: 2px 8px;
            border-radius: 5px;
        }

        /* Adjust table column widths to take up available space */
        .assessment-table th:nth-child(1) {
            width: 10%;
        }

        /* Course Code */
        .assessment-table th:nth-child(2) {
            width: 20%;
        }

        /* Title */
        .assessment-table th:nth-child(3) {
            width: 8%;
        }

        /* Sem */
        .assessment-table th:nth-child(4) {
            width: 10%;
        }

        /* IAT1 */
        .assessment-table th:nth-child(5) {
            width: 10%;
        }

        /* IAT2 */
        .assessment-table th:nth-child(6) {
            width: 10%;
        }

        /* Sem Mark */
        .assessment-table th:nth-child(7) {
            width: 12%;
        }

        /* Feedback */
        .assessment-table th:nth-child(8) {
            width: 20%;
        }

        /* Action */
    </style>
</head>

<body>
    <a href="displayhod.php" class="back-button">
        Back<i class="fas fa-arrow-right"></i>
    </a>

    <h2 class='content' style="text-align: center">View Faculty Final Score (Department:
        <?php echo htmlspecialchars($ja_department); ?>)</h2>

    <div class="main-container">
        <div class="sidebar">
            <a href="viewhod_part_a.php?faculty_id=<?php echo urlencode($faculty_id); ?>" class="<?php if ($current_page == 'viewhod_part_a.php')
               echo 'active'; ?>">Part A</a>
        <a href="viewhod_part_b.php?faculty_id=<?php echo urlencode($faculty_id); ?>" class="<?php if ($current_page == 'viewhod_part_b.php')
               echo 'active'; ?>">Part B</a>
        <a href="viewhod_part_c.php?faculty_id=<?php echo urlencode($faculty_id); ?>" class="<?php if ($current_page == 'viewhod_part_c.php')
               echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <?php
            if (isset($_GET['faculty_id'])) {
                $faculty_id = $_GET['faculty_id'];

                $stmt_faculty_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
                $stmt_faculty_name->bind_param("s", $faculty_id);
                $stmt_faculty_name->execute();
                $name_res = $stmt_faculty_name->get_result();
                $name_row = $name_res->fetch_assoc();
                $name = $name_row ? $name_row['name'] : 'Unknown';
                $stmt_faculty_name->close();

                $verify_faculty_dept_sql = "SELECT faculty_id FROM faculty WHERE faculty_id = ? AND department = ?";
                $stmt_verify = $conn->prepare($verify_faculty_dept_sql);
                $stmt_verify->bind_param("ss", $faculty_id, $ja_department);
                $stmt_verify->execute();
                $verify_result = $stmt_verify->get_result();

                if ($verify_result->num_rows === 0) {
                    echo "<p class='content' style='color: red;'>Error: You do not have permission to view details for this faculty.</p>";
                    exit;
                }
                $stmt_verify->close();

                echo "<h3 class='content'>Showing Details for Faculty: <u>" . htmlspecialchars($faculty_id) . " - " . htmlspecialchars($name) . "</u></h3>";
                ?>

                <div id="part-a-content">
                    <div class='section card'>
                        <h3 class='content'>Assessment Details</h3>
                        <?php
                        $stmt_assessment = $conn->prepare("SELECT * FROM assessment_details WHERE faculty_id=?");
                        $stmt_assessment->bind_param("s", $faculty_id);
                        $stmt_assessment->execute();
                        $res = $stmt_assessment->get_result();
                        if ($res->num_rows > 0) {
                            echo "<table class='assessment-table'><tr><th>Course Code</th><th>Title</th><th>Sem</th><th>IAT1</th><th>IAT2</th><th>Sem Mark</th><th>Feedback</th><th>Action</th></tr>";
                            while ($row = $res->fetch_assoc()) {
                                echo "<tr data-id='{$row['s_no']}' data-type='assessment'>
                                <td><span data-field='Course_code'>{$row['Course_code']}</span></td>
                                <td><span data-field='Course_ctitle'>{$row['Course_ctitle']}</span></td>
                                <td><span data-field='course_Sem'>{$row['course_Sem']}</span></td>
                                <td><span data-field='iat1'>{$row['iat1']}</span></td>
                                <td><span data-field='iat2'>{$row['iat2']}</span></td>
                                <td><span data-field='sem_mark'>{$row['sem_mark']}</span></td>
                                <td><span data-field='feedback'>{$row['feedback']}</span></td>
                                <td>
                                    <button class='action-btn edit-btn' onclick='editRow(this)' title='Edit'><i class='fas fa-edit' style='color:black;'></i></button>
                                    <button class='action-btn delete-btn' onclick='deleteRow(this)' title='Delete'><i class='fas fa-trash-alt'></i></button>
                                </td>
                            </tr>";
                            }
                            echo "</table><button onclick='addRow(this)' data-type='assessment' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                        } else {
                            echo "<p>No assessment data found.</p><button onclick='addRow(this)' data-type='assessment' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                        }
                        $stmt_assessment->close();
                        ?>

                        <div class='section card'>
                            <h3 class='content'>Online Courses</h3>
                            <?php
                            $stmt_online = $conn->prepare("SELECT * FROM online_courses WHERE faculty_id=?");
                            $stmt_online->bind_param("s", $faculty_id);
                            $stmt_online->execute();
                            $res = $stmt_online->get_result();
                            if ($res->num_rows > 0) {
                                echo "<table><tr><th>Name</th><th>Organization</th><th>Weeks</th><th>Hours</th><th style='width: 15%;'>Action</th></tr>";
                                while ($row = $res->fetch_assoc()) {
                                    echo "<tr data-id='{$row['s_no']}' data-type='online'>
                                <td><span data-field='c_name'>{$row['c_name']}</span></td>
                                <td><span data-field='c_org'>{$row['c_org']}</span></td>
                                <td><span data-field='c_weeks'>{$row['c_weeks']}</span></td>
                                <td><span data-field='c_hrs'>{$row['c_hrs']}</span></td>
                                <td>
                                    <button class='action-btn edit-btn' onclick='editRow(this)' title='Edit'><i class='fas fa-edit' style='color:black;'></i></button>
                                    <button class='action-btn delete-btn' onclick='deleteRow(this)' title='Delete'><i class='fas fa-trash-alt'></i></button>
                                </td>
                            </tr>";
                                }
                                echo "</table><button onclick='addRow(this)' data-type='online' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                            } else {
                                echo "<p>No online course data found.</p><button onclick='addRow(this)' data-type='online' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                            }
                            $stmt_online->close();
                            ?>

                            <div class='section card'>
                                <h3 class='content'>Memberships</h3>
                                <?php
                                $stmt_membership = $conn->prepare("SELECT * FROM memberships WHERE faculty_id=?");
                                $stmt_membership->bind_param("s", $faculty_id);
                                $stmt_membership->execute();
                                $res = $stmt_membership->get_result();
                                if ($res->num_rows > 0) {
                                    echo "<table><tr><th>Membership Name</th><th>Date</th><th style='width: 15%;'>Action</th></tr>";
                                    while ($row = $res->fetch_assoc()) {
                                        echo "<tr data-id='{$row['memID']}' data-type='membership'>
                                <td><span data-field='memname'>{$row['memname']}</span></td>
                                <td><span data-field='memship_date'>{$row['memship_date']}</span></td>
                                <td>
                                    <button class='action-btn edit-btn' onclick='editRow(this)' title='Edit'><i class='fas fa-edit' style='color:black;'></i></button>
                                    <button class='action-btn delete-btn' onclick='deleteRow(this)' title='Delete'><i class='fas fa-trash-alt'></i></button>
                                </td>
                            </tr>";
                                    }
                                    echo "</table><button onclick='addRow(this)' data-type='membership' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                                } else {
                                    echo "<p>No membership data found.</p><button onclick='addRow(this)' data-type='membership' class='add-btn'><i class='fas fa-plus'></i> Add Row</button></div>";
                                }
                                $stmt_membership->close();
                                ?>

                                <div class='section card'>
                                    <h3 class='content'>Innovations in Teaching and Learning process</h3>
                                    <?php
                                    $sql = "SELECT DISTINCT Course_code, Course_ctitle, course_Sem FROM assessment_details WHERE faculty_id = ?";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("s", $faculty_id);
                                    $stmt->execute();
                                    $coursesResult = $stmt->get_result();
                                    ?>
                                    <?php while ($course = $coursesResult->fetch_assoc()):
                                        $courseCode = $course['Course_code'];
                                        $courseTitle = $course['Course_ctitle'];
                                        $courseSem = $course['course_Sem'];
                                        $innovations = $conn->prepare("SELECT * FROM teaching_innovations WHERE faculty_id = ? AND course_code = ?");
                                        $innovations->bind_param("ss", $faculty_id, $courseCode);
                                        $innovations->execute();
                                        $innovationsResult = $innovations->get_result();
                                        ?>
                                        <div class="card">
                                            <p><strong>Course Code:</strong> <?= htmlspecialchars($courseCode) ?><br>
                                                <strong>Course Name:</strong> <?= htmlspecialchars($courseTitle) ?><br>
                                                <strong>Semester:</strong> <?= htmlspecialchars($courseSem) ?>
                                            </p>
                                            <table id="table-<?= $courseCode ?>">
                                                <tr>
                                                    <th>Activity Type</th>
                                                    <th>Description</th>
                                                    <th>Proof</th>
                                                    <th>Prime Author</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                                <?php while ($irow = $innovationsResult->fetch_assoc()): ?>
                                                    <tr data-id="<?= $irow['s_no'] ?>" data-course="<?= $courseCode ?>"
                                                        data-type="innovation">
                                                        <td><span
                                                                data-field="activity_type"><?= htmlspecialchars($irow['activity_type']) ?></span>
                                                        </td>
                                                        <td><span
                                                                data-field="description"><?= htmlspecialchars($irow['description']) ?></span>
                                                        </td>
                                                        <td><a href="<?= htmlspecialchars($irow['proof']) ?>"
                                                                target="_blank">View</a></td>
                                                        <td><span
                                                                data-field="prime_author"><?= htmlspecialchars($irow['prime_author']) ?></span>
                                                        </td>
                                                        <td><span class="status-badge <?= strtolower($irow['status']) ?>"
                                                                data-field="status"><?= htmlspecialchars($irow['status']) ?></span>
                                                        </td>
                                                        <td>
                                                            <?php if ($irow['status'] === 'Pending'): ?>
                                                                <button class="action-btn" onclick="updateStatus(this, 'approve')"
                                                                    title="Approve"><i class="fas fa-check"
                                                                        style="color: green;"></i></button>
                                                                <button class="action-btn" onclick="updateStatus(this, 'reject')"
                                                                    title="Reject"><i class="fas fa-times"
                                                                        style="color: red;"></i></button>
                                                            <?php else: ?>
                                                                <span
                                                                    style="color: #666; font-size: 12px;"><?= htmlspecialchars($irow['status']) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </table>
                                        </div>
                                    <?php endwhile; ?>

                                    <div class="tlp-score-input-container">
                                        <label for="tlp_mark">Enter Marks for Innovations in Teaching and Learning (Max
                                            25):</label>
                                        <input type="number" id="tlp_mark" name="tlp_mark" min="0" max="25" step="0.01">
                                        <button onclick="updateTlpScore()">Update TLP Score</button>
                                    </div>
                                </div>

                                <?php
                                $iat_odd_total = $iat_even_total = 0;
                                $iat_odd_count = $iat_even_count = 0;
                                $iat_q = $conn->prepare("SELECT iat1, iat2, course_sem FROM assessment_details WHERE faculty_id=?");
                                $iat_q->bind_param("s", $faculty_id);
                                $iat_q->execute();
                                $iat_res = $iat_q->get_result();
                                while ($r = $iat_res->fetch_assoc()) {
                                    $iat_avg1 = $r['iat1'];
                                    $iat_avg2 = $r['iat2'];
                                    $sem = strtolower($r['course_sem']);
                                    if ($sem === 'odd') {
                                        $iat_odd_total += ($iat_avg1 / 75) * 2.5 + ($iat_avg2 / 85) * 2.5;
                                        $iat_odd_count++;
                                    } elseif ($sem === 'even') {
                                        $iat_even_total += ($iat_avg1 / 75) * 2.5 + ($iat_avg2 / 85) * 2.5;
                                        $iat_even_count++;
                                    }
                                }
                                $iat_q->close();
                                $iat_odd_score = $iat_odd_count ? min(($iat_odd_total / $iat_odd_count), 5) : 0;
                                $iat_even_score = $iat_even_count ? min(($iat_even_total / $iat_even_count), 5) : 0;
                                $iat_score = $iat_odd_score + $iat_even_score;

                                $sem_odd_total = $sem_even_total = 0;
                                $sem_odd_count = $sem_even_count = 0;
                                $sem_q = $conn->prepare("SELECT sem_mark, course_sem FROM assessment_details WHERE faculty_id=?");
                                $sem_q->bind_param("s", $faculty_id);
                                $sem_q->execute();
                                $sem_res = $sem_q->get_result();
                                while ($r = $sem_res->fetch_assoc()) {
                                    $sem = strtolower($r['course_sem']);
                                    if ($sem === 'odd') {
                                        $sem_odd_total += $r['sem_mark'];
                                        $sem_odd_count++;
                                    } elseif ($sem === 'even') {
                                        $sem_even_total += $r['sem_mark'];
                                        $sem_even_count++;
                                    }
                                }
                                $sem_q->close();
                                $sem_odd_score = $sem_odd_count ? min((($sem_odd_total / $sem_odd_count) / 90) * 10, 10) : 0;
                                $sem_even_score = $sem_even_count ? min((($sem_even_total / $sem_even_count) / 90) * 10, 10) : 0;
                                $sem_score = $sem_odd_score + $sem_even_score;

                                $feed_odd_total = $feed_even_total = 0;
                                $feed_odd_count = $feed_even_count = 0;
                                $feed_q = $conn->prepare("SELECT feedback, course_sem FROM assessment_details WHERE faculty_id=?");
                                $feed_q->bind_param("s", $faculty_id);
                                $feed_q->execute();
                                $feed_res = $feed_q->get_result();
                                while ($r = $feed_res->fetch_assoc()) {
                                    $sem = strtolower($r['course_sem']);
                                    if ($sem === 'odd') {
                                        $feed_odd_total += $r['feedback'];
                                        $feed_odd_count++;
                                    } elseif ($sem === 'even') {
                                        $feed_even_total += $r['feedback'];
                                        $feed_even_count++;
                                    }
                                }
                                $feed_q->close();
                                $feed_odd_score = $feed_odd_count ? min((($feed_odd_total / $feed_odd_count) / 80) * 7.5, 7.5) : 0;
                                $feed_even_score = $feed_even_count ? min((($feed_even_total / $feed_even_count) / 80) * 7.5, 7.5) : 0;
                                $feed_score = $feed_odd_score + $feed_even_score;

                                $online_score = 0;
                                $online_q = $conn->prepare("SELECT c_weeks, c_hrs FROM online_courses WHERE faculty_id=?");
                                $online_q->bind_param("s", $faculty_id);
                                $online_q->execute();
                                $online_res = $online_q->get_result();
                                while ($r = $online_res->fetch_assoc()) {
                                    if ($r['c_weeks'] >= 8) {
                                        $online_score += 12.5;
                                    } elseif ($r['c_hrs'] >= 20) {
                                        $online_score += 6;
                                    }
                                }
                                $online_q->close();
                                $online_score = min($online_score, 25);

                                $mem_score = 0;
                                $current_year = date('Y');
                                $current_month = date('n');
                                if ($current_month >= 6) {
                                    $start_date = strtotime("$current_year-06-01");
                                    $end_date = strtotime(($current_year + 1) . "-05-31");
                                } else {
                                    $start_date = strtotime(($current_year - 1) . "-06-01");
                                    $end_date = strtotime("$current_year-05-31");
                                }
                                $mem_q = $conn->prepare("SELECT memship_date FROM memberships WHERE faculty_id=?");
                                $mem_q->bind_param("s", $faculty_id);
                                $mem_q->execute();
                                $mem_res = $mem_q->get_result();
                                while ($r = $mem_res->fetch_assoc()) {
                                    $mem_date = strtotime($r['memship_date']);
                                    if ($mem_date >= $start_date && $mem_date <= $end_date) {
                                        $mem_score += 3;
                                    } else {
                                        $mem_score += 2;
                                    }
                                }
                                $mem_q->close();
                                $mem_score = min($mem_score, 5);

                                // Fetch current TLP score from the database
                                $current_tlp_score = 0;
                                $stmt_tlp_fetch = $conn->prepare("SELECT mark_TLP FROM final_score WHERE faculty_id = ?");
                                $stmt_tlp_fetch->bind_param("s", $faculty_id);
                                $stmt_tlp_fetch->execute();
                                $tlp_result = $stmt_tlp_fetch->get_result();
                                if ($tlp_row = $tlp_result->fetch_assoc()) {
                                    $current_tlp_score = $tlp_row['mark_TLP'];
                                }
                                $stmt_tlp_fetch->close();

                                $partA = $iat_score + $sem_score + $feed_score + $online_score + $mem_score + $current_tlp_score;

                                $check_stmt = $conn->prepare("SELECT * FROM final_score WHERE faculty_id=?");
                                $check_stmt->bind_param("s", $faculty_id);
                                $check_stmt->execute();
                                $check_res = $check_stmt->get_result();
                                if ($check_res->num_rows > 0) {
                                    $update_stmt = $conn->prepare("UPDATE final_score SET mark_iat=?, mark_sem=?, mark_feed=?, mark_onlinecourse=?, mark_mem=?, mark_TLP=?, mark_partA=? WHERE faculty_id=?");
                                    $update_stmt->bind_param("ddddddds", $iat_score, $sem_score, $feed_score, $online_score, $mem_score, $current_tlp_score, $partA, $faculty_id);
                                    $update_stmt->execute();
                                    $update_stmt->close();
                                } else {
                                    $insert_stmt = $conn->prepare("INSERT INTO final_score (faculty_id, mark_iat, mark_sem, mark_feed, mark_onlinecourse, mark_mem, mark_TLP, mark_partA) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                                    $insert_stmt->bind_param("sddddddd", $faculty_id, $iat_score, $sem_score, $feed_score, $online_score, $mem_score, $current_tlp_score, $partA);
                                    $insert_stmt->execute();
                                    $insert_stmt->close();
                                }
                                $check_stmt->close();
                                ?>
                                <div class='section card'>
                                    <h3 class='content'>Final Score for Faculty:
                                        <?php echo htmlspecialchars($faculty_id) . " - " . htmlspecialchars($name); ?>
                                    </h3>
                                    <br>
                                    <table border='1' cellspacing='0' cellpadding='5'>
                                        <tr>
                                            <th class='sno-col'>S. No</th>
                                            <th class='details'>Details</th>
                                            <th>Points Obtained</th>
                                            <th class='total-col'>Total Points</th>
                                        </tr>
                                        <tr>
                                            <td rowspan='3' class='sno-col points'>1</td>
                                            <td colspan='2'><b>Percentage of Pass in Internal Assessment Test<span
                                                        class='right-align'>(Max. 10)</span></b></td>
                                            <td rowspan='3' class='total-col'><b>
                                                    <center><?php echo round($iat_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Odd Semester<span class='right-align'>(Max. 5)</span>
                                            </td>
                                            <td class='points'><?php echo round($iat_odd_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Even Semester<span class='right-align'>(Max. 5)</span>
                                            </td>
                                            <td class='points'><?php echo round($iat_even_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td rowspan='3' class='points'>2</td>
                                            <td colspan='2'><b>Percentage of Pass in End Semester Examinations<span
                                                        class='right-align'>(Max. 20)</span></b></td>
                                            <td rowspan='3'><b>
                                                    <center><?php echo round($sem_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Odd Semester<span class='right-align'>(Max. 10)</span>
                                            </td>
                                            <td class='points'><?php echo round($sem_odd_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Even Semester<span class='right-align'>(Max. 10)</span>
                                            </td>
                                            <td class='points'><?php echo round($sem_even_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td rowspan='3' class='points'>3</td>
                                            <td colspan='2'><b>Student Feedback<span class='right-align'>(Max.
                                                        15)</span></b></td>
                                            <td rowspan='3'><b>
                                                    <center><?php echo round($feed_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Odd Semester<span class='right-align'>(Max. 7.5)</span>
                                            </td>
                                            <td class='points'><?php echo round($feed_odd_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained in Even Semester<span class='right-align'>(Max. 7.5)</span>
                                            </td>
                                            <td class='points'><?php echo round($feed_even_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td rowspan='2' class='points'>4</td>
                                            <td colspan='2'><b>Online certification courses<span class='right-align'>(Max.
                                                        25)</span><br></b>Two courses per year (mandatory)</td>
                                            <td rowspan='2'><b>
                                                    <center><?php echo round($online_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td>Points obtained during the assessment period</td>
                                            <td class='points'><?php echo round($online_score, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td class='points'>5</td>
                                            <td><b>Membership in Professional Bodies<br>[IEEE/ACM/ASME/other International/
                                                    National level Professional Societies]</b><span
                                                    class='right-align'>(Max. 5)</span><br></td>
                                            <td class='points'><?php echo round($mem_score, 2); ?></td>
                                            <td><b>
                                                    <center><?php echo round($mem_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td class='points'>6</td>
                                            <td><b>Innovations in Teaching and Learning process<span
                                                        class='right-align'>(Max. 25)</span></b></td>
                                            <td class='points'><?php echo round($current_tlp_score, 2); ?></td>
                                            <td><b>
                                                    <center><?php echo round($current_tlp_score, 2); ?></center>
                                                </b></td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td>
                                                <center><b>TOTAL (OUT OF 100)</b></center>
                                            </td>
                                            <td colspan='2'>
                                                <center><strong><b><?php echo round($partA, 2); ?></b></strong></center>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <?php
            } else {
                echo "<p class='content'>Please select a faculty from the previous page to view their details.</p>";
            }
            ?>
                    </div>
                </div>
</body>
<script>
    
    function editRow(btn) {
        const row = btn.closest('tr');
        row.querySelectorAll('span[data-field]').forEach(span => {
            const field = span.dataset.field;
            const value = span.textContent;
            const input = document.createElement('input');
            input.name = field;
            input.value = value;
            if (['iat1', 'iat2', 'sem_mark', 'feedback', 'c_weeks', 'c_hrs'].includes(field)) {
                input.type = 'number';
            } else if (field === 'memship_date') {
                input.type = 'date';
            } else {
                input.type = 'text';
            }
            span.replaceWith(input);
        });
        const editButton = row.querySelector('.edit-btn');
        editButton.innerHTML = "<i class='fas fa-save'></i>";
        editButton.title = "Save";
        editButton.onclick = () => saveRow(editButton);
    }

    function saveRow(btn) {
        const row = btn.closest('tr');
        const id = row.dataset.id;
        const type = row.dataset.type || 'assessment';
        const inputs = row.querySelectorAll('input');
        const data = {
            id,
            type,
            update: true
        };

        inputs.forEach(input => {
            data[input.name] = input.value;
        });

        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    alert('Updated successfully!');
                    location.reload();
                } else {
                    alert('Update failed: ' + res.message);
                }
            });
    }

    function deleteRow(btn) {
        if (!confirm('Are you sure you want to delete this entry?')) return;
        const row = btn.closest('tr');
        const id = row.dataset.id;
        const type = row.dataset.type || 'assessment';

        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                delete: true,
                id,
                type
            })
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    alert('Deleted successfully!');
                    location.reload();
                } else {
                    alert('Delete failed: ' + res.message);
                }
            });
    }

    function addRow(btn) {
        let type = btn.getAttribute("data-type");
        let table = btn.closest(".section").querySelector("table");
        let newRow = table.insertRow(-1);
        newRow.dataset.type = type;

        if (type === "assessment") {
            newRow.innerHTML = `
                <td><input type='text' name='Course_code'></td>
                <td><input type='text' name='Course_ctitle'></td>
                <td><input type='text' name='course_Sem' placeholder="odd/even"></td>
                <td><input type='number' name='iat1'></td>
                <td><input type='number' name='iat2'></td>
                <td><input type='number' name='sem_mark'></td>
                <td><input type='number' name='feedback'></td>
                <td><button class='action-btn' onclick='saveNewRow(this)'><i class='fas fa-save'></i></button> <button class='action-btn' onclick='this.closest("tr").remove()'><i class='fas fa-times'></i></button></td>`;
        } else if (type === "online") {
            newRow.innerHTML = `
                <td><input type='text' name='c_name'></td>
                <td><input type='text' name='c_org'></td>
                <td><input type='number' name='c_weeks'></td>
                <td><input type='number' name='c_hrs'></td>
                <td><button class='action-btn' onclick='saveNewRow(this)'><i class='fas fa-save'></i></button> <button class='action-btn' onclick='this.closest("tr").remove()'><i class='fas fa-times'></i></button></td>`;
        } else if (type === "membership") {
            newRow.innerHTML = `
                <td><input type='text' name='memname'></td>
                <td><input type='date' name='memship_date'></td>
                <td><button class='action-btn' onclick='saveNewRow(this)'><i class='fas fa-save'></i></button> <button class='action-btn' onclick='this.closest("tr").remove()'><i class='fas fa-times'></i></button></td>`;
        }
    }

    function saveNewRow(btn) {
        let row = btn.closest("tr");
        let type = row.dataset.type;
        let inputs = row.querySelectorAll("input");
        let data = {
            type: type
        };

        const urlParams = new URLSearchParams(window.location.search);
        const facultyId = urlParams.get('faculty_id');

        if (!facultyId) {
            alert("Error: Could not find Faculty ID in the URL. Please go back and select a faculty.");
            return;
        }
        data.faculty_id = facultyId;

        inputs.forEach(input => {
            data[input.name] = input.value;
        });

        // Using fetch with application/json for add_row.php too for consistency
        fetch('add_row.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
            .then(res => res.json()) // Change to .json() to parse the JSON response
            .then(data => {
                alert(data.message);
                if (data.status === 'success') {
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred. Please try again.');
            });
    }

    function updateStatus(btn, action) {
        if (!confirm(`Are you sure you want to ${action} this innovation?`)) {
            return;
        }

        const row = btn.closest('tr');
        const id = row.dataset.id;
        const type = 'innovation';

        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                id: id,
                type: type
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(`Error: ${data.message}`);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred. Please try again.');
            });
    }

    function updateTlpScore() {
        const tlpInput = document.getElementById('tlp_mark');
        const newTlpScore = tlpInput.value;
        const urlParams = new URLSearchParams(window.location.search);
        const facultyId = urlParams.get('faculty_id');

        if (newTlpScore === "" || newTlpScore === null) {
            alert("Please enter a valid TLP mark.");
            return;
        }

        if (parseFloat(newTlpScore) < 0 || parseFloat(newTlpScore) > 25) {
            alert("TLP mark must be between 0 and 25.");
            return;
        }

        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                tlp_update: true,
                faculty_id: facultyId,
                mark_TLP: newTlpScore
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(`Error: ${data.message}`);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred. Please try again.');
            });
    }

    
</script>

</html>