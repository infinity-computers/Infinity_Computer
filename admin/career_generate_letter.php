<?php
require_once 'config.php';
checkAdminLogin();

$app_id = isset($_POST['application_id']) ? intval($_POST['application_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
$letter_type = isset($_POST['letter_type']) ? $conn->real_escape_string($_POST['letter_type']) : 'Generic Letter';

if ($app_id === 0) {
    die("Invalid Application ID");
}

$sql = "SELECT a.*, j.title as job_title, j.department 
        FROM career_applications a 
        LEFT JOIN career_jobs j ON a.job_id = j.id 
        WHERE a.id = $app_id";
$res = $conn->query($sql);
if(!$res || $res->num_rows===0) die("Not found.");
$candidate = $res->fetch_assoc();

// Check if Interview exists
$interview_date = "TBD";
$interview_time = "TBD";
$interviews = $conn->query("SELECT * FROM career_interviews WHERE application_id = $app_id ORDER BY id DESC LIMIT 1");
if($interviews && $interviews->num_rows > 0) {
    $inv = $interviews->fetch_assoc();
    $interview_date = date('d F Y', strtotime($inv['interview_date']));
    $interview_time = date('h:i A', strtotime($inv['interview_time']));
}

$currentDate = date('d F Y');

// Generate Letter Content
$subject = "";
$body = "";

if ($letter_type === 'Interview Call Letter') {
    $subject = "Interview Call Letter: Application for " . $candidate['job_title'];
    $body = "<p>Dear <strong>{$candidate['full_name']}</strong>,</p>
    <p>Thank you for applying to Infinity Computer for the position of <strong>{$candidate['job_title']}</strong>.</p>
    <p>We are pleased to invite you for an interview. Please find the details below:</p>
    <table style='margin-bottom: 20px;'>
        <tr><td style='width: 150px;'><strong>Date:</strong></td><td>{$interview_date}</td></tr>
        <tr><td><strong>Time:</strong></td><td>{$interview_time}</td></tr>
        <tr><td><strong>Location:</strong></td><td>Infinity Computer HQ, Bharuch</td></tr>
    </table>
    <p>Please bring a hard copy of your updated resume and relevant documents. We look forward to seeing you.</p>";
} elseif ($letter_type === 'Offer Letter') {
    $subject = "Job Offer: " . $candidate['job_title'];
    $body = "<p>Dear <strong>{$candidate['full_name']}</strong>,</p>
    <p>We are extremely pleased to offer you the position of <strong>{$candidate['job_title']}</strong> in the <strong>{$candidate['department']}</strong> department at Infinity Computer.</p>
    <p>Based on your excellent performance during the interview process, we are confident that you will make a valuable addition to our team.</p>
    <p>Your expected joining schedule and formal compensation details will be shared during onboarding.</p>";
} elseif ($letter_type === 'Selection Letter') {
    $subject = "Notice of Selection: " . $candidate['job_title'];
    $body = "<p>Dear <strong>{$candidate['full_name']}</strong>,</p>
    <p>Congratulations! You have been successfully shortlisted/selected for the <strong>{$candidate['job_title']}</strong> role.</p>
    <p>Our HR department will contact you shortly regarding the next steps.</p>";
} elseif ($letter_type === 'Joining Letter') {
    $subject = "Joining Confirmation";
    $body = "<p>Dear <strong>{$candidate['full_name']}</strong>,</p>
    <p>Welcome to Infinity Computer!</p>
    <p>This letter formally confirms your employment as <strong>{$candidate['job_title']}</strong>. We are thrilled to have you on board and look forward to achieving great milestones together.</p>";
} elseif ($letter_type === 'Rejection Letter') {
    $subject = "Update on Your Application";
    $body = "<p>Dear <strong>{$candidate['full_name']}</strong>,</p>
    <p>Thank you for your interest in joining Infinity Computer as a <strong>{$candidate['job_title']}</strong>.</p>
    <p>After careful consideration, we regret to inform you that we will not be moving forward with your application at this time. We will keep your resume on file for future openings.</p>
    <p>We wish you the best in your future endeavors.</p>";
}

// Log Document Generation (Optional path record, here we just log it as a virtual printable doc)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Record it in DB
    $stmt = $conn->prepare("INSERT INTO career_documents (application_id, document_type, document_path, generated_by) VALUES (?, ?, ?, 'Admin')");
    if($stmt) {
        $path = "Virtual/Printable: " . $letter_type;
        $stmt->bind_param("iss", $app_id, $letter_type, $path);
        $stmt->execute();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $letter_type; ?> - <?php echo $candidate['full_name']; ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #e2e8f0; color: #1e293b; padding: 20px; font-size: 14px; line-height: 1.6; }
        .page { background: white; max-width: 800px; margin: 0 auto; padding: 50px 60px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-top: 10px solid #fb2a71; position: relative; }
        .print-btn { display: block; margin: 0 auto 20px; padding: 12px 25px; background: #1e293b; color: white; border: none; border-radius: 30px; cursor: pointer; text-transform: uppercase; font-weight: bold; }
        .print-btn:hover { background: #fb2a71; }
        
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; }
        .logo { width: 220px; }
        .company-info { text-align: right; color: #64748b; font-size: 12px; }
        .company-info strong { color: #0f172a; font-size: 16px; display: block; margin-bottom: 5px; }

        .meta { margin-bottom: 30px; }
        .meta-row { display: flex; justify-content: space-between; margin-bottom: 5px; }
        
        .subject { font-weight: bold; text-decoration: underline; margin-bottom: 30px; font-size: 15px; }
        .content { min-height: 350px; }
        .content p { margin-bottom: 15px; }

        .signature { margin-top: 50px; }
        .signature img { height: 60px; margin-bottom: 10px; display: block; }
        .signature strong { display: block; }

        .footer { margin-top: 40px; text-align: center; color: #94a3b8; font-size: 11px; border-top: 1px solid #f1f5f9; padding-top: 20px; }

        @media print {
            body { background: white; padding: 0; }
            .page { box-shadow: none; max-width: 100%; border-top: 0; padding: 20px; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="print-btn"><svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: text-top; margin-right: 5px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg> Print Document</button>

    <div class="page">
        <div class="header">
            <div>
                <!-- Brand logo assuming standard location -->
                <img src="../images/logos/infinity_computer_logo.png" alt="Infinity Computer" class="logo" style="width: 150px; margin-bottom: -15px;">
                <h2 style="margin: 0; margin-top:10px; color: #111; letter-spacing: -0.5px;">Infinity<span style="color: #fb2a71;">Computer</span></h2>
                <div style="font-size: 10px; font-weight: bold; color: #fb2a71; letter-spacing: 1px;">THINK BEFORE YOU CLICK</div>
            </div>
            <div class="company-info">
                <strong>Infinity Computer</strong>
                FF-10, Shreeji Darshan Complex<br>
                Zadeshwar Road, Bharuch - 392011<br>
                02642-229070 | icc@infinitycomputer.in
            </div>
        </div>

        <div class="meta">
            <div class="meta-row">
                <div><strong>Ref:</strong> IC/HR/2026/<?php echo $candidate['application_id']; ?></div>
                <div><strong>Date:</strong> <?php echo $currentDate; ?></div>
            </div>
            <div style="margin-top: 20px;">
                <strong>To,</strong><br>
                <strong><?php echo htmlspecialchars($candidate['full_name']); ?></strong><br>
                <?php echo htmlspecialchars($candidate['address'] ?: $candidate['current_city']); ?><br>
                Phone: <?php echo htmlspecialchars($candidate['mobile']); ?><br>
                Email: <?php echo htmlspecialchars($candidate['email']); ?>
            </div>
        </div>

        <div class="subject">Subject: <?php echo $subject; ?></div>

        <div class="content">
            <?php echo $body; ?>
        </div>

        <div class="signature">
            <p style="margin-bottom: 5px;">Best Regards,</p>
            <strong style="font-size: 16px;">Human Resources Team</strong>
            <div style="color: #64748b; font-size: 13px;">Infinity Computer</div>
        </div>

        <div class="footer">
            This is an electronically generated document. For verification, contact HR at icc@infinitycomputer.in<br>
            www.infinitycomputer.in
        </div>
    </div>

</body>
</html>
