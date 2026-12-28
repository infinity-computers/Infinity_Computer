<?php
require_once 'config/db.php';

$queries = [
    // Settings
    "CREATE TABLE IF NOT EXISTS career_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value VARCHAR(255) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",

    // Jobs
    "CREATE TABLE IF NOT EXISTS career_jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        department VARCHAR(100) NOT NULL,
        location VARCHAR(100) NOT NULL,
        employment_type VARCHAR(50) NOT NULL,
        salary_range VARCHAR(100),
        experience VARCHAR(100),
        qualification VARCHAR(255),
        vacancies INT DEFAULT 1,
        description TEXT,
        responsibilities TEXT,
        required_skills TEXT,
        preferred_skills TEXT,
        working_hours VARCHAR(100),
        benefits TEXT,
        application_deadline DATE,
        status ENUM('Published', 'Paused', 'Closed', 'Archived', 'Draft') DEFAULT 'Draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",

    // Form fields
    "CREATE TABLE IF NOT EXISTS career_form_fields (
        id INT AUTO_INCREMENT PRIMARY KEY,
        job_id INT NULL, -- NULL means it's a global field for all jobs
        field_name VARCHAR(100) NOT NULL, -- The internal form name
        field_type VARCHAR(50) NOT NULL, -- text, email, tel, date, select, radio, checkbox, file, textarea
        label VARCHAR(255) NOT NULL,
        placeholder VARCHAR(255),
        options TEXT, -- JSON array of options if field_type is select/radio/checkbox
        is_required TINYINT(1) DEFAULT 1,
        display_order INT DEFAULT 0,
        is_enabled TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (job_id) REFERENCES career_jobs(id) ON DELETE CASCADE
    )",

    // Applications
    "CREATE TABLE IF NOT EXISTS career_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id VARCHAR(50) UNIQUE NOT NULL,
        job_id INT NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        mobile VARCHAR(20) NOT NULL,
        email VARCHAR(255) NOT NULL,
        current_city VARCHAR(100),
        address TEXT,
        dob DATE,
        qualification VARCHAR(255),
        passing_year VARCHAR(10),
        total_experience VARCHAR(50),
        current_company VARCHAR(255),
        current_salary VARCHAR(50),
        expected_salary VARCHAR(50),
        notice_period VARCHAR(50),
        skills TEXT,
        linkedin_url VARCHAR(255),
        additional_info TEXT,
        resume_path VARCHAR(255),
        photo_path VARCHAR(255),
        cover_letter_path VARCHAR(255),
        status ENUM('New', 'Screening', 'Shortlisted', 'Interview', 'Selected', 'Rejected', 'On Hold') DEFAULT 'New',
        source VARCHAR(100) DEFAULT 'Website',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (job_id) REFERENCES career_jobs(id) ON DELETE CASCADE
    )",

    // Interviews
    "CREATE TABLE IF NOT EXISTS career_interviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        interview_date DATE NOT NULL,
        interview_time TIME NOT NULL,
        mode VARCHAR(50) DEFAULT 'In-Person',
        location VARCHAR(255),
        interviewer VARCHAR(255),
        round VARCHAR(50) DEFAULT 'Round 1',
        status ENUM('Scheduled', 'Completed', 'Cancelled', 'Rescheduled') DEFAULT 'Scheduled',
        hr_remarks TEXT,
        interviewer_remarks TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
    )",

    // Status History
    "CREATE TABLE IF NOT EXISTS career_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        old_status VARCHAR(50),
        new_status VARCHAR(50) NOT NULL,
        remarks TEXT,
        updated_by VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
    )",

    // Documents Generated
    "CREATE TABLE IF NOT EXISTS career_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        document_type ENUM('Interview Call Letter', 'Selection Letter', 'Offer Letter', 'Joining Letter', 'Rejection Letter', 'Other'),
        document_path VARCHAR(255) NOT NULL,
        generated_by VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
    )",

    // Audit Logs
    "CREATE TABLE IF NOT EXISTS career_audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        action VARCHAR(255) NOT NULL,
        details TEXT,
        performed_by VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

$success = true;
foreach ($queries as $query) {
    if (!$conn->query($query)) {
        echo "Error: " . $conn->error . "<br>";
        $success = false;
    }
}

// Check if hiring_active setting exists, if not create it
$check_setting = $conn->query("SELECT * FROM career_settings WHERE setting_key = 'hiring_active'");
if ($check_setting && $check_setting->num_rows == 0) {
    $conn->query("INSERT INTO career_settings (setting_key, setting_value) VALUES ('hiring_active', '0')");
}

if ($success) {
    echo "SUCCESS: Career Tables Setup Successfully!";
} else {
    echo "WARNING: One or more tables failed to setup.";
}
?>
