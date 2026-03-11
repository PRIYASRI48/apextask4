<?php
require_once 'config/database.php';
include 'includes/auth.php';

$page_title = 'My Orders';
include 'includes/header.php';

$user_id = $_SESSION['user_id'];

// Get all orders for the user
$sql = "SELECT o.*, 
               (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count 
        FROM orders o 
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC";
        
$stmt = prepareStatement($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
?>

<div class="container">
    <h1>My Orders</h1>
    
    <?php if(isset($_GET['order_placed'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> 
            Order placed successfully! Your order number is #<?php echo htmlspecialchars($_GET['order_placed']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['cancelled'])): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Order has been cancelled.
        </div>
    <?php endif; ?>
    
    <div class="orders-container">
        <?php if(mysqli_num_rows($orders_result) > 0): ?>
            <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                <div class="order-card" style="background: white; border-radius: 10px; box-shadow: var(--shadow); margin-bottom: 20px; overflow: hidden;">
                    <!-- Order Header -->
                    <div style="background: var(--light-bg); padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <strong>Order #:</strong> <?php echo $order['order_number']; ?>
                            <span style="margin-left: 20px; color: #666;">
                                <i class="far fa-calendar"></i> <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div>
                            <span class="status-badge <?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                            <span class="status-badge" style="background: <?php echo $order['payment_status'] == 'completed' ? 'var(--success-color)' : 'var(--warning-color)'; ?>; color: white; margin-left: 10px;">
                                Payment: <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <div style="padding: 20px;">
                        <?php
                        // Get items for this order
                        $items_sql = "SELECT oi.*, b.title, b.author, b.cover_image 
                                     FROM order_items oi 
                                     JOIN books b ON oi.book_id = b.id 
                                     WHERE oi.order_id = ?";
                        $items_stmt = prepareStatement($conn, $items_sql);
                        mysqli_stmt_bind_param($items_stmt, "i", $order['id']);
                        mysqli_stmt_execute($items_stmt);
                        $items_result = mysqli_stmt_get_result($items_stmt);
                        ?>
                        
                        <?php while($item = mysqli_fetch_assoc($items_result)): ?>
                            <div style="display: flex; gap: 15px; padding: 10px 0; border-bottom: 1px solid #eee;">
                                <img src="assets/uploads/books/<?php echo $item['cover_image'] ?? 'default-book.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>"
                                     style="width: 60px; height: 80px; object-fit: cover; border-radius: 5px;">
                                
                                <div style="flex: 1;">
                                    <h4 style="margin-bottom: 5px;"><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <p style="color: #666;">by <?php echo htmlspecialchars($item['author']); ?></p>
                                    <div style="display: flex; gap: 20px; margin-top: 5px;">
                                        <span>Quantity: <?php echo $item['quantity']; ?></span>
                                        <span>Price: ₹<?php echo number_format($item['price'], 2); ?></span>
                                        <span style="color: var(--secondary-color); font-weight: bold;">
                                            Subtotal: ₹<?php echo number_format($item['subtotal'], 2); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        <?php mysqli_stmt_close($items_stmt); ?>
                        
                        <!-- Order Footer -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; padding-top: 15px; border-top: 2px solid #eee;">
                            <div>
                                <p><strong>Shipping Address:</strong><br>
                                <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                <p><strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                            </div>
                            <div style="text-align: right;">
                                <p><strong>Total Amount:</strong> 
                                    <span style="font-size: 1.3rem; color: var(--secondary-color); font-weight: bold;">
                                        ₹<?php echo number_format($order['total_amount'], 2); ?>
                                    </span>
                                </p>
                                <?php if($order['order_status'] == 'pending'): ?>
                                    <a href="cancel_order.php?id=<?php echo $order['id']; ?>" 
                                       class="btn btn-danger" 
                                       style="padding: 8px 15px; font-size: 0.9rem;"
                                       onclick="return confirm('Are you sure you want to cancel this order?')">
                                        <i class="fas fa-times"></i> Cancel Order
                                    </a>
                                <?php endif; ?>
                                <a href="order_details.php?id=<?php echo $order['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="padding: 8px 15px; font-size: 0.9rem; margin-left: 10px;">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 50px; background: white; border-radius: 10px;">
                <i class="fas fa-shopping-bag" style="font-size: 5rem; color: #ddd; margin-bottom: 20px;"></i>
                <h3>No orders yet</h3>
                <p style="margin: 20px 0;">You haven't placed any orders yet. Start shopping now!</p>
                <a href="books.php" class="btn btn-primary">Browse Books</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>