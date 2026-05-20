<?php
session_start();

// Check if user is admin (safer to let admin do this)
if (!isset($_SESSION['user_id'])) {
    die("Access denied. Please login.");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

$message = '';
$error = '';

// Handle the fix action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_ids'])) {
    try {
        // Get the highest IDs
        $stmt = $conn->query("SELECT MAX(id) as max_id FROM scholarship_applications");
        $maxAppId = $stmt->fetch(PDO::FETCH_ASSOC)['max_id'] ?? 0;
        
        $stmt = $conn->query("SELECT MAX(id) as max_id FROM scholarships");
        $maxScholarshipId = $stmt->fetch(PDO::FETCH_ASSOC)['max_id'] ?? 0;
        
        // Reset auto-increment to next available ID
        $nextAppId = $maxAppId + 1;
        $nextScholarshipId = $maxScholarshipId + 1;
        
        $conn->exec("ALTER TABLE scholarship_applications AUTO_INCREMENT = $nextAppId");
        $conn->exec("ALTER TABLE scholarships AUTO_INCREMENT = $nextScholarshipId");
        
        $message = "Successfully reset ID counters! Next application ID will be $nextAppId, next scholarship ID will be $nextScholarshipId";
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get current state
$stmt = $conn->query("SELECT id, scholarship_id, student_id, status, created_at FROM scholarship_applications ORDER BY id DESC LIMIT 10");
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT id, title, provider_id, status FROM scholarships ORDER BY id DESC LIMIT 10");
$scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix ID Mismatch - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1><i class="bi bi-tools"></i> Fix ID Mismatch</h1>
    <p class="lead">This tool resets the auto-increment counters to prevent ID conflicts</p>
    
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?= htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-x-circle"></i> <?= htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-file-text"></i> Recent Applications</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($applications)): ?>
                        <p class="text-muted">No applications found</p>
                    <?php else: ?>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Scholarship ID</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td><strong><?= $app['id']; ?></strong></td>
                                        <td><?= $app['scholarship_id']; ?></td>
                                        <td><span class="badge bg-info"><?= $app['status']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-award"></i> Recent Scholarships</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($scholarships)): ?>
                        <p class="text-muted">No scholarships found</p>
                    <?php else: ?>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($scholarships as $s): ?>
                                    <tr>
                                        <td><strong><?= $s['id']; ?></strong></td>
                                        <td><?= htmlspecialchars(substr($s['title'], 0, 30)); ?></td>
                                        <td><span class="badge bg-success"><?= $s['status']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <h5 class="card-title"><i class="bi bi-wrench"></i> Fix Auto-Increment IDs</h5>
            <p>This will reset the auto-increment counters to the next available ID, preventing conflicts.</p>
            
            <div class="alert alert-info">
                <strong><i class="bi bi-info-circle"></i> What this does:</strong>
                <ul class="mb-0">
                    <li>Finds the highest existing ID in each table</li>
                    <li>Sets the next auto-increment ID to be one higher</li>
                    <li>Does NOT delete any data</li>
                    <li>Prevents future ID conflicts</li>
                </ul>
            </div>
            
            <form method="POST">
                <button type="submit" name="fix_ids" class="btn btn-primary btn-lg">
                    <i class="bi bi-tools"></i> Fix ID Counters
                </button>
                <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
                    <i class="bi bi-house"></i> Back to Dashboard
                </a>
            </form>
        </div>
    </div>
    
    <hr class="my-4">
    
    <div class="card border-danger">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Nuclear Option</h5>
        </div>
        <div class="card-body">
            <p><strong>If the above doesn't work, you can delete all scholarships and start fresh:</strong></p>
            <a href="reset_scholarships.php" class="btn btn-danger">
                <i class="bi bi-trash"></i> Delete All Scholarships & Applications
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
