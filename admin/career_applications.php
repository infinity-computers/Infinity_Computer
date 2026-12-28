<?php
require_once 'config.php';
checkAdminLogin();

// Basic Filters
$where = [];
$statusFilter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$jobFilter = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
$searchStr = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

if ($statusFilter) {
    if(in_array($statusFilter, ['New', 'Screening', 'Shortlisted', 'Interview', 'Selected', 'Rejected', 'On Hold'])) {
        $where[] = "a.status = '$statusFilter'";
    }
}
if ($jobFilter > 0) {
    $where[] = "a.job_id = $jobFilter";
}
if ($searchStr) {
    $where[] = "(a.full_name LIKE '%$searchStr%' OR a.mobile LIKE '%$searchStr%' OR a.email LIKE '%$searchStr%' OR a.application_id LIKE '%$searchStr%')";
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Fetch Applications
$sql = "SELECT a.*, j.title as job_title FROM career_applications a 
        LEFT JOIN career_jobs j ON a.job_id = j.id
        $whereClause 
        ORDER BY a.created_at DESC";
$applications = $conn->query($sql);

// Fetch Jobs for the filter dropdown
$allJobs = $conn->query("SELECT id, title FROM career_jobs");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates - Infinity Computer</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: #fb2a71; --main-bg: #f8fafc; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--main-bg); color: #334155; }
        .navbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-bottom: 3px solid var(--primary-color); }
        .sidebar { background: #fff; min-height: calc(100vh - 70px); box-shadow: 2px 0 10px rgba(0,0,0,0.02); }
        .main-content { padding: 2rem; }
        .brand-text { font-size: 1.25rem; font-weight: 800; background: linear-gradient(90deg, #fb2a71, #ff0000); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .badge-new { background: #e0f2fe; color: #0284c7; }
        .badge-screening { background: #fef08a; color: #854d0e; }
        .badge-shortlisted { background: #d9f99d; color: #3f6212; }
        .badge-interview { background: #fbcfe8; color: #be185d; }
        .badge-selected { background: #bbf7d0; color: #166534; }
        .badge-rejected { background: #fecaca; color: #991b1b; }
        .badge-onhold { background: #e5e7eb; color: #374151; }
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
                    <a class="nav-link text-dark" href="career_dashboard.php"><i class="fa-solid fa-chart-pie w-20 me-2"></i> Dashboard</a>
                    <a class="nav-link text-dark mt-2" href="career_jobs.php"><i class="fa-solid fa-briefcase w-20 me-2"></i> Manage Jobs</a>
                    <a class="nav-link active mt-2" href="career_applications.php"><i class="fa-solid fa-users w-20 me-2"></i> Manage Candidates</a>
                    <a class="nav-link text-dark mt-2" href="career_form_fields.php"><i class="fa-solid fa-keyboard w-20 me-2"></i> Dynamic Form Editor</a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                
                <div class="bg-white p-4 rounded-4 shadow-sm mb-4">
                    <form method="GET" action="career_applications.php" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Search (Name / Mobile / ID)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-search"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Type here..." value="<?php echo htmlspecialchars($searchStr); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Filter By Job</label>
                            <select name="job_id" class="form-select">
                                <option value="">All Jobs</option>
                                <?php if($allJobs && $allJobs->num_rows > 0): while($j = $allJobs->fetch_assoc()): ?>
                                    <option value="<?php echo $j['id']; ?>" <?php echo ($jobFilter == $j['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($j['title']); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Filter By Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <?php
                                $statuses = ['New', 'Screening', 'Shortlisted', 'Interview', 'Selected', 'Rejected', 'On Hold'];
                                foreach ($statuses as $st) {
                                    $sel = ($statusFilter === $st) ? 'selected' : '';
                                    echo "<option value='$st' $sel>$st</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                        </div>
                    </form>
                </div>

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">App ID</th>
                                    <th>Candidate Name</th>
                                    <th>Applied For</th>
                                    <th>Location / Exp</th>
                                    <th>Applied On</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($applications && $applications->num_rows > 0): ?>
                                    <?php while($app = $applications->fetch_assoc()): 
                                        // Badge class logic
                                        $badgeClass = 'badge-' . strtolower(str_replace(' ', '', $app['status']));
                                    ?>
                                    <tr>
                                        <td class="ps-4 text-secondary small fw-bold">#<?php echo $app['application_id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-circle overflow-hidden bg-light border d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;">
                                                    <?php if(!empty($app['photo_path'])): ?>
                                                        <img src="../<?php echo htmlspecialchars($app['photo_path']); ?>" alt="Photo" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <i class="fa-solid fa-user text-secondary"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($app['full_name']); ?></div>
                                                    <div class="text-muted small"><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($app['mobile']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-primary fw-600"><i class="fa-solid fa-briefcase small me-1"></i> <?php echo htmlspecialchars($app['job_title'] ?: 'Unknown Job'); ?></span>
                                        </td>
                                        <td>
                                            <div class="small"><?php echo htmlspecialchars($app['current_city'] ?: 'N/A'); ?></div>
                                            <div class="small text-muted border-top pt-1 mt-1"><?php echo htmlspecialchars($app['total_experience'] ?: 'Fresher'); ?></div>
                                        </td>
                                        <td class="small"><?php echo date('d M Y, h:i A', strtotime($app['created_at'])); ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $badgeClass; ?> px-3 py-2 border-0 fw-bold"><?php echo $app['status']; ?></span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="career_applicant_details.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                Review Profile <i class="fa-solid fa-arrow-right list-inline ms-1"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fa-solid fa-magnifying-glass text-muted fs-2 mb-3 d-block"></i>
                                            <span class="text-muted fw-bold">No candidates found matching the criteria.</span>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
