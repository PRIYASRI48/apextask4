<?php
require_once 'config/database.php';
include 'includes/auth.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

// Check if order belongs to user and is pending
$check_sql = "SELECT id, order_status FROM orders WHERE id = ? AND user_id = ? AND order_status = 'pending'";
$check_stmt = prepareStatement($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if(mysqli_num_rows($check_result) > 0) {
    // Update order status to cancelled
    $update_sql = "UPDATE orders SET order_status = 'cancelled' WHERE id = ?";
    $update_stmt = prepareStatement($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "i", $order_id);
    
    if(mysqli_stmt_execute($update_stmt)) {
        // Restore stock quantities
        $items_sql = "SELECT book_id, quantity FROM order_items WHERE order_id = ?";
        $items_stmt = prepareStatement($conn, $items_sql);
        mysqli_stmt_bind_param($items_stmt, "i", $order_id);
        mysqli_stmt_execute($items_stmt);
        $items_result = mysqli_stmt_get_result($items_stmt);
        
        while($item = mysqli_fetch_assoc($items_result)) {
            $stock_sql = "UPDATE books SET stock_quantity = stock_quantity + ? WHERE id = ?";
            $stock_stmt = prepareStatement($conn, $stock_sql);
            mysqli_stmt_bind_param($stock_stmt, "ii", $item['quantity'], $item['book_id']);
            mysqli_stmt_execute($stock_stmt);
            mysqli_stmt_close($stock_stmt);
        }
        mysqli_stmt_close($items_stmt);
        
        header("Location: orders.php?cancelled=1");
    } else {
        header("Location: order_details.php?id=$order_id&error=1");
    }
    mysqli_stmt_close($update_stmt);
} else {
    header("Location: orders.php");
}
mysqli_stmt_close($check_stmt);
exit();
?>