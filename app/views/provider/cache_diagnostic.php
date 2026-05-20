<?php
session_start();

// Check if user is logged in and is a provider
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    header("Location: ../../../index.php");
    exit();
}

require_once __DIR__ . '/../../../config/database.php';

$database = new Database();
$conn = $database->connect();

// Get all applications for this provider
$stmt = $conn->prepare("
    SELECT sa.id, sa.scholarship_id, sa.student_id, sa.status, sa.created_at,
           s.title as scholarship_title,
           u.fullname as student_name
    FROM scholarship_applications sa
    JOIN scholarships s ON sa.scholarship_id = s.id
    JOIN users u ON sa.student_id = u.id
    WHERE s.provider_id = ?
    ORDER BY sa.id ASC
");
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all scholarships for this provider
$stmt2 = $conn->prepare("SELECT id, title, status FROM scholarships WHERE provider_id = ? ORDER BY id ASC");
$stmt2->execute([$_SESSION['user_id']]);
$scholarships = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Cache Diagnostic - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .diagnostic-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
        }
        .data-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .data-table tr:hover {
            background: #f8f9fa;
        }
        .badge-success {
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
        }
        .badge-danger {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
        }
        .badge-warning {
            background: #ffc107;
            color: #333;
            padding: 5px 10px;
            border-radius: 5px;
        }
        .console-output {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            max-height: 400px;
            overflow-y: auto;
        }
        .console-output .log-info {
            color: #4fc3f7;
        }
        .console-output .log-success {
            color: #81c784;
        }
        .console-output .log-error {
            color: #e57373;
        }
        .console-output .log-warning {
            color: #ffb74d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="bi bi-bug"></i> Cache Diagnostic Tool</h1>
            <p class="mb-0">Provider ID: <?= $_SESSION['user_id']; ?> | Session: <?= session_id(); ?></p>
        </div>

        <!-- Database State -->
        <div class="diagnostic-card">
            <h3><i class="bi bi-database"></i> Database State (Server-Side)</h3>
            <p class="text-muted">This is the ACTUAL data from the database</p>
            
            <h5 class="mt-4">Your Scholarships:</h5>
            <?php if (empty($scholarships)): ?>
                <div class="alert alert-warning">No scholarships found</div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scholarships as $scholarship): ?>
                            <tr>
                                <td><strong><?= $scholarship['id']; ?></strong></td>
                                <td><?= htmlspecialchars($scholarship['title']); ?></td>
                                <td><span class="badge-success"><?= $scholarship['status']; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
            <h5 class="mt-4">Applications Received:</h5>
            <?php if (empty($applications)): ?>
                <div class="alert alert-warning">No applications found</div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Scholarship ID</th>
                            <th>Scholarship Title</th>
                            <th>Student Name</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><strong><?= $app['id']; ?></strong></td>
                                <td><?= $app['scholarship_id']; ?></td>
                                <td><?= htmlspecialchars($app['scholarship_title']); ?></td>
                                <td><?= htmlspecialchars($app['student_name']); ?></td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge-warning';
                                    if ($app['status'] == 'Approved') $badgeClass = 'badge-success';
                                    if ($app['status'] == 'Rejected') $badgeClass = 'badge-danger';
                                    ?>
                                    <span class="<?= $badgeClass; ?>"><?= $app['status']; ?></span>
                                </td>
                                <td><?= date('M j, Y g:i A', strtotime($app['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Browser State -->
        <div class="diagnostic-card">
            <h3><i class="bi bi-browser-chrome"></i> Browser State (Client-Side)</h3>
            <p class="text-muted">This is what the browser sees on the applications page</p>
            
            <div id="browserState">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Click the button below to scan the applications page
                </div>
            </div>
            
            <button class="btn btn-primary" onclick="scanApplicationsPage()">
                <i class="bi bi-search"></i> Scan Applications Page
            </button>
        </div>

        <!-- Console Output -->
        <div class="diagnostic-card">
            <h3><i class="bi bi-terminal"></i> Console Output</h3>
            <div class="console-output" id="consoleOutput">
                <div class="log-info">[INFO] Diagnostic tool loaded</div>
                <div class="log-info">[INFO] Provider ID: <?= $_SESSION['user_id']; ?></div>
                <div class="log-info">[INFO] Database shows <?= count($applications); ?> application(s)</div>
            </div>
        </div>

        <!-- Actions -->
        <div class="diagnostic-card">
            <h3><i class="bi bi-tools"></i> Actions</h3>
            <div class="d-flex gap-2 flex-wrap">
                <a href="applications.php?nocache=<?= time(); ?>" class="btn btn-success">
                    <i class="bi bi-arrow-clockwise"></i> Reload Applications Page
                </a>
                <a href="../../../clear_cache_and_reload.html" class="btn btn-warning">
                    <i class="bi bi-trash"></i> Clear Cache & Reload
                </a>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="bi bi-house"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <script>
        function log(message, type = 'info') {
            const console = document.getElementById('consoleOutput');
            const timestamp = new Date().toLocaleTimeString();
            const logClass = `log-${type}`;
            const logEntry = document.createElement('div');
            logEntry.className = logClass;
            logEntry.textContent = `[${timestamp}] ${message}`;
            console.appendChild(logEntry);
            console.scrollTop = console.scrollHeight;
        }

        function scanApplicationsPage() {
            log('Opening applications page in new window...', 'info');
            
            // Open applications page
            const win = window.open('applications.php?nocache=' + Date.now(), '_blank');
            
            if (!win) {
                log('ERROR: Popup blocked. Please allow popups and try again.', 'error');
                alert('Please allow popups for this site and try again.');
                return;
            }
            
            log('Waiting for page to load...', 'info');
            
            // Wait for page to load, then scan
            setTimeout(() => {
                try {
                    const cards = win.document.querySelectorAll('[data-application-id]');
                    log(`Found ${cards.length} application card(s) on the page`, 'success');
                    
                    const browserState = document.getElementById('browserState');
                    
                    if (cards.length === 0) {
                        browserState.innerHTML = `
                            <div class="alert alert-danger">
                                <strong><i class="bi bi-exclamation-triangle"></i> No application cards found!</strong>
                                <p class="mb-0 mt-2">The browser is not rendering any application cards. This could be a cache issue.</p>
                            </div>
                        `;
                        log('ERROR: No application cards rendered', 'error');
                    } else {
                        let html = '<table class="data-table"><thead><tr><th>Application ID (from HTML)</th></tr></thead><tbody>';
                        
                        cards.forEach(card => {
                            const appId = card.getAttribute('data-application-id');
                            html += `<tr><td><strong>${appId}</strong></td></tr>`;
                            log(`Application card found with ID: ${appId}`, 'success');
                        });
                        
                        html += '</tbody></table>';
                        browserState.innerHTML = html;
                    }
                    
                    // Compare with database
                    const dbAppIds = <?= json_encode(array_column($applications, 'id')); ?>;
                    const browserAppIds = Array.from(cards).map(card => parseInt(card.getAttribute('data-application-id')));
                    
                    log('Database Application IDs: ' + dbAppIds.join(', '), 'info');
                    log('Browser Application IDs: ' + browserAppIds.join(', '), 'info');
                    
                    const mismatch = JSON.stringify(dbAppIds.sort()) !== JSON.stringify(browserAppIds.sort());
                    
                    if (mismatch) {
                        log('WARNING: Mismatch detected between database and browser!', 'warning');
                        log('This indicates a cache issue. Use "Clear Cache & Reload" button.', 'warning');
                    } else {
                        log('SUCCESS: Database and browser are in sync!', 'success');
                    }
                    
                    win.close();
                } catch (error) {
                    log('ERROR: ' + error.message, 'error');
                    log('Could not access the opened window. This is a browser security restriction.', 'warning');
                    log('Please manually check the applications page.', 'info');
                }
            }, 2000);
        }
    </script>
</body>
</html>
