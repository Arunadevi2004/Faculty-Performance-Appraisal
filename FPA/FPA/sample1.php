<?php
// DB Connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "FPA"; // change to your DB name

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Fetch unique faculty IDs for dropdown
$facultyResult = $conn->query("SELECT DISTINCT faculty_id FROM conferences");

// Selected faculty
$selectedFaculty = isset($_POST['faculty_id']) ? $_POST['faculty_id'] : null;

$data = [];
$totalScore = 0;

if ($selectedFaculty) {
    $sql = "SELECT * FROM faculty_program_scores WHERE faculty_id='$selectedFaculty'";
    $result = $conn->query($sql);

    while ($row = $result->fetch_assoc()) {
        $points = 0;
        $activity_type = $row['activity_type'];
        $funding_source = $row['funding_source'];
        $role = $row['role'];
        $days = $row['duration_days'];

        // Scoring rules
        if ($activity_type == "Organized") {
            if ($funding_source == "External") {
                if ($role == "Convener" || $role == "Coordinator")
                    $points = 5;
                elseif ($role == "Committee Member")
                    $points = 3;
            } elseif ($funding_source == "College") {
                if ($role == "Convener" || $role == "Coordinator")
                    $points = 3;
                elseif ($role == "Committee Member")
                    $points = 1;
            }
        }
        if ($activity_type == "Attended" && $days >= 5) {
            $points = 5;
        }

        $row['points'] = $points;
        $data[] = $row;
        $totalScore += $points;
    }

    // Cap at 15
    if ($totalScore > 15) {
        $totalScore = 15;
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Faculty Program Scores</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        select,
        button {
            padding: 5px 10px;
            margin: 5px;
        }

        table {
            border-collapse: collapse;
            width: 90%;
            margin: 20px auto;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
        }

        h2,
        h3 {
            text-align: center;
        }
    </style>
</head>

<body>

    <h2>Faculty Program Scores</h2>

    <form method="post">
        <label>Select Faculty ID: </label>
        <select name="faculty_id" required>
            <option value="">-- Choose --</option>
            <?php while ($fac = $facultyResult->fetch_assoc()) { ?>
                <option value="<?php echo $fac['faculty_id']; ?>" <?php if ($selectedFaculty == $fac['faculty_id'])
                       echo "selected"; ?>>
                    <?php echo $fac['faculty_id']; ?>
                </option>
            <?php } ?>
        </select>
        <button type="submit">View</button>
    </form>

    <?php if ($selectedFaculty) { ?>
        <h3>Faculty ID: <?php echo $selectedFaculty; ?> | Total Score: <?php echo $totalScore; ?> (Max 15)</h3>

        <table>
            <tr>
                <th>Program Type</th>
                <th>Activity Type</th>
                <th>Funding Source</th>
                <th>Role</th>
                <th>Duration (Days)</th>
                <th>Points</th>
            </tr>
            <?php foreach ($data as $row) { ?>
                <tr>
                    <td><?php echo $row['program_type']; ?></td>
                    <td><?php echo $row['activity_type']; ?></td>
                    <td><?php echo $row['funding_source']; ?></td>
                    <td><?php echo $row['role']; ?></td>
                    <td><?php echo $row['duration_days']; ?></td>
                    <td><?php echo $row['points']; ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

</body>

</html>