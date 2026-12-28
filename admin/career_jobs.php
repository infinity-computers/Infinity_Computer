<?php
require_once 'config.php';
checkAdminLogin();

$jobSaveError = null;
$jobFormPayload = null;
$minimumDeadline = (new DateTimeImmutable('today'))->modify('+5 days')->format('Y-m-d');

// Handle Job Creation/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_job') {
        $id = isset($_POST['job_id']) ? intval($_POST['job_id']) : 0;
        $application_deadline = trim($_POST['application_deadline'] ?? '');
        $existingDeadline = null;
        if ($id > 0) {
            $existingJob = $conn->prepare("SELECT application_deadline FROM career_jobs WHERE id = ?");
            $existingJob->bind_param("i", $id);
            $existingJob->execute();
            $existingJob->bind_result($existingDeadline);
            $existingJob->fetch();
            $existingJob->close();
        }

        $deadlineChanged = $id === 0 || $application_deadline !== (string) $existingDeadline;
        $deadlineDate = DateTimeImmutable::createFromFormat('!Y-m-d', $application_deadline);
        $dateErrors = DateTimeImmutable::getLastErrors();
        $validDeadline = $deadlineDate !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $deadlineDate->format('Y-m-d') === $application_deadline;

        $allowedStatuses = ['Draft', 'Published', 'Paused', 'Closed', 'Archived'];
        if (trim($_POST['title'] ?? '') === ''
            || trim($_POST['department'] ?? '') === ''
            || trim($_POST['location'] ?? '') === ''
            || !in_array($_POST['employment_type'] ?? '', ['Full-Time', 'Part-Time', 'Contract', 'Internship'], true)
            || filter_var($_POST['vacancies'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !in_array($_POST['status'] ?? '', $allowedStatuses, true)) {
            $jobSaveError = 'Complete all required job details with valid values.';
        }

        if ($deadlineChanged && $application_deadline !== '' && (!$validDeadline || $application_deadline < $minimumDeadline)) {
            $jobSaveError = 'Application deadline must be at least five days from today.';
        }

        if ($jobSaveError !== null) {
            $jobFormPayload = [
                'id' => $id,
                'title' => $_POST['title'] ?? '',
                'department' => $_POST['department'] ?? '',
                'location' => $_POST['location'] ?? '',
                'employment_type' => $_POST['employment_type'] ?? 'Full-Time',
                'salary_range' => $_POST['salary_range'] ?? '',
                'experience' => $_POST['experience'] ?? '',
                'qualification' => $_POST['qualification'] ?? '',
                'vacancies' => $_POST['vacancies'] ?? 1,
                'description' => $_POST['description'] ?? '',
                'responsibilities' => $_POST['responsibilities'] ?? '',
                'required_skills' => $_POST['required_skills'] ?? '',
                'preferred_skills' => $_POST['preferred_skills'] ?? '',
                'working_hours' => $_POST['working_hours'] ?? '',
                'benefits' => $_POST['benefits'] ?? '',
                'application_deadline' => $application_deadline,
                'status' => $_POST['status'] ?? 'Draft'
            ];
        }

        if ($jobSaveError === null) {
            $title = $conn->real_escape_string($_POST['title']);
            $department = $conn->real_escape_string($_POST['department']);
            $location = $conn->real_escape_string($_POST['location']);
            $employment_type = $conn->real_escape_string($_POST['employment_type']);
            $salary_range = $conn->real_escape_string($_POST['salary_range'] ?? '');
            $experience = $conn->real_escape_string($_POST['experience'] ?? '');
            $qualification = $conn->real_escape_string($_POST['qualification'] ?? '');
            $vacancies = intval($_POST['vacancies']);
            $description = $conn->real_escape_string($_POST['description'] ?? '');
            $responsibilities = $conn->real_escape_string($_POST['responsibilities'] ?? '');
            $required_skills = $conn->real_escape_string($_POST['required_skills'] ?? '');
            $preferred_skills = $conn->real_escape_string($_POST['preferred_skills'] ?? '');
            $working_hours = $conn->real_escape_string($_POST['working_hours'] ?? '');
            $benefits = $conn->real_escape_string($_POST['benefits'] ?? '');
            if (empty($application_deadline)) $application_deadline = null;
            $status = $conn->real_escape_string($_POST['status']);

            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE career_jobs SET title=?, department=?, location=?, employment_type=?, salary_range=?, experience=?, qualification=?, vacancies=?, description=?, responsibilities=?, required_skills=?, preferred_skills=?, working_hours=?, benefits=?, application_deadline=?, status=? WHERE id=?");
                if($stmt) {
                    $stmt->bind_param("sssssssissssssssi", $title, $department, $location, $employment_type, $salary_range, $experience, $qualification, $vacancies, $description, $responsibilities, $required_skills, $preferred_skills, $working_hours, $benefits, $application_deadline, $status, $id);
                    $stmt->execute();
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO career_jobs (title, department, location, employment_type, salary_range, experience, qualification, vacancies, description, responsibilities, required_skills, preferred_skills, working_hours, benefits, application_deadline, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if($stmt) {
                    $stmt->bind_param("sssssssissssssss", $title, $department, $location, $employment_type, $salary_range, $experience, $qualification, $vacancies, $description, $responsibilities, $required_skills, $preferred_skills, $working_hours, $benefits, $application_deadline, $status);
                    $stmt->execute();
                }
            }

            header("Location: career_jobs.php?msg=saved");
            exit();
        }
    } elseif ($_POST['action'] === 'delete_job') {
        $id = intval($_POST['job_id']);
        $conn->query("DELETE FROM career_jobs WHERE id = $id");
        header("Location: career_jobs.php?msg=deleted");
        exit();
    }
}

$jobs = $conn->query("SELECT * FROM career_jobs ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - Infinity Computer</title>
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
        .badge-status-published { background: #d1e7dd; color: #0f5132; }
        .badge-status-draft { background: #e2e3e5; color: #41464b; }
        .badge-status-closed { background: #f8d7da; color: #842029; }
        .badge-status-paused { background: #fff3cd; color: #664d03; }
        .job-card {
            background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border-left: 4px solid var(--primary-color);
            transition: all 0.2s;
        }
        .job-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

    <?php require __DIR__ . '/career_navigation.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Job Postings</h2>
                    <button class="btn btn-primary bg-primary border-primary rounded-pill px-4" onclick="openJobModal()">
                        <i class="fa-solid fa-plus me-2"></i> Post New Job
                    </button>
                </div>

                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Action completed successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if($jobSaveError !== null): ?>
                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($jobSaveError, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <?php if($jobs && $jobs->num_rows > 0): ?>
                        <?php while($row = $jobs->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="job-card p-4 h-100 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($row['title']); ?></h5>
                                        <span class="badge badge-status-<?php echo strtolower($row['status']); ?> rounded-pill px-3"><?php echo $row['status']; ?></span>
                                    </div>
                                    <div class="text-muted small mb-3">
                                        <i class="fa-solid fa-building me-1"></i> <?php echo htmlspecialchars($row['department']); ?> &bull; 
                                        <i class="fa-solid fa-location-dot me-1"></i> <?php echo htmlspecialchars($row['location']); ?>
                                    </div>
                                    <p class="small text-secondary mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?php echo htmlspecialchars(strip_tags($row['description'])); ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto border-top pt-3">
                                        <div class="small fw-bold">
                                            <i class="fa-solid fa-users text-primary me-1"></i> <?php echo $row['vacancies']; ?> Vacanc<?php echo ($row['vacancies']>1)?'ies':'y'; ?>
                                        </div>
                                        <div>
                                            <button class="btn btn-sm btn-outline-secondary rounded-circle" aria-label="Edit" onclick="editJob(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form method="POST" action="career_jobs.php" class="d-inline ms-1" onsubmit="return confirm('Are you sure you want to delete this job?');">
                                                <input type="hidden" name="action" value="delete_job">
                                                <input type="hidden" name="job_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-muted">
                            <i class="fa-solid fa-folder-open fs-1 mb-3"></i>
                            <p>No job postings found. Click 'Post New Job' to begin.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- Job Modal -->
    <div class="modal fade" id="jobModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <form method="POST" action="career_jobs.php">
            <input type="hidden" name="action" value="save_job">
            <input type="hidden" name="job_id" id="modal_job_id" value="0">
            
            <div class="modal-header border-0 bg-light">
              <h5 class="modal-title fw-bold" id="modal_title">Post New Job</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4">
              <div class="row g-4">
                  <!-- General Information -->
                  <div class="col-12"><h6 class="fw-bold mb-0 border-bottom pb-2">Basic Info</h6></div>
                  <div class="col-md-4">
                      <label class="form-label form-label-sm fw-bold">Job Title *</label>
                      <input type="text" class="form-control" name="title" id="inp_title" required>
                  </div>
                  <div class="col-md-4">
                      <label class="form-label form-label-sm fw-bold">Department *</label>
                      <input type="text" class="form-control" name="department" id="inp_department" required>
                  </div>
                  <div class="col-md-4">
                      <label class="form-label form-label-sm fw-bold">Location *</label>
                      <input type="text" class="form-control" name="location" id="inp_location" required>
                  </div>

                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Employment Type *</label>
                      <select class="form-select" name="employment_type" id="inp_employment_type" required>
                          <option value="Full-Time">Full-Time</option>
                          <option value="Part-Time">Part-Time</option>
                          <option value="Contract">Contract</option>
                          <option value="Internship">Internship</option>
                      </select>
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">No. of Vacancies *</label>
                      <input type="number" class="form-control" name="vacancies" id="inp_vacancies" value="1" min="1" required>
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Experience Required</label>
                      <input type="text" class="form-control" name="experience" id="inp_experience" placeholder="e.g. 1-3 Years">
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Target Qualification</label>
                      <input type="text" class="form-control" name="qualification" id="inp_qualification" placeholder="e.g. BE/B.Tech, Diploma">
                  </div>

                  <!-- Deep Details -->
                  <div class="col-12 mt-4"><h6 class="fw-bold mb-0 border-bottom pb-2">Full Description</h6></div>
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Job Description</label>
                      <textarea class="form-control" name="description" id="inp_description" rows="4"></textarea>
                  </div>
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Key Responsibilities</label>
                      <textarea class="form-control" name="responsibilities" id="inp_responsibilities" rows="4"></textarea>
                  </div>

                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Required Skills</label>
                      <textarea class="form-control" name="required_skills" id="inp_required_skills" rows="3"></textarea>
                  </div>
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Preferred / Bonus Skills</label>
                      <textarea class="form-control" name="preferred_skills" id="inp_preferred_skills" rows="3"></textarea>
                  </div>

                  <!-- Extra Metadata -->
                  <div class="col-12 mt-4"><h6 class="fw-bold mb-0 border-bottom pb-2">Other Metadata & Status</h6></div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Salary Range</label>
                      <input type="text" class="form-control" name="salary_range" id="inp_salary_range" placeholder="e.g. ₹15,000 - ₹30,000">
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Working Hours</label>
                      <input type="text" class="form-control" name="working_hours" id="inp_working_hours">
                  </div>
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Perks & Benefits</label>
                      <input type="text" class="form-control" name="benefits" id="inp_benefits">
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Application Deadline</label>
                      <input type="date" class="form-control" name="application_deadline" id="inp_application_deadline" min="<?php echo htmlspecialchars($minimumDeadline, ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-md-3">
                      <label class="form-label form-label-sm fw-bold">Posting Status *</label>
                      <select class="form-select" name="status" id="inp_status" required>
                          <option value="Draft">Draft (Hidden)</option>
                          <option value="Published">Published (Active)</option>
                          <option value="Paused">Paused (Hidden)</option>
                          <option value="Closed">Closed</option>
                          <option value="Archived">Archived</option>
                      </select>
                  </div>

              </div>
            </div>
            <div class="modal-footer border-0 bg-light">
              <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary rounded-pill px-4">Save Job Posting</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const jobModal = new bootstrap.Modal(document.getElementById('jobModal'));
        const minimumDeadline = <?php echo json_encode($minimumDeadline); ?>;
        
        function openJobModal() {
            document.getElementById('modal_job_id').value = 0;
            document.getElementById('modal_title').innerText = "Post New Job";
            document.getElementById('inp_title').value = '';
            document.getElementById('inp_department').value = '';
            document.getElementById('inp_location').value = 'Bharuch, Gujarat';
            document.getElementById('inp_employment_type').value = 'Full-Time';
            document.getElementById('inp_salary_range').value = '';
            document.getElementById('inp_experience').value = '';
            document.getElementById('inp_qualification').value = '';
            document.getElementById('inp_vacancies').value = '1';
            document.getElementById('inp_description').value = '';
            document.getElementById('inp_responsibilities').value = '';
            document.getElementById('inp_required_skills').value = '';
            document.getElementById('inp_preferred_skills').value = '';
            document.getElementById('inp_working_hours').value = '';
            document.getElementById('inp_benefits').value = '';
            const deadlineInput = document.getElementById('inp_application_deadline');
            deadlineInput.value = '';
            deadlineInput.min = minimumDeadline;
            deadlineInput.dataset.originalDeadline = '';
            document.getElementById('inp_status').value = 'Draft';
            
            jobModal.show();
        }

        function editJob(job) {
            document.getElementById('modal_title').innerText = job.id
                ? "Edit Job Posting: " + job.title
                : "Post New Job";
            document.getElementById('modal_job_id').value = job.id;
            
            document.getElementById('inp_title').value = job.title;
            document.getElementById('inp_department').value = job.department;
            document.getElementById('inp_location').value = job.location;
            document.getElementById('inp_employment_type').value = job.employment_type;
            document.getElementById('inp_salary_range').value = job.salary_range;
            document.getElementById('inp_experience').value = job.experience;
            document.getElementById('inp_qualification').value = job.qualification;
            document.getElementById('inp_vacancies').value = job.vacancies;
            document.getElementById('inp_description').value = job.description;
            document.getElementById('inp_responsibilities').value = job.responsibilities;
            document.getElementById('inp_required_skills').value = job.required_skills;
            document.getElementById('inp_preferred_skills').value = job.preferred_skills;
            document.getElementById('inp_working_hours').value = job.working_hours;
            document.getElementById('inp_benefits').value = job.benefits;
            const deadlineInput = document.getElementById('inp_application_deadline');
            deadlineInput.value = job.application_deadline || '';
            deadlineInput.dataset.originalDeadline = deadlineInput.value;
            deadlineInput.min = deadlineInput.value && deadlineInput.value < minimumDeadline
                ? deadlineInput.value
                : minimumDeadline;
            document.getElementById('inp_status').value = job.status;

            jobModal.show();
        }

        document.getElementById('inp_application_deadline').addEventListener('change', function () {
            if (this.value !== (this.dataset.originalDeadline || '')) {
                this.min = minimumDeadline;
            }
        });

        <?php if ($jobFormPayload !== null): ?>
        editJob(<?php echo json_encode($jobFormPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>);
        document.getElementById('inp_application_deadline').min = minimumDeadline;
        <?php endif; ?>
    </script>
</body>
</html>
