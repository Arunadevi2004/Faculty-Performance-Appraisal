<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();
include 'db.php'; // Make sure this file exists and connects to your database

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_GET['faculty_id'] ?? $_SESSION['user_id'];

$stmt_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
$stmt_name->bind_param("s", $user_id);
$stmt_name->execute();
$name_result = $stmt_name->get_result();
$faculty_name = $name_result->fetch_assoc()['name'] ?? 'Unknown Faculty';
$stmt_name->close();

$_SESSION['faculty_name'] = $faculty_name;
?>

<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* === Global Page Styling === */
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        /* === Main container layout === */
        .main-container {
            display: flex;
            min-height: 100vh; /* Ensures the page is at least full height */
        }
        
        /* === Sidebar Styling === */
        .sidebar {
            width: 250px;
            background-color: #fff;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            position: fixed; /* Make the sidebar fixed */
            top: 0; /* Align to the top of the viewport */
            left: 0; /* Align to the left of the viewport */
            height: 100vh; /* Make it full height */
            z-index: 100; /* Ensure it stays on top of other content */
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

        /* === Main content area === */
        .content-area {
            margin-left: 290px; /* Adjust this to be wider than the sidebar to prevent content overlap */
            flex-grow: 1;
            padding: 20px 40px;
        }

        /* === Page Heading === */
        h1, h2, h3 {
            text-align: center;
            color: #222;
            margin-bottom: 15px;
        }

        /* === Form Styling === */
        form {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        form label {
            font-weight: bold;
        }

        form select,
        form button {
            padding: 6px 14px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        form select {
            background-color: #fff;
        }

        form button {
            background-color: #007bff;
            color: white;
            cursor: pointer;
            border: none;
            transition: background 0.3s ease;
        }

        form button:hover {
            background-color: #0056b3;
        }

        /* === Card Sections === */
        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            text-align: left;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
            margin-left: 0;
        }

        /* === Table Styling === */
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

        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        table tr:hover {
            background-color: #eef6ff;
        }
        
        .logout-container {
            position: fixed; /* Changed to fixed */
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

        .logout-container button:hover {
            background-color: #c82333;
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

        .edit-btn,
        .delete-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        .add-innovation-form {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 15px;
            padding: 15px;
            background-color: #e9f0f6;
            border-radius: 8px;
            border: 1px solid #cce0f0;
        }

        .add-innovation-form input[type="text"],
        .add-innovation-form input[type="url"],
        .add-innovation-form select {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            flex-grow: 1;
            box-sizing: border-box;
        }

        .add-innovation-form button[type="submit"] {
            padding: 8px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
            flex-shrink: 0;
        }

        .add-innovation-form button[type="submit"]:hover {
            background-color: #0056b3;
        }

        .edit-innovation-form {
            display: contents;
        }

        .edit-innovation-form > td {
            padding: 0;
            border: none;
        }
        
        .right-align { float: right; text-align: right; padding-right: 40px; }
        .points { text-align:center; }
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post">
            <button type="submit">Logout</button>
        </form>
    </div>

    <div class="main-container">
        <div class="sidebar">
            <a href="displayfaculty.php?faculty_id=<?php echo urlencode($user_id); ?>"
                class="<?php if ($current_page == 'displayfaculty.php')
                    echo 'active'; ?>">Part A</a>
            <a href="displayfacultypartb.php?faculty_id=<?php echo urlencode($user_id); ?>"
                class="<?php if ($current_page == 'displayfacultypartb.php')
                    echo 'active'; ?>">Part B</a>
            <a href="displayfacultypartc.php?faculty_id=<?php echo urlencode($user_id); ?>"
                class="<?php if ($current_page == 'displayfacultypartc.php')
                    echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <h1 style="text-align: center">Welcome, <?php echo htmlspecialchars($faculty_name) . " - " . htmlspecialchars($user_id) . "!"; ?></h1>

            <div id="part-a-content">
                <div class="card">
                    <h2>Assessment Details</h2>
                    <table>
                        <tr>
                            <th>Course Code</th>
                            <th>Title</th>
                            <th>Sem</th>
                            <th>IAT1</th>
                            <th>IAT2</th>
                            <th>Sem Mark</th>
                            <th>Feedback</th>
                        </tr>
                        <?php
                        $sql = "SELECT * FROM assessment_details WHERE faculty_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['Course_code']}</td>
                                <td>{$row['Course_ctitle']}</td>
                                <td>{$row['course_Sem']}</td>
                                <td>{$row['iat1']}</td>
                                <td>{$row['iat2']}</td>
                                <td>{$row['sem_mark']}</td>
                                <td>{$row['feedback']}</td>
                            </tr>";
                        }
                        $stmt->close();
                        ?>
                    </table>
                </div>
                <div class="card">
                    <h2>Online Certification Courses</h2>
                    <table>
                        <tr>
                            <th>Name</th>
                            <th>Organization</th>
                            <th>Weeks</th>
                            <th>Hours</th>
                        </tr>
                        <?php
                        $sql = "SELECT * FROM online_courses WHERE faculty_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['c_name']}</td>
                                <td>{$row['c_org']}</td>
                                <td>{$row['c_weeks']}</td>
                                <td>{$row['c_hrs']}</td>
                            </tr>";
                        }
                        $stmt->close();
                        ?>
                    </table>
                </div>
                <div class="card">
                    <h2>Memberships in Professional Bodies</h2>
                    <table>
                        <tr>
                            <th>Membership ID</th>
                            <th>Name</th>
                            <th>Date</th>
                        </tr>
                        <?php
                        $sql = "SELECT * FROM memberships WHERE faculty_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['memID']}</td>
                                <td>{$row['memname']}</td>
                                <td>{$row['memship_date']}</td>
                            </tr>";
                        }
                        $stmt->close();
                        ?>
                    </table>
                </div>

                <h2>Innovations in Teaching and Learning process</h2>
                <div>
                    <?php
                    $sql = "SELECT DISTINCT Course_code, Course_ctitle, course_Sem FROM assessment_details WHERE faculty_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $user_id);
                    $stmt->execute();
                    $coursesResult = $stmt->get_result();

                    while ($course = $coursesResult->fetch_assoc()):
                        $courseCode = $course['Course_code'];
                        $courseTitle = $course['Course_ctitle'];
                        $courseSem = $course['course_Sem'];

                        $innovations = $conn->prepare("SELECT * FROM teaching_innovations WHERE faculty_id = ? AND course_code = ?");
                        $innovations->bind_param("ss", $user_id, $courseCode);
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
                                    <tr data-id="<?= $irow['s_no'] ?>" data-course="<?= $courseCode ?>">
                                        <td><span class="span-activity"><?= htmlspecialchars($irow['activity_type']) ?></span>
                                        </td>
                                        <td><span class="span-description"><?= htmlspecialchars($irow['description']) ?></span>
                                        </td>
                                        <td><a href="<?= htmlspecialchars($irow['proof']) ?>" target="_blank">View</a></td>
                                        <td><span class="span-prime"><?= htmlspecialchars($irow['prime_author']) ?></span></td>
                                        <td><span
                                                class="status-badge <?= strtolower($irow['status']) ?>"><?= htmlspecialchars($irow['status']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($irow['status'] !== 'Accepted'): ?>
                                                <button class="action-btn edit-btn"><i class='fas fa-edit'
                                                        style='color:black;'></i></button>
                                                <button class="action-btn delete-btn"><i class='fas fa-trash-alt'
                                                        style='color:black;'></i></button>
                                            <?php else: ?>
                                                <span style='color:green;'>Finalized</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </table>

                            <button onclick="toggleForm('form-<?= $courseCode ?>')"
                                style="margin-top:10px; background-color:#007bff;color:white;">+ Add </button>

                            <form id="form-<?= $courseCode ?>" class="add-innovation-form" method="post"
                                style="display:none;">
                                <input type="hidden" name="add_course_code" value="<?= $courseCode ?>">
                                <select name="add_activity_type" required>
                                    <option value="">--Select Activity--</option>
                                    <option value="LMS">LMS</option>
                                    <option value="NPTEL/ SWAYAM/ Online course Material">NPTEL/ SWAYAM/ Online course
                                        Material
                                    </option>
                                    <option value="E-Content">E-Content</option>
                                    <option value="Video Lecture">Video Lecture</option>
                                    <option value="Assessment">Assessment</option>
                                    <option value="Innovation Practices">Innovation Practices</option>
                                    <option value="Lab Manual">Lab Manual</option>
                                    <option value="Monographs/Charts">Monographs/Charts</option>
                                    <option value="Others">Others</option>
                                </select>
                                <input type="text" name="add_description" placeholder="Description" required>
                                <input type="url" name="add_evidence" placeholder="External Link" required>
                                <select name="add_prime_author">
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                                <button type="submit" name="submit_innovation">Submit</button>
                            </form>
                        </div>
                    <?php endwhile;
                    $stmt->close();
                    ?>
                </div>

                <?php
                // --- Final Score Calculation and Display ---
                $faculty_id = $user_id;
                $iat_odd_total = $iat_even_total = 0;
                $iat_odd_count = $iat_even_count = 0;
                $iat_q = $conn->query("SELECT iat1, iat2, course_sem FROM assessment_details WHERE faculty_id='$faculty_id'");
                while ($r = $iat_q->fetch_assoc()) {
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
                $iat_odd_score = $iat_odd_count ? min(($iat_odd_total / $iat_odd_count), 5) : 0;
                $iat_even_score = $iat_even_count ? min(($iat_even_total / $iat_even_count), 5) : 0;
                $iat_score = $iat_odd_score + $iat_even_score;

                $sem_odd_total = $sem_even_total = 0;
                $sem_odd_count = $sem_even_count = 0;
                $sem_q = $conn->query("SELECT sem_mark, course_sem FROM assessment_details WHERE faculty_id='$faculty_id'");
                while ($r = $sem_q->fetch_assoc()) {
                    $sem = strtolower($r['course_sem']);
                    if ($sem === 'odd') {
                        $sem_odd_total += $r['sem_mark'];
                        $sem_odd_count++;
                    } elseif ($sem === 'even') {
                        $sem_even_total += $r['sem_mark'];
                        $sem_even_count++;
                    }
                }
                $sem_odd_score = $sem_odd_count ? min((($sem_odd_total / $sem_odd_count) / 90) * 10, 10) : 0;
                $sem_even_score = $sem_even_count ? min((($sem_even_total / $sem_even_count) / 90) * 10, 10) : 0;
                $sem_score = $sem_odd_score + $sem_even_score;

                $feed_odd_total = $feed_even_total = 0;
                $feed_odd_count = $feed_even_count = 0;
                $feed_q = $conn->query("SELECT feedback, course_sem FROM assessment_details WHERE faculty_id='$faculty_id'");
                while ($r = $feed_q->fetch_assoc()) {
                    $sem = strtolower($r['course_sem']);
                    if ($sem === 'odd') {
                        $feed_odd_total += $r['feedback'];
                        $feed_odd_count++;
                    } elseif ($sem === 'even') {
                        $feed_even_total += $r['feedback'];
                        $feed_even_count++;
                    }
                }
                $feed_odd_score = $feed_odd_count ? min((($feed_odd_total / $feed_odd_count) / 80) * 7.5, 7.5) : 0;
                $feed_even_score = $feed_even_count ? min((($feed_even_total / $feed_even_count) / 80) * 7.5, 7.5) : 0;
                $feed_score = $feed_odd_score + $feed_even_score;

                $online_q = $conn->query("SELECT c_weeks, c_hrs FROM online_courses WHERE faculty_id='$faculty_id'");
                $online_score = 0;
                while ($r = $online_q->fetch_assoc()) {
                    if ($r['c_weeks'] >= 8) {
                        $online_score += 12.5;
                    } elseif ($r['c_hrs'] >= 20) {
                        $online_score += 6;
                    }
                }
                if ($online_score > 25)
                    $online_score = 25;

                $today = date('Y-m-d');
                $current_year = date('Y');
                $current_month = date('n');

                if ($current_month >= 6) {
                    $start_date = strtotime("$current_year-06-01");
                    $end_date = strtotime(($current_year + 1) . "-05-31");
                } else {
                    $start_date = strtotime(($current_year - 1) . "-06-01");
                    $end_date = strtotime("$current_year-05-31");
                }

                $mem_q = $conn->query("SELECT memship_date FROM memberships WHERE faculty_id='$faculty_id'");
                $mem_score = 0;
                while ($r = $mem_q->fetch_assoc()) {
                    $mem_date = strtotime($r['memship_date']);
                    if ($mem_date >= $start_date && $mem_date <= $end_date) {
                        $mem_score += 3;
                    } else {
                        $mem_score += 2;
                    }
                }
                if ($mem_score > 5)
                    $mem_score = 5;

                // Fetch the mark_TLP from the database
                $tlp_score = 0;
                $stmt_tlp = $conn->prepare("SELECT mark_TLP FROM final_score WHERE faculty_id = ?");
                $stmt_tlp->bind_param("s", $faculty_id);
                $stmt_tlp->execute();
                $tlp_result = $stmt_tlp->get_result();
                if ($tlp_row = $tlp_result->fetch_assoc()) {
                    $tlp_score = $tlp_row['mark_TLP'];
                }
                $stmt_tlp->close();

                $partA = $iat_score + $sem_score + $feed_score + $online_score + $mem_score + $tlp_score;

                $check = $conn->query("SELECT * FROM final_score WHERE faculty_id='$faculty_id'");
                if ($check->num_rows > 0) {
                    $conn->query("UPDATE final_score SET
                        mark_iat=$iat_score, mark_sem=$sem_score, mark_feed=$feed_score,
                        mark_onlinecourse=$online_score, mark_mem=$mem_score, mark_TLP=$tlp_score, mark_partA=$partA
                        WHERE faculty_id='$faculty_id'");
                } else {
                    $conn->query("INSERT INTO final_score
                        (faculty_id, mark_iat, mark_sem, mark_feed, mark_onlinecourse, mark_mem, mark_TLP, mark_partA)
                        VALUES
                        ('$faculty_id', $iat_score, $sem_score, $feed_score, $online_score, $mem_score, $tlp_score, $partA)");
                }
                
                ?>

                <?php
                echo "
                <style>
                    .right-align { float: right; text-align: right; padding-right: 40px; }
                    .points{ text-align:center; }
                </style>
                <div class='section card' class='content'>
                    <h3 class='content'>Final Score for Faculty: {$faculty_id} - {$faculty_name}</h3><br>
                    <table border='1' cellspacing='0' cellpadding='5' >
                        <tr>
                            <th class='sno-col'>S. No</th>
                            <th class='details'>Details</th>
                            <th>Points Obtained</th>
                            <th class='total-col'>Total Points</th>
                        </tr>
                        <tr>
                            <td rowspan='3' class='sno-col points'>1</td>
                            <td colspan='2' ><b>Percentage of Pass in Internal Assessment Test
                            <span class='right-align'>(Max. 10)</span></b></td>
                            
                            <td rowspan='3'  class='total-col'><b><center>" . round($iat_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                            <td>Points obtained in Odd Semester
                            <span class='right-align'>(Max. 5)</span></td>
                            <td class='points'>" . round($iat_odd_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td>Points obtained in Even Semester
                            <span class='right-align'>(Max. 5)</span></td>
                            <td class='points'>" . round($iat_even_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td rowspan='3' class='points'>2</td>
                            <td colspan='2'><b>Percentage of Pass in End Semester Examinations
                            <span class='right-align'>(Max. 20)</span></b></td>
                            <td rowspan='3'><b><center>" . round($sem_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                            <td>
                            Points obtained in Odd Semester
                            <span class='right-align'>(Max. 10)</span>
                            </td>
                            <td class='points'>" . round($sem_odd_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td>Points obtained in Even Semester
                            <span class='right-align'>(Max. 10)</span>
                            </td>
                            <td class='points'>" . round($sem_even_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td rowspan='3' class='points'>3</td>
                            <td colspan='2'><b>Student Feedback
                            <span class='right-align'>(Max. 15)</span></b></td>
                            <td rowspan='3'><b><center>" . round($feed_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                            <td>Points obtained in Odd Semester
                            <span class='right-align'>(Max. 7.5)</span></td>
                            <td class='points'>" . round($feed_odd_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td>Points obtained in Even Semester
                            <span class='right-align'>(Max. 7.5)</span></td>
                            <td class='points'>" . round($feed_even_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td rowspan='2' class='points'>4</td>
                            <td colspan='2'><b>Online certification courses
                            <span class='right-align'>(Max. 25)</span><br></b>Two courses per year (mandatory)</td>
                            <td rowspan='2'><b><center>" . round($online_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                            <td>
                            Points obtained during the assessment period
                            </td>  <td class='points'>" . round($online_score, 2) . "</td>
                        </tr>
                        <tr>
                            <td class='points'>5</td>
                            <td><b> Membership in Professional Bodies <br>[IEEE/ACM/ASME/other International/ National
                            level Professional Societies]</b>
                            <span class='right-align'>(Max. 5)</span><br></td>
                            <td class='points'>" . round($mem_score, 2) . "</td>
                            <td><b><center>" . round($mem_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                            <td class='points'>6</td>
                            <td colspan='2'><b>Innovations in Teaching and Learning process: preparation of E Learning<span class='right-align'>(Max. 25)</span>
                            content/<br>Assessment Tools in the form of MCQs; Rubrics, etc.,
                            /Manuals/Monogram/Charts etc.,
                            </b></td>
                            <td class='total-col'><b><center>" . round($tlp_score, 2) . "</center></b></td>
                        </tr>
                        <tr>
                        <td></td>
                        <td><center><b>TOTAL (OUT OF 100)</b></center></td>
                        <td colspan='2' style='fontsize='50px''><center><strong><b>" . round($partA, 2) . "</b></strong></center></td>
                        </tr>
                    </table>
                </div>
                ";
                ?>
            </div>

            
        </div>
    </div>
    <?php
    $conn->close();
    ?>
</body>
<script>
    const activityOptions = `
    <option value="LMS">LMS</option>
    <option value="NPTEL/ SWAYAM/ Online course Material">NPTEL/ SWAYAM/ Online course Material</option>
    <option value="E-Content">E-Content</option>
    <option value="Video Lecture">Video Lecture</option>
    <option value="Assessment">Assessment</option>
    <option value="Innovation Practices">Innovation Practices</option>
    <option value="Lab Manual">Lab Manual</option>
    <option value="Monographs/Charts">Monographs/Charts</option>
    <option value="Others">Others</option>
`;

    // Function to show/hide content sections
    function showSection(sectionId, element) {
        // Hide all content sections
        const sections = document.querySelectorAll('.content-area > div');
        sections.forEach(section => {
            section.style.display = 'none';
        });

        // Show the selected section
        document.getElementById(sectionId).style.display = 'block';

        // Update active class on sidebar links
        const sidebarLinks = document.querySelectorAll('.sidebar a');
        sidebarLinks.forEach(link => {
            link.classList.remove('active');
        });
        element.classList.add('active');
    }

    // Use event delegation for all form submissions
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.classList.contains('add-innovation-form') || form.classList.contains('edit-innovation-form')) {
            e.preventDefault();
            const formData = new FormData(form);

            fetch('process_innovation.php', {
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        window.location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('An error occurred. Please try again.');
                });
        }
    });

    // Use event delegation for all button clicks (edit/delete)
    document.addEventListener('click', function (e) {
        const editButton = e.target.closest('.edit-btn');
        const deleteButton = e.target.closest('.delete-btn');

        if (editButton) {
            e.preventDefault();
            const row = editButton.closest('tr');
            const s_no = row.dataset.id;
            const cells = row.querySelectorAll('td');

            // Store the current values
            const activity = cells[0].querySelector('.span-activity').innerText;
            const desc = cells[1].querySelector('.span-description').innerText;
            const proofElement = cells[2].querySelector('a');
            const proof = proofElement ? proofElement.href : '';
            const prime = cells[3].querySelector('.span-prime').innerText;

            // This is the new, corrected HTML structure for the editable row
            const newHtml = `
            <td colspan="6">
                <form class="edit-innovation-form">
                    <table style="width:100%; border-collapse: collapse;">
                        <tr>
                            <td>
                                <select name="edit_activity_type" required>
                                    ${activityOptions.replace(`value="${activity}"`, `value="${activity}" selected`)}
                                </select>
                            </td>
                            <td><input type="text" name="edit_description" value="${desc}" required></td>
                            <td><input type="url" name="edit_proof" value="${proof}" required></td>
                            <td>
                                <select name="edit_prime_author">
                                    <option value="Yes" ${prime === 'Yes' ? 'selected' : ''}>Yes</option>
                                    <option value="No" ${prime === 'No' ? 'selected' : ''}>No</option>
                                </select>
                            </td>
                            <td><span class="status-badge pending">Pending</span></td>
                            <td>
                                <button type="submit" class="action-btn save-btn"><i class='fas fa-save' style='color:black;'></i></button>
                                <button type="button" class="action-btn cancel-btn" onclick="window.location.reload()"><i class='fas fa-times' style='color:black;'></i></button>
                                <input type="hidden" name="edit_id" value="${s_no}">
                                <input type="hidden" name="faculty_id" value="<?php echo htmlspecialchars($user_id); ?>">
                            </td>
                        </tr>
                    </table>
                </form>
            </td>
        `;

            row.innerHTML = newHtml;

        }

        if (deleteButton) {
            e.preventDefault();
            const row = deleteButton.closest('tr');
            const s_no = row.dataset.id;
            handleDelete(s_no);
        }
    });

    function handleDelete(s_no) {
        if (confirm('Are you sure you want to delete this record?')) {
            const formData = new FormData();
            formData.append('delete_id', s_no);

            fetch('process_innovation.php', {
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    alert(data.message);
                    if (data.success) window.location.reload();
                })
                .catch(error => console.error('Fetch error:', error));
        }
    }

    window.toggleForm = function (id) {
        const f = document.getElementById(id);
        f.style.display = f.style.display === 'none' ? 'flex' : 'none';
    }
    
    // Set active sidebar link on page load
    document.addEventListener('DOMContentLoaded', () => {
        showSection('part-a-content', document.querySelector('.sidebar a'));
    });
</script>

</html>