<?php
ob_start();
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = trim($_POST['username']);
  $password = trim($_POST['password']);

  $sql = "SELECT faculty_id, name, department, designation, password
            FROM faculty
            WHERE faculty_id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();
    $db_password = $row['password'];

    if ($password === $db_password) {
      $_SESSION['user_id'] = $row['faculty_id'];
      $_SESSION['faculty_name'] = $row['name'];
      $_SESSION['department'] = $row['department'];
      $_SESSION['designation'] = $row['designation'];

      switch ($row['designation']) {
        case 'Junior Assistant':
          header("Location: main.php");
          break;
        case 'Head of the Department':
          header("Location: displayhod.php");
          break;
        case 'Principal':
          header("Location: displayprincipal.php");
          break;
        default:
          header("Location: displayfaculty.php");
      }
    } else {
      echo "<script>alert('Incorrect password '); window.location.href='register.html';</script>";
    }
  } else {
    echo "<script>alert('Invalid Faculty ID! '); window.location.href='register.html';</script>";
  }

  // Move cleanup code here, outside the conditional blocks
  $stmt->close();
  $conn->close();
  exit; // Terminate script after all cleanup is done
}
?>