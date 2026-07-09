<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['CONTENT_TYPE']) || strpos($_SERVER['CONTENT_TYPE'], 'application/json') === false) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method or content type.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
header('Content-Type: application/json');

$type = $input['type'] ?? '';
$faculty_id = $input['faculty_id'] ?? '';
$ja_department = $_SESSION['department'] ?? '';

if (empty($faculty_id) || empty($ja_department)) {
    echo json_encode(['status' => 'error', 'message' => 'Security Error: Missing user or faculty ID.']);
    exit();
}

// Verify that the faculty ID belongs to the HOD's department before allowing insertion
$verify_sql = "SELECT faculty_id FROM faculty WHERE faculty_id = ? AND department = ?";
$stmt_verify = $conn->prepare($verify_sql);
$stmt_verify->bind_param("ss", $faculty_id, $ja_department);
$stmt_verify->execute();
$verify_result = $stmt_verify->get_result();

if ($verify_result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Permission denied. Faculty not found in your department.']);
    $stmt_verify->close();
    exit();
}
$stmt_verify->close();

$sql = '';
$params = [];
$types = '';

if ($type === 'assessment') {
    $sql = "INSERT INTO assessment_details (faculty_id, Course_code, Course_ctitle, course_Sem, iat1, iat2, sem_mark, feedback) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $params = [$faculty_id, $input['Course_code'], $input['Course_ctitle'], $input['course_Sem'], $input['iat1'], $input['iat2'], $input['sem_mark'], $input['feedback']];
    $types = 'sssiiiii';
} elseif ($type === 'online') {
    $sql = "INSERT INTO online_courses (faculty_id, c_name, c_org, c_weeks, c_hrs) VALUES (?, ?, ?, ?, ?)";
    $params = [$faculty_id, $input['c_name'], $input['c_org'], $input['c_weeks'], $input['c_hrs']];
    $types = 'sssii';
} elseif ($type === 'membership') {
    $sql = "INSERT INTO memberships (faculty_id, memname, memship_date) VALUES (?, ?, ?)";
    $params = [$faculty_id, $input['memname'], $input['memship_date']];
    $types = 'sss';
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data type.']);
    exit();
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
    exit();
}
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'New record added successfully!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error adding record: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>