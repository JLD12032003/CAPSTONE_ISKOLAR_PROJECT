<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Please login first");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

$message = '';
$error = '';
$duplicatesFound = [];

// Check for duplicates
try {
    // Find duplicate scholarships (same title, provider, and created at same time)
    $stmt = $conn->query("
        SELECT title, provider_id, DATE(created_at) as created_date, COUNT(*) as count, 
               GROUP_CONCAT(id ORDER BY id) as ids
        FROM scholarships
        GROUP BY title, provider_id, DATE(created_at)
        HAVING COUNT(*) > 1
    ");
    $duplicatesFound = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error checking duplicates: " . $e->getMessage();
}

// Handle duplicate removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_duplicates'])) {
    try {
        $conn->beginTransaction();
        
        $removedCount = 0;
        
        foreach ($duplicatesFound as $duplicate) {
            $ids = explode(',', $duplicate['ids']);
            // Keep the first ID, remove the rest
            $keepId = array_shift($ids);
            
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                
                // Delete applications for duplicate scholarships
                $stmt = $conn->prepare("DELETE FROM scholarship_applications WHERE scholarship_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Delete duplicate scholarships
                $stmt = $conn->prepare("DELETE FROM scholarships WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $removedCount += count($ids);
            }
        }
        
        $conn->commit();
        $message = "Successfully removed $removedCount duplicate scholarship(s)!";
        
        // Refresh duplicates list
        $stmt = $conn->query("
            SELECT title, provider_id, DATE(created_at) as created_date, COUNT(*) as count, 
                   GROUP_CONCAT(id ORDER BY id) as ids
            FROM scholarships
            GROUP BY title, provider_id, DATE(created_at)
            HAVING COUNT(*) > 1
        ");
        $duplicatesFound = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Error removing duplicates: " . $e->getMessage();
    }
}

// Get all scholarships
$stmt = $conn->query("
    SELECT s.id, s.title, s.provider_id, s.created_at, u.fullname as provider_name
    FROM scholarships s
    JOIN users u ON s.provider_id = u.id
    ORDER BY s.title, s.created_at
");
$allScholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Duplicates - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }
        .duplicate-row {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h3 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Fix Duplicate Scholarships</h3>
        </div>
        <div class="card-body">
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

            <?php if (!empty($duplicatesFound)): ?>
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Duplicates Found!</h5>
                    <p class="mb-0">Found <?= count($duplicatesFound); ?> set(s) of duplicate scholarships. These will be removed, keeping only the first entry.</p>
                </div>

                <h5 class="mb-3">Duplicate Scholarships:</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-warning">
                            <tr>
                                <th>Title</th>
                                <th>Provider</th>
                                <th>Count</th>
                                <th>IDs</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($duplicatesFound as $dup): ?>
                                <?php
                                $ids = explode(',', $dup['ids']);
                                $keepId = $ids[0];
                                $removeIds = array_slice($ids, 1);
                                ?>
                                <tr class="duplicate-row">
                                    <td><strong><?= htmlspecialchars($dup['title']); ?></strong></td>
                                    <td>Provider ID: <?= $dup['provider_id']; ?></td>
                                    <td><span class="badge bg-warning"><?= $dup['count']; ?> copies</span></td>
                                    <td>
                                        <span class="badge bg-success">Keep: <?= $keepId; ?></span>
                                        <?php foreach ($removeIds as $removeId): ?>
                                            <span class="badge bg-danger">Remove: <?= $removeId; ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>Will be removed</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form method="POST" onsubmit="return confirm('Are you sure you want to remove duplicate scholarships? This will keep only the first entry of each duplicate.');">
                    <button type="submit" name="remove_duplicates" class="btn btn-danger btn-lg">
                        <i class="bi bi-trash"></i> Remove Duplicates
                    </button>
                    <a href="app/views/admin/dashboard.php" class="btn btn-secondary btn-lg">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </form>

            <?php else: ?>
                <div class="alert alert-success">
                    <h5><i class="bi bi-check-circle"></i> No Duplicates Found!</h5>
                    <p class="mb-0">Your database is clean. No duplicate scholarships detected.</p>
                </div>
                <a href="app/views/admin/dashboard.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- All Scholarships -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-list"></i> All Scholarships in Database</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Provider</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $prevTitle = '';
                        foreach ($allScholarships as $scholarship): 
                            $isDuplicate = ($scholarship['title'] === $prevTitle);
                            $rowClass = $isDuplicate ? 'table-warning' : '';
                            $prevTitle = $scholarship['title'];
                        ?>
                            <tr class="<?= $rowClass; ?>">
                                <td><strong><?= $scholarship['id']; ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($scholarship['title']); ?>
                                    <?php if ($isDuplicate): ?>
                                        <span class="badge bg-warning">Duplicate</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($scholarship['provider_name']); ?></td>
                                <td><?= date('M j, Y g:i A', strtotime($scholarship['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted mb-0">
                <small>Total: <?= count($allScholarships); ?> scholarship(s)</small>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
