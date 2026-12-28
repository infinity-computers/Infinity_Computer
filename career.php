<?php
require_once 'config/db.php';

// Check if hiring is active
$hiringActive = "0";
$settingsTable = $conn->query("SHOW TABLES LIKE 'career_settings'");
if ($settingsTable && $settingsTable->num_rows > 0) {
    $hiringCheck = $conn->query("SELECT setting_value FROM career_settings WHERE setting_key = 'hiring_active'");
    if ($hiringCheck && $hiringCheck->num_rows > 0) {
        $hiringActive = $hiringCheck->fetch_assoc()['setting_value'];
    }
}

if ($hiringActive !== "1") {
    // Return a 404 or a simple unavailable page if hiring is literally toggled off
    http_response_code(404);
    die("<h1>404 Not Found</h1><p>We are not currently hiring. Please check back later.</p>");
}

// Fetch Active Jobs
$jobsQuery = $conn->query("SELECT * FROM career_jobs WHERE status = 'Published' ORDER BY created_at DESC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Careers | Infinity Computer</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" type="images/logos/infinity_computer_logo.png" href="images/logos/infinity_computer_logo.png">
  <link rel="stylesheet" href="css/style.css?v=3">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
      .job-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px; margin-top: 50px; margin-bottom: 50px; }
      .job-card-ui { background: white; border: 1px solid var(--border); border-radius: 12px; padding: 30px; box-shadow: var(--shadow); transition: transform 0.3s ease, box-shadow 0.3s ease; border-top: 4px solid var(--primary); display: flex; flex-direction: column; }
      .job-card-ui:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.12); }
      .job-title { font-size: 1.4rem; font-weight: 700; color: #111; margin-bottom: 10px; }
      .job-meta { display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.9rem; color: #555; margin-bottom: 15px; }
      .job-meta span { display: inline-flex; align-items: center; gap: 5px; }
      .job-desc { color: #666; font-size: 0.95rem; line-height: 1.6; margin-bottom: 20px; flex-grow: 1; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
      .btn-apply { display: inline-block; padding: 10px 24px; background: #fb2a71; color: white; border-radius: 30px; font-weight: 600; text-decoration: none; text-align: center; transition: background 0.2s; }
      .btn-apply:hover { background: #e0004c; color: white; }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html">
        <img src="images/logos/infinity_computer_logo.png" alt="Infinity Computer Logo" class="brand-logo">
        <span class="brand-text">Infinity<span class="text-accent">Computer</span></span>
      </a>
      <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-label="Open menu">
        <span>Menu</span>
      </button>
      <nav class="main-nav" data-main-nav aria-label="Main Navigation">
        <ul>
          <li><a href="index.html">Home</a></li>
          <li><a href="about.html">About Us</a></li>
          <li class="has-dropdown">
            <a href="services.html">Services
              <svg class="dropdown-indicator" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </a>
            <button class="dropdown-toggle" type="button" aria-label="Toggle Services submenu">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="dropdown-menu">
              <li><a href="buybackgadget.html">Buyback Gadget</a></li>
              <li><a href="service-request.html">Service Request</a></li>
              <li><a href="book-home-service.html">Book Home Service</a></li>
              <li><a href="track-request.html">Track Request</a></li>
            </ul>
          </li>
          <li><a href="products.html">Products &amp; Partners</a></li>
          <li class="has-dropdown">
            <a href="education.html">Education
              <svg class="dropdown-indicator" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </a>
            <button class="dropdown-toggle" type="button" aria-label="Toggle Education submenu">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="dropdown-menu">
              <li><a href="enrollment.html">Enrollment</a></li>
            </ul>
          </li>
          <li><a href="contact.html">Contact</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main>
    <section class="page-hero">
      <div class="container page-hero-inner">
        <span class="badge">Careers at Infinity Computer</span>
        <h1>Grow Your Career With Us</h1>
        <p>Stable jobs. Real opportunities. Be part of our growing team in Bharuch, Gujarat.</p>
      </div>
    </section>

    <section class="container section">
        <div style="text-align: center; margin-bottom: 40px;">
            <span class="badge" style="background:#fb2a71; color:white; padding:5px 15px; border-radius:20px; font-weight:600; font-size:0.9rem;">Current Openings</span>
            <h2 style="font-size: 2.5rem; color: #111; margin-top: 15px;">Join Infinity Computer</h2>
        </div>
        
        <div class="job-grid">
            <?php if($jobsQuery && $jobsQuery->num_rows > 0): ?>
                <?php while($job = $jobsQuery->fetch_assoc()): ?>
                    <div class="job-card-ui">
                        <h3 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                        <div class="job-meta">
                            <span><i class="fa-solid fa-location-dot text-accent"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                            <span><i class="fa-solid fa-briefcase text-accent"></i> <?php echo htmlspecialchars($job['employment_type']); ?></span>
                            <?php if(!empty($job['experience'])): ?>
                                <span><i class="fa-solid fa-user-tie text-accent"></i> <?php echo htmlspecialchars($job['experience']); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="job-desc"><?php echo htmlspecialchars(strip_tags($job['description'])); ?></p>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto; padding-top: 15px; border-top: 1px solid #eee;">
                            <span style="font-size:0.85rem; font-weight: 600; color:#888;"><i class="fa-solid fa-users"></i> <?php echo $job['vacancies']; ?> Positions</span>
                            <a href="career_apply.php?id=<?php echo $job['id']; ?>" class="btn-apply">View & Apply</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; background: #f9f9f9; border-radius: 12px; color: #666;">
                    <i class="fa-solid fa-folder-open" style="font-size: 3rem; color: #ccc; margin-bottom: 20px; display: block;"></i>
                    <h3>No Active Openings</h3>
                    <p>We're not currently taking applications for specific roles. Please check back later!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Pamphlet Benefits Section adaptation -->
    <section class="section" style="background: var(--primary-soft);">
        <div class="container" style="display: flex; flex-wrap: wrap; justify-content: space-around; gap: 30px; text-align: center;">
            <div style="flex: 1; min-width: 250px;">
                <i class="fa-solid fa-users" style="font-size: 2.5rem; color: #fb2a71; margin-bottom: 15px;"></i>
                <h4 style="font-size: 1.2rem; margin-bottom: 10px;">Supportive Work Environment</h4>
            </div>
            <div style="flex: 1; min-width: 250px;">
                <i class="fa-solid fa-chart-line" style="font-size: 2.5rem; color: #fb2a71; margin-bottom: 15px;"></i>
                <h4 style="font-size: 1.2rem; margin-bottom: 10px;">Skill Development</h4>
            </div>
            <div style="flex: 1; min-width: 250px;">
                <i class="fa-solid fa-arrow-trend-up" style="font-size: 2.5rem; color: #fb2a71; margin-bottom: 15px;"></i>
                <h4 style="font-size: 1.2rem; margin-bottom: 10px;">Stable Long-Term Growth</h4>
            </div>
            <div style="flex: 1; min-width: 250px;">
                <i class="fa-solid fa-handshake" style="font-size: 2.5rem; color: #fb2a71; margin-bottom: 15px;"></i>
                <h4 style="font-size: 1.2rem; margin-bottom: 10px;">Together We Grow</h4>
            </div>
        </div>
    </section>
  </main>

  <!-- Simplified footer -->
  <footer class="site-footer">
    <div class="container section">
      <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> Infinity Computer. All rights reserved.</p>
    </div>
  </footer>

  <script src="js/script.js?v=1.5"></script>
</body>
</html>
