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

$selected_faculty_id = $_REQUEST['faculty_id'] ?? null;
if (!$selected_faculty_id) {
    die("No faculty ID provided.");
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<?php include 'sidebar.php'; ?>

<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score - Part C</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Paste the same CSS from displayja_part_a.php here */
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
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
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
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post"><button type="submit">Logout</button></form>
    </div>

    <div class="main-container" id="main-content">
        <div class="sidebar-nav">
            <a href="displayja_part_a.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>"
                class="<?php if ($current_page == 'displayja_part_a.php')
                    echo 'active'; ?>">Part A</a>
            <a href="displayja_part_b.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>"
                class="<?php if ($current_page == 'displayja_part_b.php')
                    echo 'active'; ?>">Part B</a>
            <a href="displayja_part_c.php?faculty_id=<?php echo urlencode($selected_faculty_id); ?>"
                class="<?php if ($current_page == 'displayja_part_c.php')
                    echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <h2 class='content'>Part C Details</h2>
            <div class="card">
                <p style='text-align:center;'>Content for Part C is not yet available.</p>
            </div>
        </div>
    </div>
</body>

</html>