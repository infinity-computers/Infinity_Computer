<?php
require_once 'config/db.php';

function career_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function career_post_value($key)
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function career_valid_date($value)
{
    if (!is_string($value) || $value === '') {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
}

function career_upload_plan($fieldName, $required, $imagesOnly, &$errors)
{
    if (!isset($_FILES[$fieldName])) {
        if ($required) {
            $errors[$fieldName] = 'Please select a file.';
        }
        return null;
    }

    $file = $_FILES[$fieldName];
    if (!is_array($file)
        || !isset($file['error'], $file['size'], $file['name'], $file['tmp_name'])
        || !is_int($file['error'])
        || !is_int($file['size'])
        || !is_string($file['name'])
        || !is_string($file['tmp_name'])) {
        $errors[$fieldName] = 'The uploaded file is invalid. Please select it again.';
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            $errors[$fieldName] = 'Please select a file.';
        }
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[$fieldName] = $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'Each file must be no larger than 2 MB.'
            : 'The file could not be uploaded. Please try again.';
        return null;
    }

    if ($file['size'] <= 0 || $file['size'] > 2 * 1024 * 1024) {
        $errors[$fieldName] = 'Each file must be no larger than 2 MB.';
        return null;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png']
    ];
    $allowedExtensions = $imagesOnly ? ['jpg', 'jpeg', 'png'] : array_keys($allowedMimes);
    if (!in_array($extension, $allowedExtensions, true) || !isset($allowedMimes[$extension])) {
        $errors[$fieldName] = $imagesOnly
            ? 'Upload a JPG, JPEG, or PNG image.'
            : 'Upload a PDF, DOC, DOCX, JPG, JPEG, or PNG file.';
        return null;
    }

    if (!class_exists('finfo')) {
        $errors[$fieldName] = 'File type checking is unavailable. Please contact the site administrator.';
        return null;
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($file['tmp_name']);
    if ($mime === false || !in_array($mime, $allowedMimes[$extension], true)) {
        $errors[$fieldName] = 'The uploaded file content does not match its file type.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    return [
        'temporary_path' => $file['tmp_name'],
        'relative_path' => 'uploads/careers/' . $filename
    ];
}

function career_verify_recaptcha($token)
{
    $secret = getenv('RECAPTCHA_SECRET_KEY');
    if (!is_string($secret) || $secret === '') {
        return ['success' => false, 'message' => 'CAPTCHA verification is not configured. Please contact the site administrator.'];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'message' => 'CAPTCHA verification is unavailable. Please try again later.'];
    }

    $curl = curl_init('https://www.google.com/recaptcha/api/siteverify');
    if ($curl === false) {
        return ['success' => false, 'message' => 'CAPTCHA verification is unavailable. Please try again later.'];
    }
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('Career CAPTCHA verification request failed: ' . $curlError);
        return ['success' => false, 'message' => 'CAPTCHA could not be verified. Please try again.'];
    }

    $result = json_decode($response, true);
    if (!is_array($result) || empty($result['success'])) {
        return ['success' => false, 'message' => 'CAPTCHA verification failed. Please try again.'];
    }

    return ['success' => true, 'message' => ''];
}

$settingsTable = $conn->query("SHOW TABLES LIKE 'career_settings'");
$hiringCheck = $settingsTable && $settingsTable->num_rows > 0
    ? $conn->query("SELECT setting_value FROM career_settings WHERE setting_key = 'hiring_active'")
    : false;
$hiringActive = $hiringCheck && $hiringCheck->num_rows > 0
    ? $hiringCheck->fetch_assoc()['setting_value']
    : '0';
if ($hiringActive !== '1') {
    http_response_code(404);
    die('<h1>404 Not Found</h1><p>We are not currently hiring. Please check back later.</p>');
}

$job_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($job_id === 0) {
    header('Location: career.php');
    exit;
}

$jobStatement = $conn->prepare("SELECT * FROM career_jobs WHERE id = ? AND status = 'Published'");
$jobStatement->bind_param('i', $job_id);
$jobStatement->execute();
$jobResult = $jobStatement->get_result();
if (!$jobResult || $jobResult->num_rows === 0) {
    http_response_code(404);
    die('Job listing not found or is no longer available.');
}
$job = $jobResult->fetch_assoc();

$fieldStatement = $conn->prepare(
    "SELECT * FROM career_form_fields WHERE is_enabled = 1 AND (job_id IS NULL OR job_id = ?) ORDER BY display_order ASC"
);
$fieldStatement->bind_param('i', $job_id);
$fieldStatement->execute();
$formFields = $fieldStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$formErrors = [];
$reservedApplicationFields = [
    'full_name', 'mobile', 'email', 'current_city', 'dob', 'resume', 'photo',
    'qualification', 'passing_year', 'total_experience', 'current_company',
    'current_salary', 'expected_salary', 'notice_period', 'linkedin_url',
    'skills', 'address', 'submit_application', 'g-recaptcha-response'
];
$maxDob = (new DateTimeImmutable('today'))->modify('-18 years -1 day')->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {
    $full_name = career_post_value('full_name');
    $mobile = preg_replace('/\D+/', '', career_post_value('mobile'));
    $email = strtolower(career_post_value('email'));
    $current_city = career_post_value('current_city');
    $dob = career_post_value('dob');

    $qualification = career_post_value('qualification');
    $passing_year = career_post_value('passing_year');
    $total_experience = career_post_value('total_experience');
    $current_company = career_post_value('current_company');
    $current_salary = career_post_value('current_salary');
    $expected_salary = career_post_value('expected_salary');
    $notice_period = career_post_value('notice_period');
    $linkedin_url = career_post_value('linkedin_url');
    $skills = career_post_value('skills');
    $address = career_post_value('address');

    if ($full_name === '' || strlen($full_name) > 255) {
        $formErrors['full_name'] = 'Enter your name (up to 255 characters).';
    }
    if (strlen($mobile) < 10 || strlen($mobile) > 15) {
        $formErrors['mobile'] = 'Enter a valid phone number with 10 to 15 digits.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $formErrors['email'] = 'Enter a valid email address.';
    }
    if ($current_city === '' || strlen($current_city) > 100) {
        $formErrors['current_city'] = 'Enter your city (up to 100 characters).';
    }
    if (!career_valid_date($dob) || $dob > $maxDob) {
        $formErrors['dob'] = 'Applicants must be older than 18 years.';
    }
    if ($linkedin_url !== '' && !filter_var($linkedin_url, FILTER_VALIDATE_URL)) {
        $formErrors['linkedin_url'] = 'Enter a valid profile URL.';
    }

    $additionalData = [];
    $uploadPlans = [];
    foreach ($formFields as $field) {
        $fieldName = $field['field_name'];
        $fieldType = $field['field_type'];
        if (!preg_match('/^[a-z][a-z0-9_]{0,99}$/', $fieldName)
            || in_array($fieldName, $reservedApplicationFields, true)) {
            $formErrors['general'] = 'A configured application field is invalid. Please contact the site administrator.';
            continue;
        }
        if (!in_array($fieldType, ['text', 'textarea', 'select', 'radio', 'checkbox', 'file', 'date', 'email', 'tel'], true)) {
            $formErrors['general'] = 'A configured application field has an unsupported type. Please contact the site administrator.';
            continue;
        }

        $required = (int) $field['is_required'] === 1;
        $options = array_values(array_filter(array_map('trim', explode(',', (string) $field['options']))));
        if ($fieldType === 'file') {
            $plan = career_upload_plan($fieldName, $required, false, $formErrors);
            if ($plan !== null) {
                $uploadPlans[$fieldName] = $plan;
                $additionalData[$fieldName] = $plan['relative_path'];
            }
            continue;
        }

        $value = $_POST[$fieldName] ?? '';
        if ($fieldType === 'checkbox') {
            if (!is_array($value)) {
                $value = [];
            }
            $submittedOptions = [];
            foreach ($value as $submittedOption) {
                if (is_string($submittedOption) || is_numeric($submittedOption)) {
                    $submittedOptions[] = (string) $submittedOption;
                }
            }
            $value = array_values(array_intersect($options, $submittedOptions));
            if ($required && !$value) {
                $formErrors[$fieldName] = 'Select at least one option.';
            }
            $additionalData[$fieldName] = implode(', ', $value);
            continue;
        }

        if (!is_string($value)) {
            $value = '';
        }
        $value = trim($value);
        if ($required && $value === '') {
            $formErrors[$fieldName] = 'This field is required.';
        } elseif ($value !== '' && in_array($fieldType, ['select', 'radio'], true) && !in_array($value, $options, true)) {
            $formErrors[$fieldName] = 'Choose one of the listed options.';
        } elseif ($value !== '' && $fieldType === 'date' && !career_valid_date($value)) {
            $formErrors[$fieldName] = 'Enter a valid date.';
        } elseif ($value !== '' && $fieldType === 'email'
            && (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 255)) {
            $formErrors[$fieldName] = 'Enter a valid email address.';
        } elseif ($value !== '' && $fieldType === 'tel'
            && (strlen(preg_replace('/\D+/', '', $value)) < 10 || strlen(preg_replace('/\D+/', '', $value)) > 15)) {
            $formErrors[$fieldName] = 'Enter a valid phone number with 10 to 15 digits.';
        } elseif (strlen($value) > 10000) {
            $formErrors[$fieldName] = 'This response is too long.';
        }
        $additionalData[$fieldName] = $value;
    }

    $resumePlan = career_upload_plan('resume', true, false, $formErrors);
    if ($resumePlan !== null) {
        $uploadPlans['resume'] = $resumePlan;
    }
    $photoPlan = career_upload_plan('photo', false, true, $formErrors);
    if ($photoPlan !== null) {
        $uploadPlans['photo'] = $photoPlan;
    }

    $captchaToken = career_post_value('g-recaptcha-response');
    if ($captchaToken === '') {
        $formErrors['g-recaptcha-response'] = 'Complete the CAPTCHA verification.';
    } else {
        $captchaResult = career_verify_recaptcha($captchaToken);
        if (!$captchaResult['success']) {
            $formErrors['g-recaptcha-response'] = $captchaResult['message'];
        }
    }

    if (!$formErrors) {
        $duplicateCheck = $conn->prepare(
            "SELECT id FROM career_applications
             WHERE job_id = ? AND (
                 LOWER(email) = ?
                 OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(mobile, '+', ''), ' ', ''), '-', ''), '(', ''), ')', '') = ?
             ) LIMIT 1"
        );
        $duplicateCheck->bind_param('iss', $job_id, $email, $mobile);
        $duplicateCheck->execute();
        if ($duplicateCheck->get_result()->num_rows > 0) {
            $formErrors['general'] = 'An application for this job already exists with this email address or phone number.';
        }
        $duplicateCheck->close();
    }

    if (!$formErrors) {
        $uploadDirectory = __DIR__ . '/uploads/careers/';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            $formErrors['general'] = 'File storage is unavailable. Please try again later.';
        }

        $storedPaths = [];
        if (!$formErrors) {
            foreach ($uploadPlans as $key => $plan) {
                $destination = $uploadDirectory . basename($plan['relative_path']);
                if (!move_uploaded_file($plan['temporary_path'], $destination)) {
                    $formErrors[$key] = 'The file could not be saved. Please try again.';
                    break;
                }
                $storedPaths[] = $destination;
            }
        }

        if ($formErrors) {
            foreach ($storedPaths as $storedPath) {
                unlink($storedPath);
            }
        } else {
            foreach ($uploadPlans as $key => $plan) {
                if ($key !== 'resume' && $key !== 'photo') {
                    $additionalData[$key] = $plan['relative_path'];
                }
            }

            $application_id_num = 'ICC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $resume_path = $uploadPlans['resume']['relative_path'];
            $photo_path = $uploadPlans['photo']['relative_path'] ?? '';
            $additional_info = json_encode($additionalData, JSON_UNESCAPED_UNICODE);
            $stmt = $conn->prepare(
                "INSERT INTO career_applications
                (application_id, job_id, full_name, mobile, email, current_city, dob, qualification, passing_year,
                 total_experience, current_company, current_salary, expected_salary, notice_period, resume_path,
                 photo_path, linkedin_url, skills, address, additional_info, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'New')"
            );
            $stmt->bind_param(
                'sissssssssssssssssss',
                $application_id_num,
                $job_id,
                $full_name,
                $mobile,
                $email,
                $current_city,
                $dob,
                $qualification,
                $passing_year,
                $total_experience,
                $current_company,
                $current_salary,
                $expected_salary,
                $notice_period,
                $resume_path,
                $photo_path,
                $linkedin_url,
                $skills,
                $address,
                $additional_info
            );

            try {
                $conn->begin_transaction();
                $stmt->execute();
                $applicationRecordId = $stmt->insert_id;
                $history = $conn->prepare(
                    "INSERT INTO career_status_history (application_id, new_status, remarks, updated_by)
                     VALUES (?, 'New', 'Application submitted via careers portal.', 'System')"
                );
                $history->bind_param('i', $applicationRecordId);
                $history->execute();
                $conn->commit();
            } catch (mysqli_sql_exception $exception) {
                $conn->rollback();
                foreach ($storedPaths as $storedPath) {
                    unlink($storedPath);
                }
                if ($exception->getCode() === 1062) {
                    $formErrors['general'] = 'An application for this job already exists with this email address or phone number.';
                } else {
                    throw $exception;
                }
            }

            if (!$formErrors) {
                $emailSubject = 'Application received - Infinity Computer';
                $emailBody = "Dear {$full_name},\n\n"
                    . "Thank you for applying for {$job['title']} at Infinity Computer.\n"
                    . "Your application reference is {$application_id_num}.\n\n"
                    . "Our hiring team will review your application and contact you soon regarding the next steps.\n\n"
                    . "Regards,\nInfinity Computer Hiring Team";
                $emailHeaders = "From: noreply@infinitycomputer.in\r\n"
                    . "Reply-To: {$email}\r\n"
                    . "X-Mailer: PHP/" . phpversion();
                $emailSent = mail($email, $emailSubject, $emailBody, $emailHeaders);
                if (!$emailSent) {
                    error_log('Career application confirmation email could not be sent for application ' . $application_id_num);
                }

                header(
                    'Location: career_apply.php?id=' . $job_id . '&success=1&application_id='
                    . rawurlencode($application_id_num) . '&mail=' . ($emailSent ? '1' : '0')
                );
                exit;
            }
        }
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
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <style>
      .job-header { background: #fff; border-bottom: 1px solid var(--border); padding: 2.5rem 0; }
      .job-header h1 { font-size: clamp(1.7rem, 3vw, 2.5rem); }
      .job-header .meta { margin-top: 1rem; display: flex; gap: 1.25rem; flex-wrap: wrap; color: var(--muted); }
      .job-header .meta i { color: var(--primary); margin-right: 0.35rem; }
      .content-wrapper { margin: 2.5rem 0; }
      .content-main { max-width: 850px; margin: 0 auto; }
      .content-sidebar { width: min(100%, 760px); margin: 2.5rem auto 0; background: #fff; padding: clamp(1.25rem, 4vw, 2rem); border: 1px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius); box-shadow: var(--shadow); }
      .content-main h3 { margin-top: 1.75rem; margin-bottom: 0.75rem; color: var(--text); }
      .content-main p { line-height: 1.8; color: var(--muted); margin-bottom: 1rem; }
      .apply-form .form-label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; }
      .apply-form .form-control, .apply-form .form-select { width: 100%; margin-bottom: 0.35rem; }
      .apply-form .form-control:focus, .apply-form .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 0.2rem rgba(251, 42, 113, 0.15); }
      .field-error { color: #b42318; font-size: 0.85rem; margin: 0.15rem 0 0.75rem; }
      .btn-submit { display: block; width: 100%; padding: 0.9rem; background: var(--primary); color: #fff; border: 0; border-radius: 999px; font-weight: 700; font-size: 1.05rem; cursor: pointer; margin-top: 1.25rem; }
      .btn-submit:hover { background: #d01556; }
      .success-box { background: #fff; color: var(--text); padding: clamp(1.5rem, 4vw, 2.5rem); border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--shadow); text-align: center; margin: 2.5rem auto; max-width: 760px; }
      .captcha-container { margin-top: 1.25rem; }
      @media (max-width: 640px) {
          .apply-grid { display: block !important; }
          .apply-grid > div { margin-bottom: 0.75rem; }
      }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html">
        <img src="images/logos/infinity_computer_logo.png" alt="Infinity Computer Logo" class="brand-logo">
        <span class="brand-text">Infinity<span class="text-accent">Computer</span></span>
      </a>
      <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-label="Open menu"><span>Menu</span></button>
      <nav class="main-nav" data-main-nav aria-label="Main Navigation">
        <ul>
          <li><a href="index.html">Home</a></li>
          <li><a href="about.html">About Us</a></li>
          <li class="has-dropdown">
            <a href="services.html">Services<svg class="dropdown-indicator" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="6 9 12 15 18 9"></polyline></svg></a>
            <button class="dropdown-toggle" type="button" aria-label="Toggle Services submenu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg></button>
            <ul class="dropdown-menu">
              <li><a href="buybackgadget.html">Buyback Gadget</a></li>
              <li><a href="service-request.html">Service Request</a></li>
              <li><a href="book-home-service.html">Book Home Service</a></li>
              <li><a href="track-request.html">Track Request</a></li>
            </ul>
          </li>
          <li><a href="products.html">Products &amp; Partners</a></li>
          <li class="has-dropdown">
            <a href="education.html">Education<svg class="dropdown-indicator" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="6 9 12 15 18 9"></polyline></svg></a>
            <button class="dropdown-toggle" type="button" aria-label="Toggle Education submenu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg></button>
            <ul class="dropdown-menu"><li><a href="enrollment.html">Enrollment</a></li></ul>
          </li>
          <li><a href="contact.html">Contact</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <section class="job-header">
      <div class="container">
          <a href="career.php" class="btn btn-secondary btn-sm">&larr; Back to all jobs</a>
          <h1 class="mt-3"><?php echo career_h($job['title']); ?></h1>
          <div class="meta">
              <span><i class="fa-solid fa-briefcase"></i> <?php echo career_h($job['employment_type']); ?></span>
              <span><i class="fa-solid fa-location-dot"></i> <?php echo career_h($job['location']); ?></span>
              <span><i class="fa-solid fa-building"></i> <?php echo career_h($job['department']); ?> Dept.</span>
              <?php if(!empty($job['salary_range'])): ?>
              <span><i class="fa-solid fa-indian-rupee-sign"></i> <?php echo career_h($job['salary_range']); ?></span>
              <?php endif; ?>
          </div>
      </div>
  </section>

  <section class="container">
      <?php if(isset($_GET['success'])): ?>
          <div class="success-box">
              <i class="fa-solid fa-circle-check text-success fs-1 mb-3"></i>
              <h2>Application Submitted Successfully!</h2>
              <p>Thank you for applying. Our hiring team will review your application and contact you soon regarding the next steps.</p>
              <p><strong>Application reference:</strong> <?php echo career_h($_GET['application_id'] ?? ''); ?></p>
              <?php if (($_GET['mail'] ?? '') === '1'): ?>
                  <p class="text-success">A confirmation email has been sent to your email address.</p>
              <?php else: ?>
                  <p class="text-warning">Your application is saved, but we could not send the confirmation email. Please keep your reference number.</p>
              <?php endif; ?>
              <a href="career.php" class="btn btn-primary mt-3">Explore More Jobs</a>
          </div>
      <?php else: ?>
      <div class="content-wrapper">
          
          <!-- Job Details -->
          <div class="content-main">
              <h2 class="section-title">Job Description</h2>
              <p><?php echo nl2br(career_h($job['description'])); ?></p>
              
              <?php if(!empty($job['responsibilities'])): ?>
                  <h3>Key Responsibilities</h3>
                  <p><?php echo nl2br(career_h($job['responsibilities'])); ?></p>
              <?php endif; ?>

              <?php if(!empty($job['required_skills'])): ?>
                  <h3>Required Skills & Qualifications</h3>
                  <p><?php echo nl2br(career_h($job['required_skills'])); ?></p>
              <?php endif; ?>

              <?php if(!empty($job['benefits'])): ?>
                  <h3>Perks & Benefits</h3>
                  <p><?php echo nl2br(career_h($job['benefits'])); ?></p>
              <?php endif; ?>
          </div>

          <!-- Application Form -->
          <div class="content-sidebar">
              <div class="mb-4">
                  <h2 class="section-title mb-2">Apply Now</h2>
                  <p class="text-muted mb-0">Fill out the form below to apply for this role.</p>
              </div>

              <?php if($formErrors): ?>
                  <div class="alert alert-danger" role="alert">
                      <strong>Please correct the following:</strong>
                      <ul class="mb-0 mt-2">
                          <?php foreach($formErrors as $message): ?>
                              <li><?php echo career_h($message); ?></li>
                          <?php endforeach; ?>
                      </ul>
                  </div>
              <?php endif; ?>

              <form class="apply-form" method="POST" action="career_apply.php?id=<?php echo (int) $job_id; ?>" enctype="multipart/form-data">
                  
                  <label class="form-label" for="full_name">Full Name <span class="text-danger">*</span></label>
                  <input type="text" id="full_name" name="full_name" class="form-control <?php echo isset($formErrors['full_name']) ? 'is-invalid' : ''; ?>" value="<?php echo career_h(career_post_value('full_name')); ?>" maxlength="255" required placeholder="John Doe">
                  <?php if(isset($formErrors['full_name'])): ?><div class="field-error"><?php echo career_h($formErrors['full_name']); ?></div><?php endif; ?>
                  
                  <div class="apply-grid" style="display: flex; gap: 15px;">
                      <div style="flex: 1;">
                          <label class="form-label" for="mobile">Mobile Number <span class="text-danger">*</span></label>
                          <input type="tel" id="mobile" name="mobile" class="form-control <?php echo isset($formErrors['mobile']) ? 'is-invalid' : ''; ?>" value="<?php echo career_h(career_post_value('mobile')); ?>" inputmode="tel" pattern="[0-9+() -]{10,20}" maxlength="20" required placeholder="9876543210">
                          <?php if(isset($formErrors['mobile'])): ?><div class="field-error"><?php echo career_h($formErrors['mobile']); ?></div><?php endif; ?>
                      </div>
                      <div style="flex: 1;">
                          <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                          <input type="email" id="email" name="email" class="form-control <?php echo isset($formErrors['email']) ? 'is-invalid' : ''; ?>" value="<?php echo career_h(career_post_value('email')); ?>" maxlength="255" required placeholder="you@email.com">
                          <?php if(isset($formErrors['email'])): ?><div class="field-error"><?php echo career_h($formErrors['email']); ?></div><?php endif; ?>
                      </div>
                  </div>

                  <div class="apply-grid" style="display: flex; gap: 15px;">
                      <div style="flex: 1;">
                          <label class="form-label" for="current_city">City of Residence <span class="text-danger">*</span></label>
                          <input type="text" id="current_city" name="current_city" class="form-control <?php echo isset($formErrors['current_city']) ? 'is-invalid' : ''; ?>" value="<?php echo career_h(career_post_value('current_city')); ?>" maxlength="100" required placeholder="e.g. Bharuch">
                          <?php if(isset($formErrors['current_city'])): ?><div class="field-error"><?php echo career_h($formErrors['current_city']); ?></div><?php endif; ?>
                      </div>
                      <div style="flex: 1;">
                          <label class="form-label" for="dob">Date of Birth <span class="text-danger">*</span></label>
                          <input type="date" id="dob" name="dob" class="form-control <?php echo isset($formErrors['dob']) ? 'is-invalid' : ''; ?>" value="<?php echo career_h(career_post_value('dob')); ?>" max="<?php echo career_h($maxDob); ?>" required>
                          <small class="text-muted">You must be older than 18 to apply.</small>
                          <?php if(isset($formErrors['dob'])): ?><div class="field-error"><?php echo career_h($formErrors['dob']); ?></div><?php endif; ?>
                      </div>
                  </div>

                  <div class="apply-grid" style="display: flex; gap: 15px;">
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
                          <input type="text" name="qualification" class="form-control" value="<?php echo career_h(career_post_value('qualification')); ?>" maxlength="255" placeholder="e.g. B.Tech">
                      </div>
                  </div>

                  <!-- Resume & Photo -->
                  <div class="p-3 mb-3 rounded border bg-light">
                      <label class="form-label" for="resume"><i class="fa-solid fa-file-pdf text-danger"></i> Upload CV / Resume <span class="text-danger">*</span></label>
                      <input type="file" id="resume" name="resume" class="form-control <?php echo isset($formErrors['resume']) ? 'is-invalid' : ''; ?>" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                      <small class="text-muted">Maximum 2 MB. PDF, DOC, DOCX, JPG, JPEG, or PNG.</small>
                      <?php if(isset($formErrors['resume'])): ?><div class="field-error"><?php echo career_h($formErrors['resume']); ?></div><?php endif; ?>
                      
                      <label class="form-label mt-3" for="photo"><i class="fa-solid fa-image text-primary"></i> Applicant Photo (Optional)</label>
                      <input type="file" id="photo" name="photo" class="form-control <?php echo isset($formErrors['photo']) ? 'is-invalid' : ''; ?>" accept=".jpg,.jpeg,.png">
                      <small class="text-muted">Maximum 2 MB. JPG, JPEG, or PNG.</small>
                      <?php if(isset($formErrors['photo'])): ?><div class="field-error"><?php echo career_h($formErrors['photo']); ?></div><?php endif; ?>
                  </div>

                  <!-- Render Dynamic Fields from DB configuration -->
                  <?php if($formFields): ?>
                      <div class="mt-4 pt-4 border-top">
                          <h3 class="h5 mb-3"><i class="fa-solid fa-circle-info"></i> Additional Information</h3>
                          <?php foreach($formFields as $field):
                              $fieldName = $field['field_name'];
                              if (!preg_match('/^[a-z][a-z0-9_]{0,99}$/', $fieldName)
                                  || in_array($fieldName, $reservedApplicationFields, true)) {
                                  continue;
                              }
                              $fieldType = $field['field_type'];
                              $isRequired = (int) $field['is_required'] === 1;
                              $options = array_values(array_filter(array_map('trim', explode(',', (string) $field['options']))));
                              $value = $_POST[$fieldName] ?? '';
                              $fieldError = $formErrors[$fieldName] ?? '';
                          ?>
                              <div class="mb-3">
                                  <label class="form-label" for="<?php echo career_h($fieldName); ?>">
                                      <?php echo career_h($field['label']); ?><?php echo $isRequired ? ' *' : ''; ?>
                                  </label>
                                  <?php if($fieldType === 'textarea'): ?>
                                      <textarea id="<?php echo career_h($fieldName); ?>" name="<?php echo career_h($fieldName); ?>" class="form-control <?php echo $fieldError ? 'is-invalid' : ''; ?>" rows="3" maxlength="10000" placeholder="<?php echo career_h($field['placeholder']); ?>" <?php echo $isRequired ? 'required' : ''; ?>><?php echo career_h(is_string($value) ? $value : ''); ?></textarea>
                                  <?php elseif($fieldType === 'select'): ?>
                                      <select id="<?php echo career_h($fieldName); ?>" name="<?php echo career_h($fieldName); ?>" class="form-select <?php echo $fieldError ? 'is-invalid' : ''; ?>" <?php echo $isRequired ? 'required' : ''; ?>>
                                          <option value="">-- Select --</option>
                                          <?php foreach($options as $option): ?>
                                              <option value="<?php echo career_h($option); ?>" <?php echo $value === $option ? 'selected' : ''; ?>><?php echo career_h($option); ?></option>
                                          <?php endforeach; ?>
                                      </select>
                                  <?php elseif($fieldType === 'radio'): ?>
                                      <?php foreach($options as $option): ?>
                                          <div class="form-check">
                                              <input class="form-check-input" type="radio" name="<?php echo career_h($fieldName); ?>" id="<?php echo career_h($fieldName . '_' . md5($option)); ?>" value="<?php echo career_h($option); ?>" <?php echo $value === $option ? 'checked' : ''; ?> <?php echo $isRequired ? 'required' : ''; ?>>
                                              <label class="form-check-label" for="<?php echo career_h($fieldName . '_' . md5($option)); ?>"><?php echo career_h($option); ?></label>
                                          </div>
                                      <?php endforeach; ?>
                                  <?php elseif($fieldType === 'checkbox'): ?>
                                      <?php $checkedValues = is_array($value) ? $value : []; ?>
                                      <?php foreach($options as $option): ?>
                                          <div class="form-check">
                                              <input class="form-check-input" type="checkbox" name="<?php echo career_h($fieldName); ?>[]" id="<?php echo career_h($fieldName . '_' . md5($option)); ?>" value="<?php echo career_h($option); ?>" <?php echo in_array($option, $checkedValues, true) ? 'checked' : ''; ?>>
                                              <label class="form-check-label" for="<?php echo career_h($fieldName . '_' . md5($option)); ?>"><?php echo career_h($option); ?></label>
                                          </div>
                                      <?php endforeach; ?>
                                  <?php elseif($fieldType === 'file'): ?>
                                      <input type="file" id="<?php echo career_h($fieldName); ?>" name="<?php echo career_h($fieldName); ?>" class="form-control <?php echo $fieldError ? 'is-invalid' : ''; ?>" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" <?php echo $isRequired ? 'required' : ''; ?>>
                                      <small class="text-muted">Maximum 2 MB.</small>
                                  <?php elseif($fieldType === 'date'): ?>
                                      <input type="date" id="<?php echo career_h($fieldName); ?>" name="<?php echo career_h($fieldName); ?>" class="form-control <?php echo $fieldError ? 'is-invalid' : ''; ?>" value="<?php echo career_h(is_string($value) ? $value : ''); ?>" <?php echo $isRequired ? 'required' : ''; ?>>
                                  <?php else: ?>
                                      <?php $inputType = in_array($fieldType, ['email', 'tel'], true) ? $fieldType : 'text'; ?>
                                      <input type="<?php echo career_h($inputType); ?>" id="<?php echo career_h($fieldName); ?>" name="<?php echo career_h($fieldName); ?>" class="form-control <?php echo $fieldError ? 'is-invalid' : ''; ?>" value="<?php echo career_h(is_string($value) ? $value : ''); ?>" maxlength="255" placeholder="<?php echo career_h($field['placeholder']); ?>" <?php echo $isRequired ? 'required' : ''; ?>>
                                  <?php endif; ?>
                                  <?php if($fieldError): ?><div class="field-error"><?php echo career_h($fieldError); ?></div><?php endif; ?>
                              </div>
                          <?php endforeach; ?>
                      </div>
                  <?php endif; ?>

                  <div class="captcha-container">
                      <div class="g-recaptcha" data-sitekey="6LcadY0sAAAAAJZIH1jS5M3spZQ9qRn05lF0oB6d"></div>
                      <?php if(isset($formErrors['g-recaptcha-response'])): ?><div class="field-error"><?php echo career_h($formErrors['g-recaptcha-response']); ?></div><?php endif; ?>
                  </div>

                  <button type="submit" name="submit_application" class="btn-submit">Submit Application <i class="fa-solid fa-paper-plane" style="margin-left: 5px;"></i></button>
                  <p style="font-size: 0.8rem; color: #999; text-align: center; margin-top: 15px; line-height: 1.4;">By submitting this form, you agree to our privacy policy and consent to us storing your application data for recruitment purposes.</p>
              </form>
          </div>
      </div>
      <?php endif; ?>
  </section>

  <footer class="site-footer">
      <div class="container section">
          <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> Infinity Computer. All rights reserved.</p>
      </div>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>
