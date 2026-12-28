<?php
require_once __DIR__ . '/config.php';
checkAdminLogin();

$schemaPath = __DIR__ . '/setup_career_schema.sql';
$schema = file_get_contents($schemaPath);
$setupError = null;

if ($schema === false) {
    $setupError = 'The career database schema file could not be read.';
} else {
    try {
        if (!$conn->multi_query($schema)) {
            $setupError = $conn->error;
        } else {
            do {
                $result = $conn->store_result();
                if ($result) {
                    $result->free();
                }

                if (!$conn->more_results()) {
                    break;
                }
            } while ($conn->next_result());

            if ($conn->errno) {
                $setupError = $conn->error;
            }
        }
    } catch (mysqli_sql_exception $exception) {
        $setupError = $exception->getMessage();
    }
}

if ($setupError !== null) {
    http_response_code(500);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Database Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <main class="container">
        <?php if ($setupError === null): ?>
            <div class="alert alert-success">
                Career database setup completed successfully. All required career tables are ready.
            </div>
            <a href="career_dashboard.php" class="btn btn-primary">Go to Career Dashboard</a>
        <?php else: ?>
            <div class="alert alert-danger">
                <strong>Career database setup failed.</strong>
                <div><?php echo htmlspecialchars($setupError, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <a href="setup_career_db.php" class="btn btn-secondary">Try Again</a>
        <?php endif; ?>
    </main>
</body>
</html>
