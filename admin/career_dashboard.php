<?php
require_once 'config.php';
checkAdminLogin();

$requiredTables = [
    'career_settings',
    'career_jobs',
    'career_form_fields',
    'career_applications',
    'career_interviews',
    'career_status_history',
    'career_documents',
    'career_audit_logs'
];
$tableNames = "'" . implode("','", $requiredTables) . "'";
$tablesResult = $conn->query(
    "SELECT TABLE_NAME FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($tableNames)"
);
$existingTables = [];
while ($table = $tablesResult->fetch_assoc()) {
    $existingTables[] = $table['TABLE_NAME'];
}
$missingTables = array_diff($requiredTables, $existingTables);

if ($missingTables) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Career Database Setup Required</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="p-4">
        <main class="container">
            <div class="alert alert-warning">
                <h1 class="h4">Career database setup required</h1>
                <p>The following career tables are missing:</p>
                <ul>
                    <?php foreach ($missingTables as $tableName): ?>
                        <li><?php echo htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>Run the setup once to create all required tables. Existing records are not deleted.</p>
                <a class="btn btn-primary" href="setup_career_db.php">Set Up Career Database</a>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

// Fetch hiring toggle status safely using mysqli query directly since PDO isn't strictly setup the same way everywhere
$hiringActive = "0";
$hiringCheck = $conn->query("SELECT setting_value FROM career_settings WHERE setting_key = 'hiring_active'");
if ($hiringCheck && $hiringCheck->num_rows > 0) {
    $row = $hiringCheck->fetch_assoc();
    $hiringActive = $row['setting_value'];
}

// Handle Form Submission for toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_hiring') {
    $newValue = isset($_POST['hiring_status']) ? "1" : "0";
    
    // UPSERT basically (insert on duplicate key update)
    $stmt = $conn->prepare("INSERT INTO career_settings (setting_key, setting_value) VALUES ('hiring_active', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    if($stmt) {
        $stmt->bind_param("ss", $newValue, $newValue);
        $stmt->execute();
        $stmt->close();
    }
    
    // Redirect to self to prevent resubmission
    header("Location: career_dashboard.php?msg=saved");
    exit();
}

// Quick Stats
$stats = [
    'active_jobs' => 0,
    'total_applications' => 0,
    'new_applications' => 0,
    'interviews' => 0
];

$jobCheck = $conn->query("SELECT COUNT(*) as c FROM career_jobs WHERE status = 'Published'");
if($jobCheck) { $stats['active_jobs'] = $jobCheck->fetch_assoc()['c']; }

$appCheck = $conn->query("SELECT COUNT(*) as c FROM career_applications");
if($appCheck) { $stats['total_applications'] = $appCheck->fetch_assoc()['c']; }

$newAppCheck = $conn->query("SELECT COUNT(*) as c FROM career_applications WHERE status = 'New'");
if($newAppCheck) { $stats['new_applications'] = $newAppCheck->fetch_assoc()['c']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Management - Infinity Computer</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #fb2a71;
            --primary-hover: #ff0000;
            --secondary-color: #111111;
            --main-bg: #f8fafc;
        }
        body { font-family: 'Outfit', sans-serif; background-color: var(--main-bg); color: #334155; }
        .navbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-bottom: 3px solid var(--primary-color); }
        .sidebar { background: #fff; min-height: calc(100vh - 70px); box-shadow: 2px 0 10px rgba(0,0,0,0.02); }
        
        .main-content { padding: 2rem; }
        
        .card-stat {
            background: #fff; border-radius: 16px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            padding: 1.5rem; transition: transform 0.2s;
        }
        .card-stat:hover { transform: translateY(-5px); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        
        /* Toggle Switch CSS */
        .switch { position: relative; display: inline-block; width: 60px; height: 34px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #fb2a71; }
        input:checked + .slider:before { transform: translateX(26px); }
        
        .brand-text { font-size: 1.25rem; font-weight: 800; background: linear-gradient(90deg, #fb2a71, #ff0000); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand ms-3 d-flex align-items-center text-decoration-none" href="admin_dashboard.php">
                <i class="fa-solid fa-arrow-left me-3 text-dark"></i>
                <span class="brand-text ms-2">Career<span style="-webkit-text-fill-color: #111; color: #111;">Matrix</span></span>
            </a>
            <div class="d-flex align-items-center me-3">
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar py-4">
                <div class="nav flex-column nav-pills">
                    <a class="nav-link active" href="career_dashboard.php"><i class="fa-solid fa-chart-pie w-20 me-2"></i> Dashboard</a>
                    <a class="nav-link text-dark mt-2" href="career_jobs.php"><i class="fa-solid fa-briefcase w-20 me-2"></i> Manage Jobs</a>
                    <a class="nav-link text-dark mt-2" href="career_applications.php"><i class="fa-solid fa-users w-20 me-2"></i> Manage Candidates</a>
                    <a class="nav-link text-dark mt-2" href="career_form_fields.php"><i class="fa-solid fa-keyboard w-20 me-2"></i> Dynamic Form Editor</a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Dashboard Overview</h2>
                    
                    <!-- HIRING TOGGLE CARD -->
                    <div class="bg-white px-4 py-3 rounded-4 shadow-sm border border-light d-flex align-items-center gap-4">
                        <div>
                            <h5 class="mb-0 fw-bold <?php echo ($hiringActive == '1') ? 'text-success' : 'text-danger'; ?>">
                                <i class="fa-solid fa-satellite-dish"></i> 
                                Hiring is <?php echo ($hiringActive == '1') ? 'ACTIVE' : 'INACTIVE'; ?>
                            </h5>
                            <small class="text-muted">Toggle public rendering of the career menu</small>
                        </div>
                        <form method="POST" action="career_dashboard.php" class="m-0">
                            <input type="hidden" name="action" value="toggle_hiring">
                            <label class="switch mb-0">
                                <input type="checkbox" name="hiring_status" value="1" onChange="this.form.submit()" <?php echo ($hiringActive == '1') ? 'checked' : ''; ?>>
                                <span class="slider"></span>
                            </label>
                        </form>
                    </div>
                </div>

                <?php if(isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        Global setting updated successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Stats Row -->
                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <div class="card-stat d-flex align-items-center gap-3 border-start border-4 border-primary">
                            <div class="stat-icon bg-light text-primary">
                                <i class="fa-solid fa-briefcase"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo $stats['active_jobs']; ?></h3>
                                <span class="text-muted small">Active Jobs</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card-stat d-flex align-items-center gap-3 border-start border-4 border-info">
                            <div class="stat-icon bg-light text-info">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo $stats['total_applications']; ?></h3>
                                <span class="text-muted small">Total Applications</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card-stat d-flex align-items-center gap-3 border-start border-4 border-warning">
                            <div class="stat-icon bg-light text-warning">
                                <i class="fa-solid fa-bell"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo $stats['new_applications']; ?></h3>
                                <span class="text-muted small">New Applicants (Unscreened)</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card-stat d-flex align-items-center gap-3 border-start border-4 border-success">
                            <div class="stat-icon bg-light text-success">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold">0</h3>
                                <span class="text-muted small">Upcoming Interviews</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity / Guidance -->
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Quick Setup Guide</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="badge bg-primary rounded-circle p-2"><i class="fa-solid fa-1"></i></div>
                                <div><strong>Dynamic Forms Configuration:</strong> Head to the <a href="career_form_fields.php" class="text-decoration-none">Dynamic Form Editor</a> to customize candidate questions.</div>
                            </li>
                            <li class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="badge bg-primary rounded-circle p-2"><i class="fa-solid fa-2"></i></div>
                                <div><strong>Create Roles:</strong> Head to <a href="career_jobs.php" class="text-decoration-none">Manage Jobs</a> to publish opportunities like 'CCTV Technician' or 'Driver'.</div>
                            </li>
                            <li class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="badge bg-primary rounded-circle p-2"><i class="fa-solid fa-3"></i></div>
                                <div><strong>Toggle Hiring ON:</strong> Flip the switch in the top right to start accepting applications on the frontend portal.</div>
                            </li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
