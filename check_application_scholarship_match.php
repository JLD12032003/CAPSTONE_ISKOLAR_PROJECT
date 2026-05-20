<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Please login first");
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

echo "<h2>Application and Scholarship ID Check</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #4CAF50; color: white; }
    tr:nth-child(even) { background-color: #f2f2f2; }
    .error { background-color: #ffcccc !important; }
    .success { background-color: #ccffcc !important; }
</style>";

// Get all applications with their scholarship details
$stmt = $conn->query("
    SELECT 
        sa.id as application_id,
        sa.scholarship_id,
        sa.student_id,
        sa.status as application_status,
        sa.created_at as applied_at,
        s.id as actual_scholarship_id,
        s.title as scholarship_title,
        s.amount as scholarship_amount,
        s.provider_id,
        u.fullname as student_name,
        p.fullname as provider_name
    FROM scholarship_applications sa
    LEFT JOIN scholarships s ON sa.scholarship_id = s.id
    LEFT JOIN users u ON sa.student_id = u.id
    LEFT JOIN users p ON s.provider_id = p.id
    ORDER BY sa.id DESC
");
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>All Applications:</h3>";
echo "<table>";
echo "<tr>
        <th>App ID</th>
        <th>Scholarship ID (in app)</th>
        <th>Actual Scholarship ID</th>
        <th>Match?</th>
        <th>Scholarship Title</th>
        <th>Amount</th>
        <th>Student</th>
        <th>Provider</th>
        <th>Status</th>
        <th>Applied Date</th>
      </tr>";

foreach ($applications as $app) {
    $match = ($app['scholarship_id'] == $app['actual_scholarship_id']);
    $rowClass = $match ? 'success' : 'error';
    $matchText = $match ? '✓ YES' : '✗ NO - MISMATCH!';
    
    echo "<tr class='$rowClass'>";
    echo "<td><strong>{$app['application_id']}</strong></td>";
    echo "<td>{$app['scholarship_id']}</td>";
    echo "<td>{$app['actual_scholarship_id']}</td>";
    echo "<td><strong>$matchText</strong></td>";
    echo "<td>" . htmlspecialchars($app['scholarship_title'] ?? 'NOT FOUND') . "</td>";
    echo "<td>₱" . number_format($app['scholarship_amount'] ?? 0, 2) . "</td>";
    echo "<td>" . htmlspecialchars($app['student_name'] ?? 'Unknown') . "</td>";
    echo "<td>" . htmlspecialchars($app['provider_name'] ?? 'Unknown') . "</td>";
    echo "<td>{$app['application_status']}</td>";
    echo "<td>" . date('M j, Y g:i A', strtotime($app['applied_at'])) . "</td>";
    echo "</tr>";
}

echo "</table>";

// Get all scholarships
echo "<h3>All Scholarships:</h3>";
$stmt = $conn->query("
    SELECT s.id, s.title, s.amount, s.status, u.fullname as provider_name
    FROM scholarships s
    JOIN users u ON s.provider_id = u.id
    ORDER BY s.id
");
$scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table>";
echo "<tr><th>ID</th><th>Title</th><th>Amount</th><th>Provider</th><th>Status</th></tr>";
foreach ($scholarships as $s) {
    echo "<tr>";
    echo "<td><strong>{$s['id']}</strong></td>";
    echo "<td>" . htmlspecialchars($s['title']) . "</td>";
    echo "<td>₱" . number_format($s['amount'], 2) . "</td>";
    echo "<td>" . htmlspecialchars($s['provider_name']) . "</td>";
    echo "<td>{$s['status']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for orphaned applications (scholarship doesn't exist)
$stmt = $conn->query("
    SELECT sa.id, sa.scholarship_id, sa.student_id, u.fullname as student_name
    FROM scholarship_applications sa
    LEFT JOIN scholarships s ON sa.scholarship_id = s.id
    LEFT JOIN users u ON sa.student_id = u.id
    WHERE s.id IS NULL
");
$orphaned = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($orphaned)) {
    echo "<h3 style='color: red;'>⚠️ Orphaned Applications (Scholarship Doesn't Exist):</h3>";
    echo "<table>";
    echo "<tr><th>App ID</th><th>Scholarship ID (doesn't exist)</th><th>Student</th><th>Action</th></tr>";
    foreach ($orphaned as $o) {
        echo "<tr class='error'>";
        echo "<td>{$o['id']}</td>";
        echo "<td>{$o['scholarship_id']}</td>";
        echo "<td>" . htmlspecialchars($o['student_name']) . "</td>";
        echo "<td><a href='fix_orphaned_application.php?id={$o['id']}' style='color: red; font-weight: bold;'>DELETE THIS</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: green; font-weight: bold;'>✓ No orphaned applications found!</p>";
}

echo "<hr>";
echo "<p><a href='app/views/student_home.php'>Back to Student Dashboard</a> | ";
echo "<a href='app/views/provider/dashboard.php'>Back to Provider Dashboard</a> | ";
echo "<a href='app/views/admin/dashboard.php'>Back to Admin Dashboard</a></p>";
?>
