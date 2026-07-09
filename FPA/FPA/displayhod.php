<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
?>
<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$logged_in_user_id = $_SESSION['user_id'];

// Fetch department of logged-in user
$stmt = $conn->prepare("SELECT department FROM faculty WHERE faculty_id = ?");
$stmt->bind_param("s", $logged_in_user_id);
$stmt->execute();
$stmt->bind_result($logged_in_department);
$stmt->fetch();
$stmt->close();

if (!$logged_in_department) {
    die("Department not found for the logged-in user.");
}

// Handle selection
$selected_designation = $_POST['designation'] ?? 'all';

// Fetch distinct designations for dropdown filtered by logged-in user's department
$designations_stmt = $conn->prepare("SELECT DISTINCT designation FROM faculty WHERE department = ?");
$designations_stmt->bind_param("s", $logged_in_department);
$designations_stmt->execute();
$designations_result = $designations_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title >Faculty Final Score</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <style>
    /* General page styling */
    body {
      font-family: Arial, sans-serif;
      background-color: #f8f9fa;
      margin: 0;
      padding: 10px;
    }

    /* Content wrapper */

    /* Heading styling */
    .content h2,
    .content h3 {
      text-align: center;
      color: #333;
    }

    /* Form styling */
    form.content {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 20px;
    }

    form.content label {
      font-weight: bold;
    }

    form.content select,
    form.content button {
      padding: 6px 12px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 6px;
    }

    form.content button {
      background-color: #007bff;
      color: white;
      cursor: pointer;
      border: none;
    }

    form.content button:hover {
      background-color: #0056b3;
    }

    /* Table styling */
    table{
      padding: 20px;
     
      
    }
    table.content {
      /*width: 100%;*/
      border-collapse: collapse;
      margin-left: 170px;
      margin-right:50px;
      margin-top:50px;
      
    }
    table h3{
      text-align: center;
    }

    table.content th,
    table.content td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: center;
    }

    table.content th {
      background-color: #007bff;
      color: white;
    }

    table.content tr:nth-child(even) {
      background-color: #f2f2f2;
    }

    table.content tr:hover {
      background-color: #e6f2ff;
    }

    .view-btn {
      background-color: #28a745;
      /* Green */
      color: white;
      padding: 5px 10px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 13px;
    }

    .view-btn:hover {
      background-color: #218838;
      /* Darker green */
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
      margin-right: 250px;
      margin-bottom: 10px;
      

      padding: 6px 12px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 6px;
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


  <h2 class='content' style="padding: 10px;text-align:center;font-size:30px;">View Faculty Final Score</h2>
  <input type="text" id="searchInput" placeholder="Search..." class="content" >

  <form method="POST" class='content'>
    <label for="designation">Select Designation:</label>
    <select name="designation" id="designation" required>
      <option value="">-- Select Designation --</option>
      <option value="all" <?= ($selected_designation === 'all') ? 'selected' : '' ?>>All</option>
      <?php while ($row = $designations_result->fetch_assoc()) {
        $designation = trim($row['designation']);
        if (strcasecmp($designation, "Junior Assistant") === 0)
          continue; // Skip Junior Assistant
        ?>
        <option value="<?= htmlspecialchars($designation) ?>" <?= ($selected_designation === $designation) ? 'selected' : '' ?>>
          <?= htmlspecialchars($designation) ?>
        </option>
      <?php } ?>

    </select>
    <button type="submit">View Details</button>
  </form>

  <?php

  if ($selected_designation === 'all') {
      // Show all faculty from the logged-in user's department
      $query = "
          SELECT
              f.faculty_id,
              f.name,
              ROUND(COALESCE(fs.mark_parta, 0), 2) AS total_mark
          FROM faculty f
          LEFT JOIN final_score fs ON fs.faculty_id = f.faculty_id
          WHERE f.department = ?
           AND f.designation != 'Junior Assistant'
      ";
      $stmt = $conn->prepare($query);
      $stmt->bind_param("s", $logged_in_department);
  } else {
      // Show only selected designation from the logged-in user's department
      $query = "
          SELECT
              f.faculty_id,
              f.name,
              ROUND(COALESCE(fs.mark_parta, 0), 2) AS total_mark
          FROM faculty f
          LEFT JOIN final_score fs ON fs.faculty_id = f.faculty_id
          WHERE f.designation = ?
          AND f.department = ?
      ";
      $stmt = $conn->prepare($query);
      $stmt->bind_param("ss", $selected_designation, $logged_in_department);
  }

  $stmt->execute();
  $result = $stmt->get_result();

  
  echo "<table class='content' id='facultyTable'>
            <tr>
                <th style='width: 8%;'>S.No <span class='sort-arrow' onclick='sortTable(0,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(0,\"desc\")'>&darr;</span></th>
                <th style='width: 15%;'>Faculty ID <span class='sort-arrow' onclick='sortTable(1,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(1,\"desc\")'>&darr;</span></th>
                <th style='width: 40%;'>Name <span class='sort-arrow' onclick='sortTable(2,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(2,\"desc\")'>&darr;</span></th>
                <th style='width: 20%;'>Part A Mark <span class='sort-arrow' onclick='sortTable(3,\"asc\")'>&uarr;</span><span class='sort-arrow' onclick='sortTable(3,\"desc\")'>&darr;</span></th>
                <th style='width: 10%;'>Action </th>
            </tr>";

  $s_no = 1;
  while ($row = $result->fetch_assoc()) {
      echo "<tr>
                <td>{$s_no}</td>
                <td>" . htmlspecialchars($row['faculty_id']) . "</td>
                <td>" . htmlspecialchars($row['name']) . "</td>
                <td>{$row['total_mark']}</td>
                <td>
                    <button class='view-btn' onclick=\"window.location.href='viewhod_part_a.php?faculty_id=" . urlencode($row['faculty_id']) . "'\"><i class='fas fa-eye'></i></button>
                </td>
              </tr>";
      $s_no++;
  }
  echo "</table>";
  ?>

  <script>
    function sortTable(colIndex, order) {
      let table = document.getElementById("facultyTable");
      let rows = Array.from(table.rows).slice(1);
      let isNumeric = !isNaN(parseFloat(rows[0].cells[colIndex].innerText));
      rows.sort((a, b) => {
        let x = a.cells[colIndex].innerText.trim();
        let y = b.cells[colIndex].innerText.trim();
        if (isNumeric) {
          x = parseFloat(x);
          y = parseFloat(y);
        }
        return order === "asc" ? (x > y ? 1 : -1) : (x < y ? 1 : -1);
      });
      rows.forEach(row => table.appendChild(row));
    }

    document.getElementById('searchInput').addEventListener('keyup', function () {
      let filter = this.value.toLowerCase();
      let rows = document.getElementById("facultyTable")?.getElementsByTagName("tr") || [];
      for (let i = 1; i < rows.length; i++) {
        rows[i].style.display = rows[i].innerText.toLowerCase().includes(filter) ? "" : "none";
      }
    });
  </script>

</body>

</html>
