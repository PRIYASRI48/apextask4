<?php
// Authentication check file
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to access this page";
    redirect('login.php');
}

// Optional: Check if user is admin
if (isset($require_admin) && $require_admin && !isAdmin()) {
    $_SESSION['error'] = "You don't have permission to access this page";
    redirect('dashboard.php');
}

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = prepareStatement($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    redirect('login.php');
}
?>