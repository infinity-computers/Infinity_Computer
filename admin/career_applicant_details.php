<?php
require_once 'config.php';
checkAdminLogin();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id === 0) {
    header("Location: career_applications.php");
    exit();
}

// Fetch Candidate Data
$sql = "SELECT a.*, j.title as job_title, j.department 
        FROM career_applications a 
        LEFT JOIN career_jobs j ON a.job_id = j.id 
        WHERE a.id = $id";
$appResult = $conn->query($sql);
if (!$appResult || $appResult->num_rows === 0) {
    echo "Application not found.";
    exit();
}
$candidate = $appResult->fetch_assoc();

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $new_status = $conn->real_escape_string($_POST['status']);
        $remarks = $conn->real_escape_string($_POST['remarks']);
        
        $conn->query("UPDATE career_applications SET status = '$new_status' WHERE id = $id");
        
        $stmt = $conn->prepare("INSERT INTO career_status_history (application_id, old_status, new_status, remarks, updated_by) VALUES (?, ?, ?, ?, 'Admin')");
        if($stmt) {
            $stmt->bind_param("isss", $id, $candidate['status'], $new_status, $remarks);
            $stmt->execute();
        }
        header("Location: career_applicant_details.php?id=$id&msg=status_updated");
        exit();
    } elseif ($_POST['action'] === 'schedule_interview') {
        $date = $conn->real_escape_string($_POST['interview_date']);
        $time = $conn->real_escape_string($_POST['interview_time']);
        $mode = $conn->real_escape_string($_POST['mode']);
        $location = $conn->real_escape_string($_POST['location']);
        $interviewer = $conn->real_escape_string($_POST['interviewer']);
        $round = $conn->real_escape_string($_POST['round']);
        
        $stmt = $conn->prepare("INSERT INTO career_interviews (application_id, interview_date, interview_time, mode, location, interviewer, round) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if($stmt) {
            $stmt->bind_param("issssss", $id, $date, $time, $mode, $location, $interviewer, $round);
            $stmt->execute();
            // Automatically push status to Interview if not already
            if ($candidate['status'] !== 'Interview') {
                $conn->query("UPDATE career_applications SET status = 'Interview' WHERE id = $id");
                $conn->query("INSERT INTO career_status_history (application_id, old_status, new_status, remarks, updated_by) VALUES ($id, '{$candidate['status']}', 'Interview', 'Auto-updated via Interview Scheduling', 'System')");
            }
        }
        header("Location: career_applicant_details.php?id=$id&msg=interview_scheduled");
        exit();
    }
}

// Fetch Histories
$history = $conn->query("SELECT * FROM career_status_history WHERE application_id = $id ORDER BY created_at DESC");
$interviews = $conn->query("SELECT * FROM career_interviews WHERE application_id = $id ORDER BY interview_date ASC, interview_time ASC");
$docs = $conn->query("SELECT * FROM career_documents WHERE application_id = $id ORDER BY created_at DESC");

// Badge colors
$statusColors = [
    'New' => 'bg-info text-dark',
    'Screening' => 'bg-warning text-dark',
    'Shortlisted' => 'bg-primary text-white',
    'Interview' => 'bg-purple text-white', // custom fallback to primary or danger
    'Selected' => 'bg-success text-white',
    'Rejected' => 'bg-danger text-white',
    'On Hold' => 'bg-secondary text-white'
];
$badgeClass = $statusColors[$candidate['status']] ?? 'bg-secondary text-white';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Profile - Infinity Computer</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: #fb2a71; --main-bg: #f8fafc; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--main-bg); color: #334155; }
        .navbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-bottom: 3px solid var(--primary-color); }
        .bg-purple { background-color: #6f42c1; }
        .nav-tabs .nav-link.active { font-weight: bold; color: var(--primary-color); border-bottom: 3px solid var(--primary-color); }
        .nav-tabs .nav-link { color: #6c757d; border: none; }
        .candidate-header { background: linear-gradient(135deg, #111, #333); color: white; border-radius: 16px; padding: 2rem; position: relative; overflow: hidden; }
        .candidate-photo { width: 100px; height: 100px; border-radius: 50%; border: 4px solid white; object-fit: cover; background: #ddd; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .timeline-item { position: relative; padding-left: 20px; border-left: 2px solid #e9ecef; margin-bottom: 15px; pb-3; }
        .timeline-item::before { content: ""; position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: var(--primary-color); }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand ms-3 d-flex align-items-center text-decoration-none" href="career_applications.php">
                <i class="fa-solid fa-arrow-left me-3 text-dark"></i>
                <span style="font-size: 1.25rem; font-weight: 800; color: #111;">Back to List</span>
            </a>
            <div class="d-flex align-items-center me-3">
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Operation completed successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Header Card -->
        <div class="candidate-header mb-4 shadow-sm">
            <div class="d-flex align-items-center gap-4">
                <?php if(!empty($candidate['photo_path'])): ?>
                    <img src="../<?php echo htmlspecialchars($candidate['photo_path']); ?>" alt="Candidate" class="candidate-photo">
                <?php else: ?>
                    <div class="candidate-photo bg-secondary"><i class="fa-solid fa-user"></i></div>
                <?php endif; ?>
                
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h2 class="fw-bold mb-1"><?php echo htmlspecialchars($candidate['full_name']); ?></h2>
                            <p class="mb-0 text-white-50 fs-5">Applying for: <strong class="text-white"><?php echo htmlspecialchars($candidate['job_title']); ?></strong></p>
                            <div class="d-flex gap-3 mt-2 small text-light opacity-75">
                                <span><i class="fa-solid fa-envelope me-1"></i> <?php echo htmlspecialchars($candidate['email']); ?></span>
                                <span><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($candidate['mobile']); ?></span>
                                <span><i class="fa-solid fa-location-dot me-1"></i> <?php echo htmlspecialchars($candidate['current_city']); ?></span>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="mb-1 text-white-50 small">App ID: #<?php echo $candidate['application_id']; ?></div>
                            <span class="badge <?php echo $badgeClass; ?> rounded-pill px-3 py-2 fs-6 shadow-sm border border-light"><?php echo $candidate['status']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-8">
                <!-- Tabs -->
                <div class="bg-white rounded-4 shadow-sm overflow-hidden">
                    <ul class="nav nav-tabs px-3 pt-3 bg-light border-0" id="candidateTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile">Full Profile</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#dynamicData">Dynamic Form Answers</button>
                        </li>
                    </ul>
                    
                    <div class="tab-content p-4 border-top">
                        <!-- Profile Tab -->
                        <div class="tab-pane fade show active" id="profile">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">Education</h6>
                                    <p class="mb-0"><?php echo htmlspecialchars($candidate['qualification'] ?: 'Not specified'); ?> (<?php echo htmlspecialchars($candidate['passing_year'] ?: '-'); ?>)</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">Experience Level</h6>
                                    <p class="mb-0"><?php echo htmlspecialchars($candidate['total_experience'] ?: 'Fresher'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">Current Company</h6>
                                    <p class="mb-0"><?php echo htmlspecialchars($candidate['current_company'] ?: 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">Salary Details</h6>
                                    <p class="mb-0 small">Current: <?php echo htmlspecialchars($candidate['current_salary'] ?: 'N/A'); ?> | Expected: <?php echo htmlspecialchars($candidate['expected_salary'] ?: 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">Notice Period</h6>
                                    <p class="mb-0"><?php echo htmlspecialchars($candidate['notice_period'] ?: 'N/A'); ?></p>
                                </div>
                                <?php if(!empty($candidate['linkedin_url'])): ?>
                                <div class="col-md-6">
                                    <h6 class="text-muted fw-bold mb-1">LinkedIn Profile</h6>
                                    <a href="<?php echo htmlspecialchars($candidate['linkedin_url']); ?>" target="_blank" class="text-primary text-decoration-none">View Profile <i class="fa-solid fa-external-link small"></i></a>
                                </div>
                                <?php endif; ?>
                                <div class="col-12 mt-3">
                                    <h6 class="text-muted fw-bold mb-2">Core Skills</h6>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php 
                                        $skills = explode(',', $candidate['skills'] ?: 'N/A');
                                        foreach($skills as $sk) {
                                            if(trim($sk)) echo '<span class="badge bg-light text-dark border p-2">'.htmlspecialchars(trim($sk)).'</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">
                            
                            <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-pdf text-danger me-2"></i> Documents</h5>
                            <div class="d-flex gap-3">
                                <?php if(!empty($candidate['resume_path'])): ?>
                                    <a href="../<?php echo htmlspecialchars($candidate['resume_path']); ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill"><i class="fa-solid fa-download me-1"></i> Download Resume</a>
                                <?php else: ?>
                                    <span class="text-muted small">No Resume Found</span>
                                <?php endif; ?>
                                
                                <?php if(!empty($candidate['cover_letter_path'])): ?>
                                    <a href="../<?php echo htmlspecialchars($candidate['cover_letter_path']); ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill">Cover Letter</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Dynamic Data Tab -->
                        <div class="tab-pane fade" id="dynamicData">
                            <?php 
                            // Render Dynamic fields saved in JSON in additional_info mapping
                            $additional = json_decode($candidate['additional_info'] ?? '[]', true);
                            if(is_array($additional) && count($additional) > 0) {
                                echo '<ul class="list-group list-group-flush">';
                                foreach($additional as $key => $val) {
                                    $lbl = ucwords(str_replace('_', ' ', $key));
                                    echo "<li class='list-group-item px-0 py-3'>";
                                    echo "<div class='text-muted small fw-bold mb-1'>$lbl</div>";
                                    echo "<div>".htmlspecialchars($val)."</div>";
                                    echo "</li>";
                                }
                                echo '</ul>';
                            } else {
                                echo '<p class="text-muted text-center py-4">No additional custom answers provided by candidate.</p>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Interviews Card -->
                <div class="bg-white rounded-4 shadow-sm p-4 mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Interview Schedules</h5>
                        <button class="btn btn-sm btn-outline-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                            <i class="fa-solid fa-calendar-plus"></i> Schedule
                        </button>
                    </div>

                    <?php if($interviews && $interviews->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Round</th>
                                        <th>Mode/Location</th>
                                        <th>Interviewer</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($inv = $interviews->fetch_assoc()): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo date('d M Y', strtotime($inv['interview_date'])); ?> <span class="text-muted fw-normal ms-1"><?php echo date('h:i A', strtotime($inv['interview_time'])); ?></span></td>
                                        <td><?php echo htmlspecialchars($inv['round']); ?></td>
                                        <td><?php echo htmlspecialchars($inv['mode']); ?> <small class="text-muted d-block"><?php echo htmlspecialchars($inv['location']); ?></small></td>
                                        <td><?php echo htmlspecialchars($inv['interviewer']); ?></td>
                                        <td><span class="badge border border-secondary text-secondary"><?php echo $inv['status']; ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small text-center">No interviews scheduled yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Status Updater -->
                <div class="bg-white rounded-4 shadow-sm p-4 mb-4 border border-light">
                    <h6 class="fw-bold mb-3 border-bottom pb-2">Update Stage</h6>
                    <form method="POST" action="career_applicant_details.php?id=<?php echo $id; ?>">
                        <input type="hidden" name="action" value="update_status">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">New Status</label>
                            <select name="status" class="form-select fw-bold border-2">
                                <?php
                                $statuses = ['New', 'Screening', 'Shortlisted', 'Interview', 'Selected', 'Rejected', 'On Hold'];
                                foreach ($statuses as $st) {
                                    $sel = ($candidate['status'] === $st) ? 'selected' : '';
                                    echo "<option value='$st' $sel>$st</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Remarks (Internal)</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Cleared HR round" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark w-100"><i class="fa-solid fa-rotate me-1"></i> Update Status</button>
                    </form>
                </div>

                <!-- Generated Documents (Letter generation trigger) -->
                <div class="bg-white rounded-4 shadow-sm p-4 mb-4">
                    <h6 class="fw-bold mb-3 border-bottom pb-2">Generate Letters</h6>
                    <form method="POST" action="career_generate_letter.php" target="_blank">
                        <input type="hidden" name="application_id" value="<?php echo $id; ?>">
                        <div class="mb-3">
                            <select name="letter_type" class="form-select mb-2">
                                <option value="Interview Call Letter">Interview Call Letter</option>
                                <option value="Offer Letter">Offer Letter</option>
                                <option value="Selection Letter">Selection Letter</option>
                                <option value="Joining Letter">Joining Letter</option>
                                <option value="Rejection Letter">Rejection Letter</option>
                            </select>
                            <button type="submit" class="btn btn-outline-primary w-100 btn-sm"><i class="fa-solid fa-print"></i> Generate PDF Template</button>
                        </div>
                    </form>
                    
                    <?php if($docs && $docs->num_rows > 0): ?>
                        <div class="mt-3">
                            <p class="small text-muted fw-bold mb-1">Previous generated docs:</p>
                            <ul class="list-unstyled small">
                                <?php while($doc = $docs->fetch_assoc()): ?>
                                    <li class="mb-1"><a href="../<?php echo $doc['document_path']; ?>" target="_blank" class="text-decoration-none"><i class="fa-regular fa-file-pdf me-1 text-danger"></i> <?php echo $doc['document_type']; ?></a></li>
                                <?php endwhile; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Status History Timeline -->
                <div class="bg-white rounded-4 shadow-sm p-4">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">Status Timeline</h6>
                    <div class="ms-1 pt-2">
                        <?php if($history && $history->num_rows > 0): ?>
                            <?php while($hist = $history->fetch_assoc()): ?>
                                <div class="timeline-item">
                                    <div class="fw-bold text-dark small"><?php echo htmlspecialchars($hist['new_status']); ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($hist['remarks']); ?></div>
                                    <div class="text-black-50" style="font-size: 0.7rem; margin-top: 2px;"><i class="fa-regular fa-clock"></i> <?php echo date('d M, h:i A', strtotime($hist['created_at'])); ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted small">No history available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Interview Modal -->
    <div class="modal fade" id="scheduleModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="POST" action="career_applicant_details.php?id=<?php echo $id; ?>">
            <input type="hidden" name="action" value="schedule_interview">
            <div class="modal-header border-0 bg-light">
              <h5 class="modal-title fw-bold">Schedule Interview</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-4">Scheduling an interview auto-updates candidate status to <strong>Interview</strong>.</p>
                
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Date *</label>
                        <input type="date" name="interview_date" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Time *</label>
                        <input type="time" name="interview_time" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Mode</label>
                        <select name="mode" class="form-select">
                            <option value="In-Person">In-Person</option>
                            <option value="Online / Video Call">Online / Video Call</option>
                            <option value="Phone Call">Phone Call</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Round</label>
                        <input type="text" name="round" class="form-control" value="Round 1" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Location / Link</label>
                        <input type="text" name="location" class="form-control" value="Infinity Computer HQ, Bharuch" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Assigned Interviewer</label>
                        <input type="text" name="interviewer" class="form-control" placeholder="Name of HR / Director">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
              <button type="submit" class="btn btn-primary w-100 rounded-pill">Approve Schedule</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
