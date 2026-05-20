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

try {
    $conn->beginTransaction();
    
    // Get all scholarship IDs for this provider
    $stmt = $conn->prepare("SELECT id FROM scholarships WHERE provider_id = ?");
    $stmt->execute([$providerId]);
    $scholarshipIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $applicationsDeleted = 0;
    $scholarshipsDeleted = 0;
    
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
    }
    
    $conn->commit();
    
    echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Deletion Complete - ISKOLar</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css' rel='stylesheet'>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .success-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 50px;
            text-align: center;
            max-width: 600px;
        }
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class='success-container'>
    <i class='bi bi-check-circle-fill success-icon'></i>
    <h1 class='mb-4'>Successfully Deleted!</h1>
    
    <div class='alert alert-success'>
        <h4><i class='bi bi-trash'></i> Deletion Summary</h4>
        <hr>
        <p class='mb-2'><strong>Scholarships Deleted:</strong> $scholarshipsDeleted</p>
        <p class='mb-0'><strong>Applications Deleted:</strong> $applicationsDeleted</p>
    </div>
    
    <div class='alert alert-info'>
        <i class='bi bi-info-circle'></i> <strong>You can now start fresh!</strong>
        <p class='mb-0 mt-2'>All IDs will be reset and you won't see any more errors.</p>
    </div>
    
    <div class='d-flex gap-3 justify-content-center mt-4'>
        <a href='app/views/provider/scholarships.php' class='btn btn-primary btn-lg'>
            <i class='bi bi-plus-circle'></i> Create New Scholarship
        </a>
        <a href='app/views/provider/dashboard.php' class='btn btn-secondary btn-lg'>
            <i class='bi bi-house'></i> Go to Dashboard
        </a>
    </div>
    
    <hr class='my-4'>
    
    <p class='text-muted mb-0'>
        <i class='bi bi-shield-check'></i> Your provider account is safe and active.
    </p>
</div>
</body>
</html>";
    
} catch (Exception $e) {
    $conn->rollBack();
    
    echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Error - ISKOLar</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css' rel='stylesheet'>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 50px;
            text-align: center;
            max-width: 600px;
        }
        .error-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class='error-container'>
    <i class='bi bi-x-circle-fill error-icon'></i>
    <h1 class='mb-4'>Error Occurred</h1>
    
    <div class='alert alert-danger'>
        <strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "
    </div>
    
    <a href='app/views/provider/dashboard.php' class='btn btn-secondary btn-lg'>
        <i class='bi bi-arrow-left'></i> Back to Dashboard
    </a>
</div>
</body>
</html>";
}
?>
