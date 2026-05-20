<?php
// Clear browser cache and redirect to applications page
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'provider') {
    header("Location: index.php");
    exit();
}

// Clear any session messages
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Redirect to applications page
header("Location: app/views/provider/applications.php");
exit();
?>
