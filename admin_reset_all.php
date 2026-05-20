<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Access denied. Please login first.");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

$message = '';
$error = '';
$step = $_GET['step'] ?? 'confirm';

// Handle the reset action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete_all'])) {
    $confirmText = $_POST['confirm_text'] ?? '';
    
    if ($confirmText !== 'DELETE ALL') {
        $error = "You must type 'DELETE ALL' exactly to confirm.";
        $step = 'confirm';
    } else {
        try {
            $conn->beginTransaction();
            
            // Get counts before deletion
            $stmt = $conn->query("SELECT COUNT(*) FROM scholarship_applications");
            $totalApplications = $stmt->fetchColumn();
            
            $stmt = $conn->query("SELECT COUNT(*) FROM scholarships");
            $totalScholarships = $stmt->fetchColumn();
            
            // Delete all applications first (due to foreign key constraints)
            $conn->exec("DELETE FROM scholarship_applications");
            
            // Delete all scholarships
            $conn->exec("DELETE FROM scholarships");
            
            // Reset auto-increment counters to 1
            $conn->exec("ALTER TABLE scholarship_applications AUTO_INCREMENT = 1");
            $conn->exec("ALTER TABLE scholarships AUTO_INCREMENT = 1");
            
            $conn->commit();
            
            $_SESSION['reset_success'] = [
                'scholarships' => $totalScholarships,
                'applications' => $totalApplications
            ];
            
            header("Location: admin_reset_all.php?step=success");
            exit();
            
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = "Error: " . $e->getMessage();
            $step = 'confirm';
        }
    }
}

// Get current counts
try {
    $stmt = $conn->query("SELECT COUNT(*) FROM scholarships");
    $scholarshipCount = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM scholarship_applications");
    $applicationCount = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(DISTINCT provider_id) FROM scholarships");
    $providerCount = $stmt->fetchColumn();
} catch (Exception $e) {
    $scholarshipCount = 0;
    $applicationCount = 0;
    $providerCount = 0;
    $error = "Error loading database counts: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset All Scholarships - ISKOLar</title>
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
            max-width: 800px;
            margin: 50px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 40px;
        }
        .warning-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .danger-zone {
            border: 3px solid #dc3545;
            border-radius: 10px;
            padding: 20px;
            background: #fff5f5;
        }
        .confirm-input {
            font-family: monospace;
            font-size: 1.2rem;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="reset-container">
    
    <?php if ($step === 'success'): ?>
        <?php 
        $success = $_SESSION['reset_success'] ?? ['scholarships' => 0, 'applications' => 0];
        unset($_SESSION['reset_success']);
        ?>
        
        <!-- SUCCESS PAGE -->
        <div class="text-center">
            <i class="bi bi-check-circle-fill success-icon"></i>
            <h1 class="mb-4">Successfully Reset!</h1>
        </div>
        
        <div class="alert alert-success">
            <h4 class="alert-heading"><i class="bi bi-trash"></i> Deletion Complete</h4>
            <hr>
            <div class="row text-center">
                <div class="col-6">
                    <h2 class="text-success"><?= $success['scholarships']; ?></h2>
                    <p class="mb-0">Scholarships Deleted</p>
                </div>
                <div class="col-6">
                    <h2 class="text-success"><?= $success['applications']; ?></h2>
                    <p class="mb-0">Applications Deleted</p>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info">
            <h5><i class="bi bi-info-circle"></i> Database Reset Complete</h5>
            <ul class="mb-0">
                <li>All scholarships have been deleted</li>
                <li>All applications have been deleted</li>
                <li>Auto-increment IDs reset to 1</li>
                <li>Next scholarship will have ID: <strong>1</strong></li>
                <li>Next application will have ID: <strong>1</strong></li>
            </ul>
        </div>
        
        <div class="alert alert-success">
            <h5><i class="bi bi-check-circle"></i> Problem Fixed!</h5>
            <p class="mb-0">The ID mismatch issue is now completely resolved. You can start creating new scholarships with clean, sequential IDs.</p>
        </div>
        
        <div class="d-flex gap-3 justify-content-center mt-4">
            <a href="app/views/provider/scholarships.php" class="btn btn-primary btn-lg">
                <i class="bi bi-plus-circle"></i> Create New Scholarship
            </a>
            <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
                <i class="bi bi-house"></i> Go to Dashboard
            </a>
        </div>
        
    <?php else: ?>
        
        <!-- CONFIRMATION PAGE -->
        <div class="text-center">
            <i class="bi bi-exclamation-triangle-fill warning-icon"></i>
            <h1 class="mb-4">Reset Entire Database</h1>
            <p class="lead text-muted">Delete ALL scholarships and applications from ALL providers</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-x-circle"></i> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="alert alert-danger">
            <h5><i class="bi bi-exclamation-triangle"></i> EXTREME WARNING</h5>
            <p class="mb-0"><strong>This will delete EVERYTHING from the entire database, not just your scholarships!</strong></p>
        </div>
        
        <!-- Current Database State -->
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="bi bi-database"></i> Current Database State</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <h2 class="text-primary"><?= $scholarshipCount; ?></h2>
                        <p class="mb-0">Total Scholarships</p>
                    </div>
                    <div class="col-4">
                        <h2 class="text-info"><?= $applicationCount; ?></h2>
                        <p class="mb-0">Total Applications</p>
                    </div>
                    <div class="col-4">
                        <h2 class="text-warning"><?= $providerCount; ?></h2>
                        <p class="mb-0">Affected Providers</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- What Will Happen -->
        <div class="alert alert-warning">
            <h5><i class="bi bi-lightning"></i> What This Will Do:</h5>
            <ul class="mb-0">
                <li>Delete <strong>ALL <?= $scholarshipCount; ?> scholarships</strong> from ALL providers</li>
                <li>Delete <strong>ALL <?= $applicationCount; ?> applications</strong> from ALL students</li>
                <li>Reset scholarship IDs to start from 1</li>
                <li>Reset application IDs to start from 1</li>
                <li><strong>This affects <?= $providerCount; ?> provider(s)</strong></li>
            </ul>
        </div>
        
        <!-- What Will NOT Happen -->
        <div class="alert alert-success">
            <h5><i class="bi bi-shield-check"></i> What Will NOT Be Affected:</h5>
            <ul class="mb-0">
                <li>User accounts (providers, students, admins)</li>
                <li>Provider profiles</li>
                <li>Student profiles</li>
                <li>Login credentials</li>
                <li>System settings</li>
            </ul>
        </div>
        
        <!-- Benefits -->
        <div class="alert alert-info">
            <h5><i class="bi bi-check-circle"></i> Benefits After Reset:</h5>
            <ul class="mb-0">
                <li>Clean database with no orphaned records</li>
                <li>IDs start from 1 (no gaps or mismatches)</li>
                <li>No more "Application not found" errors</li>
                <li>Fresh start for all providers</li>
                <li>Consistent and predictable ID sequences</li>
            </ul>
        </div>
        
        <?php if ($scholarshipCount > 0): ?>
            <!-- Confirmation Form -->
            <div class="danger-zone">
                <h4 class="text-danger mb-3"><i class="bi bi-exclamation-octagon"></i> Confirmation Required</h4>
                
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="confirm_delete_all" value="1">
                    
                    <div class="mb-4">
                        <label class="form-label"><strong>Type "DELETE ALL" to confirm (case-sensitive):</strong></label>
                        <input type="text" 
                               name="confirm_text" 
                               class="form-control confirm-input" 
                               placeholder="DELETE ALL"
                               required
                               autocomplete="off">
                        <small class="text-muted">You must type exactly: DELETE ALL</small>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="understand1" required>
                        <label class="form-check-label" for="understand1">
                            I understand this will delete <strong>ALL <?= $scholarshipCount; ?> scholarships</strong>
                        </label>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="understand2" required>
                        <label class="form-check-label" for="understand2">
                            I understand this will delete <strong>ALL <?= $applicationCount; ?> applications</strong>
                        </label>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="understand3" required>
                        <label class="form-check-label" for="understand3">
                            I understand this affects <strong><?= $providerCount; ?> provider(s)</strong>
                        </label>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="understand4" required>
                        <label class="form-check-label" for="understand4">
                            <strong>I understand this action CANNOT be undone</strong>
                        </label>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex gap-3 justify-content-center">
                        <a href="app/views/provider/dashboard.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-x-circle"></i> Cancel - Keep Everything
                        </a>
                        <button type="submit" class="btn btn-danger btn-lg" id="deleteBtn" disabled>
                            <i class="bi bi-trash"></i> DELETE EVERYTHING
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <h5><i class="bi bi-info-circle"></i> Database is Already Empty</h5>
                <p class="mb-3">There are no scholarships or applications to delete.</p>
                <a href="app/views/provider/scholarships.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Scholarship
                </a>
            </div>
        <?php endif; ?>
        
    <?php endif; ?>
    
    <hr class="my-4">
    
    <div class="text-center">
        <small class="text-muted">
            <i class="bi bi-info-circle"></i> This operation uses database transactions for safety. If any error occurs, all changes will be rolled back.
        </small>
    </div>
</div>

<script>
// Enable delete button only when all checkboxes are checked and text is entered
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('deleteForm');
    if (!form) return;
    
    const deleteBtn = document.getElementById('deleteBtn');
    const checkboxes = form.querySelectorAll('input[type="checkbox"]');
    const confirmInput = form.querySelector('input[name="confirm_text"]');
    
    function checkFormValidity() {
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        const textCorrect = confirmInput.value === 'DELETE ALL';
        deleteBtn.disabled = !(allChecked && textCorrect);
    }
    
    checkboxes.forEach(cb => cb.addEventListener('change', checkFormValidity));
    confirmInput.addEventListener('input', checkFormValidity);
    
    // Final confirmation before submit
    form.addEventListener('submit', function(e) {
        const confirmed = confirm(
            '⚠️ FINAL WARNING ⚠️\n\n' +
            'This will permanently delete:\n' +
            '• ALL <?= $scholarshipCount; ?> scholarships\n' +
            '• ALL <?= $applicationCount; ?> applications\n' +
            '• From ALL <?= $providerCount; ?> provider(s)\n\n' +
            'This action CANNOT be undone!\n\n' +
            'Are you absolutely sure?'
        );
        
        if (!confirmed) {
            e.preventDefault();
        }
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
