<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$logged_in_user_id = $_SESSION['user_id'];

// Fetch the department of the logged-in user
$ja_department = '';
$stmt_ja_dept = $conn->prepare("SELECT department FROM faculty WHERE faculty_id = ?");
$stmt_ja_dept->bind_param("s", $logged_in_user_id);
$stmt_ja_dept->execute();
$ja_dept_result = $stmt_ja_dept->get_result();
if ($row = $ja_dept_result->fetch_assoc()) {
    $ja_department = $row['department'];
}
$stmt_ja_dept->close();

// Fetch all faculty for the dropdown
$faculty_sql = "SELECT DISTINCT faculty_id, name FROM faculty WHERE department = ? AND designation!='Junior Assistant'";
$stmt_faculty = $conn->prepare($faculty_sql);
$stmt_faculty->bind_param("s", $ja_department);
$stmt_faculty->execute();
$faculty_result = $stmt_faculty->get_result();

// Get selected faculty from either form submission or URL
$selected_faculty_id = $_REQUEST['faculty_id'] ?? null;

// Get current page name to set the 'active' class on the sidebar
$current_page = basename($_SERVER['PHP_SELF']);
?>

<?php include 'sidebar.php'; ?>

<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score - Part A (<?php echo htmlspecialchars($ja_department); ?>)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            color: #333;
        }

        .main-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar-nav {
            width: 200px;
            background-color: white;
            padding-top: 20px;
            flex-shrink: 0;
            border-right: 1px solid #ddd;
        }

        .sidebar-nav a {
            display: block;
            color: black;
            padding: 15px 20px;
            text-decoration: none;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .sidebar-nav a:hover {
            background-color: #e9ecef;
        }

        .sidebar-nav a.active {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }

        .content-area {
            flex-grow: 1;
            padding: 20px;
            margin-left: 60px;
            /* Adjust based on your main sidebar width */
        }

        h2,
        h3 {
            text-align: center;
            color: #222;
            margin-bottom: 15px;
        }

        form.select-faculty-form {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        form select,
        form button {
            padding: 6px 14px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        form button {
            background-color: #007bff;
            color: white;
            cursor: pointer;
            border: none;
        }

        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        table th {
            background-color: #007bff;
            color: white;
        }

        .logout-container {
            position: fixed;
            top: 10px;
            right: 20px;
            z-index: 1000;
        }

        .logout-container button {
            background-color: #dc3545;
            color: white;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .right-align {
            float: right;
            text-align: right;
            padding-right: 40px;
        }

        .points {
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post"><button type="submit">Logout</button></form>
    </div>

    <div class="main-container" id="main-content">
        <div class="sidebar-nav">
            <?php if ($selected_faculty_id): ?>
                <a href="displayja_part_a.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>" class="<?php if ($current_page == 'displayja_part_a.php')
                       echo 'active'; ?>">Part A</a>
                <a href="displayja_part_b.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>" class="<?php if ($current_page == 'displayja_part_b.php')
                       echo 'active'; ?>">Part B</a>
                <a href="displayja_part_c.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>" class="<?php if ($current_page == 'displayja_part_c.php')
                       echo 'active'; ?>">Part C</a>
            <?php else: ?>
                <a href="#" style="color: #ccc; cursor: not-allowed;">Part A</a>
                <a href="#" style="color: #ccc; cursor: not-allowed;">Part B</a>
                <a href="#" style="color: #ccc; cursor: not-allowed;">Part C</a>
            <?php endif; ?>
        </div>

        <div class="content-area">
            <h2>View Faculty Final Score (Department: <?php echo htmlspecialchars($ja_department); ?>)</h2>

            <form method="POST" action="displayja_part_a.php" class="select-faculty-form">
                <label>Select Faculty ID: </label>
                <select name="faculty_id" id="facultySelect" required onchange="this.form.submit()">
                    <option value="">-- Select --</option>
                    <?php
                    $faculty_result->data_seek(0);
                    while ($row = $faculty_result->fetch_assoc()): ?>
                        <option value="<?php echo $row['faculty_id']; ?>" <?php if ($selected_faculty_id == $row['faculty_id'])
                               echo 'selected'; ?>>
                            <?php echo $row['faculty_id'] . ' - ' . strtoupper($row['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">View Details</button>
            </form>

            <?php if ($selected_faculty_id):
                $faculty_id = $selected_faculty_id;
                $name_res = $conn->query("SELECT name FROM faculty WHERE faculty_id='$faculty_id'");
                $name_row = $name_res->fetch_assoc();
                $name = $name_row ? $name_row['name'] : '';

                // Permission check
                $verify_faculty_dept_sql = "SELECT faculty_id FROM faculty WHERE faculty_id = ? AND department = ?";
                $stmt_verify = $conn->prepare($verify_faculty_dept_sql);
                $stmt_verify->bind_param("ss", $faculty_id, $ja_department);
                $stmt_verify->execute();
                if ($stmt_verify->get_result()->num_rows === 0) {
                    echo "<p style='color: red; text-align:center;'>Error: You do not have permission to view this faculty.</p>";
                    exit;
                }
                $stmt_verify->close();

                echo "<h3>Showing Details for Faculty: <u>$faculty_id - $name</u></h3>";

                // --- ASSESSMENT DETAILS ---
                echo "<div class='card'><h3>Assessment Details</h3>";
                $res = $conn->query("SELECT * FROM assessment_details WHERE faculty_id='$faculty_id'");
                if ($res->num_rows > 0) {
                    echo "<table><tr><th>Course Code</th><th>Title</th><th>Sem</th><th>IAT1</th><th>IAT2</th><th>Sem Mark</th><th>Feedback</th></tr>";
                    while ($row = $res->fetch_assoc()) {
                        echo "<tr><td>{$row['Course_code']}</td><td>{$row['Course_ctitle']}</td><td>{$row['course_Sem']}</td><td>{$row['iat1']}</td><td>{$row['iat2']}</td><td>{$row['sem_mark']}</td><td>{$row['feedback']}</td></tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No assessment data found.</p>";
                }
                echo "</div>";

                // --- ONLINE COURSES ---
                echo "<div class='card'><h3>Online Courses</h3>";
                $res = $conn->query("SELECT * FROM online_courses WHERE faculty_id='$faculty_id'");
                if ($res->num_rows > 0) {
                    echo "<table><tr><th>Name</th><th>Organization</th><th>Weeks</th><th>Hours</th></tr>";
                    while ($row = $res->fetch_assoc()) {
                        echo "<tr><td>{$row['c_name']}</td><td>{$row['c_org']}</td><td>{$row['c_weeks']}</td><td>{$row['c_hrs']}</td></tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No online course data found.</p>";
                }
                echo "</div>";

                // --- MEMBERSHIPS ---
                echo "<div class='card'><h3>Memberships</h3>";
                $res = $conn->query("SELECT * FROM memberships WHERE faculty_id='$faculty_id'");
                if ($res->num_rows > 0) {
                    echo "<table><tr><th>ID</th><th>Name</th><th>Date</th></tr>";
                    while ($row = $res->fetch_assoc()) {
                        echo "<tr><td>{$row['memID']}</td><td>{$row['memname']}</td><td>{$row['memship_date']}</td></tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No membership data found.</p>";
                }
                echo "</div>";

                // --- INNOVATIONS ---
                echo "<div class='card'><h3>Innovations in Teaching</h3>";
                $res = $conn->query("SELECT * FROM teaching_innovations WHERE faculty_id='$faculty_id' AND status='Accepted'");
                if ($res->num_rows > 0) {
                    echo "<table><tr><th>Course Code</th><th>Activity</th><th>Description</th><th>Proof</th><th>Prime Author</th></tr>";
                    while ($row = $res->fetch_assoc()) {
                        echo "<tr><td>{$row['course_code']}</td><td>{$row['activity_type']}</td><td>{$row['description']}</td><td><a href='{$row['proof']}' target='_blank'>View</a></td><td>{$row['prime_author']}</td></tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No accepted innovations found.</p>";
                }
                echo "</div>";

                // --- FINAL SCORE CALCULATION & DISPLAY ---
                $final_score_query = $conn->query("SELECT * FROM final_score WHERE faculty_id='$faculty_id'");
                $final_score_row = $final_score_query->fetch_assoc();
                $iat_score = $final_score_row['mark_iat'] ?? 0;
                $sem_score = $final_score_row['mark_sem'] ?? 0;
                $feed_score = $final_score_row['mark_feed'] ?? 0;
                $online_score = $final_score_row['mark_onlinecourse'] ?? 0;
                $mem_score = $final_score_row['mark_mem'] ?? 0;
                $tlp_score = $final_score_row['mark_TLP'] ?? 0;
                $partA = $final_score_row['mark_partA'] ?? 0;

                $iat_odd_score = $iat_even_score = 0;
                $sem_odd_score = $sem_even_score = 0;
                $feed_odd_score = $feed_even_score = 0;

                $detailed_query = $conn->query("SELECT * FROM assessment_details WHERE faculty_id='$faculty_id'");
                while ($r = $detailed_query->fetch_assoc()) {
                    $sem = strtolower($r['course_Sem']);
                    if ($sem === 'odd') {
                        $iat_odd_score += ($r['iat1'] / 75) * 2.5 + ($r['iat2'] / 85) * 2.5;
                        $sem_odd_score += ($r['sem_mark'] / 90) * 10;
                        $feed_odd_score += ($r['feedback'] / 80) * 7.5;
                    } elseif ($sem === 'even') {
                        $iat_even_score += ($r['iat1'] / 75) * 2.5 + ($r['iat2'] / 85) * 2.5;
                        $sem_even_score += ($r['sem_mark'] / 90) * 10;
                        $feed_even_score += ($r['feedback'] / 80) * 7.5;
                    }
                }
                $iat_odd_score = min($iat_odd_score, 5);
                $iat_even_score = min($iat_even_score, 5);
                $sem_odd_score = min($sem_odd_score, 10);
                $sem_even_score = min($sem_even_score, 10);
                $feed_odd_score = min($feed_odd_score, 7.5);
                $feed_even_score = min($feed_even_score, 7.5);

                echo "<div class='section card content'>
                    <h3>Final Score for Faculty: $faculty_id - $name</h3><br>
                    <table border='1' cellspacing='0' cellpadding='5'>
                            <tr>
                                <th class='sno-col' style='width: 5%;'>S. No</th>
                                <th class='details' style='width: 55%;'>Details</th>
                                <th style='width: 20%;'>Points Obtained</th>
                                <th class='total-col' style='width: 10%;'>Total Points</th>
                            </tr>
                            <tr>
                                <td rowspan='3' class='sno-col points'>1</td>
                                <td colspan='2' ><b>Percentage of Pass in Internal Assessment Test<span class='right-align'>(Max. 10)</span></b></td>
                                <td rowspan='3' class='total-col'><b><center>" . round($iat_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td>Points obtained in Odd Semester<span class='right-align'>(Max. 5)</span></td>
                                <td class='points'>" . round($iat_odd_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td>Points obtained in Even Semester<span class='right-align'>(Max. 5)</span></td>
                                <td class='points'>" . round($iat_even_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td rowspan='3' class='points'>2</td>
                                <td colspan='2'><b>Percentage of Pass in End Semester Examinations<span class='right-align'>(Max. 20)</span></b></td>
                                <td rowspan='3'><b><center>" . round($sem_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td>Points obtained in Odd Semester<span class='right-align'>(Max. 10)</span></td>
                                <td class='points'>" . round($sem_odd_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td>Points obtained in Even Semester<span class='right-align'>(Max. 10)</span></td>
                                <td class='points'>" . round($sem_even_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td rowspan='3' class='points'>3</td>
                                <td colspan='2'><b>Student Feedback<span class='right-align'>(Max. 15)</span></b></td>
                                <td rowspan='3'><b><center>" . round($feed_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td>Points obtained in Odd Semester<span class='right-align'>(Max. 7.5)</span></td>
                                <td class='points'>" . round($feed_odd_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td>Points obtained in Even Semester<span class='right-align'>(Max. 7.5)</span></td>
                                <td class='points'>" . round($feed_even_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td rowspan='2' class='points'>4</td>
                                <td colspan='2'><b>Online certification courses<span class='right-align'>(Max. 25)</span><br></b>Two courses per year (mandatory)</td>
                                <td rowspan='2'><b><center>" . round($online_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td>Points obtained during the assessment period</td>
                                <td class='points'>" . round($online_score, 2) . "</td>
                            </tr>
                            <tr>
                                <td class='points'>5</td>
                                <td><b> Membership in Professional Bodies <br>[IEEE/ACM/ASME/other International/ National level Professional Societies]</b><span class='right-align'>(Max. 5)</span><br></td>
                                <td class='points'>" . round($mem_score, 2) . "</td>
                                <td><b><center>" . round($mem_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td class='points'>6</td>
                                <td><b>Innovations in Teaching and Learning process: preparation of E Learning content/<br>Assessment Tools in the form of MCQs; Rubrics, etc.,<br>/Manuals/Monogram/Charts etc.,</b></td>
                                <td class='points'>" . round($tlp_score, 2) . "</td>
                                <td><b><center>" . round($tlp_score, 2) . "</center></b></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td><center><b>TOTAL (OUT OF 100)</b></center></td>
                                <td colspan='2' style='font-size:20px'><center><strong><b>" . round($partA, 2) . "</b></strong></center></td>
                            </tr>
                        </table>
                </div>";
                ?>
            <?php else: ?>
                <p style='text-align:center; font-size: 1.1em;'>Please select a faculty member to view their details.</p>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>