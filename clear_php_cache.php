<?php
/**
 * Clear PHP Opcode Cache
 * This clears all PHP caching mechanisms
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clear PHP Cache - ISKOLar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .result-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 700px;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #0066ff; }
        .result-item {
            padding: 10px;
            margin: 10px 0;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .result-item.success {
            background: #d4edda;
            border-left-color: #28a745;
        }
        .result-item.error {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="result-card">
        <h1 class="mb-4">🔄 Clear PHP Cache</h1>
        
        <?php
        $results = [];
        
        // 1. Clear OPcache
        if (function_exists('opcache_reset')) {
            if (opcache_reset()) {
                $results[] = ['success' => true, 'message' => 'OPcache cleared successfully'];
            } else {
                $results[] = ['success' => false, 'message' => 'Failed to clear OPcache'];
            }
        } else {
            $results[] = ['success' => false, 'message' => 'OPcache not enabled'];
        }
        
        // 2. Clear APCu cache
        if (function_exists('apcu_clear_cache')) {
            if (apcu_clear_cache()) {
                $results[] = ['success' => true, 'message' => 'APCu cache cleared successfully'];
            } else {
                $results[] = ['success' => false, 'message' => 'Failed to clear APCu cache'];
            }
        } else {
            $results[] = ['success' => false, 'message' => 'APCu not enabled'];
        }
        
        // 3. Clear realpath cache
        clearstatcache(true);
        $results[] = ['success' => true, 'message' => 'Realpath cache cleared'];
        
        // 4. Show PHP info
        $results[] = ['success' => true, 'message' => 'PHP Version: ' . PHP_VERSION];
        $results[] = ['success' => true, 'message' => 'Server Time: ' . date('Y-m-d H:i:s')];
        
        // Display results
        foreach ($results as $result) {
            $class = $result['success'] ? 'success' : 'error';
            $icon = $result['success'] ? '✅' : '❌';
            echo "<div class='result-item {$class}'>{$icon} {$result['message']}</div>";
        }
        ?>
        
        <div class="alert alert-info mt-4">
            <strong>ℹ️ Next Steps:</strong>
            <ol class="mb-0 mt-2">
                <li>Restart Apache (XAMPP Control Panel → Stop → Start)</li>
                <li>Close ALL browser windows</li>
                <li>Reopen browser</li>
                <li>Go to applications page</li>
            </ol>
        </div>
        
        <div class="d-flex gap-2 mt-4">
            <a href="app/views/provider/applications.php?nocache=<?= time(); ?>" class="btn btn-primary">
                Go to Applications Page
            </a>
            <a href="FIX_APPLICATION_ERROR.html" class="btn btn-secondary">
                Back to Fix Page
            </a>
        </div>
        
        <div class="mt-4 p-3" style="background: #1e1e1e; color: #d4d4d4; border-radius: 10px; font-family: monospace; font-size: 12px;">
            <strong>PHP Configuration:</strong><br>
            OPcache Enabled: <?= function_exists('opcache_get_status') && opcache_get_status() ? 'Yes' : 'No'; ?><br>
            APCu Enabled: <?= function_exists('apcu_cache_info') ? 'Yes' : 'No'; ?><br>
            Output Buffering: <?= ini_get('output_buffering') ? 'Enabled' : 'Disabled'; ?><br>
            Session Save Path: <?= session_save_path(); ?><br>
        </div>
    </div>
</body>
</html>
