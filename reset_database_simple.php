<?php
session_start();

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    die("Please login first");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

// Check if confirmation is provided
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Database - ISKOLar</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            }
            .warning-icon {
                font-size: 5rem;
                color: #dc3545;
            }
        </style>
    </head>
    <body>
    <div class="container text-center">
        <i class="bi bi-exclamation-triangle-fill warning-icon mb-4"></i>
        <h1 class="mb-4">Reset Database</h1>
        
        <?php
        // Get current counts
        try {
            $scholarships = $conn->query("SELECT COUNT(*) FROM scholarships")->fetchColumn();
            $applications = $conn->query("SELECT COUNT(*) FROM scholarship_applications")->fetchColumn();
            
            echo "<div class='alert alert-warning text-start'>";
            echo "<h5><i class='bi bi-database'></i> Current Database:</h5>";
            echo "<ul class='mb-0'>";
            echo "<li><strong>$scholarships</strong> scholarships</li>";
            echo "<li><strong>$applications</strong> applications</li>";
            echo "</ul>";
            echo "</div>";
        } catch (Exception $e) {
            echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <div class="alert alert-danger text-start">
            <h5><i class='bi bi-exclamation-triangle'></i> This Will:</h5>
            <ul class="mb-0">
                <li>Delete ALL scholarships</li>
                <li>Delete ALL applications</li>
                <li>Reset IDs to start from 1</li>
                <li><strong>Cannot be undone!</strong></li>
            </ul>
        </div>
        
        <div class="d-grid gap-2">
            <a href="?confirm=yes" class="btn btn-danger btn-lg" onclick="return confirm('Are you absolutely sure? This will delete EVERYTHING!')">
                <i class="bi bi-trash"></i> YES, DELETE EVERYTHING
            </a>
            <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
                <i class="bi bi-x-circle"></i> Cancel
            </a>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// Execute the reset
try {
    // Disable foreign key checks temporarily
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Get counts before deletion
    $scholarshipCount = $conn->query("SELECT COUNT(*) FROM scholarships")->fetchColumn();
    $applicationCount = $conn->query("SELECT COUNT(*) FROM scholarship_applications")->fetchColumn();
    
    // Delete all data
    $conn->exec("TRUNCATE TABLE scholarship_applications");
    $conn->exec("TRUNCATE TABLE scholarships");
    
    // Explicitly reset auto-increment IDs to 1
    $conn->exec("ALTER TABLE scholarship_applications AUTO_INCREMENT = 1");
    $conn->exec("ALTER TABLE scholarships AUTO_INCREMENT = 1");
    
    // Re-enable foreign key checks
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Success page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Complete - ISKOLar</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            }
            .success-icon {
                font-size: 5rem;
                color: #28a745;
            }
        </style>
    </head>
    <body>
    <div class="container text-center">
        <i class="bi bi-check-circle-fill success-icon mb-4"></i>
        <h1 class="mb-4">Database Reset Complete!</h1>
        
        <div class="alert alert-success">
            <h5><i class="bi bi-trash"></i> Successfully Deleted:</h5>
            <ul class="mb-0 text-start">
                <li><strong><?= $scholarshipCount ?></strong> scholarships</li>
                <li><strong><?= $applicationCount ?></strong> applications</li>
            </ul>
        </div>
        
        <div class="alert alert-info">
            <h5><i class="bi bi-arrow-clockwise"></i> Auto-Increment IDs Reset:</h5>
            <ul class="mb-0 text-start">
                <li>Scholarship table: Next ID will be <strong>1</strong></li>
                <li>Application table: Next ID will be <strong>1</strong></li>
                <li>All ID counters have been reset</li>
            </ul>
        </div>
        
        <div class="alert alert-success">
            <h5><i class="bi bi-check-circle"></i> Problem Fixed!</h5>
            <p class="mb-0">The "Application not found" error is now resolved. You can start creating new scholarships with clean IDs.</p>
        </div>
        
        <div class="d-grid gap-2 mt-4">
            <a href="app/views/provider/scholarships.php" class="btn btn-primary btn-lg">
                <i class="bi bi-plus-circle"></i> Create New Scholarship
            </a>
            <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
                <i class="bi bi-house"></i> Go to Dashboard
            </a>
        </div>
    </div>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    // Error page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - ISKOLar</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            }
            .error-icon {
                font-size: 5rem;
                color: #dc3545;
            }
        </style>
    </head>
    <body>
    <div class="container text-center">
        <i class="bi bi-x-circle-fill error-icon mb-4"></i>
        <h1 class="mb-4">Error Occurred</h1>
        
        <div class="alert alert-danger">
            <strong>Error:</strong> <?= htmlspecialchars($e->getMessage()) ?>
        </div>
        
        <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    </body>
    </html>
    <?php
}
?>
