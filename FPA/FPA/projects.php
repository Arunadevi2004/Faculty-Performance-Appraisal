<?php
// ======================================================================
// SECTION 1: PHP BACKEND LOGIC (DATABASE & FORM HANDLING)
// ======================================================================

// --- DATABASE CONNECTION ---
$servername = "localhost";
$username = "root";      // Your database username
$password = "";          // Your database password
$dbname = "fpa";         // Your database name

// Create and check connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// ======================================================================
// --- NEW: Ph.D. SUPERVISOR POINTS CALCULATION ---
// ======================================================================

$supervisorPoints = [];

// Fetch scholars and join with faculty table to get names
$sql_scholars = "SELECT ps.faculty_id, f.name, ps.status 
                 FROM PhdScholars ps
                 JOIN faculty f ON ps.faculty_id = f.faculty_id
                 ORDER BY f.name";
                 
$result_scholars = $conn->query($sql_scholars);

if ($result_scholars && $result_scholars->num_rows > 0) {
    while ($row = $result_scholars->fetch_assoc()) {
        $faculty_id = $row['faculty_id'];
        $faculty_name = $row['name'];
        $status = $row['status'];

        // Initialize array for the supervisor if not already set
        if (!isset($supervisorPoints[$faculty_id])) {
            $supervisorPoints[$faculty_id] = [
                'faculty_name' => $faculty_name, // Store the name
                'currently_guiding_count' => 0,
                'awarded_count' => 0,
                'guiding_points' => 0,
                'awarded_points' => 0,
                'total_points' => 0
            ];
        }

        // Increment counts based on status
        if ($status == 'Currently guiding') {
            $supervisorPoints[$faculty_id]['currently_guiding_count']++;
        } elseif ($status == 'Awarded') {
            $supervisorPoints[$faculty_id]['awarded_count']++;
        }
    }
}

// Calculate points for each supervisor
foreach ($supervisorPoints as $faculty_id => &$data) {
    // 3 marks per student for guiding, max 7 points
    $guidingPoints = $data['currently_guiding_count'] * 3;
    $data['guiding_points'] = min($guidingPoints, 7);

    // 3 marks per student for awarded, max 3 points
    $awardedPoints = $data['awarded_count'] * 3;
    $data['awarded_points'] = min($awardedPoints, 3);

    $data['total_points'] = $data['guiding_points'] + $data['awarded_points'];
}
unset($data); // Unset reference to last element


// --- HANDLE POST REQUESTS (SAVE, UPDATE, DELETE PROJECTS) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Action: SAVE or UPDATE a project ---
    if ($action == 'save') {
        $sno = $_POST['sno'] ?? null;
        $faculty_id = $_POST['faculty_id'];
        $project_title = $_POST['project_title'];
        $funding_agency = $_POST['funding_agency'];
        $project_duration = $_POST['project_duration'];
        $grant_received = $_POST['grant_received'];
        $project_type = $_POST['project_type'];
        $status = $_POST['status'];
        $no_of_investigators = $_POST['no_of_investigators'];

        if (!empty($sno)) {
            $sql = "UPDATE faculty_projects SET faculty_id=?, project_title=?, funding_agency=?, project_duration=?, grant_received=?, project_type=?, status=?, no_of_investigators=? WHERE sno=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssidssii", $faculty_id, $project_title, $funding_agency, $project_duration, $grant_received, $project_type, $status, $no_of_investigators, $sno);
        } else {
            $sql = "INSERT INTO faculty_projects (faculty_id, project_title, funding_agency, project_duration, grant_received, project_type, status, no_of_investigators) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssidssi", $faculty_id, $project_title, $funding_agency, $project_duration, $grant_received, $project_type, $status, $no_of_investigators);
        }
        $stmt->execute();
        $stmt->close();
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // --- Action: DELETE a project (handled by AJAX) ---
    if ($action == 'delete') {
        header('Content-Type: application/json');
        $sno = $_POST['sno'] ?? null;
        
        if (empty($sno)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid project ID.']);
            exit;
        }

        $sql = "DELETE FROM faculty_projects WHERE sno = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $sno);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Project deleted successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        $conn->close();
        exit;
    }
}

// --- DATA FETCHING: Get all projects to display in the table ---
$projects = [];
$sql_projects = "SELECT sno, faculty_id, project_title, funding_agency, project_duration, grant_received, project_type, status, no_of_investigators FROM faculty_projects ORDER BY sno DESC";
$result_projects = $conn->query($sql_projects);

if ($result_projects && $result_projects->num_rows > 0) {
    while($row = $result_projects->fetch_assoc()) {
        $projects[] = $row;
    }
}
$conn->close();

?>
<?php
// ======================================================================
// SECTION 2: HTML, CSS, and JAVASCRIPT FRONTEND
// ======================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Projects & Supervisor Points</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* General Layout & Sidebar */
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f6f9; display: flex; height: 100vh; }
        .sidebar { width: 250px; background-color: #fff; padding: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); flex-shrink: 0; }
        .sidebar-nav a { display: block; color: #333; padding: 15px 20px; text-decoration: none; border-radius: 5px; margin-bottom: 10px; font-weight: bold; }
        .sidebar-nav a.active, .sidebar-nav a:hover { background-color: #007BFF; color: white; }
        .main-content { flex-grow: 1; padding: 20px; overflow-y: auto; }
        .header { display: flex; justify-content: flex-end; align-items: center; margin-bottom: 20px; }
        .logout-btn { background-color: #dc3545; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        
        /* Card & Button Styles */
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-header h2 { margin: 0; color: #333; font-size: 1.5em; }
        .btn { padding: 10px 18px; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px; }
        .btn-add { background-color: #007BFF; }
        .btn-save { background-color: #28a745; }
        .btn-cancel { background-color: #6c757d; }
        
        /* Form Styling */
        #projectFormContainer { border: 1px solid #ddd; padding: 20px; border-radius: 8px; margin-bottom: 25px; background-color: #fafafa; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: bold; color: #555; }
        .form-group input, .form-group select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-actions { margin-top: 20px; }

        /* Table Styling */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; vertical-align: middle; }
        th { background-color: #007BFF; color: white; }
        td.center-text { text-align: center; } /* For centering numbers */
        .action-icons { cursor: pointer; margin: 0 8px; font-size: 16px; }
        .edit-icon { color: #007BFF; }
        .delete-icon { color: #dc3545; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <div class="sidebar-nav">
            <a href="#">Part A</a>
            <a href="#" class="active">Part B</a>
            <a href="#">Part C</a>
        </div>
    </nav>

    <main class="main-content">
        <header class="header">
            <button class="logout-btn">Logout</button>
        </header>

        <div class="card">
            <div class="card-header">
                <h2>Ph.D. Supervisor Points</h2>
            </div>
            <div class="table-container">
                <?php if (empty($supervisorPoints)): ?>
                    <p>No Ph.D. scholar data available to calculate points.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Faculty ID</th>
                                <th>Supervisor Name</th>
                                <th>Currently Guiding</th>
                                <th>Awarded Degrees</th>
                                <th>Guiding Points</th>
                                <th>Awarded Points</th>
                                <th>Total Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($supervisorPoints as $faculty_id => $data): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($faculty_id); ?></td>
                                    <td><?php echo htmlspecialchars($data['faculty_name']); ?></td>
                                    <td class="center-text"><?php echo $data['currently_guiding_count']; ?></td>
                                    <td class="center-text"><?php echo $data['awarded_count']; ?></td>
                                    <td class="center-text"><?php echo $data['guiding_points']; ?></td>
                                    <td class="center-text"><?php echo $data['awarded_points']; ?></td>
                                    <td class="center-text"><b><?php echo $data['total_points']; ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Sponsored Projects</h2>
                <button class="btn btn-add" id="addNewBtn">Add New Project</button>
            </div>

            <div id="projectFormContainer" style="display:none;">
                <h3 id="formTitle">Add New Project</h3>
                <form id="projectForm" method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                    <input type="hidden" name="sno" id="sno">
                    <input type="hidden" name="action" value="save">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="faculty_id">Faculty ID</label>
                            <input type="text" name="faculty_id" id="faculty_id" required>
                        </div>
                        <div class="form-group">
                            <label for="project_title">Project Title</label>
                            <input type="text" name="project_title" id="project_title" required>
                        </div>
                        <div class="form-group">
                            <label for="funding_agency">Funding Agency</label>
                            <input type="text" name="funding_agency" id="funding_agency" required>
                        </div>
                        <div class="form-group">
                            <label for="project_duration">Duration (Years)</label>
                            <input type="number" name="project_duration" id="project_duration" min="1">
                        </div>
                        <div class="form-group">
                            <label for="grant_received">Grant (Rs)</label>
                            <input type="number" name="grant_received" id="grant_received" class="grant" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="project_type">Project Type</label>
                            <select name="project_type" id="project_type" class="project_type" required>
                                <option value="">--Select--</option>
                                <option value="Sponsored">Sponsored</option>
                                <option value="Consultancy">Consultancy</option>
                                <option value="Industry Collaborated">Industry Collaborated</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="status" required>
                                <option value="">--Select--</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="no_of_investigators">No. of Investigators</label>
                            <input type="number" name="no_of_investigators" id="no_of_investigators" class="investigators" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-save">Save Project</button>
                        <button type="button" class="btn btn-cancel" id="cancelBtn">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table id="displayTable">
                    <thead>
                        <tr>
                            <th>Project Title</th>
                            <th>Funding Agency</th>
                            <th>Grant (Rs)</th>
                            <th>Project Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['project_title']) ?></td>
                            <td><?= htmlspecialchars($p['funding_agency']) ?></td>
                            <td><?= number_format($p['grant_received']) ?></td>
                            <td><?= htmlspecialchars($p['project_type']) ?></td>
                            <td><?= htmlspecialchars($p['status']) ?></td>
                            <td>
                                <i class="fas fa-pen edit-icon action-icons" 
                                   data-record='<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>' title="Edit"></i>
                                <i class="fas fa-trash delete-icon action-icons" 
                                   data-sno="<?= $p['sno'] ?>" title="Delete"></i>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($projects)): ?>
                            <tr><td colspan="6" style="text-align:center;">No projects found. Click 'Add New Project' to begin.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formContainer = document.getElementById('projectFormContainer');
        const form = document.getElementById('projectForm');
        const formTitle = document.getElementById('formTitle');
        const addNewBtn = document.getElementById('addNewBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const displayTable = document.getElementById('displayTable');

        // --- UI Function: Show Form for Adding or Editing ---
        const showForm = (mode, data = {}) => {
            form.reset();
            document.getElementById('sno').value = '';

            if (mode === 'edit') {
                formTitle.textContent = 'Edit Project';
                for (const key in data) {
                    if (form.elements[key]) {
                        form.elements[key].value = data[key];
                    }
                }
                updateStatus(form.elements['project_type']);
                form.elements['status'].value = data.status;

            } else {
                formTitle.textContent = 'Add New Project';
            }
            formContainer.style.display = 'block';
            addNewBtn.style.display = 'none';
        };

        const hideForm = () => {
            form.reset();
            formContainer.style.display = 'none';
            addNewBtn.style.display = 'block';
        };

        addNewBtn.addEventListener('click', () => showForm('add'));
        cancelBtn.addEventListener('click', hideForm);

        displayTable.addEventListener('click', function(e) {
            if (e.target.classList.contains('edit-icon')) {
                const recordData = JSON.parse(e.target.getAttribute('data-record'));
                showForm('edit', recordData);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            if (e.target.classList.contains('delete-icon')) {
                if (confirm('Are you sure you want to delete this project?')) {
                    const sno = e.target.getAttribute('data-sno');
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('sno', sno);

                    fetch('<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            e.target.closest('tr').remove();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
                }
            }
        });
        
        const projectTypeSelect = document.getElementById('project_type');
        projectTypeSelect.addEventListener('change', () => updateStatus(projectTypeSelect));

        function updateStatus(selectElement) {
            const statusSelect = document.getElementById("status");
            const projectType = selectElement.value;

            statusSelect.innerHTML = "<option value=''>--Select--</option>";
            let options = [];

            if (projectType === "Sponsored") {
                options = ["Granted", "Presentation", "Evaluation", "Under Review", "Submitted"];
            } else if (projectType === "Consultancy" || projectType === "Industry Collaborated") {
                options = ["Completed", "In Progress"];
            }

            options.forEach(opt => {
                let option = document.createElement("option");
                option.value = opt;
                option.text = opt;
                statusSelect.appendChild(option);
            });
        }
    });
    </script>
</body>
</html>