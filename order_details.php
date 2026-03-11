<?php
require_once 'config/database.php';
include 'includes/auth.php';

$page_title = 'Order Details';
include 'includes/header.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

// Get order details
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmt = prepareStatement($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$order) {
    header("Location: orders.php");
    exit();
}

// Get order items
$items_sql = "SELECT oi.*, b.title, b.author, b.cover_image, b.isbn 
              FROM order_items oi 
              JOIN books b ON oi.book_id = b.id 
              WHERE oi.order_id = ?";
$items_stmt = prepareStatement($conn, $items_sql);
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>
    
    <div style="background: white; border-radius: 10px; box-shadow: var(--shadow); padding: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1>Order #<?php echo $order['order_number']; ?></h1>
                <p style="color: #666;">
                    <i class="far fa-calendar-alt"></i> 
                    Placed on <?php echo date('F j, Y \a\t h:i A', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div>
                <span class="status-badge <?php echo $order['order_status']; ?>" style="font-size: 1rem; padding: 8px 20px;">
                    <?php echo ucfirst($order['order_status']); ?>
                </span>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Shipping Information -->
            <div style="background: var(--light-bg); padding: 20px; border-radius: 10px;">
                <h3 style="margin-bottom: 15px;">Shipping Address</h3>
                <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                
                <h3 style="margin: 20px 0 15px;">Payment Information</h3>
                <p><strong>Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                <p><strong>Status:</strong> 
                    <span style="color: <?php echo $order['payment_status'] == 'completed' ? 'var(--success-color)' : 'var(--warning-color)'; ?>;">
                        <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                </p>
            </div>
            
            <!-- Order Summary -->
            <div style="background: var(--light-bg); padding: 20px; border-radius: 10px;">
                <h3 style="margin-bottom: 15px;">Order Summary</h3>
                <table style="width: 100%;">
                    <tr>
                        <td>Subtotal:</td>
                        <td style="text-align: right;">₹<?php echo number_format($order['total_amount'] - 50, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Shipping:</td>
                        <td style="text-align: right;">₹50.00</td>
                    </tr>
                    <tr>
                        <td>Discount:</td>
                        <td style="text-align: right;">-₹<?php echo number_format($order['discount_amount'] ?? 0, 2); ?></td>
                    </tr>
                    <tr style="font-weight: bold; font-size: 1.2rem;">
                        <td>Total:</td>
                        <td style="text-align: right; color: var(--secondary-color);">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Order Items -->
        <h3 style="margin-bottom: 20px;">Order Items</h3>
        <div style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = mysqli_fetch_assoc($items_result)): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="assets/uploads/books/<?php echo $item['cover_image'] ?? 'default-book.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                                         style="width: 50px; height: 70px; object-fit: cover; border-radius: 5px;">
                                    <div>
                                        <h4 style="margin-bottom: 5px;"><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <p style="color: #666; font-size: 0.9rem;">by <?php echo htmlspecialchars($item['author']); ?></p>
                                        <p style="font-size: 0.85rem;">ISBN: <?php echo $item['isbn'] ?? 'N/A'; ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>₹<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td style="font-weight: bold;">₹<?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <?php if($order['order_status'] == 'pending'): ?>
            <div style="margin-top: 30px; text-align: right;">
                <a href="cancel_order.php?id=<?php echo $order['id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to cancel this order?')">
                    <i class="fas fa-times"></i> Cancel Order
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>