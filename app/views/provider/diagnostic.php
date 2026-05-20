<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    die("Access denied");
}

require_once __DIR__ . '/../../../config/database.php';

$database = new Database();
$conn = $database->connect();
$providerId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1>Provider Diagnostic Page</h1>
    <p><strong>Provider ID:</strong> <?= $providerId; ?></p>
    
    <hr>
    
    <h2>Your Scholarships</h2>
    <?php
    $stmt = $conn->prepare("SELECT id, title, status FROM scholarships WHERE provider_id = ? ORDER BY id DESC");
    $stmt->execute([$providerId]);
    $scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <table class="table table-bordered">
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
                    <td><?= $s['id']; ?></td>
                    <td><?= htmlspecialchars($s['title']); ?></td>
                    <td><?= $s['status']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <hr>
    
    <h2>Applications to Your Scholarships</h2>
    <?php
    $stmt = $conn->prepare("
        SELECT sa.id, sa.scholarship_id, sa.student_id, sa.status, sa.created_at,
               s.title as scholarship_title,
               u.fullname as student_name
        FROM scholarship_applications sa
        JOIN scholarships s ON sa.scholarship_id = s.id
        JOIN users u ON sa.student_id = u.id
        WHERE s.provider_id = ?
        ORDER BY sa.id DESC
    ");
    $stmt->execute([$providerId]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <?php if (empty($applications)): ?>
        <div class="alert alert-warning">
            <strong>No applications found!</strong> You haven't received any applications yet.
        </div>
    <?php else: ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Application ID</th>
                    <th>Scholarship</th>
                    <th>Student</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><strong><?= $app['id']; ?></strong></td>
                        <td><?= htmlspecialchars($app['scholarship_title']); ?> (ID: <?= $app['scholarship_id']; ?>)</td>
                        <td><?= htmlspecialchars($app['student_name']); ?></td>
                        <td><span class="badge bg-info"><?= $app['status']; ?></span></td>
                        <td><?= date('M j, Y g:i A', strtotime($app['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="alert alert-success">
            <strong>Total Applications:</strong> <?= count($applications); ?>
        </div>
    <?php endif; ?>
    
    <hr>
    
    <div class="mt-4">
        <a href="applications.php" class="btn btn-primary">Go to Applications Page</a>
        <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
    </div>
</div>
</body>
</html>
