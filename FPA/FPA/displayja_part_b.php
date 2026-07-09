<?php
// --- SESSION AND DATABASE SETUP ---
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();
include 'db.php'; // Your database connection
// --- NEW: Check sidebar state from the session to prevent flash ---
$body_class = '';
if (isset($_SESSION['sidebar_collapsed']) && $_SESSION['sidebar_collapsed'] === true) {
    $body_class = 'sidebar-collapsed';
}
// -----------------------------------------------------------------
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get the faculty_id from the URL to display their data
$selected_fid = $_REQUEST['faculty_id'] ?? null;

if (!$selected_fid) {
    die("No faculty ID was provided to view.");
}

// Fetch the name of the faculty being viewed for the header
$stmt_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
$stmt_name->bind_param("s", $selected_fid);
$stmt_name->execute();
$name_result = $stmt_name->get_result();
$faculty_name = $name_result->fetch_assoc()['name'] ?? 'Unknown Faculty';
$stmt_name->close();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score - Part B (<?php echo htmlspecialchars($faculty_name); ?>)</title>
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
            margin-left: 250px;
            transition: margin-left 0.3s ease-in-out;
        }

        body.sidebar-collapsed .main-container {
            margin-left: 80px;
        }

        .sidebar-nav {
            width: 200px;
            background-color: #ffffff;
            padding-top: 20px;
            flex-shrink: 0;
            border-right: 1px solid #ddd;
            min-height: 100vh;
        }

        .sidebar-nav a {
            display: block;
            color: #333;
            padding: 15px 20px;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .sidebar-nav a:hover {
            background-color: #e9ecef;
        }

        .sidebar-nav a.active {
            background-color: #007bff;
            color: white;
            
        }

        .content-area {
            flex-grow: 1;
            padding: 20px 40px;
        }

        h1,
        h4 {
            color: #222;
            margin-bottom: 15px;
        }

        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 12px;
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
            z-index: 1050;
        }

        .logout-container button {
            background-color: #dc3545;
            color: white;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
    </style>
</head>

<body class="<?php echo $body_class; ?>">
    <div class="logout-container">
        <form action="logout.php" method="post"><button type="submit">Logout</button></form>
    </div>

    <?php include 'sidebar.php'; ?>

    <div class="main-container" id="main-content">
        <div class="sidebar-nav">
            <a href="displayja_part_a.php?faculty_id=<?php echo urlencode($selected_fid); ?>"
                class="<?php if ($current_page == 'displayja_part_a.php')
                    echo 'active'; ?>">Part A</a>
            <a href="displayja_part_b.php?faculty_id=<?php echo urlencode($selected_fid); ?>"
                class="<?php if ($current_page == 'displayja_part_b.php')
                    echo 'active'; ?>">Part B</a>
            <a href="displayja_part_c.php?faculty_id=<?php echo urlencode($selected_fid); ?>"
                class="<?php if ($current_page == 'displayja_part_c.php')
                    echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <h1>Viewing: <?php echo htmlspecialchars($faculty_name) . " (" . htmlspecialchars($selected_fid) . ")"; ?>
            </h1>

            <div id="part-b-content">

                <div class="card">
                    <div class="card-header">
                        <h4>Patents</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Application No.</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                                <th>Inventors</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $patent_sql = "SELECT title, application_number, filed_date, status, inventors FROM patents WHERE faculty_id = ?";
                            $p_stmt = $conn->prepare($patent_sql);
                            $p_stmt->bind_param("s", $selected_fid);
                            $p_stmt->execute();
                            $p_result = $p_stmt->get_result();
                            if ($p_result->num_rows > 0) {
                                while ($row = $p_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($row['title']) . "</td><td>" . htmlspecialchars($row['application_number']) . "</td><td>" . htmlspecialchars($row['filed_date']) . "</td><td>" . htmlspecialchars($row['status']) . "</td><td>" . str_replace(',', ',<br>', htmlspecialchars($row['inventors'])) . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No patents found.</td></tr>";
                            }
                            $p_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Copyrights</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Diary No.</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                                <th>Applicants</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $copyright_sql = "SELECT title_of_copyright, diary_number, filed_date, status, applicants FROM copyrights WHERE faculty_id = ?";
                            $c_stmt = $conn->prepare($copyright_sql);
                            $c_stmt->bind_param("s", $selected_fid);
                            $c_stmt->execute();
                            $c_result = $c_stmt->get_result();
                            if ($c_result->num_rows > 0) {
                                while ($row = $c_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($row['title_of_copyright']) . "</td><td>" . htmlspecialchars($row['diary_number']) . "</td><td>" . htmlspecialchars($row['filed_date']) . "</td><td>" . htmlspecialchars($row['status']) . "</td><td>" . str_replace(',', ',<br>', htmlspecialchars($row['applicants'])) . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No copyrights found.</td></tr>";
                            }
                            $c_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Journals</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Journal Name</th>
                                <th>Year</th>
                                <th>Indexing</th>
                                <th>Vol/Issue</th>
                                <th>DOI</th>
                                <th>Authors (RIT/Total)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $journal_sql = "SELECT * FROM journals WHERE faculty_id = ?";
                            $j_stmt = $conn->prepare($journal_sql);
                            $j_stmt->bind_param("s", $selected_fid);
                            $j_stmt->execute();
                            $j_result = $j_stmt->get_result();
                            if ($j_result->num_rows > 0) {
                                while ($journal = $j_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($journal['title']) . "</td><td>" . htmlspecialchars($journal['journal_name']) . "</td><td>" . htmlspecialchars($journal['publication_year']) . "</td><td>" . htmlspecialchars($journal['indexing']) . "</td><td>" . htmlspecialchars($journal['volume']) . " / " . htmlspecialchars($journal['issue']) . "</td><td><a href='" . htmlspecialchars($journal['doi']) . "' target='_blank'>View Link</a></td><td>" . htmlspecialchars($journal['no_of_rit_authors']) . " / " . htmlspecialchars($journal['no_of_authors']) . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No journals found.</td></tr>";
                            }
                            $j_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Book Chapters</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Chapter Title</th>
                                <th>Book Title</th>
                                <th>Year</th>
                                <th>Indexing</th>
                                <th>Publisher</th>
                                <th>ISBN</th>
                                <th>Authors (RIT/Total)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $bc_sql = "SELECT * FROM book_chapters WHERE faculty_id = ?";
                            $bc_stmt = $conn->prepare($bc_sql);
                            $bc_stmt->bind_param("s", $selected_fid);
                            $bc_stmt->execute();
                            $bc_result = $bc_stmt->get_result();
                            if ($bc_result->num_rows > 0) {
                                while ($chapter = $bc_result->fetch_assoc()) {
                                    $author_count = htmlspecialchars($chapter['no_of_rit_authors']) . " / " . htmlspecialchars($chapter['no_of_authors']);
                                    echo "<tr><td>" . htmlspecialchars($chapter['chapter_title']) . "</td><td>" . htmlspecialchars($chapter['book_title']) . "</td><td>" . htmlspecialchars($chapter['publication_year']) . "</td><td>" . htmlspecialchars($chapter['indexing_type']) . "</td><td>" . htmlspecialchars($chapter['publisher']) . "</td><td>" . htmlspecialchars($chapter['isbn']) . "</td><td>" . $author_count . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No book chapters found.</td></tr>";
                            }
                            $bc_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Scopus Citations</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Citation Count</th>
                                <th>Scopus Link</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $scopus_sql = "SELECT * FROM scopus_citations WHERE faculty_id = ?";
                            $scopus_stmt = $conn->prepare($scopus_sql);
                            $scopus_stmt->bind_param("s", $selected_fid);
                            $scopus_stmt->execute();
                            $scopus_result = $scopus_stmt->get_result();
                            if ($scopus_result->num_rows > 0) {
                                while ($citation = $scopus_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($citation['citation_count']) . "</td><td><a href='" . htmlspecialchars($citation['citation_link']) . "' target='_blank'>View Link</a></td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='2'>No Scopus citations found.</td></tr>";
                            }
                            $scopus_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Conferences / FDPs / Workshops</h4>
                    </div>
                    <?php
                    $data_part_b = [];
                    $totalScore_part_b = 0;
                    $sql_part_b = "SELECT * FROM conferences WHERE faculty_id = ?";
                    $stmt_part_b = $conn->prepare($sql_part_b);
                    $stmt_part_b->bind_param("s", $selected_fid);
                    $stmt_part_b->execute();
                    $result_part_b = $stmt_part_b->get_result();
                    while ($row = $result_part_b->fetch_assoc()) {
                        $points = 0;
                        if ($row['activity_type'] == "Organized") {
                            if ($row['funding_source'] == "External") {
                                if ($row['role'] == "Convener" || $row['role'] == "Coordinator")
                                    $points = 5;
                                elseif ($row['role'] == "Committee Member")
                                    $points = 3;
                            } elseif ($row['funding_source'] == "College") {
                                if ($row['role'] == "Convener" || $row['role'] == "Coordinator")
                                    $points = 3;
                                elseif ($row['role'] == "Committee Member")
                                    $points = 1;
                            }
                        }
                        if ($row['activity_type'] == "Attended" && $row['duration_days'] >= 5) {
                            $points = 5;
                        }
                        $row['points'] = $points;
                        $data_part_b[] = $row;
                        $totalScore_part_b += $points;
                    }
                    $stmt_part_b->close();
                    if ($totalScore_part_b > 15) {
                        $totalScore_part_b = 15;
                    }
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Program Type</th>
                                <th>Activity Type</th>
                                <th>Funding Source</th>
                                <th>Role</th>
                                <th>Duration (Days)</th>
                                <th>Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($data_part_b)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">No program data found.</td>
                                </tr>
                            <?php else:
                                foreach ($data_part_b as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['program_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['activity_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['funding_source']); ?></td>
                                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                                        <td><?php echo htmlspecialchars($row['duration_days']); ?></td>
                                        <td><?php echo htmlspecialchars($row['points']); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Scorecard</h4>
                    </div>
                    <?php
                    $faculty_dept_sql = "SELECT department FROM faculty WHERE faculty_id = ?";
                    $dept_stmt = $conn->prepare($faculty_dept_sql);
                    $dept_stmt->bind_param("s", $selected_fid);
                    $dept_stmt->execute();
                    $faculty_department_result = $dept_stmt->get_result();
                    $limit = 3;
                    if ($faculty_department_result->num_rows > 0) {
                        $faculty_department = $faculty_department_result->fetch_assoc()['department'];
                        if (in_array($faculty_department, ['CSE', 'AIDS', 'ECE'])) {
                            $limit = 4;
                        }
                    }
                    $dept_stmt->close();
                    $patent_points = 0;
                    $sql_granted = "SELECT COUNT(*) as count FROM patents WHERE faculty_id = ? AND no_of_inventors <= ? AND status = 'Granted'";
                    $stmt_granted = $conn->prepare($sql_granted);
                    $stmt_granted->bind_param("si", $selected_fid, $limit);
                    $stmt_granted->execute();
                    if ($stmt_granted->get_result()->fetch_assoc()['count'] > 0) {
                        $patent_points = 10;
                    } else {
                        $sql_pub = "SELECT COUNT(*) as count FROM patents WHERE faculty_id = ? AND no_of_inventors <= ? AND status = 'Published'";
                        $stmt_pub = $conn->prepare($sql_pub);
                        $stmt_pub->bind_param("si", $selected_fid, $limit);
                        $stmt_pub->execute();
                        if ($stmt_pub->get_result()->fetch_assoc()['count'] > 0) {
                            $patent_points = 5;
                        }
                        $stmt_pub->close();
                    }
                    $stmt_granted->close();
                    $copyright_points = 0;
                    $sql_copy = "SELECT COUNT(*) as count FROM copyrights WHERE faculty_id = ? AND no_of_applicants <= ? AND status = 'Published'";
                    $stmt_copy = $conn->prepare($sql_copy);
                    $stmt_copy->bind_param("si", $selected_fid, $limit);
                    $stmt_copy->execute();
                    $copyright_points = $stmt_copy->get_result()->fetch_assoc()['count'] * 2.5;
                    if ($copyright_points > 5)
                        $copyright_points = 5;
                    $stmt_copy->close();
                    $pat_copy_total = min(15, $patent_points + $copyright_points);
                    $sql_j_points = "SELECT SUM(points_awarded) AS total_journal_points FROM journal_authors WHERE rit_faculty_id = ?";
                    $stmt_j_points = $conn->prepare($sql_j_points);
                    $stmt_j_points->bind_param("s", $selected_fid);
                    $stmt_j_points->execute();
                    $journal_paper_points = (float) ($stmt_j_points->get_result()->fetch_assoc()['total_journal_points'] ?? 0);
                    $journal_paper_points = min(25, $journal_paper_points);
                    $stmt_j_points->close();
                    $sql_bc_points = "SELECT SUM(points_awarded) AS total_book_points FROM book_chapter_authors WHERE rit_faculty_id = ?";
                    $stmt_bc_points = $conn->prepare($sql_bc_points);
                    $stmt_bc_points->bind_param("s", $selected_fid);
                    $stmt_bc_points->execute();
                    $book_chapter_points = (float) ($stmt_bc_points->get_result()->fetch_assoc()['total_book_points'] ?? 0);
                    $book_chapter_points = min(10, $book_chapter_points);
                    $stmt_bc_points->close();
                    $sql_sc = "SELECT SUM(citation_count) as total_citations FROM scopus_citations WHERE faculty_id = ?";
                    $stmt_sc = $conn->prepare($sql_sc);
                    $stmt_sc->bind_param("s", $selected_fid);
                    $stmt_sc->execute();
                    $total_citations = $stmt_sc->get_result()->fetch_assoc()['total_citations'] ?? 0;
                    $scopus_citations_points = min(5, $total_citations * 0.5);
                    $stmt_sc->close();
                    $journal_total = min(30, $journal_paper_points + $book_chapter_points + $scopus_citations_points);
                    $grand_total = $pat_copy_total + $journal_total + $totalScore_part_b;
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>S. No</th>
                                <th>Details</th>
                                <th>Points Obtained</th>
                                <th>Total Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background-color: #e9ecef;">
                                <td>1</td>
                                <td><strong>Patents/ Copyright (Max. 15)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($pat_copy_total, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>a) Patents (Max. 10)</td>
                                <td><?php echo number_format($patent_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>b) Copyright Granted (Max. 5)</td>
                                <td><?php echo number_format($copyright_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr style="background-color: #e9ecef;">
                                <td>2</td>
                                <td><strong>Journal Publications (Max. 30)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($journal_total, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>a) Journal Papers (Max. 25)</td>
                                <td><?php echo number_format($journal_paper_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>b) Book Chapters (Max. 10)</td>
                                <td><?php echo number_format($book_chapter_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>c) Scopus Citations (Max. 5)</td>
                                <td><?php echo number_format($scopus_citations_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr style="background-color: #e9ecef;">
                                <td>3</td>
                                <td><strong>Conferences / FDPs / Workshops (Max. 15)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($totalScore_part_b, 2); ?></strong></td>
                            </tr>
                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                <td colspan="3" style="text-align: right;">TOTAL (OUT OF 100)</td>
                                <td><?php echo number_format($grand_total, 2); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <script>
        // This script makes the content area responsive to the main sidebar closing.
        // It assumes your main sidebar (sidebar.php) has a toggle button with id="sidebarToggle"
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton = document.getElementById('sidebarToggle');
            if (toggleButton) {
                toggleButton.addEventListener('click', function () {
                    document.body.classList.toggle('sidebar-collapsed');
                });
            }
        });
    </script>

</body>

</html>