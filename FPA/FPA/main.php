<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.

// --- MODIFIED: Include the main application sidebar ---
include 'sidebar.php';

// --- MODIFIED: Get the current part from URL, default to 'A' ---
$current_part = isset($_GET['part']) ? $_GET['part'] : 'A';
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Upload Faculty Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* --- MODIFIED: Basic styles and layout --- */
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        /* Main container to hold sidebar and content */
        .main-container {
            display: flex;
            /* MODIFIED: Removed the fixed margin-left. The script in sidebar.php will handle it. */
        }

        /* --- MODIFIED: New sidebar for Part A/B/C --- */
        .part-sidebar {
            width: 200px;
            background-color: #e9ecef;
            height: 100vh;
            padding-top: 20px;
            border-right: 1px solid #dee2e6;
            flex-shrink: 0;
            /* Prevents this sidebar from shrinking */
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

        /* --- MODIFIED: Content area styling --- */
        .content-area {
            flex-grow: 1;
            padding: 20px 40px;
            text-align: center;
        }

        h2 {
            color: #007bff;
            margin-top: 20px;
        }

        form.upload-form {
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 8px;
            max-width: 450px;
            margin: 20px auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            text-align: left;
        }

        label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }

        input[type="file"] {
            width: 100%;
            padding: 6px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        input[type="submit"] {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        /* Logout Button Styling */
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
        <form action="logout.php" method="post" style="margin:0; padding:0;">
            <button type="submit">Logout</button>
        </form>
    </div>

    <div class="main-container" id="main-content">

        <div class="part-sidebar">
            <a href="?part=A" class="<?php if ($current_part === 'A')
                echo 'active'; ?>">Part A</a>
            <a href="?part=B" class="<?php if ($current_part === 'B')
                echo 'active'; ?>">Part B</a>
            <a href="?part=C" class="<?php if ($current_part === 'C')
                echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <?php
            // --- Switch to show content based on the selected part ---
            switch ($current_part) {
                case 'A':
                    // This is your original content for Part A
                    echo '<h2>Upload Excel Files for Part A</h2>';
                    echo '<form action="upload.php" method="post" enctype="multipart/form-data" class="upload-form">';
                    echo '    <input type="hidden" name="part" value="A">'; // Hidden input for Part A
                    echo '    <label>Assessment Details:</label>';
                    echo '    <input type="file" name="assessment" required><br><br>';
                    echo '    <label>Online Courses:</label>';
                    echo '    <input type="file" name="online" required><br><br>';
                    echo '    <label>Memberships:</label>';
                    echo '    <input type="file" name="membership" required><br><br>';
                    echo '    <input type="submit" name="submit" value="Upload and Import">';
                    echo '</form>';
                    break;

                case 'B':
                    // Content for Part B with supervisor removed
                    echo '<h2>Upload Excel Files for Part B</h2>';
                    echo '<form action="upload.php" method="post" enctype="multipart/form-data" class="upload-form">';
                    echo '    <input type="hidden" name="part" value="B">'; // Hidden input for Part B
                    echo '    <label>Patents:</label>';
                    echo '    <input type="file" name="patents" required><br><br>';
                    echo '    <label>Copyrights:</label>';
                    echo '    <input type="file" name="copyrights" required><br><br>';
                    echo '    <label>Conferences/FDPs:</label>';
                    echo '    <input type="file" name="conferences" required><br><br>';
                    echo '    <input type="submit" name="submit" value="Upload and Import">';
                    echo '</form>';
                    break;

                case 'C':
                    // Placeholder for Part C
                    echo '<h2>Part C</h2>';
                    echo '<p>No content is available for this section yet.</p>';
                    break;
            }
            ?>
        </div>
    </div>
</body>

</html>