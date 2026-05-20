<?php
session_start();

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

$appId = 6; // The problematic application ID from the logs

echo "<h2>Checking Application ID: $appId</h2>";

// Check if application exists
$stmt = $conn->prepare("SELECT * FROM scholarship_applications WHERE id = ?");
$stmt->execute([$appId]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);

if ($app) {
    echo "<h3>Application EXISTS</h3>";
    echo "<pre>";
    print_r($app);
    echo "</pre>";
    
    // Check the scholarship
    $stmt2 = $conn->prepare("SELECT * FROM scholarships WHERE id = ?");
    $stmt2->execute([$app['scholarship_id']]);
    $scholarship = $stmt2->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>Related Scholarship:</h3>";
    echo "<pre>";
    print_r($scholarship);
    echo "</pre>";
    
    echo "<p><strong>Provider ID for this scholarship:</strong> " . $scholarship['provider_id'] . "</p>";
    echo "<p><strong>Current logged in user ID:</strong> " . ($_SESSION['user_id'] ?? 'NOT LOGGED IN') . "</p>";
    echo "<p><strong>Match:</strong> " . ($scholarship['provider_id'] == ($_SESSION['user_id'] ?? 0) ? 'YES' : 'NO') . "</p>";
    
} else {
    echo "<h3>Application DOES NOT EXIST</h3>";
    
    // Check all applications
    $stmt3 = $conn->prepare("SELECT id FROM scholarship_applications ORDER BY id DESC LIMIT 10");
    $stmt3->execute();
    $allApps = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Recent Application IDs:</h3>";
    echo "<pre>";
    print_r($allApps);
    echo "</pre>";
}
?>
