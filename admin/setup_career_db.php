<?php
require_once 'config.php';
// Optional: restrict to admin login, or just require a secret key if accessed externally.
checkAdminLogin();

echo "<!DOCTYPE html><html><head><title>Setup Career Database</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='p-4'>";
echo "<h3>Career/Hiring Module: Database Setup / Update</h3>";

$tables_created = 0;
$queries = [];

// 1. Settings Table
$queries[] = "
CREATE TABLE IF NOT EXISTS career_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// Insert default setting
$queries[] = "INSERT IGNORE INTO career_settings (setting_key, setting_value) VALUES ('hiring_active', '0')";

// 2. Jobs Table
$queries[] = "
CREATE TABLE IF NOT EXISTS career_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    department VARCHAR(100) NOT NULL,
    location VARCHAR(100) NOT NULL,
    employment_type VARCHAR(50) NOT NULL,
    salary_range VARCHAR(100),
    experience VARCHAR(100),
    qualification VARCHAR(150),
    vacancies INT DEFAULT 1,
    description TEXT,
    responsibilities TEXT,
    required_skills TEXT,
    preferred_skills TEXT,
    working_hours VARCHAR(100),
    benefits TEXT,
    application_deadline DATE,
    status VARCHAR(50) DEFAULT 'Draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// 3. Form Fields Config
$queries[] = "
CREATE TABLE IF NOT EXISTS career_form_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NULL,
    field_name VARCHAR(100) NOT NULL,
    field_type VARCHAR(50) NOT NULL,
    label VARCHAR(150) NOT NULL,
    placeholder VARCHAR(255),
    options TEXT,
    is_required TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 10,
    is_enabled TINYINT(1) DEFAULT 1,
    FOREIGN KEY (job_id) REFERENCES career_jobs(id) ON DELETE CASCADE
)";

// 4. Applications Table
$queries[] = "
CREATE TABLE IF NOT EXISTS career_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id VARCHAR(50) UNIQUE NOT NULL,
    job_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    current_city VARCHAR(100),
    dob DATE,
    qualification VARCHAR(150),
    passing_year VARCHAR(10),
    total_experience VARCHAR(50),
    current_company VARCHAR(150),
    current_salary VARCHAR(50),
    expected_salary VARCHAR(50),
    notice_period VARCHAR(50),
    resume_path VARCHAR(255),
    photo_path VARCHAR(255),
    linkedin_url VARCHAR(255),
    skills TEXT,
    address TEXT,
    additional_info TEXT,
    status VARCHAR(50) DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES career_jobs(id) ON DELETE CASCADE
)";

// 5. Status History
$queries[] = "
CREATE TABLE IF NOT EXISTS career_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    remarks TEXT,
    updated_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
)";

// 6. Interviews
$queries[] = "
CREATE TABLE IF NOT EXISTS career_interviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    interview_date DATE NOT NULL,
    interview_time TIME NOT NULL,
    mode VARCHAR(50) NOT NULL,
    location VARCHAR(255),
    interviewer VARCHAR(150),
    round VARCHAR(50) DEFAULT 'Round 1',
    status VARCHAR(50) DEFAULT 'Scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
)";

// 7. Documents
$queries[] = "
CREATE TABLE IF NOT EXISTS career_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    document_path VARCHAR(255) NOT NULL,
    generated_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES career_applications(id) ON DELETE CASCADE
)";

// Execute all queries safely
foreach ($queries as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success'>✅ Executed Successfully:<br><small><code>" . htmlspecialchars(substr($sql, 0, 80)) . "...</code></small></div>";
        $tables_created++;
    } else {
        echo "<div class='alert alert-danger'>❌ Error executing query:<br><small><code>" . htmlspecialchars($sql) . "</code></small><br><strong>Error:</strong> " . $conn->error . "</div>";
    }
}

echo "<h4>Setup Complete. Executed {$tables_created} total statements.</h4>";
echo "<a href='career_dashboard.php' class='btn btn-primary mt-3'>Go to Career Dashboard</a>";
echo "</body></html>";
?>
