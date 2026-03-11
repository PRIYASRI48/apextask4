<?php
require_once '../config/database.php';
$require_admin = true;
include '../includes/auth.php';

$page_title = 'Admin Dashboard';

// Get statistics
$stats = [];

// Total users
$users_sql = "SELECT COUNT(*) as total FROM users";
$users_result = mysqli_query($conn, $users_sql);
$stats['users'] = mysqli_fetch_assoc($users_result)['total'];

// Total books
$books_sql = "SELECT COUNT(*) as total FROM books";
$books_result = mysqli_query($conn, $books_sql);
$stats['books'] = mysqli_fetch_assoc($books_result)['total'];

// Total orders
$orders_sql = "SELECT COUNT(*) as total FROM orders";
$orders_result = mysqli_query($conn, $orders_sql);
$stats['orders'] = mysqli_fetch_assoc($orders_result)['total'];

// Total revenue
$revenue_sql = "SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'completed'";
$revenue_result = mysqli_query($conn, $revenue_sql);
$stats['revenue'] = mysqli_fetch_assoc($revenue_result)['total'] ?? 0;

// Recent orders
$recent_orders_sql = "SELECT o.*, u.username, u.email 
                      FROM orders o 
                      LEFT JOIN users u ON o.user_id = u.id 
                      ORDER BY o.created_at DESC 
                      LIMIT 10";
$recent_orders_result = mysqli_query($conn, $recent_orders_sql);

// Popular books
$popular_sql = "SELECT b.title, b.author, COUNT(oi.id) as order_count 
               FROM books b 
               LEFT JOIN order_items oi ON b.id = oi.book_id 
               GROUP BY b.id 
               ORDER BY order_count DESC 
               LIMIT 5";
$popular_result = mysqli_query($conn, $popular_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-sidebar">
        <div class="admin-logo">
            <a href="dashboard.php">Admin Panel</a>
        </div>
        <ul class="admin-nav">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="books.php"><i class="fas fa-book"></i> Books</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="reviews.php"><i class="fas fa-star"></i> Reviews</a></li>
            <li><a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <div class="admin-main">
        <div class="admin-header">
            <h2>Dashboard</h2>
            <div class="admin-user">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?php echo $stats['users']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-number"><?php echo $stats['books']; ?></div>
                    <div class="stat-label">Total Books</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-number"><?php echo $stats['orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
                    <div class="stat-number"><?php echo formatPrice($stats['revenue']); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
                <div class="table-container">
                    <h3>Recent Orders</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                <tr>
                                    <td>#<?php echo $order['order_number']; ?></td>
                                    <td><?php echo htmlspecialchars($order['username'] ?? 'Guest'); ?></td>
                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="table-container">
                    <h3>Popular Books</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($book = mysqli_fetch_assoc($popular_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo $book['order_count']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>