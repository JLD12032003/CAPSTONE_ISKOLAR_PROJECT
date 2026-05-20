<?php
session_start();

// Check if user is logged in and is a provider
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    die("Not logged in as provider");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

echo "<h2>Debug Information</h2>";
echo "<p><strong>User ID:</strong> " . $_SESSION['user_id'] . "</p>";
echo "<p><strong>User Type:</strong> " . $_SESSION['user_type'] . "</p>";

// Get all applications for this provider
$stmt = $conn->prepare("
    SELECT sa.id, sa.scholarship_id, sa.student_id, sa.status, 
           s.title as scholarship_title, s.provider_id,
           u.fullname as student_name
    FROM scholarship_applications sa
    JOIN scholarships s ON sa.scholarship_id = s.id
    JOIN users u ON sa.student_id = u.id
    WHERE s.provider_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Applications for this provider:</h3>";
if (empty($applications)) {
    echo "<p>No applications found</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>App ID</th><th>Scholarship ID</th><th>Student ID</th><th>Student Name</th><th>Status</th><th>Scholarship Title</th><th>Provider ID</th></tr>";
    foreach ($applications as $app) {
        echo "<tr>";
        echo "<td>" . $app['id'] . "</td>";
        echo "<td>" . $app['scholarship_id'] . "</td>";
        echo "<td>" . $app['student_id'] . "</td>";
        echo "<td>" . htmlspecialchars($app['student_name']) . "</td>";
        echo "<td>" . $app['status'] . "</td>";
        echo "<td>" . htmlspecialchars($app['scholarship_title']) . "</td>";
        echo "<td>" . $app['provider_id'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check POST data if available
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
}
?>
