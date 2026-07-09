<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

// --- EDIT Innovation ---
if (isset($_POST['edit_id'])) {
    $id = (int) $_POST['edit_id'];
    $faculty_id = $_POST['faculty_id']; // Get the faculty ID from the form
    $activity = $_POST['edit_activity_type'];
    $desc = $_POST['edit_description'];
    $proof = $_POST['edit_proof'];
    $prime = $_POST['edit_prime_author'];

    $stmt = $conn->prepare("UPDATE teaching_innovations 
                            SET activity_type=?, description=?, proof=?, prime_author=?, status='Pending'
                            WHERE s_no=? AND faculty_id=?");

    // Change the bind param to use the faculty_id from the form
    $stmt->bind_param("ssssis", $activity, $desc, $proof, $prime, $id, $faculty_id);

    $success = $stmt->execute();
    echo json_encode([
        "success" => $success,
        "message" => $success ? "Updated successfully" : "Update failed: " . $stmt->error
    ]);
    exit;
}


// --- ADD Innovation ---
if (isset($_POST['add_course_code'])) {
    $courseCode = $_POST['add_course_code'];
    $activityType = $_POST['add_activity_type'];
    $desc = $_POST['add_description'];
    $proof = $_POST['add_evidence'];
    $prime = $_POST['add_prime_author'];

    $stmt = $conn->prepare("INSERT INTO teaching_innovations 
        (faculty_id, course_code, activity_type, description, proof, prime_author, status) 
        VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("ssssss", $user_id, $courseCode, $activityType, $desc, $proof, $prime);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Innovation added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Insert failed']);
    }
    exit();
}

// --- DELETE Innovation ---
if (isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id']; // Cast to integer for safety

    // The bind_param for DELETE is also incorrect. The first parameter should be 's' for string.
    $stmt = $conn->prepare("DELETE FROM teaching_innovations WHERE s_no=? AND faculty_id=?");
    $stmt->bind_param("is", $id, $user_id); // Changed 'ss' to 'is'

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Innovation deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'No valid action']);