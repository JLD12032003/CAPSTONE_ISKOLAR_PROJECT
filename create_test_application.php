<?php
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    try {
        // Get student and scholarship
        $studentId = intval($_POST['student_id']);
        $scholarshipId = intval($_POST['scholarship_id']);
        
        if (!$studentId || !$scholarshipId) {
            throw new Exception('Please select both student and scholarship');
        }
        
        // Create application
        $stmt = $conn->prepare("
            INSERT INTO scholarship_applications 
            (student_id, scholarship_id, status, personal_statement, why_deserve_scholarship, created_at)
            VALUES (?, ?, 'Submitted', 'This is a test application created for testing purposes.', 'I deserve this scholarship because this is a test.', NOW())
        ");
        
        if ($stmt->execute([$studentId, $scholarshipId])) {
            $newAppId = $conn->lastInsertId();
            $message = "✅ Test application created successfully! Application ID: $newAppId";
        } else {
            throw new Exception('Failed to create application');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get students
$stmt = $conn->query("SELECT id, fullname, email FROM users WHERE user_type = 'student' ORDER BY id");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get scholarships
$stmt = $conn->query("SELECT s.id, s.title, s.amount, u.fullname as provider_name FROM scholarships s JOIN users u ON s.provider_id = u.id WHERE s.status = 'Active' ORDER BY s.id");
$scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Test Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 800px;
            margin: 0 auto;
        }
        h1 { color: #667eea; }
    </style>
</head>
<body>
    <div class="card">
        <h1 class="mb-4">➕ Create Test Application</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= $message; ?>
                <div class="mt-3">
                    <a href="app/views/provider/applications.php" class="btn btn-primary">
                        View Applications Page
                    </a>
                    <a href="check_database_state.php" class="btn btn-secondary">
                        Check Database
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                ❌ Error: <?= $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($students)): ?>
            <div class="alert alert-danger">
                <h4>❌ No Students Found</h4>
                <p>You need to create a student account first!</p>
                <a href="app/views/register.php" class="btn btn-primary">Register Student Account</a>
            </div>
        <?php elseif (empty($scholarships)): ?>
            <div class="alert alert-danger">
                <h4>❌ No Active Scholarships Found</h4>
                <p>You need to create a scholarship first!</p>
                <a href="app/views/provider/create_scholarship.php" class="btn btn-primary">Create Scholarship</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Choose Student --</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= $student['id']; ?>">
                                <?= htmlspecialchars($student['fullname']); ?> (<?= htmlspecialchars($student['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Select Scholarship</label>
                    <select name="scholarship_id" class="form-select" required>
                        <option value="">-- Choose Scholarship --</option>
                        <?php foreach ($scholarships as $sch): ?>
                            <option value="<?= $sch['id']; ?>">
                                <?= htmlspecialchars($sch['title']); ?> - ₱<?= number_format($sch['amount'], 0); ?> 
                                (Provider: <?= htmlspecialchars($sch['provider_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="alert alert-info">
                    <strong>ℹ️ Note:</strong> This will create a test application with dummy data for testing purposes.
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" name="create" class="btn btn-success">
                        ✅ Create Test Application
                    </button>
                    <a href="check_database_state.php" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        <?php endif; ?>
        
        <hr class="my-4">
        
        <h4>Current Database State:</h4>
        <ul>
            <li>Students: <?= count($students); ?></li>
            <li>Active Scholarships: <?= count($scholarships); ?></li>
        </ul>
        
        <a href="check_database_state.php" class="btn btn-outline-primary">
            View Full Database State
        </a>
    </div>
</body>
</html>
