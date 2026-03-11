
<?php
require_once 'config/database.php';

$page_title = 'Home';
include 'includes/header.php';

// Fetch featured books
$featured_sql = "SELECT * FROM books WHERE featured = 1 AND status = 'active' ORDER BY created_at DESC LIMIT 8";
$featured_result = mysqli_query($conn, $featured_sql);

// Fetch new arrivals
$new_sql = "SELECT * FROM books WHERE status = 'active' ORDER BY created_at DESC LIMIT 8";
$new_result = mysqli_query($conn, $new_sql);

// Fetch categories
$categories_sql = "SELECT * FROM categories ORDER BY name LIMIT 6";
$categories_result = mysqli_query($conn, $categories_sql);

// Fetch bestsellers (most ordered)
$bestsellers_sql = "SELECT b.*, COUNT(oi.id) as order_count 
                    FROM books b 
                    LEFT JOIN order_items oi ON b.id = oi.book_id 
                    WHERE b.status = 'active' 
                    GROUP BY b.id 
                    ORDER BY order_count DESC 
                    LIMIT 8";
$bestsellers_result = mysqli_query($conn, $bestsellers_sql);
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1>Welcome to <?php echo SITE_NAME; ?></h1>
        <p>Discover thousands of books across all genres. Find your next favorite read today!</p>
        <div class="hero-buttons">
            <a href="books.php" class="btn btn-primary">Browse Books</a>
            <?php if(!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-secondary">Join Now</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container">
    <!-- Categories Section -->
    <section class="categories-section">
        <div class="section-title">
            <h2>Shop by Category</h2>
            <p>Explore our wide range of book categories</p>
        </div>
        
        <div class="category-grid">
            <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
                <div class="category-card">
                    <i class="fas fa-book"></i>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                    <a href="books.php?category=<?php echo $category['slug']; ?>" class="category-link">
                        Browse <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    </section>
    
    <!-- Featured Books -->
    <section class="featured-section">
        <div class="section-title">
            <h2>Featured Books</h2>
            <p>Hand-picked books just for you</p>
        </div>
        
        <div class="book-grid" id="bookGrid">
            <?php while($book = mysqli_fetch_assoc($featured_result)): ?>
                <div class="book-card">
                    <?php if($book['discount_price']): ?>
                        <span class="book-badge">Sale</span>
                    <?php endif; ?>
                    <div class="book-image">
                        <img src="assets/uploads/books/<?php echo $book['cover_image'] ?? 'default.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($book['title']); ?>">
                    </div>
                    <div class="book-info">
                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                        <div class="book-price">
                            <span class="current-price">
                                <?php echo formatPrice($book['discount_price'] ?? $book['price']); ?>
                            </span>
                            <?php if($book['discount_price']): ?>
                                <span class="old-price"><?php echo formatPrice($book['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="book-actions">
                            <button onclick="addToCart(<?php echo $book['id']; ?>)" class="btn-add-cart">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                            <button onclick="addToWishlist(<?php echo $book['id']; ?>)" class="btn-wishlist">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </section>
    
    <!-- New Arrivals -->
    <section class="new-arrivals-section">
        <div class="section-title">
            <h2>New Arrivals</h2>
            <p>Latest additions to our collection</p>
        </div>
        
        <div class="book-grid">
            <?php while($book = mysqli_fetch_assoc($new_result)): ?>
                <div class="book-card">
                    <div class="book-image">
                        <img src="assets/uploads/books/<?php echo $book['cover_image'] ?? 'default.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($book['title']); ?>">
                    </div>
                    <div class="book-info">
                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                        <div class="book-price">
                            <span class="current-price"><?php echo formatPrice($book['price']); ?></span>
                        </div>
                        <div class="book-actions">
                            <button onclick="addToCart(<?php echo $book['id']; ?>)" class="btn-add-cart">
                                <i class="fas fa-shopping-cart"></i> Add
                            </button>
                            <button onclick="addToWishlist(<?php echo $book['id']; ?>)" class="btn-wishlist">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </section>
    
    <!-- Bestsellers -->
    <section class="bestsellers-section">
        <div class="section-title">
            <h2>Bestsellers</h2>
            <p>Most popular books this month</p>
        </div>
        
        <div class="book-grid">
            <?php while($book = mysqli_fetch_assoc($bestsellers_result)): ?>
                <div class="book-card">
                    <span class="book-badge">Bestseller</span>
                    <div class="book-image">
                        <img src="assets/uploads/books/<?php echo $book['cover_image'] ?? 'default.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($book['title']); ?>">
                    </div>
                    <div class="book-info">
                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                        <div class="book-price">
                            <span class="current-price"><?php echo formatPrice($book['price']); ?></span>
                        </div>
                        <div class="book-actions">
                            <button onclick="addToCart(<?php echo $book['id']; ?>)" class="btn-add-cart">
                                <i class="fas fa-shopping-cart"></i> Add
                            </button>
                            <button onclick="addToWishlist(<?php echo $book['id']; ?>)" class="btn-wishlist">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </section>
    
    <!-- Newsletter Section -->
    <section class="newsletter-section" style="background: var(--light-bg); padding: 60px 0; margin: 40px 0;">
        <div class="container" style="text-align: center;">
            <h2 style="margin-bottom: 20px;">Subscribe to Our Newsletter</h2>
            <p style="margin-bottom: 30px;">Get updates about new books, special offers, and events</p>
            <form action="subscribe.php" method="POST" style="max-width: 500px; margin: 0 auto; display: flex;">
                <input type="email" name="email" placeholder="Enter your email" required 
                       style="flex: 1; padding: 12px; border: none; border-radius: 5px 0 0 5px;">
                <button type="submit" class="btn btn-primary" style="border-radius: 0 5px 5px 0;">
                    Subscribe
                </button>
            </form>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>