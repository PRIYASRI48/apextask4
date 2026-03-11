<?php
if (!isset($conn)) {
    require_once 'config/database.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
        <link rel="stylesheet" href="/apextask4/assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>/assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="nav-brand">
                    <a href="index.php">
                        <i class="fas fa-book-open"></i>
                        <?php echo SITE_NAME; ?>
                    </a>
                </div>
                
                <div class="nav-search">
                    <form action="search.php" method="GET" class="search-form">
                        <input type="text" name="q" placeholder="Search books by title, author..." 
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                               id="searchInput" autocomplete="off">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                    <div class="search-results" id="searchResults"></div>
                </div>
                
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="books.php">Books</a></li>
                    <li><a href="categories.php">Categories</a></li>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="cart-icon">
                            <a href="cart.php">
                                <i class="fas fa-shopping-cart"></i>
                                <span class="cart-count" id="cartCount">
                                    <?php 
                                    $cart_count = getCartCount($conn, $_SESSION['user_id'], session_id());
                                    echo $cart_count > 0 ? $cart_count : '0';
                                    ?>
                                </span>
                            </a>
                        </li>
                        <li class="dropdown">
                            <a href="javascript:void(0)" class="dropdown-toggle">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                                <li><a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                                <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
                                <li><a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a></li>
                                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <li class="divider"></li>
                                    <li><a href="admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li class="divider"></li>
                                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="cart-icon">
                            <a href="cart.php">
                                <i class="fas fa-shopping-cart"></i>
                                <span class="cart-count" id="cartCount">
                                    <?php echo getCartCount($conn, null, session_id()); ?>
                                </span>
                            </a>
                        </li>
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php" class="btn-register">Register</a></li>
                    <?php endif; ?>
                </ul>
                
                <div class="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
        </nav>
    </header>
    
    <main>