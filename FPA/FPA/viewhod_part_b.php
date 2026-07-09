<?php
// --- SESSION AND DATABASE SETUP ---
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();
include 'db.php'; // Your database connection

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// CRITICAL: Get faculty_id from the URL. This is the single source of truth for this page.
$selected_fid = $_GET['faculty_id'] ?? $_SESSION['user_id'];

// Fetch faculty name for the welcome message
$stmt_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
$stmt_name->bind_param("s", $selected_fid);
$stmt_name->execute();
$name_result = $stmt_name->get_result();
$faculty_name = $name_result->fetch_assoc()['name'] ?? 'Unknown Faculty';
$stmt_name->close();

$_SESSION['faculty_name'] = $faculty_name;

// Get current page name to set the 'active' class in the sidebar
$current_page = basename($_SERVER['PHP_SELF']);


// --- PHP LOGIC FOR ALL ACTIONS (JOURNALS, BOOKS, CITATIONS) ---

// Utility function to safely close MySQLi statements
function close_statement_if_exists(&$stmt)
{
    if ($stmt && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
}

/**
 * Calculates and saves the awarded points for all authors of a given journal.
 */
/**
 * Calculates and saves the awarded points for all authors of a given journal
 * based on the new supervisor-based scoring logic.
 */
function calculate_and_save_journal_points($conn, $journal_id, $indexing)
{
    // 1. Determine Base Points
    $base_points = 0;
    if (in_array($indexing, ['WoS', 'SCI'])) {
        $base_points = 15;
    } elseif (in_array($indexing, ['ESCI', 'Scopus'])) {
        $base_points = 10;
    } else {
        return; // No points for unknown indexing, so we stop here.
    }

    // 2. Fetch all authors for this journal who are splitting the score
    $sql_authors = "SELECT rit_faculty_id, is_supervisor FROM journal_authors WHERE journal_id = ? AND is_score_split = 1";
    $stmt_authors = $conn->prepare($sql_authors);
    if ($stmt_authors === false) {
        return;
    }

    $stmt_authors->bind_param("i", $journal_id);
    $stmt_authors->execute();
    $authors_result = $stmt_authors->get_result();

    $sharers = [];
    $supervisor_id = null;
    while ($row = $authors_result->fetch_assoc()) {
        $sharers[] = $row;
        if ($row['is_supervisor'] == 1) {
            $supervisor_id = $row['rit_faculty_id'];
        }
    }
    close_statement_if_exists($stmt_authors);

    $total_sharers = count($sharers);
    $total_supervisors = $supervisor_id ? 1 : 0; // We are only handling the case for one supervisor

    // 3. Apply the new scoring logic
    if ($total_sharers > 1 && $total_supervisors == 1) {
        // SCENARIO 1: More than 1 sharer and exactly 1 supervisor
        $supervisor_points = $base_points * 0.40;
        $remaining_points = $base_points * 0.60;
        $other_sharers_count = $total_sharers - 1;
        $points_for_others = ($other_sharers_count > 0) ? $remaining_points / $other_sharers_count : 0;

        // Update supervisor's score
        $sql_update_sup = "UPDATE journal_authors SET points_awarded = ? WHERE journal_id = ? AND rit_faculty_id = ?";
        $stmt_sup = $conn->prepare($sql_update_sup);
        $stmt_sup->bind_param("dis", $supervisor_points, $journal_id, $supervisor_id);
        $stmt_sup->execute();
        close_statement_if_exists($stmt_sup);

        // Update scores for other sharers
        $sql_update_others = "UPDATE journal_authors SET points_awarded = ? WHERE journal_id = ? AND is_score_split = 1 AND is_supervisor = 0";
        $stmt_others = $conn->prepare($sql_update_others);
        $stmt_others->bind_param("di", $points_for_others, $journal_id);
        $stmt_others->execute();
        close_statement_if_exists($stmt_others);

    } elseif ($total_sharers > 1) {
        // SCENARIO 2: More than 1 sharer, but not the supervisor scenario (e.g., 0 or >1 supervisors)
        $points_per_sharer = $base_points / $total_sharers;
        $sql_update = "UPDATE journal_authors SET points_awarded = ? WHERE journal_id = ? AND is_score_split = 1";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $points_per_sharer, $journal_id);
        $stmt_update->execute();
        close_statement_if_exists($stmt_update);

    } elseif ($total_sharers == 1) {
        // SCENARIO 3: Exactly one person is splitting the score (they get full points)
        $sql_update = "UPDATE journal_authors SET points_awarded = ? WHERE journal_id = ? AND is_score_split = 1";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $base_points, $journal_id);
        $stmt_update->execute();
        close_statement_if_exists($stmt_update);
    }

    // 4. Finally, set points to 0 for anyone associated with this journal who is NOT splitting the score
    $sql_zero_out = "UPDATE journal_authors SET points_awarded = 0 WHERE journal_id = ? AND is_score_split = 0";
    $stmt_zero = $conn->prepare($sql_zero_out);
    $stmt_zero->bind_param("i", $journal_id);
    $stmt_zero->execute();
    close_statement_if_exists($stmt_zero);
}
/**
 * Calculates and saves book chapter points for all authors of a specific chapter.
 */
/**
 * Calculates and saves book chapter points for all authors, applying the
 * new supervisor-based scoring logic.
 */
function calculate_and_save_book_chapter_points($conn, $book_chapter_id, $indexing_type)
{
    // 1. Determine Base Points for Book Chapters
    $base_points = 0;
    if ($indexing_type === 'Scopus') {
        $base_points = 5;
    } elseif ($indexing_type === 'ISBN') {
        $base_points = 3;
    } else {
        return; // No points for unknown indexing
    }

    // 2. Fetch all authors for this book chapter who are splitting the score
    $sql_authors = "SELECT rit_faculty_id, is_supervisor FROM book_chapter_authors WHERE book_chapter_id = ? AND is_score_split = 1";
    $stmt_authors = $conn->prepare($sql_authors);
    if ($stmt_authors === false) {
        return;
    }

    $stmt_authors->bind_param("i", $book_chapter_id);
    $stmt_authors->execute();
    $authors_result = $stmt_authors->get_result();

    $sharers = [];
    $supervisor_id = null;
    while ($row = $authors_result->fetch_assoc()) {
        $sharers[] = $row;
        if ($row['is_supervisor'] == 1) {
            $supervisor_id = $row['rit_faculty_id'];
        }
    }
    close_statement_if_exists($stmt_authors);

    $total_sharers = count($sharers);
    $total_supervisors = $supervisor_id ? 1 : 0;

    // 3. Apply the new scoring logic
    if ($total_sharers > 1 && $total_supervisors == 1) {
        // SCENARIO 1: More than 1 sharer and exactly 1 supervisor
        $supervisor_points = $base_points * 0.40;
        $remaining_points = $base_points * 0.60;
        $other_sharers_count = $total_sharers - 1;
        $points_for_others = ($other_sharers_count > 0) ? $remaining_points / $other_sharers_count : 0;

        // Update supervisor's score
        $sql_update_sup = "UPDATE book_chapter_authors SET points_awarded = ? WHERE book_chapter_id = ? AND rit_faculty_id = ?";
        $stmt_sup = $conn->prepare($sql_update_sup);
        $stmt_sup->bind_param("dis", $supervisor_points, $book_chapter_id, $supervisor_id);
        $stmt_sup->execute();
        close_statement_if_exists($stmt_sup);

        // Update scores for other sharers
        $sql_update_others = "UPDATE book_chapter_authors SET points_awarded = ? WHERE book_chapter_id = ? AND is_score_split = 1 AND is_supervisor = 0";
        $stmt_others = $conn->prepare($sql_update_others);
        $stmt_others->bind_param("di", $points_for_others, $book_chapter_id);
        $stmt_others->execute();
        close_statement_if_exists($stmt_others);

    } elseif ($total_sharers > 1) {
        // SCENARIO 2: More than 1 sharer, but not the specific supervisor scenario (equal split)
        $points_per_sharer = $base_points / $total_sharers;
        $sql_update = "UPDATE book_chapter_authors SET points_awarded = ? WHERE book_chapter_id = ? AND is_score_split = 1";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $points_per_sharer, $book_chapter_id);
        $stmt_update->execute();
        close_statement_if_exists($stmt_update);

    } elseif ($total_sharers == 1) {
        // SCENARIO 3: Exactly one person gets the full score
        $sql_update = "UPDATE book_chapter_authors SET points_awarded = ? WHERE book_chapter_id = ? AND is_score_split = 1";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $base_points, $book_chapter_id);
        $stmt_update->execute();
        close_statement_if_exists($stmt_update);
    }

    // 4. Finally, set points to 0 for anyone not splitting the score
    $sql_zero_out = "UPDATE book_chapter_authors SET points_awarded = 0 WHERE book_chapter_id = ? AND is_score_split = 0";
    $stmt_zero = $conn->prepare($sql_zero_out);
    $stmt_zero->bind_param("i", $book_chapter_id);
    $stmt_zero->execute();
    close_statement_if_exists($stmt_zero);
}
// ACTION 1: SAVE A NEW JOURNAL
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_new_journal'])) {

    // Retrieve variables from POST
    $faculty_id = $_POST['faculty_id'];
    $doi = $_POST['doi'];
    // ... other variables ...

    // 💥 STEP 1: Fetch the Department ID of the submitting faculty
    $sql_dept = "SELECT department FROM faculty WHERE faculty_id = ?";
    $stmt_dept = $conn->prepare($sql_dept);
    if ($stmt_dept === false) {
        die('Error preparing department query: ' . $conn->error);
    }
    $stmt_dept->bind_param("s", $faculty_id);
    $stmt_dept->execute();
    $result_dept = $stmt_dept->get_result();
    $faculty_dept_row = $result_dept->fetch_assoc();

    if (!$faculty_dept_row) {
        die("Error: Faculty ID not found in the faculty table.");
    }

    $submitting_department = $faculty_dept_row['department'];
    close_statement_if_exists($stmt_dept);

    // 💥 STEP 2: UNIQUE CHECK (using $doi and $submitting_department)
    $sql_check = "SELECT j.id 
                  FROM journals j
                  INNER JOIN faculty f ON j.faculty_id = f.faculty_id
                  WHERE j.doi = ? 
                  AND f.department = ?";

    $stmt_check = $conn->prepare($sql_check);
    if ($stmt_check === false) {
        die('Error preparing unique check query: ' . $conn->error);
    }
    $stmt_check->bind_param("ss", $_POST['doi'], $submitting_department);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows > 0) {
        // A record with this DOI already exists for this department
        die("Error: This journal (based on DOI) has already been entered by a faculty member in the same department (" . $submitting_department . ").");
    }
    close_statement_if_exists($stmt_check);

    // 💥 MODIFIED: ALL POST FIELDS ARE NOW REQUIRED
    $required_fields = [
        'faculty_id',
        'title',
        'journal_name',
        'publication_year',
        'indexing',
        'volume',
        'issue',
        'page_numbers',
        'doi',
        'no_of_authors',
        'no_of_rit_authors'
    ];

    // Check for missing keys or keys that are present but empty (handles most fields)
    if (
        array_filter(array_intersect_key($_POST, array_flip($required_fields)), function ($value) {
            return empty($value);
        })
    ) {
        die("Error: Please fill all text and numerical fields.");
    }

    // ------------------------------------------------------------------
    // 💥 File Upload Validation (Mandatory proof_filepath)
    // ------------------------------------------------------------------
    if (!isset($_FILES['no_objection_proof']) || $_FILES['no_objection_proof']['error'] !== UPLOAD_ERR_OK) {
        die("Error: The Document/Proof file is required for new entries.");
    }

    // Initialize Variables (No longer need the !empty() ternary checks)
    $doi = $_POST['doi'];
    $volume = $_POST['volume'];
    $issue = $_POST['issue'];
    $pages = $_POST['page_numbers'];


    // ------------------------------------------------------------------
    // 💥 ADDED: Validation for REQUIRED Document/Proof
    // ------------------------------------------------------------------
    if (!isset($_FILES['no_objection_proof']) || $_FILES['no_objection_proof']['error'] !== UPLOAD_ERR_OK) {
        die("Error: The Document/Proof file is required.");
    }

    $proof_filepath = null;

    // The file upload block now only runs if the file is successfully uploaded (validated above)
    // Removed the 'if' condition around the file handling block as it's now mandatory.
    $upload_dir = 'uploads/journals/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $file_name = uniqid() . '-' . basename($_FILES["no_objection_proof"]["name"]);
    $target_file = $upload_dir . $file_name;

    if (move_uploaded_file($_FILES["no_objection_proof"]["tmp_name"], $target_file)) {
        $proof_filepath = $target_file;
    } else {
        die("Error: Failed to move uploaded file.");
    }


    // ------------------------------------------------------------------
    // Database Insertion (No change needed here, bind string is correct)
    // ------------------------------------------------------------------
    $sql_journal = "INSERT INTO journals (faculty_id, title, journal_name, publication_year, indexing, volume, issue, page_numbers, doi, no_of_authors, no_of_rit_authors, proof_filepath) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_journal = $conn->prepare($sql_journal);

    if ($stmt_journal === false) {
        die('Error preparing SQL statement for journal save: ' . $conn->error);
    }

    // BIND STRING: 12 characters (sssisssssiis) matching 12 placeholders
    $stmt_journal->bind_param(
        "sssisssssiis", // This bind string is now correct for your data types
        $_POST['faculty_id'],
        $_POST['title'],
        $_POST['journal_name'],
        $_POST['publication_year'],
        $_POST['indexing'],
        $volume,
        $issue,
        $pages,
        $doi, // Now guaranteed to have a value (string)
        $_POST['no_of_authors'],
        $_POST['no_of_rit_authors'],
        $proof_filepath // Now guaranteed to have a path if file moved successfully
    );

    if ($stmt_journal->execute()) {
        $journal_id = $conn->insert_id;
        $author_input_name = isset($_POST['rit_author_id']) ? 'rit_author_id' : 'rit_author_name';

        if (isset($_POST[$author_input_name]) && is_array($_POST[$author_input_name])) {
            $sql_author = "INSERT INTO journal_authors (journal_id, rit_faculty_id, is_score_split, is_supervisor) VALUES (?, ?, ?, ?)";
            $stmt_author = $conn->prepare($sql_author);

            if ($stmt_author === false) {
                die('Error preparing author save: ' . $conn->error);
            }

            foreach ($_POST[$author_input_name] as $index => $author_id) { // $author_id here must be the Faculty ID
                if (!empty($author_id)) {
                    $is_split = in_array($index, array_keys($_POST['is_score_split'] ?? [])) ? 1 : 0;
                    $is_supervisor = in_array($index, array_keys($_POST['is_supervisor'] ?? [])) ? 1 : 0;

                    // Binding: i (int), s (string-Faculty ID), i (int), i (int)
                    $stmt_author->bind_param("isii", $journal_id, $author_id, $is_split, $is_supervisor);
                    $stmt_author->execute();
                }
            }
            close_statement_if_exists($stmt_author);
        }

        // 💥 NEW: Calculate and save points for all authors of this newly inserted journal
        // This function must be defined elsewhere in your script.
        if (isset($_POST['indexing'])) {
            calculate_and_save_journal_points($conn, $journal_id, $_POST['indexing']);
        }

        // Redirect after successful save and calculation
        header("Location: viewhod_part_b.php?status=saved&faculty_id=" . urlencode($_POST['faculty_id']));
        exit(); // Always use exit() after header("Location: ...")
    } else {
        echo "Error saving journal: " . $stmt_journal->error;
    }
    close_statement_if_exists($stmt_journal);
}

// ACTION 2: UPDATE AN EXISTING JOURNAL
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_journal'])) {


    // Check for mandatory ID first
    if (empty($_POST['journal_id']))
        die("Required fields are missing for update.");

    $journal_id = $_POST['journal_id'];

    // 💥 MODIFIED: ALL POST FIELDS ARE NOW REQUIRED
    $required_fields = [
        'faculty_id',
        'title',
        'journal_name',
        'publication_year',
        'indexing',
        'volume',
        'issue',
        'page_numbers',
        'doi',
        'no_of_authors',
        'no_of_rit_authors'
    ];

    // Check for missing keys or keys that are present but empty
    if (
        array_filter(array_intersect_key($_POST, array_flip($required_fields)), function ($value) {
            return empty($value);
        })
    ) {
        die("Error: Please fill all required fields before updating.");
    }

    // Initialize Variables (No longer need the !empty() ternary checks)
    $volume = $_POST['volume'];
    $issue = $_POST['issue'];
    $pages = $_POST['page_numbers'];
    $doi = $_POST['doi'];

    // NOTE ON DOCUMENT FIELD: 
    // The proof/document field logic is more complex on an UPDATE
    // because you generally don't require the user to re-upload the file.
    // The SQL doesn't currently include 'proof_filepath', so if you need to update it,
    // you'd need to add that logic and potentially validate a new upload if the user provides one.
    // For now, only DOI and the standard fields are validated.

    $sql = "UPDATE journals SET faculty_id = ?, title = ?, journal_name = ?, publication_year = ?, indexing = ?, volume = ?, issue = ?, page_numbers = ?, doi = ?, no_of_authors = ?, no_of_rit_authors = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die('Error preparing SQL statement for journal update: ' . $conn->error);
    }

    // BIND STRING: 12 characters (sssisssssiis) matching 12 placeholders
    $stmt->bind_param(
        "sssisssssiis",
        $_POST['faculty_id'],
        $_POST['title'],
        $_POST['journal_name'],
        $_POST['publication_year'],
        $_POST['indexing'],
        $volume,
        $issue,
        $pages,
        $doi, // Now guaranteed to have a value (string)
        $_POST['no_of_authors'],
        $_POST['no_of_rit_authors'],
        $journal_id
    );

    if ($stmt->execute()) {
        // Delete and re-insert authors
        $stmt_delete_authors = $conn->prepare("DELETE FROM journal_authors WHERE journal_id = ?");
        if ($stmt_delete_authors === false) {
            die('Error preparing author delete: ' . $conn->error);
        }
        $stmt_delete_authors->bind_param("i", $journal_id);
        $stmt_delete_authors->execute();
        close_statement_if_exists($stmt_delete_authors);

        // 💥 CORRECTED AUTHOR INSERTION LOGIC (Uses rit_faculty_id and is_supervisor)
        $author_input_name = isset($_POST['rit_author_id']) ? 'rit_author_id' : 'rit_author_name';

        if (isset($_POST[$author_input_name]) && is_array($_POST[$author_input_name])) {
            $sql_author = "INSERT INTO journal_authors (journal_id, rit_faculty_id, is_score_split, is_supervisor) VALUES (?, ?, ?, ?)";
            $stmt_author = $conn->prepare($sql_author);
            if ($stmt_author === false) {
                die('Error preparing author insert: ' . $conn->error);
            }

            foreach ($_POST[$author_input_name] as $index => $author_id) { // $author_id here must be the Faculty ID
                if (!empty($author_id)) {
                    $is_split = in_array($index, array_keys($_POST['is_score_split'] ?? [])) ? 1 : 0;
                    $is_supervisor = in_array($index, array_keys($_POST['is_supervisor'] ?? [])) ? 1 : 0;

                    // Binding: i (int), s (string-Faculty ID), i (int), i (int)
                    $stmt_author->bind_param("isii", $journal_id, $author_id, $is_split, $is_supervisor);
                    $stmt_author->execute();
                }
            }
            close_statement_if_exists($stmt_author);
        }

        calculate_and_save_journal_points($conn, $journal_id, $_POST['indexing']);

        header("Location: viewhod_part_b.php?status=updated&faculty_id=" . $_POST['faculty_id']);
        exit();
    } else {
        echo "Error updating journal: " . $stmt->error;
    }
    close_statement_if_exists($stmt);
}
// ACTION 3: DELETE A JOURNAL
if (isset($_GET['action']) && $_GET['action'] == 'delete_journal' && isset($_GET['id'])) {
    $id_to_delete = $_GET['id'];
    $faculty_id_redirect = $_GET['faculty_id'] ?? '';
    $stmt_authors = $conn->prepare("DELETE FROM journal_authors WHERE journal_id = ?");
    $stmt_authors->bind_param("i", $id_to_delete);
    $stmt_authors->execute();
    $stmt_journal = $conn->prepare("DELETE FROM journals WHERE id = ?");
    $stmt_journal->bind_param("i", $id_to_delete);
    $stmt_journal->execute();
    header("Location: viewhod_part_b.php?status=deleted&faculty_id=" . $faculty_id_redirect);
    exit();
}

// --- NEW PHP LOGIC FOR BOOK CHAPTERS ---
// ACTION 4: SAVE A NEW BOOK CHAPTER
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_new_book_chapter'])) {

    // --- 0. Initial Validation (Keep your existing validation logic) ---
    $required_fields = ['faculty_id', 'chapter_title', 'book_title', 'publication_year', 'indexing_type', 'no_of_authors', 'no_of_rit_authors_book'];

    // Improved validation for completeness and safety (ensures all fields are set AND not empty)
    $all_required_present = true;
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            $all_required_present = false;
            break;
        }
    }

    if (!$all_required_present) {
        die("Error: Please fill all required fields.");
    }

    // --- 1. Fetch Submitting Faculty Department ---
    $faculty_id = $_POST['faculty_id'];
    $sql_dept = "SELECT department FROM faculty WHERE faculty_id = ?";
    $stmt_dept = $conn->prepare($sql_dept);

    if ($stmt_dept === false) {
        die('Error preparing department query: ' . $conn->error);
    }
    $stmt_dept->bind_param("s", $faculty_id);
    $stmt_dept->execute();
    $result_dept = $stmt_dept->get_result();
    $faculty_dept_row = $result_dept->fetch_assoc();

    if (!$faculty_dept_row) {
        die("Error: Faculty ID not found in the faculty table.");
    }

    $submitting_department = $faculty_dept_row['department'];
    $stmt_dept->close(); // Close the department statement

    // --- 2. Determine Optional/Nullable Fields ---
    $isbn = !empty($_POST['isbn']) ? $_POST['isbn'] : null;
    $publisher = !empty($_POST['publisher']) ? $_POST['publisher'] : null;

    // --- 3. UNIQUE CHECK: ISBN + Department ---
    if (!empty($isbn)) {
        // Query looks for any existing book chapter where the ISBN matches AND the submitting faculty's department matches.
        $sql_check = "SELECT bc.id 
                      FROM book_chapters bc
                      INNER JOIN faculty f ON bc.faculty_id = f.faculty_id
                      WHERE bc.isbn = ? 
                      AND f.department = ?";

        $stmt_check = $conn->prepare($sql_check);
        if ($stmt_check === false) {
            die('Error preparing book check query: ' . $conn->error);
        }

        $stmt_check->bind_param("ss", $isbn, $submitting_department);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $stmt_check->close(); // Close before dying
            die("Error: This book (based on ISBN) has already been entered by a faculty member in the same department (" . $submitting_department . ").");
        }

        $stmt_check->close();
    }
    // If ISBN is empty, we proceed without the check.

    // --- 4. File Upload Logic ---
    $proof_filepath = null;
    if (isset($_FILES['book_proof_file']) && $_FILES['book_proof_file']['error'] == 0) {
        $upload_dir = 'uploads/book_chapters/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_name = uniqid() . '-' . basename($_FILES["book_proof_file"]["name"]);
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES["book_proof_file"]["tmp_name"], $target_file)) {
            $proof_filepath = $target_file;
        }
    }

    // --- 5. Main Book Chapter Insertion ---
    $sql_chapter = "INSERT INTO book_chapters (faculty_id, chapter_title, book_title, publisher, publication_year, indexing_type, isbn, no_of_authors, no_of_rit_authors, proof_filepath) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_chapter = $conn->prepare($sql_chapter);

    // Bind string: ssssisiiis (String, String, String, String, Integer, String, String, Integer, Integer, String)
    $stmt_chapter->bind_param(
        "ssssisiiis",
        $_POST['faculty_id'],
        $_POST['chapter_title'],
        $_POST['book_title'],
        $publisher,
        $_POST['publication_year'],
        $_POST['indexing_type'],
        $isbn,
        $_POST['no_of_authors'],
        $_POST['no_of_rit_authors_book'],
        $proof_filepath
    );

    if ($stmt_chapter->execute()) {
        $book_chapter_id = $conn->insert_id;
        $authors_inserted = false; // Flag to track if any authors were successfully inserted

        // --- 6. Book Chapter Author Insertion (MODIFIED) ---
        // Checks for the array of Faculty IDs
        if (isset($_POST['rit_faculty_id_book']) && is_array($_POST['rit_faculty_id_book'])) {

            // NEW SQL: Insert book_chapter_id, rit_faculty_id, is_score_split, and is_supervisor
            $sql_author = "INSERT INTO book_chapter_authors (book_chapter_id, rit_faculty_id, is_score_split, is_supervisor) VALUES (?, ?, ?, ?)";
            $stmt_author = $conn->prepare($sql_author);

            if ($stmt_author === false) {
                die('Error preparing author save: ' . $conn->error);
            }

            foreach ($_POST['rit_faculty_id_book'] as $index => $faculty_id) {
                if (!empty($faculty_id)) {
                    // Correctly check 'score_split_book' and 'supervisor_book' arrays using the index
                    $is_split = in_array($index, $_POST['score_split_book'] ?? []) ? 1 : 0;
                    $is_supervisor = in_array($index, $_POST['supervisor_book'] ?? []) ? 1 : 0;

                    $stmt_author->bind_param("isii", $book_chapter_id, $faculty_id, $is_split, $is_supervisor);
                    if ($stmt_author->execute()) {
                        $authors_inserted = true; // Set flag if insertion was successful
                    }
                }
            }
            $stmt_author->close();
        }

        // --- 7. Point Calculation and Save (CONDITIONAL) ---
        // ONLY calculate points if at least one author was successfully inserted.
        if ($authors_inserted && isset($_POST['indexing_type'])) {
            calculate_and_save_book_chapter_points($conn, $book_chapter_id, $_POST['indexing_type']);
        }

        // --- 8. Success Redirection ---
        header("Location: viewhod_part_b.php?status=saved_chapter&faculty_id=" . urlencode($_POST['faculty_id']));
        exit();
    } else {
        echo "Error saving book chapter: " . $stmt_chapter->error;
    }

    $stmt_chapter->close();
}
// ACTION 5: UPDATE AN EXISTING BOOK CHAPTER
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_book_chapter'])) {

    // --- 0. Initial Validation ---
    if (empty($_POST['book_chapter_id'])) {
        die("Error: Book Chapter ID is missing for the update.");
    }
    $book_chapter_id = $_POST['book_chapter_id'];

    $required_fields = ['faculty_id', 'chapter_title', 'book_title', 'publication_year', 'indexing_type', 'no_of_authors', 'no_of_rit_authors_book'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            die("Error: Please fill all required fields for the update.");
        }
    }

    // --- 1. Handle Optional Fields and File Upload ---
    $isbn = !empty($_POST['isbn']) ? $_POST['isbn'] : null;
    $publisher = !empty($_POST['publisher']) ? $_POST['publisher'] : null;

    // NOTE: File upload on update is optional. This example doesn't handle re-uploading a file.
    // You would need to add logic to check $_FILES if you want to allow changing the proof file.

    // --- 2. Main Book Chapter Update Query ---
    $sql_update = "UPDATE book_chapters SET 
                    faculty_id = ?, 
                    chapter_title = ?, 
                    book_title = ?, 
                    publisher = ?, 
                    publication_year = ?, 
                    indexing_type = ?, 
                    isbn = ?, 
                    no_of_authors = ?, 
                    no_of_rit_authors = ? 
                   WHERE id = ?";

    $stmt_update = $conn->prepare($sql_update);
    if ($stmt_update === false) {
        die('Error preparing book chapter update query: ' . $conn->error);
    }

    // Bind parameters: s, s, s, s, i, s, s, i, i, i
    $stmt_update->bind_param(
        "ssssisiiis",
        $_POST['faculty_id'],
        $_POST['chapter_title'],
        $_POST['book_title'],
        $publisher,
        $_POST['publication_year'],
        $_POST['indexing_type'],
        $isbn,
        $_POST['no_of_authors'],
        $_POST['no_of_rit_authors_book'],
        $book_chapter_id
    );

    if ($stmt_update->execute()) {
        // --- 3. Delete and Re-insert Authors ---
        $stmt_delete_authors = $conn->prepare("DELETE FROM book_chapter_authors WHERE book_chapter_id = ?");
        $stmt_delete_authors->bind_param("i", $book_chapter_id);
        $stmt_delete_authors->execute();
        $stmt_delete_authors->close();

        // --- 4. Re-insert RIT Authors ---
        if (isset($_POST['rit_faculty_id_book']) && is_array($_POST['rit_faculty_id_book'])) {
            $sql_author = "INSERT INTO book_chapter_authors (book_chapter_id, rit_faculty_id, is_score_split, is_supervisor) VALUES (?, ?, ?, ?)";
            $stmt_author = $conn->prepare($sql_author);

            if ($stmt_author === false) {
                die('Error preparing author insert on update: ' . $conn->error);
            }

            foreach ($_POST['rit_faculty_id_book'] as $index => $faculty_id) {
                if (!empty($faculty_id)) {
                    // Correctly check the checkbox arrays
                    $is_split = isset($_POST['score_split_book'][$index]) ? 1 : 0;
                    $is_supervisor = isset($_POST['supervisor_book'][$index]) ? 1 : 0;

                    $stmt_author->bind_param("isii", $book_chapter_id, $faculty_id, $is_split, $is_supervisor);
                    $stmt_author->execute();
                }
            }
            $stmt_author->close();
        }

        // --- 5. Recalculate Points ---
        calculate_and_save_book_chapter_points($conn, $book_chapter_id, $_POST['indexing_type']);

        // --- 6. Redirect ---
        header("Location: viewhod_part_b.php?status=updated_chapter&faculty_id=" . urlencode($_POST['faculty_id']));
        exit();

    } else {
        echo "Error updating book chapter: " . $stmt_update->error;
    }
    $stmt_update->close();
}
// ACTION 6: DELETE A BOOK CHAPTER
if (isset($_GET['action']) && $_GET['action'] == 'delete_book_chapter' && isset($_GET['id'])) {
    $id_to_delete = $_GET['id'];
    $faculty_id_redirect = $_GET['faculty_id'] ?? '';

    // 💥 STEP 1: Identify all RIT authors BEFORE deleting records (CRITICAL)
    $authors_to_update = [];
    $sql_fetch_authors = "SELECT rit_faculty_id FROM book_chapter_authors WHERE book_chapter_id = ?";
    $stmt_fetch = $conn->prepare($sql_fetch_authors);
    $stmt_fetch->bind_param("i", $id_to_delete);
    $stmt_fetch->execute();
    $result_fetch = $stmt_fetch->get_result();

    while ($row = $result_fetch->fetch_assoc()) {
        if (!empty($row['rit_faculty_id'])) {
            $authors_to_update[] = $row['rit_faculty_id'];
        }
    }
    $stmt_fetch->close();

    // STEP 2: Delete associated authors (Existing Logic)
    $stmt_authors = $conn->prepare("DELETE FROM book_chapter_authors WHERE book_chapter_id = ?");
    $stmt_authors->bind_param("i", $id_to_delete);
    $stmt_authors->execute();
    $stmt_authors->close();

    // STEP 3: Delete main book chapter record (Existing Logic)
    $stmt_chapter = $conn->prepare("DELETE FROM book_chapters WHERE id = ?");
    $stmt_chapter->bind_param("i", $id_to_delete);
    $stmt_chapter->execute();
    $stmt_chapter->close();

    // 💥 STEP 4: Trigger Total Score Recalculation for Affected Authors
    // This calls the function (which you must implement) to update the overall score
    // for all faculty members who were authors on the deleted chapter.
    $unique_authors = array_unique($authors_to_update);

    foreach ($unique_authors as $rit_faculty_id) {
        // Assuming you have a function to recalculate and update the overall score
        // based on the total points_awarded in the book_chapter_authors table.
        // You MUST ensure this function exists and is accessible.
        // Example: recalculate_faculty_total_book_points($conn, $rit_faculty_id); 
    }

    // STEP 5: Redirect
    header("Location:viewhod_part_b.php?status=deleted_chapter&faculty_id=" . urlencode($faculty_id_redirect));
    exit();
}

// --- NEW PHP LOGIC FOR SCOPUS CITATIONS ---

// ACTION 7: SAVE A NEW SCOPUS CITATION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_scopus_citation'])) {
    $required_fields = ['faculty_id', 'citation_link', 'citation_count'];
    if (count(array_filter(array_intersect_key($_POST, array_flip($required_fields)))) != count($required_fields)) {
        die("Error: Please fill all required fields.");
    }

    $sql = "INSERT INTO scopus_citations (faculty_id, citation_link, citation_count) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $_POST['faculty_id'], $_POST['citation_link'], $_POST['citation_count']);

    if ($stmt->execute()) {
        header("Location: viewhod_part_b.php?status=saved_citation&faculty_id=" . urlencode($_POST['faculty_id']));
        exit();
    } else {
        echo "Error saving citation: " . $stmt->error;
    }
}

// ACTION 8: UPDATE A SCOPUS CITATION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_scopus_citation'])) {
    if (empty($_POST['scopus_id']))
        die("Required fields are missing for update.");

    $scopus_id = $_POST['scopus_id'];

    $sql = "UPDATE scopus_citations SET faculty_id = ?, citation_link = ?, citation_count = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssii", $_POST['faculty_id'], $_POST['citation_link'], $_POST['citation_count'], $scopus_id);

    if ($stmt->execute()) {
        header("Location:viewhod_part_b.php?status=updated_citation&faculty_id=" . urlencode($_POST['faculty_id']));
        exit();
    } else {
        echo "Error updating citation: " . $stmt->error;
    }
}
// ACTION 9: DELETE A SCOPUS CITATION
if (isset($_GET['action']) && $_GET['action'] == 'delete_scopus_citation' && isset($_GET['id'])) {
    $id_to_delete = $_GET['id'];
    $faculty_id_redirect = $_GET['faculty_id'] ?? '';

    $stmt = $conn->prepare("DELETE FROM scopus_citations WHERE id = ?");
    $stmt->bind_param("i", $id_to_delete);
    $stmt->execute();

    header("Location:viewhod_part_b.php?status=deleted_citation&faculty_id=" . urlencode($faculty_id_redirect));
    exit();
}
// Fetch data for the edit forms
$action = $_GET['action'] ?? 'view';
$journal_to_edit = null;

if ($action == 'edit_journal' && isset($_GET['id'])) {
    $journal_id = $_GET['id'];

    // 1. Fetch main journal details
    $stmt = $conn->prepare("SELECT * FROM journals WHERE id = ?");
    if ($stmt === false) {
        die('Error preparing journal fetch: ' . $conn->error);
    }
    $stmt->bind_param("i", $journal_id);
    $stmt->execute();
    $journal_to_edit = $stmt->get_result()->fetch_assoc();
    // Use the utility function to close statement
    close_statement_if_exists($stmt);

    if ($journal_to_edit) {
        // 2. Fetch author details using JOIN (Matching NEW table structure)
        // We join journal_authors (ja) with faculty (f) to get the author's name
        $authors_stmt = $conn->prepare("
            SELECT 
                ja.rit_faculty_id,
                f.name AS author_name,
                ja.is_score_split,
                ja.is_supervisor
            FROM journal_authors ja
            JOIN faculty f ON ja.rit_faculty_id = f.faculty_id
            WHERE ja.journal_id = ?
        ");

        if ($authors_stmt === false) {
            die('Error preparing author fetch: ' . $conn->error);
        }
        $authors_stmt->bind_param("i", $journal_id);
        $authors_stmt->execute();
        $authors_result = $authors_stmt->get_result();

        $journal_to_edit['authors'] = [];
        while ($author_row = $authors_result->fetch_assoc()) {
            // This structure includes the name (author_name) for your JS and the ID for PHP logic
            $journal_to_edit['authors'][] = $author_row;
        }
        close_statement_if_exists($authors_stmt);
    }
}

$book_chapter_to_edit = null;
if ($action == 'edit_book_chapter' && isset($_GET['id'])) {
    $chapter_id = $_GET['id'];

    // 1. Fetch main book chapter details
    $stmt = $conn->prepare("SELECT * FROM book_chapters WHERE id = ?");
    $stmt->bind_param("i", $chapter_id);
    $stmt->execute();
    $book_chapter_to_edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 2. Fetch RIT author details (MODIFIED)
    // We join 'book_chapter_authors' (bca) with 'faculty' (f) to get the author's name
    // and select the necessary new columns (rit_faculty_id and is_supervisor).
    $authors_sql = "SELECT 
                        bca.rit_faculty_id, 
                        f.name AS author_name, 
                        bca.is_score_split,
                        bca.is_supervisor 
                    FROM book_chapter_authors bca
                    INNER JOIN faculty f ON bca.rit_faculty_id = f.faculty_id
                    WHERE bca.book_chapter_id = ?";

    $authors_stmt = $conn->prepare($authors_sql);
    $authors_stmt->bind_param("i", $chapter_id);
    $authors_stmt->execute();
    $authors_result = $authors_stmt->get_result();

    $book_chapter_to_edit['authors'] = [];
    while ($author_row = $authors_result->fetch_assoc()) {
        $book_chapter_to_edit['authors'][] = $author_row;
    }
    $authors_stmt->close();
}

$scopus_citation_to_edit = null;
if ($action == 'edit_scopus_citation' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM scopus_citations WHERE id = ?");
    $stmt->bind_param("i", $_GET['id']);
    $stmt->execute();
    $scopus_citation_to_edit = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score Details - Part B</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .main-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background-color: #fff;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
        }

        .sidebar a {
            display: block;
            padding: 15px;
            text-decoration: none;
            color: #555;
            font-weight: bold;
            border-radius: 5px;
            margin-bottom: 10px;
            transition: background-color 0.3s, color 0.3s;
        }

        .sidebar a:hover {
            background-color: #f1f1f1;
        }

        .sidebar a.active {
            background-color: #007bff;
            color: #fff;
        }

        .content-area {
            margin-left: 290px;
            flex-grow: 1;
            padding: 20px 40px;
        }

        h1,
        h2,
        h3,
        h4 {
            text-align: left;
            color: #222;
            margin-bottom: 15px;
        }

        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        table th {
            background-color: #007bff;
            color: white;
        }

        .logout-container {
            position: fixed;
            top: 10px;
            right: 20px;
            z-index: 1001;
        }

        .logout-container button {
            background-color: #dc3545;
            color: white;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
        }

        .actions a {
            margin-right: 10px;
            color: #007bff;
            text-decoration: none;
        }

        .actions a:last-child {
            color: #dc3545;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .form-grid-item label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-grid-item input,
        .form-grid-item select {
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .form-group-inline {
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #eee;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group-inline input[type="text"] {
            flex-grow: 1;
        }

        .table-header-with-button {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .back-button {
            display: inline-block;
            padding: 10px 15px;
            margin-bottom: 20px;
            margin-right: 10px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.2s ease;
            position: absolute;
            top: 20px;
            right: 20px;
        }
        .back-button:hover {
            background-color: #5a6268;
        }

        .back-button i {
            margin-left: 8px;
            /* Corrected from margin-right */
        }
    </style>
</head>

<body>
    <a href="displayhod.php" class="back-button">
        Back<i class="fas fa-arrow-right"></i>
    </a>

    <div class="main-container">
        <div class="sidebar">
            <a href="viewhod_part_a.php?faculty_id=<?php echo urlencode($selected_fid); ?>" class="<?php if ($current_page == 'viewhod_part_a.php')
                   echo 'active'; ?>">Part A</a>
            <a href="viewhod_part_b.php?faculty_id=<?php echo urlencode($selected_fid); ?>" class="<?php if ($current_page == 'viewhod_part_b.php')
                   echo 'active'; ?>">Part B</a>
            <a href="viewhod_part_c.php?faculty_id=<?php echo urlencode($selected_fid); ?>" class="<?php if ($current_page == 'viewhod_part_c.php')
                   echo 'active'; ?>">Part C</a>
        </div>

        <div class="content-area">
            <h3>Showing Part B Details for:
                <u><?php echo htmlspecialchars($selected_fid) . " - " . htmlspecialchars($faculty_name); ?></u>
            </h3>

            <div id="part-b-content">

                <div class="card">
                    <div class="card-header">
                        <h4>Patents</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Application No.</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                                <th>Inventors</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $patent_sql = "SELECT title, application_number, filed_date, status, inventors FROM patents WHERE faculty_id = ?";
                            $p_stmt = $conn->prepare($patent_sql);
                            $p_stmt->bind_param("s", $selected_fid);
                            $p_stmt->execute();
                            $p_result = $p_stmt->get_result();
                            if ($p_result->num_rows > 0) {
                                while ($row = $p_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($row['title']) . "</td><td>" . htmlspecialchars($row['application_number']) . "</td><td>" . htmlspecialchars($row['filed_date']) . "</td><td>" . htmlspecialchars($row['status']) . "</td><td>" . str_replace(',', ',<br>', htmlspecialchars($row['inventors'])) . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No patents found.</td></tr>";
                            }
                            $p_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Copyrights</h4>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Diary No.</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                                <th>Applicants</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $copyright_sql = "SELECT title_of_copyright, diary_number, filed_date, status, applicants FROM copyrights WHERE faculty_id = ?";
                            $c_stmt = $conn->prepare($copyright_sql);
                            $c_stmt->bind_param("s", $selected_fid);
                            $c_stmt->execute();
                            $c_result = $c_stmt->get_result();
                            if ($c_result->num_rows > 0) {
                                while ($row = $c_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($row['title_of_copyright']) . "</td><td>" . htmlspecialchars($row['diary_number']) . "</td><td>" . htmlspecialchars($row['filed_date']) . "</td><td>" . htmlspecialchars($row['status']) . "</td><td>" . str_replace(',', ',<br>', htmlspecialchars($row['applicants'])) . "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No copyrights found.</td></tr>";
                            }
                            $c_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header table-header-with-button">
                        <h4>Journals</h4>
                        <button id="showJournalFormBtn" class="btn">Add New Journal</button>
                    </div>
                    <div id="addJournalFormContainer" style="display: none; margin-top: 20px;">
                        <h4>Add New Journal</h4>
                        <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post"
                            enctype="multipart/form-data">
                            <input type="hidden" name="save_new_journal" value="1">
                            <div class="form-grid">
                                <div class="form-grid-item"><label>Faculty ID</label><input type="text"
                                        name="faculty_id" value="<?php echo htmlspecialchars($selected_fid); ?>"
                                        readonly></div>
                                <div class="form-grid-item"><label>Paper Title</label><input type="text" name="title"
                                        required></div>
                                <div class="form-grid-item"><label>Journal Name</label><input type="text"
                                        name="journal_name" required></div>
                                <div class="form-grid-item"><label>Publication Year</label><input type="number"
                                        name="publication_year" required></div>
                                <div class="form-grid-item"><label>Indexing</label><select name="indexing" required>
                                        <option value="">-- Select --</option>
                                        <option value="WoS">WoS</option>
                                        <option value="SCI">SCI</option>
                                        <option value="ESCI">ESCI</option>
                                        <option value="Scopus">Scopus</option>
                                    </select></div>
                                <div class="form-grid-item"><label>Volume</label><input type="text" name="volume"
                                        required></div>
                                <div class="form-grid-item"><label>Issue</label><input type="text" name="issue"
                                        required></div>
                                <div class="form-grid-item"><label>Page Numbers</label><input type="text"
                                        name="page_numbers" required></div>
                                <div class="form-grid-item"><label>DOI</label><input type="text" name="doi" required>
                                </div>
                                <div class="form-grid-item"><label>Total Authors</label><input type="number"
                                        name="no_of_authors" required></div>
                                <div class="form-grid-item"><label>RIT Authors</label><input type="number"
                                        name="no_of_rit_authors" id="no_of_rit_authors" required></div>
                                <div class="form-grid-item"><label>Proof Document</label><input type="file"
                                        name="no_objection_proof" required></div>
                            </div>
                            <div id="rit_authors_container"></div>
                            <button type="submit" class="btn" style="margin-top: 15px;">Save Journal</button>
                        </form>
                    </div>

                    <?php if ($action == 'edit_journal' && $journal_to_edit): ?>
                        <div id="journal-edit-form" style="margin-top: 20px;">
                            <h4>Edit Journal</h4>
                            <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post"
                                enctype="multipart/form-data">
                                <input type="hidden" name="update_journal" value="1">
                                <input type="hidden" name="journal_id" value="<?php echo $journal_to_edit['id']; ?>">
                                <input type="hidden" name="faculty_id"
                                    value="<?php echo htmlspecialchars($journal_to_edit['faculty_id']); ?>">
                                <div class="form-grid">
                                    <div class="form-grid-item"><label>Paper Title</label><input type="text" name="title"
                                            value="<?php echo htmlspecialchars($journal_to_edit['title']); ?>" required>
                                    </div>
                                    <div class="form-grid-item"><label>Journal Name</label><input type="text"
                                            name="journal_name"
                                            value="<?php echo htmlspecialchars($journal_to_edit['journal_name']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Publication Year</label><input type="number"
                                            name="publication_year"
                                            value="<?php echo htmlspecialchars($journal_to_edit['publication_year']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Indexing</label><select name="indexing" required>
                                            <option value="WoS" <?php if ($journal_to_edit['indexing'] == 'WoS')
                                                echo 'selected'; ?>>WoS</option>
                                            <option value="SCI" <?php if ($journal_to_edit['indexing'] == 'SCI')
                                                echo 'selected'; ?>>SCI</option>
                                            <option value="ESCI" <?php if ($journal_to_edit['indexing'] == 'ESCI')
                                                echo 'selected'; ?>>ESCI</option>
                                            <option value="Scopus" <?php if ($journal_to_edit['indexing'] == 'Scopus')
                                                echo 'selected'; ?>>Scopus</option>
                                        </select></div>
                                    <div class="form-grid-item"><label>Volume</label><input type="text" name="volume"
                                            value="<?php echo htmlspecialchars($journal_to_edit['volume']); ?>"></div>
                                    <div class="form-grid-item"><label>Issue</label><input type="text" name="issue"
                                            value="<?php echo htmlspecialchars($journal_to_edit['issue']); ?>"></div>
                                    <div class="form-grid-item"><label>Page Numbers</label><input type="text"
                                            name="page_numbers"
                                            value="<?php echo htmlspecialchars($journal_to_edit['page_numbers']); ?>"></div>
                                    <div class="form-grid-item"><label>DOI</label><input type="text" name="doi"
                                            value="<?php echo htmlspecialchars($journal_to_edit['doi']); ?>"></div>
                                    <div class="form-grid-item"><label>Total Authors</label><input type="number"
                                            name="no_of_authors"
                                            value="<?php echo htmlspecialchars($journal_to_edit['no_of_authors']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>RIT Authors</label><input type="number"
                                            id="edit_no_of_rit_authors" name="no_of_rit_authors"
                                            value="<?php echo htmlspecialchars($journal_to_edit['no_of_rit_authors']); ?>"
                                            required></div>
                                </div>
                                <h4 style="margin-top: 20px; text-align:left;">RIT Author Details</h4>
                                <div id="edit_rit_authors_container"></div>
                                <button type="submit" class="btn" style="margin-top: 15px;">Update Journal</button>
                                <a href="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>"
                                    class="btn-secondary">Cancel</a>
                            </form>
                        </div>
                    <?php endif; ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Journal Name</th>
                                <th>Year</th>
                                <th>Indexing</th>
                                <th>Vol/Issue</th>
                                <th>DOI</th>
                                <th>Authors (RIT/Total)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $journal_sql = "SELECT * FROM journals WHERE faculty_id = ?";
                            $j_stmt = $conn->prepare($journal_sql);
                            $j_stmt->bind_param("s", $selected_fid);
                            $j_stmt->execute();
                            $j_result = $j_stmt->get_result();
                            if ($j_result->num_rows > 0) {
                                while ($journal = $j_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($journal['title']) . "</td><td>" . htmlspecialchars($journal['journal_name']) . "</td><td>" . htmlspecialchars($journal['publication_year']) . "</td><td>" . htmlspecialchars($journal['indexing']) . "</td><td>" . htmlspecialchars($journal['volume']) . " / " . htmlspecialchars($journal['issue']) . "</td><td><a href='" . htmlspecialchars($journal['doi']) . "' target='_blank'>View Link</a></td><td>" . htmlspecialchars($journal['no_of_rit_authors']) . " / " . htmlspecialchars($journal['no_of_authors']) . "</td><td class='actions'><a href='viewhod_part_b.php?action=edit_journal&id=" . $journal['id'] . "&faculty_id=" . $selected_fid . "#journal-edit-form' title='Edit'><i class='fa-solid fa-pen'></i></a><a href='viewhod_part_b.php?action=delete_journal&id=" . $journal['id'] . "&faculty_id=" . $selected_fid . "' title='Delete' onclick='return confirm(\"Are you sure?\");'><i class='fa-solid fa-trash'></i></a></td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='8'>No journals found.</td></tr>";
                            }
                            $j_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header table-header-with-button">
                        <h4>Book Chapters</h4>
                        <button id="showBookFormBtn" class="btn">Add New Book Chapter</button>
                    </div>
                    <div id="addBookFormContainer" style="display: none; margin-top: 20px;">
                        <h4>Add New Book Chapter</h4>
                        <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post"
                            enctype="multipart/form-data">
                            <input type="hidden" name="save_new_book_chapter" value="1">
                            <div class="form-grid">
                                <div class="form-grid-item"><label>Faculty ID</label><input type="text"
                                        name="faculty_id" value="<?php echo htmlspecialchars($selected_fid); ?>"
                                        readonly></div>
                                <div class="form-grid-item"><label>Chapter Title</label><input type="text"
                                        name="chapter_title" required></div>
                                <div class="form-grid-item"><label>Book Title</label><input type="text"
                                        name="book_title" required></div>
                                <div class="form-grid-item"><label>Publication Year</label><input type="number"
                                        name="publication_year" required></div>
                                <div class="form-grid-item"><label>Publisher</label><input type="text" name="publisher">
                                </div>
                                <div class="form-grid-item"><label>Indexing Type</label><select name="indexing_type"
                                        required>
                                        <option value="">-- Select --</option>
                                        <option value="Scopus">Scopus</option>
                                        <option value="ISBN">ISBN</option>
                                    </select></div>
                                <div class="form-grid-item"><label>ISBN</label><input type="text" name="isbn"></div>
                                <div class="form-grid-item"><label>Total Authors</label><input type="number"
                                        name="no_of_authors" required></div>
                                <div class="form-grid-item"><label>RIT Authors</label><input type="number"
                                        name="no_of_rit_authors_book" id="no_of_rit_authors_book" required></div>
                                <div class="form-grid-item"><label>Proof Document</label><input type="file"
                                        name="book_proof_file"></div>
                            </div>
                            <div id="rit_authors_container_book"></div>
                            <button type="submit" class="btn" style="margin-top: 15px;">Save Book Chapter</button>
                        </form>
                    </div>

                    <?php if ($action == 'edit_book_chapter' && $book_chapter_to_edit): ?>
                        <div id="book-chapter-edit-form" style="margin-top: 20px;">
                            <h4>Edit Book Chapter</h4>
                            <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post"
                                enctype="multipart/form-data">
                                <input type="hidden" name="update_book_chapter" value="1">
                                <input type="hidden" name="book_chapter_id"
                                    value="<?php echo $book_chapter_to_edit['id']; ?>">
                                <input type="hidden" name="faculty_id"
                                    value="<?php echo htmlspecialchars($book_chapter_to_edit['faculty_id']); ?>">
                                <div class="form-grid">
                                    <div class="form-grid-item"><label>Chapter Title</label><input type="text"
                                            name="chapter_title"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['chapter_title']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Book Title</label><input type="text"
                                            name="book_title"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['book_title']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Publication Year</label><input type="number"
                                            name="publication_year"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['publication_year']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Publisher</label><input type="text" name="publisher"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['publisher']); ?>">
                                    </div>
                                    <div class="form-grid-item"><label>Indexing</label><select name="indexing_type"
                                            required>
                                            <option value="Scopus" <?php if ($book_chapter_to_edit['indexing_type'] == 'Scopus')
                                                echo 'selected'; ?>>
                                                Scopus</option>
                                            <option value="ISBN" <?php if ($book_chapter_to_edit['indexing_type'] == 'ISBN')
                                                echo 'selected'; ?>>ISBN</option>
                                        </select></div>
                                    <div class="form-grid-item"><label>ISBN</label><input type="text" name="isbn"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['isbn']); ?>"></div>
                                    <div class="form-grid-item"><label>Total Authors</label><input type="number"
                                            name="no_of_authors"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['no_of_authors']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>RIT Authors</label><input type="number"
                                            id="edit_no_of_rit_authors_book" name="no_of_rit_authors_book"
                                            value="<?php echo htmlspecialchars($book_chapter_to_edit['no_of_rit_authors']); ?>"
                                            required></div>
                                </div>
                                <h4 style="margin-top: 20px; text-align:left;">RIT Author Details</h4>
                                <div id="edit_rit_authors_container_book"></div>
                                <button type="submit" class="btn" style="margin-top: 15px;">Update Book Chapter</button>
                                <a href="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>"
                                    class="btn-secondary">Cancel</a>
                            </form>
                        </div>
                    <?php endif; ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Chapter Title</th>
                                <th>Book Title</th>
                                <th>Year</th>
                                <th>Indexing</th>
                                <th>Publisher</th>
                                <th>ISBN</th>
                                <th>Authors (RIT/Total)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $bc_sql = "SELECT bc.* FROM book_chapters bc WHERE bc.faculty_id = ? GROUP BY bc.id";
                            $bc_stmt = $conn->prepare($bc_sql);
                            $bc_stmt->bind_param("s", $selected_fid);
                            $bc_stmt->execute();
                            $bc_result = $bc_stmt->get_result();
                            if ($bc_result->num_rows > 0) {
                                while ($chapter = $bc_result->fetch_assoc()) {
                                    $author_count = htmlspecialchars($chapter['no_of_rit_authors']) . " / " . htmlspecialchars($chapter['no_of_authors']);
                                    echo "<tr><td>" . htmlspecialchars($chapter['chapter_title']) . "</td><td>" . htmlspecialchars($chapter['book_title']) . "</td><td>" . htmlspecialchars($chapter['publication_year']) . "</td><td>" . htmlspecialchars($chapter['indexing_type']) . "</td><td>" . htmlspecialchars($chapter['publisher']) . "</td><td>" . htmlspecialchars($chapter['isbn']) . "</td><td>" . $author_count . "</td><td class='actions'><a href='viewhod_part_b.php?action=edit_book_chapter&id=" . $chapter['id'] . "&faculty_id=" . $selected_fid . "#book-chapter-edit-form' title='Edit'><i class='fa-solid fa-pen'></i></a><a href='viewhod_part_b.php?action=delete_book_chapter&id=" . $chapter['id'] . "&faculty_id=" . $selected_fid . "' title='Delete' onclick='return confirm(\"Are you sure?\");'><i class='fa-solid fa-trash'></i></a></td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='8'>No book chapters found.</td></tr>";
                            }
                            $bc_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header table-header-with-button">
                        <h4>Scopus Citations</h4>
                        <button id="showScopusFormBtn" class="btn">Add New Scopus Citation</button>
                    </div>
                    <div id="addScopusFormContainer" style="display: none; margin-top: 20px;">
                        <h4>Add New Scopus Citation</h4>
                        <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post">
                            <input type="hidden" name="save_scopus_citation" value="1">
                            <div class="form-grid">
                                <div class="form-grid-item"><label>Faculty ID</label><input type="text"
                                        name="faculty_id" value="<?php echo htmlspecialchars($selected_fid); ?>"
                                        readonly></div>
                                <div class="form-grid-item"><label>Scopus Link</label><input type="url"
                                        name="citation_link" required></div>
                                <div class="form-grid-item"><label>Citation Count</label><input type="number"
                                        name="citation_count" required></div>
                            </div>
                            <button type="submit" class="btn" style="margin-top: 15px;">Save Citation</button>
                        </form>
                    </div>

                    <?php if ($action == 'edit_scopus_citation' && $scopus_citation_to_edit): ?>
                        <div id="scopus-edit-form" style="margin-top: 20px;">
                            <h4>Edit Scopus Citation</h4>
                            <form action="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>" method="post">
                                <input type="hidden" name="update_scopus_citation" value="1">
                                <input type="hidden" name="scopus_id" value="<?php echo $scopus_citation_to_edit['id']; ?>">
                                <input type="hidden" name="faculty_id"
                                    value="<?php echo htmlspecialchars($scopus_citation_to_edit['faculty_id']); ?>">
                                <div class="form-grid">
                                    <div class="form-grid-item"><label>Scopus Link</label><input type="url"
                                            name="citation_link"
                                            value="<?php echo htmlspecialchars($scopus_citation_to_edit['citation_link']); ?>"
                                            required></div>
                                    <div class="form-grid-item"><label>Citation Count</label><input type="number"
                                            name="citation_count"
                                            value="<?php echo htmlspecialchars($scopus_citation_to_edit['citation_count']); ?>"
                                            required></div>
                                </div>
                                <button type="submit" class="btn" style="margin-top: 15px;">Update Citation</button>
                                <a href="viewhod_part_b.php?faculty_id=<?php echo $selected_fid; ?>"
                                    class="btn-secondary">Cancel</a>
                            </form>
                        </div>
                    <?php endif; ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Citation Count</th>
                                <th>Scopus Link</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $scopus_sql = "SELECT * FROM scopus_citations WHERE faculty_id = ?";
                            $scopus_stmt = $conn->prepare($scopus_sql);
                            $scopus_stmt->bind_param("s", $selected_fid);
                            $scopus_stmt->execute();
                            $scopus_result = $scopus_stmt->get_result();
                            if ($scopus_result->num_rows > 0) {
                                while ($citation = $scopus_result->fetch_assoc()) {
                                    echo "<tr><td>" . htmlspecialchars($citation['citation_count']) . "</td><td><a href='" . htmlspecialchars($citation['citation_link']) . "' target='_blank'>View Link</a></td><td class='actions'><a href='viewhod_part_b.php?action=edit_scopus_citation&id=" . $citation['id'] . "&faculty_id=" . $selected_fid . "#scopus-edit-form' title='Edit'><i class='fa-solid fa-pen'></i></a><a href='viewhod_part_b.php?action=delete_scopus_citation&id=" . $citation['id'] . "&faculty_id=" . $selected_fid . "' title='Delete' onclick='return confirm(\"Are you sure?\");'><i class='fa-solid fa-trash'></i></a></td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3'>No Scopus citations found.</td></tr>";
                            }
                            $scopus_stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Conferences / FDPs / Workshops</h4>
                    </div>
                    <?php
                    $data_part_b = [];
                    $totalScore_part_b = 0;
                    $sql_part_b = "SELECT * FROM conferences WHERE faculty_id = ?";
                    $stmt_part_b = $conn->prepare($sql_part_b);
                    $stmt_part_b->bind_param("s", $selected_fid);
                    $stmt_part_b->execute();
                    $result_part_b = $stmt_part_b->get_result();
                    while ($row = $result_part_b->fetch_assoc()) {
                        $points = 0;
                        if ($row['activity_type'] == "Organized") {
                            if ($row['funding_source'] == "External") {
                                if ($row['role'] == "Convener" || $row['role'] == "Coordinator")
                                    $points = 5;
                                elseif ($row['role'] == "Committee Member")
                                    $points = 3;
                            } elseif ($row['funding_source'] == "College") {
                                if ($row['role'] == "Convener" || $row['role'] == "Coordinator")
                                    $points = 3;
                                elseif ($row['role'] == "Committee Member")
                                    $points = 1;
                            }
                        }
                        if ($row['activity_type'] == "Attended" && $row['duration_days'] >= 5) {
                            $points = 5;
                        }
                        $row['points'] = $points;
                        $data_part_b[] = $row;
                        $totalScore_part_b += $points;
                    }
                    $stmt_part_b->close();
                    if ($totalScore_part_b > 15) {
                        $totalScore_part_b = 15;
                    }
                    ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Program Type</th>
                                <th>Activity Type</th>
                                <th>Funding Source</th>
                                <th>Role</th>
                                <th>Duration (Days)</th>
                                <th>Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($data_part_b)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">No program data found for this faculty.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($data_part_b as $row): ?>
                                    <tr>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['program_type']); ?>
                                        </td>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['activity_type']); ?>
                                        </td>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['funding_source']); ?>
                                        </td>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['role']); ?></td>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['duration_days']); ?>
                                        </td>
                                        <td style="text-align:center;"><?php echo htmlspecialchars($row['points']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Scorecard</h4>
                    </div>
                    <?php
                    // --- SCORE CALCULATION LOGIC ---
                    $faculty_dept_sql = "SELECT department FROM faculty WHERE faculty_id = ?";
                    $dept_stmt = $conn->prepare($faculty_dept_sql);
                    $dept_stmt->bind_param("s", $selected_fid);
                    $dept_stmt->execute();
                    $faculty_department_result = $dept_stmt->get_result();
                    $limit = 3;
                    if ($faculty_department_result->num_rows > 0) {
                        $faculty_department = $faculty_department_result->fetch_assoc()['department'];
                        if (in_array($faculty_department, ['CSE', 'AIDS', 'ECE'])) {
                            $limit = 4;
                        }
                    }
                    $dept_stmt->close();

                    // Patent points
                    $patent_points = 0;
                    $sql_granted = "SELECT COUNT(*) as count FROM patents WHERE faculty_id = ? AND no_of_inventors <= ? AND status = 'Granted'";
                    $stmt_granted = $conn->prepare($sql_granted);
                    $stmt_granted->bind_param("si", $selected_fid, $limit);
                    $stmt_granted->execute();
                    if ($stmt_granted->get_result()->fetch_assoc()['count'] > 0) {
                        $patent_points = 10;
                    } else {
                        $sql_pub = "SELECT COUNT(*) as count FROM patents WHERE faculty_id = ? AND no_of_inventors <= ? AND status = 'Published'";
                        $stmt_pub = $conn->prepare($sql_pub);
                        $stmt_pub->bind_param("si", $selected_fid, $limit);
                        $stmt_pub->execute();
                        if ($stmt_pub->get_result()->fetch_assoc()['count'] > 0) {
                            $patent_points = 5;
                        }
                        $stmt_pub->close();
                    }
                    $stmt_granted->close();

                    // Copyright points
                    $copyright_points = 0;
                    $sql_copy = "SELECT COUNT(*) as count FROM copyrights WHERE faculty_id = ? AND no_of_applicants <= ? AND status = 'Published'";
                    $stmt_copy = $conn->prepare($sql_copy);
                    $stmt_copy->bind_param("si", $selected_fid, $limit);
                    $stmt_copy->execute();
                    $copyright_points = $stmt_copy->get_result()->fetch_assoc()['count'] * 2.5;
                    if ($copyright_points > 5)
                        $copyright_points = 5;
                    $stmt_copy->close();
                    $pat_copy_total = min(15, $patent_points + $copyright_points);

                    // Journal paper points
                    $sql_j_points = "SELECT SUM(points_awarded) AS total_journal_points FROM journal_authors WHERE rit_faculty_id = ?";
                    $stmt_j_points = $conn->prepare($sql_j_points);
                    $stmt_j_points->bind_param("s", $selected_fid);
                    $stmt_j_points->execute();
                    $journal_paper_points = (float) ($stmt_j_points->get_result()->fetch_assoc()['total_journal_points'] ?? 0);
                    $journal_paper_points = min(25, $journal_paper_points);
                    $stmt_j_points->close();

                    // Book Chapter points
                    $sql_bc_points = "SELECT SUM(points_awarded) AS total_book_points FROM book_chapter_authors WHERE rit_faculty_id = ?";
                    $stmt_bc_points = $conn->prepare($sql_bc_points);
                    $stmt_bc_points->bind_param("s", $selected_fid);
                    $stmt_bc_points->execute();
                    $book_chapter_points = (float) ($stmt_bc_points->get_result()->fetch_assoc()['total_book_points'] ?? 0);
                    $book_chapter_points = min(10, $book_chapter_points);
                    $stmt_bc_points->close();

                    // Scopus Citations points
                    $sql_sc = "SELECT SUM(citation_count) as total_citations FROM scopus_citations WHERE faculty_id = ?";
                    $stmt_sc = $conn->prepare($sql_sc);
                    $stmt_sc->bind_param("s", $selected_fid);
                    $stmt_sc->execute();
                    $total_citations = $stmt_sc->get_result()->fetch_assoc()['total_citations'] ?? 0;
                    $scopus_citations_points = min(5, $total_citations * 0.5);
                    $stmt_sc->close();

                    $journal_total = min(30, $journal_paper_points + $book_chapter_points + $scopus_citations_points);
                    $grand_total = $pat_copy_total + $journal_total + $totalScore_part_b;
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>S. No</th>
                                <th>Details</th>
                                <th>Points Obtained</th>
                                <th>Total Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background-color: #e9ecef;">
                                <td>1</td>
                                <td><strong>Patents/ Copyright (Max. 15)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($pat_copy_total, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>a) Patents (Max. 10)</td>
                                <td><?php echo number_format($patent_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>b) Copyright Granted (Max. 5)</td>
                                <td><?php echo number_format($copyright_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr style="background-color: #e9ecef;">
                                <td>2</td>
                                <td><strong>Journal Publications (Max. 30)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($journal_total, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>a) Journal Papers (Max. 25)</td>
                                <td><?php echo number_format($journal_paper_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>b) Book Chapters (Max. 10)</td>
                                <td><?php echo number_format($book_chapter_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>c) Scopus Citations (Max. 5)</td>
                                <td><?php echo number_format($scopus_citations_points, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr style="background-color: #e9ecef;">
                                <td>3</td>
                                <td><strong>Conferences / FDPs / Workshops(Max. 15)</strong></td>
                                <td></td>
                                <td><strong><?php echo number_format($totalScore_part_b, 2); ?></strong></td>
                            </tr>
                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                <td colspan="3" style="text-align: right;">TOTAL (OUT OF 100)</td>
                                <td><?php echo number_format($grand_total, 2); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- JAVASCRIPT FOR TOGGLE BUTTONS ---
            function setupFormToggle(buttonId, formId) {
                const showFormBtn = document.getElementById(buttonId);
                const formContainer = document.getElementById(formId);
                if (showFormBtn && formContainer) {
                    showFormBtn.addEventListener('click', function () {
                        const isHidden = formContainer.style.display === 'none' || formContainer.style.display === '';
                        formContainer.style.display = isHidden ? 'block' : 'none';
                        this.textContent = isHidden ? 'Close Form' : this.dataset.originalText;
                    });
                    showFormBtn.dataset.originalText = showFormBtn.textContent;
                }
            }
            setupFormToggle('showJournalFormBtn', 'addJournalFormContainer');
            setupFormToggle('showBookFormBtn', 'addBookFormContainer');
            setupFormToggle('showScopusFormBtn', 'addScopusFormContainer');


            // --- REUSABLE FUNCTION TO ADD/REMOVE AUTHOR FIELDS ---
            /**
 * REVISED FUNCTION
 * Automatically checks 'Split Score' when 'Supervisor' is checked.
 */
            function updateAuthorFields(count, container, type, authorsData = []) {
                if (!container) return;
                container.innerHTML = '';
                if (isNaN(count) || count <= 0) return;

                const facultyIdName = (type === 'book') ? 'rit_faculty_id_book[]' : 'rit_author_name[]';
                const splitName = (type === 'book') ? `score_split_book` : `is_score_split`;
                const supervisorName = (type === 'book') ? `supervisor_book` : `is_supervisor`;

                const defaultFacultyId = document.querySelector('input[name="faculty_id"]').value;

                for (let i = 0; i < count; i++) {
                    const authorGroup = document.createElement('div');
                    authorGroup.className = 'form-group-inline';

                    const data = authorsData[i] || {};
                    const authorId = data.rit_faculty_id || (i === 0 ? defaultFacultyId : '');

                    // If supervisor is checked from the database, ensure split is also checked
                    const isSupervisor = data.is_supervisor == 1;
                    const isSplit = (data.is_score_split == 1 || isSupervisor); // NEW LOGIC HERE

                    // Create the HTML for the author row
                    authorGroup.innerHTML = `
            <input type="text" name="${facultyIdName}" placeholder="Enter RIT faculty ID" value="${authorId}" required>
            <label>
                <input type="checkbox" class="split-checkbox" name="${splitName}[${i}]" value="1" ${isSplit ? 'checked' : ''}> Split Score?
            </label>
            <label>
                <input type="checkbox" class="supervisor-checkbox" name="${supervisorName}[${i}]" value="1" ${isSupervisor ? 'checked' : ''}> Supervisor?
            </label>
        `;

                    container.appendChild(authorGroup);

                    // --- NEW: Add event listener after creating the elements ---
                    const supervisorCheckbox = authorGroup.querySelector('.supervisor-checkbox');
                    const splitCheckbox = authorGroup.querySelector('.split-checkbox');

                    if (supervisorCheckbox && splitCheckbox) {
                        supervisorCheckbox.addEventListener('change', function () {
                            // If the supervisor box is checked, automatically check the split score box.
                            if (this.checked) {
                                splitCheckbox.checked = true;
                            }
                        });
                    }
                }
            }

            // --- EVENT LISTENERS FOR DYNAMIC AUTHOR FIELDS ---
            document.getElementById('no_of_rit_authors')?.addEventListener('input', function () {
                updateAuthorFields(parseInt(this.value, 10), document.getElementById('rit_authors_container'), '');
            });
            document.getElementById('edit_no_of_rit_authors')?.addEventListener('input', function () {
                updateAuthorFields(parseInt(this.value, 10), document.getElementById('edit_rit_authors_container'), '');
            });
            document.getElementById('no_of_rit_authors_book')?.addEventListener('input', function () {
                updateAuthorFields(parseInt(this.value, 10), document.getElementById('rit_authors_container_book'), 'book');
            });
            document.getElementById('edit_no_of_rit_authors_book')?.addEventListener('input', function () {
                updateAuthorFields(parseInt(this.value, 10), document.getElementById('edit_rit_authors_container_book'), 'book');
            });

            // --- IMMEDIATE UPDATE FOR EDIT FORMS ON PAGE LOAD ---
            <?php if ($action == 'edit_journal' && $journal_to_edit): ?>
                const initialCountJournal = document.getElementById('edit_no_of_rit_authors').value;
                const authorsDataJournal = <?php echo json_encode($journal_to_edit['authors'] ?? []); ?>;
                updateAuthorFields(parseInt(initialCountJournal, 10), document.getElementById('edit_rit_authors_container'), '', authorsDataJournal);
            <?php endif; ?>

            <?php if ($action == 'edit_book_chapter' && $book_chapter_to_edit): ?>
                const initialCountBook = document.getElementById('edit_no_of_rit_authors_book').value;
                const authorsDataBook = <?php echo json_encode($book_chapter_to_edit['authors'] ?? []); ?>;
                updateAuthorFields(parseInt(initialCountBook, 10), document.getElementById('edit_rit_authors_container_book'), 'book', authorsDataBook);
            <?php endif; ?>
        });
    </script>

</body>

</html>