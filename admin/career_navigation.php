<?php
$currentCareerPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$careerNavigationItems = [
    'career_dashboard.php' => ['Dashboard', 'fa-chart-pie'],
    'career_jobs.php' => ['Manage Jobs', 'fa-briefcase'],
    'career_applications.php' => ['Manage Candidates', 'fa-users'],
    'career_form_fields.php' => ['Dynamic Form Editor', 'fa-keyboard']
];
?>
<style>
    .brand-logo { height: 40px; width: auto; }
    .brand-text { font-size: 1.25rem; font-weight: 800; background: linear-gradient(90deg, #fb2a71, #ff0000); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-bottom: 3px solid #fb2a71; }
    .career-module-tabs { background: #fff; padding: 0 1rem; }
    .career-module-tabs .nav-link { color: #495057; }
    .career-module-tabs .nav-link.active { color: #fb2a71; font-weight: 700; border-bottom: 3px solid #fb2a71; }
</style>
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand ms-3 d-flex align-items-center text-decoration-none" href="admin_dashboard.php">
            <img src="../images/logos/infinity_computer_logo.png" alt="Infinity Computer" class="brand-logo">
            <span class="brand-text ms-2">Infinity<span style="-webkit-text-fill-color: #111; color: #111;">Computer</span></span>
        </a>
        <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-3">
            <i class="fa-solid fa-house me-1"></i> Admin Dashboard
        </a>
    </div>
</nav>
<nav class="career-module-tabs" aria-label="Career management">
    <ul class="nav nav-tabs">
        <?php foreach ($careerNavigationItems as $page => $item): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentCareerPage === $page ? 'active' : ''; ?>"
                   href="<?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fa-solid <?php echo htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8'); ?> me-1"></i>
                    <?php echo htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
