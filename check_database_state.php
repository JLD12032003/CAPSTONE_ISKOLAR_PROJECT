<?php
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database State Check</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
        }
        .box {
            background: #2d2d2d;
            border: 2px solid #4fc3f7;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .success { color: #81c784; }
        .error { color: #e57373; }
        .warning { color: #ffb74d; }
        h2 { color: #4fc3f7; }
        table { width: 100%; color: #d4d4d4; }
        table th { background: #4fc3f7; color: #000; padding: 10px; }
        table td { padding: 8px; border-bottom: 1px solid #444; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1 class="text-center mb-4">📊 Complete Database State</h1>

        <!-- Users -->
        <div class="box">
            <h2>👥 Users</h2>
            <?php
            $stmt = $conn->query("SELECT id, fullname, email, user_type, created_at FROM users ORDER BY id");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <p class="success">Found <?= count($users); ?> user(s)</p>
            <?php if (!empty($users)): ?>
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id']; ?></td>
                                <td><?= htmlspecialchars($user['fullname']); ?></td>
                                <td><?= htmlspecialchars($user['email']); ?></td>
                                <td><span class="badge bg-<?= $user['user_type'] == 'provider' ? 'primary' : ($user['user_type'] == 'student' ? 'success' : 'warning'); ?>"><?= $user['user_type']; ?></span></td>
                                <td><?= $user['created_at']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Scholarships -->
        <div class="box">
            <h2>🎓 Scholarships</h2>
            <?php
            $stmt = $conn->query("SELECT s.*, u.fullname as provider_name FROM scholarships s JOIN users u ON s.provider_id = u.id ORDER BY s.id");
            $scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <p class="success">Found <?= count($scholarships); ?> scholarship(s)</p>
            <?php if (!empty($scholarships)): ?>
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Provider</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scholarships as $sch): ?>
                            <tr>
                                <td><?= $sch['id']; ?></td>
                                <td><?= htmlspecialchars($sch['title']); ?></td>
                                <td><?= htmlspecialchars($sch['provider_name']); ?> (ID: <?= $sch['provider_id']; ?>)</td>
                                <td>₱<?= number_format($sch['amount'], 0); ?></td>
                                <td><span class="badge bg-<?= $sch['status'] == 'Active' ? 'success' : 'secondary'; ?>"><?= $sch['status']; ?></span></td>
                                <td><?= $sch['created_at']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Applications -->
        <div class="box">
            <h2>📝 Applications</h2>
            <?php
            $stmt = $conn->query("
                SELECT sa.*, 
                       u.fullname as student_name,
                       s.title as scholarship_title,
                       p.fullname as provider_name
                FROM scholarship_applications sa
                JOIN users u ON sa.student_id = u.id
                JOIN scholarships s ON sa.scholarship_id = s.id
                JOIN users p ON s.provider_id = p.id
                ORDER BY sa.id
            ");
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <?php if (empty($applications)): ?>
                <p class="error">❌ NO APPLICATIONS FOUND</p>
                <p class="warning">⚠️ This is why you're seeing errors! The database has NO applications.</p>
            <?php else: ?>
                <p class="success">Found <?= count($applications); ?> application(s)</p>
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Scholarship</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?= $app['id']; ?></td>
                                <td><?= htmlspecialchars($app['student_name']); ?></td>
                                <td><?= htmlspecialchars($app['scholarship_title']); ?></td>
                                <td><?= htmlspecialchars($app['provider_name']); ?></td>
                                <td><span class="badge bg-info"><?= $app['status']; ?></span></td>
                                <td><?= $app['created_at']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Summary -->
        <div class="box">
            <h2>📊 Summary</h2>
            <ul>
                <li class="<?= count($users) > 0 ? 'success' : 'error'; ?>">
                    <?= count($users) > 0 ? '✅' : '❌'; ?> Users: <?= count($users); ?>
                </li>
                <li class="<?= count($scholarships) > 0 ? 'success' : 'error'; ?>">
                    <?= count($scholarships) > 0 ? '✅' : '❌'; ?> Scholarships: <?= count($scholarships); ?>
                </li>
                <li class="<?= count($applications) > 0 ? 'success' : 'error'; ?>">
                    <?= count($applications) > 0 ? '✅' : '❌'; ?> Applications: <?= count($applications); ?>
                </li>
            </ul>

            <?php if (empty($applications)): ?>
                <div class="alert alert-danger mt-3">
                    <h4>⚠️ PROBLEMA IDENTIFIED!</h4>
                    <p><strong>Cebuano:</strong> Wala nay applications sa database! Mao ni ang hinungdan nga nag-error.</p>
                    <p><strong>English:</strong> There are NO applications in the database! This is why you're getting errors.</p>
                    
                    <h5 class="mt-3">Solusyon / Solution:</h5>
                    <ol>
                        <li>Login as a STUDENT account</li>
                        <li>Apply for the scholarship</li>
                        <li>Then login as PROVIDER to see the application</li>
                    </ol>

                    <p class="mt-3"><strong>OR</strong> create a test application using the button below:</p>
                    <a href="create_test_application.php" class="btn btn-success">
                        Create Test Application
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div class="box">
            <h2>🚀 Actions</h2>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-warning" onclick="location.reload()">
                    🔄 Refresh
                </button>
                <a href="create_test_application.php" class="btn btn-success">
                    ➕ Create Test Application
                </a>
                <a href="app/views/provider/applications.php" class="btn btn-primary" target="_blank">
                    📱 Applications Page
                </a>
                <a href="index.php" class="btn btn-secondary">
                    🏠 Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>
