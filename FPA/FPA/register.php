<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
?>
<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $department = $_POST['department'];
    $faculty_id = $_POST['faculty_id'];
    $qualification = $_POST['qualification'];
    $designation = $_POST['designation'];
    $dob = $_POST['dob'];
    $doj_rit = $_POST['doj_rit'];
    $total_exp = $_POST['total_experience'];
    $teach_rit = $_POST['teaching_experience_rit'];
    $teach_other = $_POST['teaching_experience_other'];
    $ind_exp = $_POST['industrial_experience'];
    $password = $_POST['password'];  // Plain text for now (recommend hashing)

    // 1. Check if faculty_id already exists in faculty table
    $check_stmt = $conn->prepare("SELECT faculty_id FROM faculty WHERE faculty_id = ?");
    $check_stmt->bind_param("s", $faculty_id);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "Error: Faculty ID already exists.";
        $check_stmt->close();
        $conn->close();
        exit();
    }
    $check_stmt->close();

    // 2. Insert into faculty table
    $sql = "INSERT INTO faculty 
        (name, department, faculty_id, qualification, designation, dob, doj_rit, total_experience, teaching_experience_rit, teaching_experience_other, industrial_experience, password)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssssssss", $name, $department, $faculty_id, $qualification, $designation, $dob, $doj_rit, $total_exp, $teach_rit, $teach_other, $ind_exp, $password);

    if ($stmt->execute()) {
        $stmt->close();

        // 3. Also insert into users table
        $user_sql = "INSERT INTO users (user_id, password) VALUES (?, ?)";
        $user_stmt = $conn->prepare($user_sql);
        $user_stmt->bind_param("ss", $faculty_id, $password);
        $user_stmt->execute();
        $user_stmt->close();

        // 4. Redirect to login
        header("Location: login.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>