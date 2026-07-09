<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
?>
<?php
session_start();
include 'db.php';

$selectedDept = $_GET['department'] ?? '';
$selectedDes = $_GET['designation'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Faculty Score Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>
        body {
            font-family: "Segoe UI", Tahoma, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            background: #f8f9fc;
            color: #333;
        }

        .sidebar {
            width: 200px;
            background: #2c3e50;
            color: white;
            padding-top: 20px;
            height: 100vh;
            position: fixed;
        }

        .sidebar h3 {
            text-align: center;
            margin-bottom: 20px;
            color: #ecf0f1;
        }

        .sidebar a {
            display: block;
            padding: 12px;
            color: white;
            text-decoration: none;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #007bff;
        }

        .main {
            margin-left: 200px;
            padding: 20px;
            flex: 1;
        }

        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        select,
        button {
            padding: 8px 12px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #007bff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 20px;
        }

        th,
        td {
            padding: 12px 14px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #007bff;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        tr:hover {
            background: #eef6fc;
        }

        .sort-arrow {
            cursor: pointer;
            font-size: 14px;
            margin-left: 4px;
            color: #fff;
        }

        .sort-arrow:hover {
            color: yellow;
        }

        #searchInput {
            float: right;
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

        .logout-container button:hover {
            background-color: #c82333;
        }
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post">
            <button type="submit">Logout</button>
        </form>
    </div>


    <div class="sidebar">
        <h3>Departments</h3>
        <?php
        // Added "All" option
        $departments = ['All', 'CIVIL', 'CSE', 'EEE', 'ECE', 'MECH', 'AIML', 'AIDS', 'CSBS', 'IT'];
        foreach ($departments as $dept) {
            $active = ($selectedDept === $dept || ($dept === 'All' && $selectedDept === '')) ? 'active' : '';
            $deptParam = ($dept === 'All') ? '' : $dept;
            echo "<a class='$active' href='?department=$deptParam'>$dept</a>";
        }
        ?>
    </div>

    <div class="main">
        <h2>Faculty Score Details</h2>
        <input type="text" id="searchInput" placeholder="Search..."
            style="padding:8px; font-size:14px; border:1px solid #ccc; border-radius:6px;">

        <form method="GET">
            <?php if ($selectedDept !== ''): ?>
                <input type="hidden" name="department" value="<?php echo htmlspecialchars($selectedDept); ?>">
            <?php endif; ?>

            <label for="designation">Designation:</label>
            <select name="designation" id="designation">
                <option value="">All</option>
                <?php
                if ($selectedDept !== '' && $selectedDept !== 'All') {
                    // Exclude Junior Assistant
                    $designation_sql = "SELECT DISTINCT designation 
                                FROM faculty 
                                WHERE department = ? AND designation != 'Junior Assistant' 
                                ORDER BY designation";
                    $stmt = $conn->prepare($designation_sql);
                    $stmt->bind_param("s", $selectedDept);
                } else {
                    // Exclude Junior Assistant in global query
                    $designation_sql = "SELECT DISTINCT TRIM(UPPER(designation)) as designation 
                                FROM faculty 
                                WHERE TRIM(UPPER(designation)) != 'JUNIOR ASSISTANT' 
                                ORDER BY designation";
                    $stmt = $conn->prepare($designation_sql);
                }

                $stmt->execute();
                $designation_result = $stmt->get_result();
                while ($row = $designation_result->fetch_assoc()) {
                    $designation = ucwords(strtolower(trim($row['designation']))); // format
                    $sel = ($selectedDes === $designation) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($designation) . "' $sel>" . htmlspecialchars($designation) . "</option>";
                }
                ?>
            </select>
            <button type="submit">Filter</button>
        </form>


        <?php
        // Base query
        $sql = "
    SELECT f.faculty_id, f.name AS faculty_name, f.designation, f.department,
           ROUND(COALESCE(fs.mark_partA, 0), 2) AS mark_partA
    FROM faculty f
    LEFT JOIN final_score fs ON fs.faculty_id = f.faculty_id
    WHERE 1=1
";

        $params = [];
        $types = "";

        // Department filter
        if ($selectedDept !== '' && $selectedDept !== 'All') {
            $sql .= " AND f.department = ?";
            $params[] = $selectedDept;
            $types .= "s";
        }

        // Designation filter
        if (!empty($selectedDes) && strtolower($selectedDes) !== 'all') {
            $sql .= " AND f.designation = ?";
            $params[] = $selectedDes;
            $types .= "s";
        } else {
            // When "All" is selected, exclude Junior Assistant
            $sql .= " AND f.designation != 'Junior Assistant'";
        }

        $sql .= " ORDER BY f.department, f.faculty_id";

        $stmt = $conn->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }


        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo "<table id='facultyTable'>";
            echo "<tr>
                    <th>Faculty ID <span class='sort-arrow' onclick='sortTable(0,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(0,\"desc\")'>&darr;</span></th>
                    <th>Faculty Name <span class='sort-arrow' onclick='sortTable(1,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(1,\"desc\")'>&darr;</span></th>
                    <th>Designation <span class='sort-arrow' onclick='sortTable(2,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(2,\"desc\")'>&darr;</span></th>
                    <th>Department <span class='sort-arrow' onclick='sortTable(3,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(3,\"desc\")'>&darr;</span></th>
                    <th>Total Marks (Part A) <span class='sort-arrow' onclick='sortTable(4,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(4,\"desc\")'>&darr;</span></th>
                    <th style='width: 10%;'>Action </th>
                  </tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>" . htmlspecialchars($row['faculty_id']) . "</td>
                        <td>" . htmlspecialchars($row['faculty_name']) . "</td>
                        <td>" . htmlspecialchars($row['designation']) . "</td>
                        <td>" . htmlspecialchars($row['department']) . "</td>
                        <td>" . htmlspecialchars($row['mark_partA']) . "</td>
                        <td>
                    <button class='view-btn' onclick=\"window.location.href='viewprincipal_part_a.php?faculty_id=" . urlencode($row['faculty_id']) . "'\"><i class='fas fa-eye'></i></button>
                </td>
                      </tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No records found.</p>";
        }
        ?>
    </div>

    <script>



        function sortTable(colIndex, order) {
            let table = document.getElementById("facultyTable");
            let rows = Array.from(table.rows).slice(1);
            let isNumeric = !isNaN(parseFloat(rows[0].cells[colIndex].innerText));
            rows.sort((a, b) => {
                let x = a.cells[colIndex].innerText.trim();
                let y = b.cells[colIndex].innerText.trim();
                if (isNumeric) { x = parseFloat(x); y = parseFloat(y); }
                return order === "asc" ? (x > y ? 1 : -1) : (x < y ? 1 : -1);
            }); rows.forEach(row => table.appendChild(row));
        }

        document.getElementById('searchInput').addEventListener('keyup', function () {
            let filter = this.value.toLowerCase();
            let rows = document.getElementById("facultyTable")?.getElementsByTagName("tr") || [];
            for (let i = 1; i < rows.length; i++) {
                rows[i].style.display = rows[i].innerText.toLowerCase().includes(filter)
                    ? "" : "none";
            }
        }); </script>
</body>

</html>