<?php include 'sidebar2.php'; ?>
<style>
  /* General page styling */
  body {
    font-family: Arial, sans-serif;
    background-color: #f8f9fa;
    margin: 0;
    padding: 0;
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
    border-radius: 4px;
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
  table.content {
    width: 100%;
    border-collapse: collapse;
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
        background-color: #28a745; /* Green */
        color: white;
        padding: 5px 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 13px;
    }

    .view-btn:hover {
        background-color: #218838; /* Darker green */
    }
</style>
<?php
echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">';
?>

<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "fpa");

// Handle selection
$selected_designation = $_POST['designation'] ?? '';

// Fetch distinct designations for dropdown
$designations = $conn->query("SELECT DISTINCT designation FROM faculty");
?>

<h2 class='content' style="padding: 10px;">View Faculty Final Score</h2>

<form method="POST" class='content'>
  <label for="designation">Select Designation:</label>
  <select name="designation" id="designation" required>
    <option value="">-- Select Designation --</option>
    <?php while ($row = $designations->fetch_assoc()) { ?>
      <option value="<?= htmlspecialchars($row['designation']) ?>" <?= ($selected_designation === $row['designation']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($row['designation']) ?>
      </option>
    <?php } ?>
  </select>
  <button type="submit">View Details</button>
</form>

<?php
if ($selected_designation) {
  // Query all faculty with that designation & their mark_parta
  $query = "
        SELECT
            f.faculty_id,
            f.name,
            ROUND(COALESCE(fs.mark_parta, 0), 2) AS total_mark
        FROM faculty f
        LEFT JOIN final_score fs ON fs.faculty_id = f.faculty_id
        WHERE f.designation = ?
    ";

  $stmt = $conn->prepare($query);
  $stmt->bind_param("s", $selected_designation);
  $stmt->execute();
  $result = $stmt->get_result();

  echo "<h3 class='content'>Faculty List for Designation: " . htmlspecialchars($selected_designation) . "</h3>";
  echo "<table class='content'>
            <tr>
                <th>S.No</th>
                <th>Faculty ID</th>
                <th>Name</th>
                <th>Part A Mark</th>
                <th>Action</th> </tr>";

  $s_no = 1;
  while ($row = $result->fetch_assoc()) {
    echo "<tr>
                <td>{$s_no}</td>
                <td>" . htmlspecialchars($row['faculty_id']) . "</td>
                <td>" . htmlspecialchars($row['name']) . "</td>
                <td>{$row['total_mark']}</td>
                <td>
                    <button class='view-btn' onclick=\"window.location.href='displayfaculty.php?faculty_id=" . htmlspecialchars($row['faculty_id']) . "'\"><i class='fas fa-eye'></i></button>
                </td>
              </tr>";
    $s_no++;
  }
  echo "</table>";
}
?>