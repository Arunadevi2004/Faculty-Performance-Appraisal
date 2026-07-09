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

// Use 'faculty_id' from URL if present, otherwise default to logged-in user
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
    <title>Faculty Score Details - Part C</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Your existing CSS styles go here... */
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .main-container {
            display: flex;
            min-height: 100vh;
        }

        .part-sidebar {
            width: 200px;
            background-color: #e9ecef;
            border-right: 1px solid #dee2e6;
            flex-shrink: 0;
            padding-top: 20px;
        }

        .part-sidebar a {
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            font-size: 16px;
            border-bottom: 1px solid #dee2e6;
        }

        .part-sidebar a:hover {
            background-color: #f1f3f5;
        }

        .part-sidebar a.active {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }

        .content-area {
            flex-grow: 1;
            padding: 20px 40px;
        }

        .content h1,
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

        .back-button {
            display: inline-block;
            padding: 10px 15px;
            margin-bottom: 20px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .back-button i {
            margin-right: 8px;
        }
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post"><button type="submit">Logout</button></form>
    </div>

    <div class="main-container">
        <div class="part-sidebar">
            <a href="viewprincipal_part_a.php?faculty_id=<?php echo urlencode($faculty_id); ?>">Part A</a>
            <a href="viewprincipal_part_b.php?faculty_id=<?php echo urlencode($faculty_id); ?>">Part B</a>
            <a href="viewprincipal_part_c.php?faculty_id=<?php echo urlencode($faculty_id); ?>" class="active">Part
                C</a>
        </div>

        <div class="content-area">
            <a href="displayprincipal.php" class="back-button"><i class="fas fa-arrow-left"></i> Back</a>
            <h1 class='content'>Showing Details for Faculty:
                <u><?php echo htmlspecialchars($faculty_id) . " - " . htmlspecialchars($faculty_name); ?></u>
            </h1>

            <div class='card'>
                <h3 class='content'>Part C</h3>
                <p style='text-align:center;'>No content is available for this section yet.</p>
            </div>
        </div>
    </div>
</body>

</html>
<?php $conn->close(); ?>