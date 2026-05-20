<?php
session_start();

// Force no caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Check if user is logged in and is a provider
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->connect();

// Get applications
$stmt = $conn->prepare("
    SELECT sa.id, sa.scholarship_id, sa.student_id, sa.status,
           u.fullname as student_name,
           s.title as scholarship_title
    FROM scholarship_applications sa
    JOIN scholarships s ON sa.scholarship_id = s.id
    JOIN users u ON sa.student_id = u.id
    WHERE s.provider_id = ?
    ORDER BY sa.id ASC
");
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$timestamp = time();
$datetime = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Test What Is Rendered - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
        }
        .test-box {
            background: #2d2d2d;
            border: 2px solid #4fc3f7;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .success { color: #81c784; }
        .error { color: #e57373; }
        .warning { color: #ffb74d; }
        .info { color: #4fc3f7; }
        h1, h2, h3 { color: #4fc3f7; }
        .code-block {
            background: #000;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #4fc3f7;
            margin: 10px 0;
            overflow-x: auto;
        }
        .highlight {
            background: #ffeb3b;
            color: #000;
            padding: 2px 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1>🔍 TEST: What Is Actually Being Rendered</h1>
        <p class="info">This page shows EXACTLY what PHP is outputting RIGHT NOW</p>
        
        <!-- Timestamp -->
        <div class="test-box">
            <h2>⏰ Current Timestamp</h2>
            <div class="code-block">
                <strong>Unix Timestamp:</strong> <span class="highlight"><?= $timestamp; ?></span><br>
                <strong>DateTime:</strong> <span class="highlight"><?= $datetime; ?></span><br>
                <strong>Session ID:</strong> <?= session_id(); ?><br>
                <strong>Provider ID:</strong> <?= $_SESSION['user_id']; ?>
            </div>
            <p class="warning">⚠️ If this timestamp doesn't change when you refresh, PHP output is being cached!</p>
        </div>

        <!-- Database Query Results -->
        <div class="test-box">
            <h2>📊 Database Query Results</h2>
            <div class="code-block">
                <strong>Query:</strong> SELECT applications WHERE provider_id = <?= $_SESSION['user_id']; ?><br>
                <strong>Results Found:</strong> <span class="highlight"><?= count($applications); ?></span>
            </div>
            
            <?php if (empty($applications)): ?>
                <p class="error">❌ NO APPLICATIONS FOUND IN DATABASE</p>
            <?php else: ?>
                <p class="success">✅ Found <?= count($applications); ?> application(s)</p>
                
                <h3>Application Details:</h3>
                <?php foreach ($applications as $app): ?>
                    <div class="code-block">
                        <strong>Application ID:</strong> <span class="highlight"><?= $app['id']; ?></span><br>
                        <strong>Scholarship ID:</strong> <?= $app['scholarship_id']; ?><br>
                        <strong>Student:</strong> <?= htmlspecialchars($app['student_name']); ?><br>
                        <strong>Scholarship:</strong> <?= htmlspecialchars($app['scholarship_title']); ?><br>
                        <strong>Status:</strong> <?= $app['status']; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- HTML Output Test -->
        <div class="test-box">
            <h2>🎨 HTML Output Test</h2>
            <p class="info">This is what would be rendered in the application cards:</p>
            
            <?php if (empty($applications)): ?>
                <p class="error">❌ No applications to render</p>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                    <div class="code-block">
                        <strong>Card HTML:</strong><br>
                        <pre style="color: #81c784;">&lt;div data-application-id="<span class="highlight"><?= $app['id']; ?></span>"&gt;
    &lt;button onclick="viewApplication(<span class="highlight"><?= $app['id']; ?></span>)"&gt;
        View Details (ID: <span class="highlight"><?= $app['id']; ?></span>)
    &lt;/button&gt;
&lt;/div&gt;</pre>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- JavaScript Test -->
        <div class="test-box">
            <h2>🔧 JavaScript Test</h2>
            <p class="info">Testing if JavaScript can see the correct IDs:</p>
            
            <div id="jsTest" class="code-block">
                <p>Loading JavaScript test...</p>
            </div>
            
            <?php if (!empty($applications)): ?>
                <button class="btn btn-primary" onclick="testViewApplication(<?= $applications[0]['id']; ?>)">
                    Test viewApplication(<?= $applications[0]['id']; ?>)
                </button>
            <?php endif; ?>
        </div>

        <!-- Actual Rendered Cards -->
        <div class="test-box">
            <h2>📦 Actual Rendered Cards</h2>
            <p class="info">These are actual HTML elements with data attributes:</p>
            
            <?php if (empty($applications)): ?>
                <p class="error">❌ No applications to render</p>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                    <div class="card mb-3" 
                         data-application-id="<?= $app['id']; ?>" 
                         data-rendered-at="<?= $timestamp; ?>"
                         style="background: #2d2d2d; border: 2px solid #4fc3f7; padding: 15px;">
                        <p class="success">✅ Application ID: <span class="highlight"><?= $app['id']; ?></span></p>
                        <p>Student: <?= htmlspecialchars($app['student_name']); ?></p>
                        <p>Scholarship: <?= htmlspecialchars($app['scholarship_title']); ?></p>
                        <button class="btn btn-sm btn-primary" 
                                onclick="testViewApplication(<?= $app['id']; ?>)">
                            View Details (ID: <?= $app['id']; ?>)
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Instructions -->
        <div class="test-box">
            <h2>📋 What To Check</h2>
            <ol class="info">
                <li>Check the <strong>Timestamp</strong> - does it change when you refresh?</li>
                <li>Check the <strong>Application ID</strong> in the database results</li>
                <li>Check the <strong>HTML Output</strong> - what ID is shown?</li>
                <li>Click the <strong>Test button</strong> - what ID does JavaScript see?</li>
                <li>Open browser console (F12) and check the logs</li>
            </ol>
            
            <div class="code-block">
                <p class="warning">⚠️ If you see Application ID 6 anywhere on this page:</p>
                <ul>
                    <li>The database still has Application ID 6</li>
                    <li>OR you're logged in as a different provider</li>
                </ul>
                
                <p class="success">✅ If you see Application ID 1 on this page but ID 6 on applications.php:</p>
                <ul>
                    <li>applications.php is being served from cache</li>
                    <li>Need to clear PHP opcode cache</li>
                    <li>Need to restart Apache</li>
                </ul>
            </div>
        </div>

        <!-- Actions -->
        <div class="test-box">
            <h2>🚀 Actions</h2>
            <div class="d-flex gap-2">
                <button class="btn btn-warning" onclick="location.reload()">
                    🔄 Refresh This Page
                </button>
                <a href="app/views/provider/applications.php?nocache=<?= $timestamp; ?>" class="btn btn-primary" target="_blank">
                    📱 Open Applications Page
                </a>
                <a href="clear_php_cache.php" class="btn btn-danger" target="_blank">
                    🗑️ Clear PHP Cache
                </a>
                <a href="COMPLETE_RESET_INSTRUCTIONS.html" class="btn btn-info">
                    📖 Reset Instructions
                </a>
            </div>
        </div>
    </div>

    <script>
        // Log to console
        console.log('=== TEST PAGE LOADED ===');
        console.log('Timestamp:', <?= $timestamp; ?>);
        console.log('DateTime:', '<?= $datetime; ?>');
        console.log('Provider ID:', <?= $_SESSION['user_id']; ?>);
        console.log('Applications found:', <?= count($applications); ?>);
        
        <?php if (!empty($applications)): ?>
            console.log('Application IDs:', <?= json_encode(array_column($applications, 'id')); ?>);
        <?php endif; ?>
        
        // Test JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('[data-application-id]');
            const jsTest = document.getElementById('jsTest');
            
            let html = '<p class="success">✅ JavaScript found ' + cards.length + ' card(s)</p>';
            
            cards.forEach(card => {
                const appId = card.getAttribute('data-application-id');
                const renderedAt = card.getAttribute('data-rendered-at');
                html += '<p>Card with Application ID: <span class="highlight">' + appId + '</span> (rendered at: ' + renderedAt + ')</p>';
                console.log('JavaScript sees card with ID:', appId);
            });
            
            jsTest.innerHTML = html;
        });
        
        function testViewApplication(appId) {
            console.log('=== testViewApplication called ===');
            console.log('Application ID:', appId);
            console.log('Type:', typeof appId);
            
            alert('JavaScript received Application ID: ' + appId + '\n\nCheck console for details.');
            
            // Try to fetch the details
            fetch('app/views/provider/view_application_details.php?id=' + appId)
                .then(response => {
                    console.log('Fetch response status:', response.status);
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.text();
                })
                .then(html => {
                    console.log('✅ Successfully loaded application details');
                    console.log('Response length:', html.length, 'characters');
                    alert('✅ SUCCESS! Application ID ' + appId + ' loaded successfully.\n\nCheck console for details.');
                })
                .catch(error => {
                    console.error('❌ Error loading application:', error);
                    alert('❌ ERROR! Failed to load Application ID ' + appId + '\n\nError: ' + error.message + '\n\nCheck console for details.');
                });
        }
    </script>
</body>
</html>
