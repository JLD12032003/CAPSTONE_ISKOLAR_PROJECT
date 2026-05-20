<?php
session_start();

// Check if user is logged in and is a provider
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    die("Access denied. Please login as a provider.");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();
$providerId = $_SESSION['user_id'];

// Handle the reset action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    try {
        $conn->beginTransaction();
        
        // Get all scholarship IDs for this provider
        $stmt = $conn->prepare("SELECT id FROM scholarships WHERE provider_id = ?");
        $stmt->execute([$providerId]);
        $scholarshipIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($scholarshipIds)) {
            $placeholders = implode(',', array_fill(0, count($scholarshipIds), '?'));
            
            // Delete all applications for these scholarships
            $stmt = $conn->prepare("DELETE FROM scholarship_applications WHERE scholarship_id IN ($placeholders)");
            $stmt->execute($scholarshipIds);
            $applicationsDeleted = $stmt->rowCount();
            
            // Delete all scholarships for this provider
            $stmt = $conn->prepare("DELETE FROM scholarships WHERE provider_id = ?");
            $stmt->execute([$providerId]);
            $scholarshipsDeleted = $stmt->rowCount();
            
            $conn->commit();
            
            $_SESSION['success_message'] = "Successfully deleted $scholarshipsDeleted scholarship(s) and $applicationsDeleted application(s). You can now start fresh!";
            header("Location: app/views/provider/scholarships.php");
            exit();
        } else {
            $_SESSION['info_message'] = "No scholarships found to delete.";
            header("Location: app/views/provider/scholarships.php");
            exit();
        }
        
    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get current scholarships and applications count
$stmt = $conn->prepare("SELECT COUNT(*) FROM scholarships WHERE provider_id = ?");
$stmt->execute([$providerId]);
$scholarshipCount = $stmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM scholarship_applications sa
    JOIN scholarships s ON sa.scholarship_id = s.id
    WHERE s.provider_id = ?
");
$stmt->execute([$providerId]);
$applicationCount = $stmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Scholarships - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .reset-container {
            max-width: 700px;
            margin: 50px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
        }
        .warning-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .btn-danger {
            padding: 12px 30px;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
<div class="reset-container">
    <div class="text-center">
        <i class="bi bi-exclamation-triangle-fill warning-icon"></i>
        <h1 class="mb-4">Reset All Scholarships</h1>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-x-circle"></i> <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-warning">
        <h5><i class="bi bi-exclamation-triangle"></i> Warning: This action cannot be undone!</h5>
        <p class="mb-0">This will permanently delete all your scholarships and their applications.</p>
    </div>
    
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Current Data</h5>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span><i class="bi bi-award text-primary"></i> Scholarships</span>
                    <strong><?= $scholarshipCount; ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span><i class="bi bi-file-text text-info"></i> Applications</span>
                    <strong><?= $applicationCount; ?></strong>
                </li>
            </ul>
        </div>
    </div>
    
    <?php if ($scholarshipCount > 0): ?>
        <div class="alert alert-info">
            <h6><i class="bi bi-info-circle"></i> What will be deleted:</h6>
            <ul class="mb-0">
                <li>All <?= $scholarshipCount; ?> scholarship(s) you created</li>
                <li>All <?= $applicationCount; ?> application(s) to your scholarships</li>
                <li>All related data (documents, reviews, etc.)</li>
            </ul>
        </div>
        
        <div class="alert alert-success">
            <h6><i class="bi bi-check-circle"></i> After reset:</h6>
            <ul class="mb-0">
                <li>You can create new scholarships from scratch</li>
                <li>New IDs will start fresh and match correctly</li>
                <li>No more "Application not found" errors</li>
            </ul>
        </div>
        
        <form method="POST" onsubmit="return confirm('Are you absolutely sure? This will delete ALL your scholarships and applications. This action CANNOT be undone!');">
            <input type="hidden" name="confirm_reset" value="1">
            
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="confirmCheck" required>
                <label class="form-check-label" for="confirmCheck">
                    <strong>I understand this will permanently delete all my scholarships and applications</strong>
                </label>
            </div>
            
            <div class="d-flex gap-3 justify-content-center">
                <a href="app/views/provider/scholarships.php" class="btn btn-secondary btn-lg">
                    <i class="bi bi-x-circle"></i> Cancel
                </a>
                <button type="submit" class="btn btn-danger btn-lg">
                    <i class="bi bi-trash"></i> Delete Everything & Start Fresh
                </button>
            </div>
        </form>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <h5><i class="bi bi-info-circle"></i> No Data to Delete</h5>
            <p class="mb-3">You don't have any scholarships yet.</p>
            <a href="app/views/provider/scholarships.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create Your First Scholarship
            </a>
        </div>
    <?php endif; ?>
    
    <hr class="my-4">
    
    <div class="text-center">
        <small class="text-muted">
            <i class="bi bi-shield-check"></i> This action only affects your scholarships. Your provider account remains active.
        </small>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
