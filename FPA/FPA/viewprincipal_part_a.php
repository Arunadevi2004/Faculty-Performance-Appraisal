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

// Use 'faculty_id' from URL if present (for principal viewing others), otherwise default to logged-in user
$faculty_id = $_GET['faculty_id'] ?? $_SESSION['user_id'];

// Fetch the faculty name for display
$stmt_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
$stmt_name->bind_param("s", $faculty_id);
$stmt_name->execute();
$name_result = $stmt_name->get_result();
$name_row = $name_result->fetch_assoc();
$faculty_name = $name_row ? $name_row['name'] : 'Unknown Faculty';
$stmt_name->close();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Faculty Score Details - Part A</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Your existing CSS styles go here... */
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; margin: 0; padding: 0; color: #333; }
        .main-container { display: flex; min-height: 100vh; }
        .part-sidebar { width: 200px; background-color: #e9ecef; border-right: 1px solid #dee2e6; flex-shrink: 0; padding-top: 20px; }
        .part-sidebar a { display: block; padding: 15px 20px; text-decoration: none; color: #333; font-size: 16px; border-bottom: 1px solid #dee2e6; }
        .part-sidebar a:hover { background-color: #f1f3f5; }
        .part-sidebar a.active { background-color: #007bff; color: white; font-weight: bold; }
        .content-area { flex-grow: 1; padding: 20px 40px; }
        .content h1, .content h2, .content h3 { text-align: center; color: #222; margin-bottom: 15px; }
        .card { background-color: white; border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin-bottom: 25px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        table th { background-color: #007bff; color: white; }
        .logout-container { position: fixed; top: 10px; right: 20px; z-index: 1000; }
        .logout-container button { background-color: #dc3545; color: white; padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; }
        .back-button { display: inline-block; padding: 10px 15px; margin-bottom: 20px; background-color: #6c757d; color: white; text-decoration: none; border-radius: 5px; }
        .back-button i { margin-right: 8px; }
        .right-align { float: right; text-align: right; padding-right: 40px; }
        .points { text-align: center; }
    </style>
</head>
<body>
    <div class="logout-container">
        <form action="logout.php" method="post"><button type="submit">Logout</button></form>
    </div>

    <div class="main-container">
        <div class="part-sidebar">
            <a href="viewprincipal_part_a.php?faculty_id=<?php echo urlencode($faculty_id); ?>" class="active">Part A</a>
            <a href="viewprincipal_part_b.php?faculty_id=<?php echo urlencode($faculty_id); ?>">Part B</a>
            <a href="viewprincipal_part_c.php?faculty_id=<?php echo urlencode($faculty_id); ?>">Part C</a>
        </div>

        <div class="content-area">
            <a href="displayprincipal.php" class="back-button"><i class="fas fa-arrow-left"></i> Back</a>
            <h1 class='content'>Showing Details for Faculty:
                <u><?php echo htmlspecialchars($faculty_id) . " - " . htmlspecialchars($faculty_name); ?></u></h1>

            <div class="section card">
                <h2>Assessment Details</h2>
                <table>
                    <tr><th>Course Code</th><th>Title</th><th>Sem</th><th>IAT1</th><th>IAT2</th><th>Sem Mark</th><th>Feedback</th></tr>
                    <?php
                    $stmt_ad = $conn->prepare("SELECT * FROM assessment_details WHERE faculty_id = ?");
                    $stmt_ad->bind_param("s", $faculty_id);
                    $stmt_ad->execute();
                    $result_ad = $stmt_ad->get_result();
                    while ($row_ad = $result_ad->fetch_assoc()) {
                        echo "<tr><td>" . htmlspecialchars($row_ad['Course_code']) . "</td><td>" . htmlspecialchars($row_ad['Course_ctitle']) . "</td><td>" . htmlspecialchars($row_ad['course_Sem']) . "</td><td>" . htmlspecialchars($row_ad['iat1']) . "</td><td>" . htmlspecialchars($row_ad['iat2']) . "</td><td>" . htmlspecialchars($row_ad['sem_mark']) . "</td><td>" . htmlspecialchars($row_ad['feedback']) . "</td></tr>";
                    }
                    $stmt_ad->close();
                    ?>
                </table>
            </div>

            <div class='section card'>
                <h2>Online Certification Courses</h2>
                <table>
                    <tr><th>Name</th><th>Organization</th><th>Weeks</th><th>Hours</th></tr>
                    <?php
                    $stmt_oc = $conn->prepare("SELECT * FROM online_courses WHERE faculty_id = ?");
                    $stmt_oc->bind_param("s", $faculty_id);
                    $stmt_oc->execute();
                    $result_oc = $stmt_oc->get_result();
                    while ($row_oc = $result_oc->fetch_assoc()) {
                        echo "<tr><td>" . htmlspecialchars($row_oc['c_name']) . "</td><td>" . htmlspecialchars($row_oc['c_org']) . "</td><td>" . htmlspecialchars($row_oc['c_weeks']) . "</td><td>" . htmlspecialchars($row_oc['c_hrs']) . "</td></tr>";
                    }
                    $stmt_oc->close();
                    ?>
                </table>
            </div>

            <div class='section card'>
                <h2>Memberships in Professional Bodies</h2>
                <table>
                    <tr><th>Membership ID</th><th>Name</th><th>Date</th></tr>
                     <?php
                     $stmt_mem = $conn->prepare("SELECT * FROM memberships WHERE faculty_id = ?");
                     $stmt_mem->bind_param("s", $faculty_id);
                     $stmt_mem->execute();
                     $result_mem = $stmt_mem->get_result();
                     while ($row_mem = $result_mem->fetch_assoc()) {
                         echo "<tr><td>" . htmlspecialchars($row_mem['memID']) . "</td><td>" . htmlspecialchars($row_mem['memname']) . "</td><td>" . htmlspecialchars($row_mem['memship_date']) . "</td></tr>";
                     }
                     $stmt_mem->close();
                     ?>
                </table>
            </div>
            
            <div class='section card'>
                 <h3 class='content'>Innovations in Teaching and Learning process (Accepted)</h3>
                 <?php
                 $stmt_courses = $conn->prepare("SELECT DISTINCT Course_code, Course_ctitle, course_Sem FROM assessment_details WHERE faculty_id = ?");
                 $stmt_courses->bind_param("s", $faculty_id);
                 $stmt_courses->execute();
                 $coursesResult = $stmt_courses->get_result();
                 $stmt_courses->close();
                 while ($course = $coursesResult->fetch_assoc()):
                     $courseCode = $course['Course_code'];
                     $innovations = $conn->prepare("SELECT * FROM teaching_innovations WHERE faculty_id = ? AND course_code = ? AND status = 'Accepted'");
                     $innovations->bind_param("ss", $faculty_id, $courseCode);
                     $innovations->execute();
                     $innovationsResult = $innovations->get_result();
                     if ($innovationsResult->num_rows > 0):
                         ?>
                         <div class="card">
                            <p>
                                <strong>Course Code:</strong> <?= htmlspecialchars($course['Course_code']) ?><br>
                                <strong>Course Name:</strong> <?= htmlspecialchars($course['Course_ctitle']) ?><br>
                                <strong>Semester:</strong> <?= htmlspecialchars($course['course_Sem']) ?>
                            </p>
                            <table>
                                <tr><th>Activity Type</th><th>Description</th><th>Proof</th><th>Prime Author</th></tr>
                                <?php while ($irow = $innovationsResult->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($irow['activity_type']) ?></td>
                                        <td><?= htmlspecialchars($irow['description']) ?></td>
                                        <td><a href="<?= htmlspecialchars($irow['proof']) ?>" target="_blank">View</a></td>
                                        <td><?= htmlspecialchars($irow['prime_author']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </table>
                         </div>
                         <?php
                     endif;
                     $innovations->close();
                 endwhile;
                 ?>
            </div>

            <?php
            // --- Full Final Score Calculation Logic ---
            $iat_odd_total = $iat_even_total = 0;
            $iat_odd_count = $iat_even_count = 0;
            $stmt = $conn->prepare("SELECT iat1, iat2, course_sem FROM assessment_details WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $iat_q = $stmt->get_result();
            while ($r = $iat_q->fetch_assoc()) {
                if (strtolower($r['course_sem']) === 'odd') {
                    $iat_odd_total += ($r['iat1'] / 75) * 2.5 + ($r['iat2'] / 85) * 2.5;
                    $iat_odd_count++;
                } elseif (strtolower($r['course_sem']) === 'even') {
                    $iat_even_total += ($r['iat1'] / 75) * 2.5 + ($r['iat2'] / 85) * 2.5;
                    $iat_even_count++;
                }
            }
            $stmt->close();
            $iat_odd_score = $iat_odd_count ? min(($iat_odd_total / $iat_odd_count), 5) : 0;
            $iat_even_score = $iat_even_count ? min(($iat_even_total / $iat_even_count), 5) : 0;
            $iat_score = $iat_odd_score + $iat_even_score;

            $sem_odd_total = $sem_even_total = 0;
            $sem_odd_count = $sem_even_count = 0;
            $stmt = $conn->prepare("SELECT sem_mark, course_sem FROM assessment_details WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $sem_q = $stmt->get_result();
            while ($r = $sem_q->fetch_assoc()) {
                if (strtolower($r['course_sem']) === 'odd') {
                    $sem_odd_total += $r['sem_mark'];
                    $sem_odd_count++;
                } elseif (strtolower($r['course_sem']) === 'even') {
                    $sem_even_total += $r['sem_mark'];
                    $sem_even_count++;
                }
            }
            $stmt->close();
            $sem_odd_score = $sem_odd_count ? min((($sem_odd_total / $sem_odd_count) / 90) * 10, 10) : 0;
            $sem_even_score = $sem_even_count ? min((($sem_even_total / $sem_even_count) / 90) * 10, 10) : 0;
            $sem_score = $sem_odd_score + $sem_even_score;

            $feed_odd_total = $feed_even_total = 0;
            $feed_odd_count = $feed_even_count = 0;
            $stmt = $conn->prepare("SELECT feedback, course_sem FROM assessment_details WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $feed_q = $stmt->get_result();
            while ($r = $feed_q->fetch_assoc()) {
                if (strtolower($r['course_sem']) === 'odd') {
                    $feed_odd_total += $r['feedback'];
                    $feed_odd_count++;
                } elseif (strtolower($r['course_sem']) === 'even') {
                    $feed_even_total += $r['feedback'];
                    $feed_even_count++;
                }
            }
            $stmt->close();
            $feed_odd_score = $feed_odd_count ? min((($feed_odd_total / $feed_odd_count) / 80) * 7.5, 7.5) : 0;
            $feed_even_score = $feed_even_count ? min((($feed_even_total / $feed_even_count) / 80) * 7.5, 7.5) : 0;
            $feed_score = $feed_odd_score + $feed_even_score;

            $stmt = $conn->prepare("SELECT c_weeks, c_hrs FROM online_courses WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $online_q = $stmt->get_result();
            $online_score = 0;
            while ($r = $online_q->fetch_assoc()) {
                if ($r['c_weeks'] >= 8)
                    $online_score += 12.5;
                elseif ($r['c_hrs'] >= 20)
                    $online_score += 6;
            }
            $stmt->close();
            $online_score = min($online_score, 25);

            $stmt = $conn->prepare("SELECT memship_date FROM memberships WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $mem_q = $stmt->get_result();
            $mem_score = min($mem_q->num_rows * 3, 5);
            $stmt->close();

            $tlp_score = 0;
            $innovation_scores = [10, 7.5, 5, 2.5];
            $stmt = $conn->prepare("SELECT * FROM teaching_innovations WHERE faculty_id = ? AND status = 'Accepted'");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $innovations_result = $stmt->get_result();
            $accepted_count = 0;
            while ($irow = $innovations_result->fetch_assoc()) {
                if ($accepted_count < count($innovation_scores)) {
                    $tlp_score += $innovation_scores[$accepted_count];
                }
                $accepted_count++;
            }
            $stmt->close();
            $tlp_score = min($tlp_score, 25);

            $partA = $iat_score + $sem_score + $feed_score + $online_score + $mem_score + $tlp_score;

            $stmt = $conn->prepare("SELECT faculty_id FROM final_score WHERE faculty_id=?");
            $stmt->bind_param("s", $faculty_id);
            $stmt->execute();
            $check = $stmt->get_result();
            $stmt->close();

            if ($check->num_rows > 0) {
                $update_stmt = $conn->prepare("UPDATE final_score SET mark_iat=?, mark_sem=?, mark_feed=?, mark_onlinecourse=?, mark_mem=?, mark_TLP=?, mark_partA=? WHERE faculty_id=?");
                $update_stmt->bind_param("ddddddds", $iat_score, $sem_score, $feed_score, $online_score, $mem_score, $tlp_score, $partA, $faculty_id);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                $insert_stmt = $conn->prepare("INSERT INTO final_score (faculty_id, mark_iat, mark_sem, mark_feed, mark_onlinecourse, mark_mem, mark_TLP, mark_partA) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insert_stmt->bind_param("sddddddd", $faculty_id, $iat_score, $sem_score, $feed_score, $online_score, $mem_score, $tlp_score, $partA);
                $insert_stmt->execute();
                $insert_stmt->close();
            }

            // --- Full Final Score Table ---
            echo "<div class='section card content'>
                    <h3>Final Score for Part A</h3><br>
                    <table>
                        <tr><th class='sno-col'>S. No</th><th class='details'>Details</th><th>Points Obtained</th><th class='total-col'>Total Points</th></tr>
                        <tr><td rowspan='3' class='sno-col points'>1</td><td colspan='2'><b>Percentage of Pass in Internal Assessment Test<span class='right-align'>(Max. 10)</span></b></td><td rowspan='3' class='total-col'><b><center>" . round($iat_score, 2) . "</center></b></td></tr>
                        <tr><td>Points obtained in Odd Semester<span class='right-align'>(Max. 5)</span></td><td class='points'>" . round($iat_odd_score, 2) . "</td></tr>
                        <tr><td>Points obtained in Even Semester<span class='right-align'>(Max. 5)</span></td><td class='points'>" . round($iat_even_score, 2) . "</td></tr>
                        <tr><td rowspan='3' class='points'>2</td><td colspan='2'><b>Percentage of Pass in End Semester Examinations<span class='right-align'>(Max. 20)</span></b></td><td rowspan='3'><b><center>" . round($sem_score, 2) . "</center></b></td></tr>
                        <tr><td>Points obtained in Odd Semester<span class='right-align'>(Max. 10)</span></td><td class='points'>" . round($sem_odd_score, 2) . "</td></tr>
                        <tr><td>Points obtained in Even Semester<span class='right-align'>(Max. 10)</span></td><td class='points'>" . round($sem_even_score, 2) . "</td></tr>
                        <tr><td rowspan='3' class='points'>3</td><td colspan='2'><b>Student Feedback<span class='right-align'>(Max. 15)</span></b></td><td rowspan='3'><b><center>" . round($feed_score, 2) . "</center></b></td></tr>
                        <tr><td>Points obtained in Odd Semester<span class='right-align'>(Max. 7.5)</span></td><td class='points'>" . round($feed_odd_score, 2) . "</td></tr>
                        <tr><td>Points obtained in Even Semester<span class='right-align'>(Max. 7.5)</span></td><td class='points'>" . round($feed_even_score, 2) . "</td></tr>
                        <tr><td rowspan='2' class='points'>4</td><td colspan='2'><b>Online certification courses<span class='right-align'>(Max. 25)</span><br></b>Two courses per year (mandatory)</td><td rowspan='2'><b><center>" . round($online_score, 2) . "</center></b></td></tr>
                        <tr><td>Points obtained during the assessment period</td><td class='points'>" . round($online_score, 2) . "</td></tr>
                        <tr><td class='points'>5</td><td><b> Membership in Professional Bodies</b><span class='right-align'>(Max. 5)</span></td><td class='points'>" . round($mem_score, 2) . "</td><td><b><center>" . round($mem_score, 2) . "</center></b></td></tr>
                        <tr><td class='points'>6</td><td colspan='2'><b>Innovations in Teaching and Learning process</b><span class='right-align'>(Max. 25)</span></td><td class='total-col'><b><center>" . round($tlp_score, 2) . "</center></b></td></tr>
                        <tr><td></td><td><center><b>TOTAL (OUT OF 100)</b></center></td><td colspan='2' style='font-size:20px'><center><strong><b>" . round($partA, 2) . "</b></strong></center></td></tr>
                    </table>
                  </div>";
            ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>