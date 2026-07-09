<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.

require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Database connection
$host = 'localhost';
$db = 'FPA';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error)
    die("DB Connection failed: " . $conn->connect_error);

/**
 * Helper function to import Excel data into the respective table.
 */
function importExcel($filePath, $type, $conn)
{
    $spreadsheet = IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    array_shift($rows); // remove header row

    foreach ($rows as $row) {
        // Skip completely empty rows
        if (
            count(array_filter($row, function ($value) {
                return $value !== null && $value !== '';
            })) === 0
        ) {
            continue;
        }

        // --- PART A ---
        if ($type === 'assessment') {
            $faculty_id = $row[0];
            $course_code = $row[1];
            $course_title = $row[2];
            $course_sem = strtolower($row[3]);
            $iat1 = $row[4];
            $iat2 = $row[5];
            $sem_mark = $row[6];
            $feedback = $row[7];

            $check = $conn->prepare("SELECT 1 FROM assessment_details WHERE faculty_id = ? AND Course_code = ? AND course_Sem = ?");
            $check->bind_param("sss", $faculty_id, $course_code, $course_sem);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO assessment_details (faculty_id, Course_code, Course_ctitle, course_Sem, iat1, iat2, sem_mark, feedback) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssiiis", $faculty_id, $course_code, $course_title, $course_sem, $iat1, $iat2, $sem_mark, $feedback);
                $stmt->execute();
            }
        } elseif ($type === 'online') {
            $faculty_id = $row[0];
            $cname = $row[1];
            $corg = $row[2];
            $cweeks = $row[3];
            $chrs = $row[4];

            $check = $conn->prepare("SELECT 1 FROM online_courses WHERE faculty_id = ? AND c_name = ?");
            $check->bind_param("ss", $faculty_id, $cname);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO online_courses (faculty_id, c_name, c_org, c_weeks, c_hrs) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssii", $faculty_id, $cname, $corg, $cweeks, $chrs);
                $stmt->execute();
            }
        } elseif ($type === 'membership') {
            $faculty_id = $row[0];
            $memid = $row[1];
            $memname = $row[2];
            $dateStr = $row[3];

            $memship_date = is_numeric($dateStr) ? date('Y-m-d', Date::excelToTimestamp($dateStr)) : date('Y-m-d', strtotime($dateStr));

            $check = $conn->prepare("SELECT 1 FROM memberships WHERE faculty_id = ? AND memID = ?");
            $check->bind_param("ss", $faculty_id, $memid);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO memberships (faculty_id, memID, memname, memship_date) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $faculty_id, $memid, $memname, $memship_date);
                $stmt->execute();
            }
        }

        // --- PART B (Corrected) ---
        elseif ($type === 'patents') {
            $faculty_id = $row[0];
            // $row[1] is the department column, which we are skipping.
            $title = $row[2];
            $application_number = $row[3];
            $dateStr = $row[4];
            $status = trim($row[5]);
            $inventors = $row[6];
            $no_of_inventors = isset($row[7]) ? (int) $row[7] : 0;
            $raw_applicant = isset($row[8]) ? trim($row[8]) : '';
            $primary_applicant = (ucfirst(strtolower($raw_applicant)) === 'Yes') ? 'Yes' : 'No';

            $filed_date = is_numeric($dateStr) ? date('Y-m-d', Date::excelToTimestamp($dateStr)) : date('Y-m-d', strtotime($dateStr));

            $check = $conn->prepare("SELECT 1 FROM patents WHERE faculty_id = ? AND application_number = ?");
            $check->bind_param("ss", $faculty_id, $application_number);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO patents (faculty_id, title, application_number, filed_date, status, inventors, no_of_inventors, primary_applicant) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssis", $faculty_id, $title, $application_number, $filed_date, $status, $inventors, $no_of_inventors, $primary_applicant);
                $stmt->execute();
            }
        } elseif ($type === 'copyrights') {
            $faculty_id = $row[0];
            // $row[1] is the department column, which we are skipping.
            $title_of_copyright = $row[2];
            $diary_number = $row[3];
            $dateStr = $row[4];
            $status = trim($row[5]);
            $applicants = $row[6];
            $no_of_applicants = isset($row[7]) ? (int) $row[7] : 0;
            $raw_applicant = isset($row[8]) ? trim($row[8]) : '';
            $primary_applicant = (ucfirst(strtolower($raw_applicant)) === 'Yes') ? 'Yes' : 'No';

            $filed_date = is_numeric($dateStr) ? date('Y-m-d', Date::excelToTimestamp($dateStr)) : date('Y-m-d', strtotime($dateStr));

            $check = $conn->prepare("SELECT 1 FROM copyrights WHERE faculty_id = ? AND diary_number = ?");
            $check->bind_param("ss", $faculty_id, $diary_number);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO copyrights (faculty_id, title_of_copyright, diary_number, filed_date, status, applicants, no_of_applicants, primary_applicant) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssis", $faculty_id, $title_of_copyright, $diary_number, $filed_date, $status, $applicants, $no_of_applicants, $primary_applicant);
                $stmt->execute();
            }
        } elseif ($type === 'conferences') {
            $faculty_id = $row[0];
            $program_type = $row[1];
            $activity_type = $row[2];
            $funding_source = $row[3];
            $role = $row[4];
            $duration_days = $row[5];

            $check = $conn->prepare("SELECT 1 FROM conferences WHERE faculty_id = ? AND activity_type = ? AND program_type = ?");
            $check->bind_param("sss", $faculty_id, $activity_type, $program_type);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO conferences (faculty_id, program_type, activity_type, funding_source, role, duration_days) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssi", $faculty_id, $program_type, $activity_type, $funding_source, $role, $duration_days);
                $stmt->execute();
            }
        }
    }
}

// --- MAIN UPLOAD LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $part = isset($_POST['part']) ? $_POST['part'] : null;
    $errorMessage = '';
    $success = false;

    if ($part === 'A') {
        if (
            isset($_FILES['assessment']) && $_FILES['assessment']['error'] === UPLOAD_ERR_OK &&
            isset($_FILES['online']) && $_FILES['online']['error'] === UPLOAD_ERR_OK &&
            isset($_FILES['membership']) && $_FILES['membership']['error'] === UPLOAD_ERR_OK
        ) {
            $uploads = ['assessment' => 'assessment', 'online' => 'online', 'membership' => 'membership'];
            foreach ($uploads as $key => $type) {
                importExcel($_FILES[$key]['tmp_name'], $type, $conn);
            }
            $success = true;
        } else {
            $errorMessage = '❌ Please upload all three files for Part A to proceed.';
        }
    } elseif ($part === 'B') {
        if (
            isset($_FILES['patents']) && $_FILES['patents']['error'] === UPLOAD_ERR_OK &&
            isset($_FILES['copyrights']) && $_FILES['copyrights']['error'] === UPLOAD_ERR_OK &&
            isset($_FILES['conferences']) && $_FILES['conferences']['error'] === UPLOAD_ERR_OK
        ) {
            $uploads = [
                'patents' => 'patents',
                'copyrights' => 'copyrights',
                'conferences' => 'conferences'
            ];
            foreach ($uploads as $key => $type) {
                importExcel($_FILES[$key]['tmp_name'], $type, $conn);
            }
            $success = true;
        } else {
            $errorMessage = '❌ Please upload all three files for Part B to proceed.';
        }
    } else {
        $errorMessage = '❌ Invalid form submission.';
    }

    // --- REDIRECT WITH MESSAGE ---
    if ($success) {
        echo "<script>
            alert('✅ Files for Part {$part} uploaded and processed successfully!');
            window.location.href = 'main.php?part={$part}';
        </script>";
    } else {
        echo "<script>
            alert('{$errorMessage}');
            window.location.href = 'main.php?part={$part}';
        </script>";
    }
}
?>