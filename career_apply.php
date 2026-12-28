<?php
require_once 'config/db.php';

// Check if hiring is active
$hiringActive = "0";
$hiringCheck = $conn->query("SELECT setting_value FROM career_settings WHERE setting_key = 'hiring_active'");
if ($hiringCheck && $hiringCheck->num_rows > 0) {
    $hiringActive = $hiringCheck->fetch_assoc()['setting_value'];
}
if ($hiringActive !== "1") {
    http_response_code(404);
    die("<h1>404 Not Found</h1><p>We are not currently hiring. Please check back later.</p>");
}

$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($job_id === 0) {
    header("Location: career.php");
    exit();
}

$jobResult = $conn->query("SELECT * FROM career_jobs WHERE id = $job_id AND status IN ('Published')");
if (!$jobResult || $jobResult->num_rows === 0) {
    die("Job listing not found or is no longer available.");
}
$job = $jobResult->fetch_assoc();

// Fetch form fields configuration (Global + Job Specific)
$formFields = $conn->query("SELECT * FROM career_form_fields WHERE is_enabled = 1 AND (job_id IS NULL OR job_id = $job_id) ORDER BY display_order ASC");

// Handle POST Application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {
    
    // Core fields
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $mobile = $conn->real_escape_string($_POST['mobile']);
    $email = $conn->real_escape_string($_POST['email']);
    $current_city = $conn->real_escape_string($_POST['current_city']);
    $dob = $conn->real_escape_string($_POST['dob']);
    
    // Optional Core Ext.
    $qualification = $conn->real_escape_string($_POST['qualification'] ?? '');
    $passing_year = $conn->real_escape_string($_POST['passing_year'] ?? '');
    $total_experience = $conn->real_escape_string($_POST['total_experience'] ?? '');
    $current_company = $conn->real_escape_string($_POST['current_company'] ?? '');
    $current_salary = $conn->real_escape_string($_POST['current_salary'] ?? '');
    $expected_salary = $conn->real_escape_string($_POST['expected_salary'] ?? '');
    $notice_period = $conn->real_escape_string($_POST['notice_period'] ?? '');
    $linkedin_url = $conn->real_escape_string($_POST['linkedin_url'] ?? '');
    $skills = $conn->real_escape_string($_POST['skills'] ?? '');
    $address = $conn->real_escape_string($_POST['address'] ?? '');

    // Dynamic Fields processing
    $dynamic_data = [];
    if ($formFields && $formFields->num_rows > 0) {
        $formFields->data_seek(0);
        while($f = $formFields->fetch_assoc()) {
            if ($f['field_type'] === 'checkbox' && isset($_POST[$f['field_name']])) {
                $dynamic_data[$f['field_name']] = implode(', ', $_POST[$f['field_name']]);
            } else if($f['field_type'] === 'file' && isset($_FILES[$f['field_name']])) {
                // Not implementing dynamic files, handled separately for simplicity
            } else {
                $dynamic_data[$f['field_name']] = $_POST[$f['field_name']] ?? '';
            }
        }
    }
    $additional_info = $conn->real_escape_string(json_encode($dynamic_data));

    // File Uploads
    $upload_dir = 'uploads/careers/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Resume (Required)
    $resume_path = "";
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $resume_name = time() . '_resume_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($_FILES['resume']['name']));
        $resume_path = $upload_dir . $resume_name;
        move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path);
    }
    
    // Photo (Optional)
    $photo_path = "";
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $photo_name = time() . '_photo_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($_FILES['photo']['name']));
        $photo_path = $upload_dir . $photo_name;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
    }

    $application_id_num = rand(10000, 99999) . date('ymd');

    $stmt = $conn->prepare("INSERT INTO career_applications (application_id, job_id, full_name, mobile, email, current_city, dob, qualification, passing_year, total_experience, current_company, current_salary, expected_salary, notice_period, resume_path, photo_path, linkedin_url, skills, address, additional_info, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'New')");
    
    if ($stmt) {
        $stmt->bind_param("sissssssssssssssssss", $application_id_num, $job_id, $full_name, $mobile, $email, $current_city, $dob, $qualification, $passing_year, $total_experience, $current_company, $current_salary, $expected_salary, $notice_period, $resume_path, $photo_path, $linkedin_url, $skills, $address, $additional_info);
        $stmt->execute();
        $app_id = $stmt->insert_id;
        
        $conn->query("INSERT INTO career_status_history (application_id, new_status, remarks, updated_by) VALUES ($app_id, 'New', 'Application submitted automatically via frontend.', 'System')");
        
        header("Location: career_apply.php?id=$job_id&success=1");
        exit();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($job['title']); ?> | Careers | Infinity Computer</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" type="images/logos/infinity_computer_logo.png" href="images/logos/infinity_computer_logo.png">
  <link rel="stylesheet" href="css/style.css?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
      .job-header { background: #111; padding: 60px 0; color: white; border-bottom: 5px solid #fb2a71; }
      .job-header h1 { font-size: 2.5rem; }
      .job-header .meta { margin-top: 20px; display: flex; gap: 20px; flex-wrap: wrap; color: #ccc; }
      .job-header .meta span i { color: #fb2a71; margin-right: 5px; }

      .content-wrapper { display: flex; flex-wrap: wrap; gap: 40px; margin: 40px 0; }
      .content-main { flex: 1; min-width: 300px; }
      .content-sidebar { width: 400px; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.08); border-top: 4px solid #fb2a71; position: sticky; top: 100px; align-self: flex-start; }

      @media (max-width: 900px) {
          .content-sidebar { width: 100%; position: static; }
      }

      .content-main h3 { margin-top: 30px; margin-bottom: 15px; color: #111; border-bottom: 2px solid #eee; padding-bottom: 10px; display: inline-block; }
      .content-main p { line-height: 1.8; color: #444; margin-bottom: 15px; }

      /* Form styling */
      .apply-form .form-label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 5px; color: #333; }
      .apply-form .form-control, .apply-form .form-select { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 15px; font-family: inherit; font-size: 0.95rem; }
      .apply-form .form-control:focus { border-color: #fb2a71; outline: none; }
      
      .btn-submit { display: block; width: 100%; padding: 15px; background: #fb2a71; color: white; border: none; border-radius: 30px; font-weight: 700; font-size: 1.1rem; cursor: pointer; transition: background 0.3s; margin-top: 20px; }
      .btn-submit:hover { background: #d01556; }
      
      .success-box { background: #d1e7dd; color: #0f5132; padding: 20px; border-radius: 8px; border: 1px solid #badbcc; text-align: center; margin: 40px 0; }
  </style>
</head>
<body style="background: #f8fafc;">
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html" style="display: flex; align-items: center; gap: 0.6rem; text-decoration: none;">
        <img src="images/logos/infinity_computer_logo.png" alt="Infinity Computer Logo" class="brand-logo" style="height: 48px;">
        <div style="display: flex; flex-direction: column; align-items: flex-start; line-height: 1;">
          <span class="brand-text" style="font-size: 1.45rem; line-height: 1.2; color: #111; font-weight: 700;">Infinity<span class="text-accent" style="color: #fb2a71;">Computer</span></span>
          <span style="font-size: 0.65rem; color: #fb2a71; font-weight: 700; text-transform: uppercase;">think before you click</span>
        </div>
      </a>
      
      <button class="nav-toggle" type="button" data-nav-toggle><span>Menu</span></button>

      <nav class="main-nav" data-main-nav>
        <ul>
          <li><a href="index.html">Home</a></li>
          <li><a class="active" href="career.php" style="color:#fb2a71;">Career</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <section class="job-header">
      <div class="container">
          <a href="career.php" style="color: #fb2a71; text-decoration: none; font-size: 0.9rem; margin-bottom: 20px; display: inline-block;">&larr; Back to all jobs</a>
          <h1><?php echo htmlspecialchars($job['title']); ?></h1>
          <div class="meta">
              <span><i class="fa-solid fa-briefcase"></i> <?php echo htmlspecialchars($job['employment_type']); ?></span>
              <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($job['location']); ?></span>
              <span><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($job['department']); ?> Dept.</span>
              <?php if(!empty($job['salary_range'])): ?>
              <span><i class="fa-solid fa-indian-rupee-sign"></i> <?php echo htmlspecialchars($job['salary_range']); ?></span>
              <?php endif; ?>
          </div>
      </div>
  </section>

  <section class="container">
      <?php if(isset($_GET['success'])): ?>
          <div class="success-box">
              <i class="fa-solid fa-circle-check" style="font-size: 3rem; margin-bottom: 15px;"></i>
              <h2>Application Submitted Successfully!</h2>
              <p>Thank you for your interest in joining our team. Our HR department will review your application and contact you if your profile matches our requirements.</p>
              <a href="career.php" style="display: inline-block; margin-top: 15px; background: #0f5132; color: white; padding: 10px 20px; text-decoration: none; border-radius: 20px;">Explore More Jobs</a>
          </div>
      <?php else: ?>
      <div class="content-wrapper">
          
          <!-- Job Details -->
          <div class="content-main">
              <h3>Job Description</h3>
              <p><?php echo nl2br(htmlspecialchars($job['description'])); ?></p>
              
              <?php if(!empty($job['responsibilities'])): ?>
                  <h3>Key Responsibilities</h3>
                  <p><?php echo nl2br(htmlspecialchars($job['responsibilities'])); ?></p>
              <?php endif; ?>

              <?php if(!empty($job['required_skills'])): ?>
                  <h3>Required Skills & Qualifications</h3>
                  <p><?php echo nl2br(htmlspecialchars($job['required_skills'])); ?></p>
              <?php endif; ?>

              <?php if(!empty($job['benefits'])): ?>
                  <h3>Perks & Benefits</h3>
                  <p><?php echo nl2br(htmlspecialchars($job['benefits'])); ?></p>
              <?php endif; ?>
          </div>

          <!-- Application Form -->
          <div class="content-sidebar">
              <div style="margin-bottom: 25px;">
                  <h3 style="margin: 0; color: #111;">Apply Now</h3>
                  <p style="font-size: 0.9rem; color: #666; margin-top: 5px;">Fill out the form below to apply for this role.</p>
              </div>

              <form class="apply-form" method="POST" action="career_apply.php?id=<?php echo $job_id; ?>" enctype="multipart/form-data">
                  
                  <label class="form-label">Full Name <span style="color:red;">*</span></label>
                  <input type="text" name="full_name" class="form-control" required placeholder="John Doe">
                  
                  <div style="display: flex; gap: 15px;">
                      <div style="flex: 1;">
                          <label class="form-label">Mobile Number <span style="color:red;">*</span></label>
                          <input type="tel" name="mobile" class="form-control" required placeholder="9876543210">
                      </div>
                      <div style="flex: 1;">
                          <label class="form-label">Email Address <span style="color:red;">*</span></label>
                          <input type="email" name="email" class="form-control" required placeholder="you@email.com">
                      </div>
                  </div>

                  <div style="display: flex; gap: 15px;">
                      <div style="flex: 1;">
                          <label class="form-label">City of Residence <span style="color:red;">*</span></label>
                          <input type="text" name="current_city" class="form-control" required placeholder="e.g. Bharuch">
                      </div>
                      <div style="flex: 1;">
                          <label class="form-label">Date of Birth <span style="color:red;">*</span></label>
                          <input type="date" name="dob" class="form-control" required>
                      </div>
                  </div>

                  <div style="display: flex; gap: 15px;">
                      <div style="flex: 1;">
                          <label class="form-label">Total Experience</label>
                          <select name="total_experience" class="form-select">
                              <option value="Fresher">Fresher (0 Years)</option>
                              <option value="1-3 Years">1 - 3 Years</option>
                              <option value="3-5 Years">3 - 5 Years</option>
                              <option value="5+ Years">5+ Years</option>
                          </select>
                      </div>
                      <div style="flex: 1;">
                          <label class="form-label">Qualification</label>
                          <input type="text" name="qualification" class="form-control" placeholder="e.g. B.Tech">
                      </div>
                  </div>

                  <!-- Resume & Photo -->
                  <div style="background: #f1f5f9; padding: 15px; border-radius: 8px; margin-bottom: 15px; border: 1px dashed #cbd5e1;">
                      <label class="form-label"><i class="fa-solid fa-file-pdf text-danger"></i> Upload CV / Resume <span style="color:red;">*</span></label>
                      <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required style="margin-bottom: 10px;">
                      
                      <label class="form-label"><i class="fa-solid fa-image" style="color: #0284c7;"></i> Applicant Photo (Optional)</label>
                      <input type="file" name="photo" class="form-control" accept="image/*" style="margin-bottom: 0;">
                  </div>

                  <!-- Render Dynamic Fields from DB configuration -->
                  <?php if($formFields && $formFields->num_rows > 0): ?>
                      <div style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 20px;">
                          <h4 style="font-size: 1rem; margin-bottom: 15px; color:#555;"><i class="fa-solid fa-circle-info"></i> Additional Information</h4>
                          <?php 
                          $formFields->data_seek(0);
                          while($f = $formFields->fetch_assoc()):
                              $reqHtml = $f['is_required'] ? '<span style="color:red;">*</span>' : '';
                              echo "<div style='margin-bottom:15px;'>";
                              echo "<label class='form-label'>" . htmlspecialchars($f['label']) . " $reqHtml</label>";
                              
                              if ($f['field_type'] === 'textarea') {
                                  echo "<textarea name='{$f['field_name']}' class='form-control' rows='3' placeholder='" . htmlspecialchars($f['placeholder']) . "' " . ($f['is_required']?'required':'') . "></textarea>";
                              } elseif ($f['field_type'] === 'select') {
                                  echo "<select name='{$f['field_name']}' class='form-select' " . ($f['is_required']?'required':'') . ">";
                                  echo "<option value=''>-- Select --</option>";
                                  $opts = explode(',', $f['options']);
                                  foreach($opts as $opt) {
                                      $opt = trim($opt);
                                      if($opt) echo "<option value='".htmlspecialchars($opt)."'>".htmlspecialchars($opt)."</option>";
                                  }
                                  echo "</select>";
                              } elseif ($f['field_type'] === 'radio') {
                                  $opts = explode(',', $f['options']);
                                  foreach($opts as $opt) {
                                      $opt = trim($opt);
                                      if($opt) {
                                          echo "<div style='margin-bottom: 5px;'><input type='radio' name='{$f['field_name']}' value='".htmlspecialchars($opt)."' " . ($f['is_required']?'required':'') . " style='margin-right:8px;'> " . htmlspecialchars($opt) . "</div>";
                                      }
                                  }
                              } else {
                                  echo "<input type='text' name='{$f['field_name']}' class='form-control' placeholder='" . htmlspecialchars($f['placeholder']) . "' " . ($f['is_required']?'required':'') . ">";
                              }
                              
                              echo "</div>";
                          endwhile;
                          ?>
                      </div>
                  <?php endif; ?>

                  <button type="submit" name="submit_application" class="btn-submit">Submit Application <i class="fa-solid fa-paper-plane" style="margin-left: 5px;"></i></button>
                  <p style="font-size: 0.8rem; color: #999; text-align: center; margin-top: 15px; line-height: 1.4;">By submitting this form, you agree to our privacy policy and consent to us storing your application data for recruitment purposes.</p>
              </form>
          </div>
      </div>
      <?php endif; ?>
  </section>

  <footer class="site-footer" style="padding: 40px 0; background: #111; color: #ddd; text-align: center;">
      <p>&copy; <?php echo date('Y'); ?> Infinity Computer. All rights reserved.</p>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>
