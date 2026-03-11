
<?php
require_once 'config/database.php';

$page_title = 'Books';
include 'includes/header.php';

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($conn, $_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 5000;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["b.status = 'active'"];
$params = [];
$types = "";

if ($category) {
    $where_conditions[] = "c.slug = ?";
    $params[] = $category;
    $types .= "s";
}

if ($search) {
    $where_conditions[] = "(b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

if ($min_price > 0) {
    $where_conditions[] = "b.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price < 5000) {
    $where_conditions[] = "b.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM books b 
              LEFT JOIN categories c ON b.category_id = c.id 
              WHERE $where_clause";
              
$count_stmt = prepareStatement($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);
mysqli_stmt_close($count_stmt);

// Determine sort order
switch ($sort) {
    case 'price_low':
        $order_by = "b.price ASC";
        break;
    case 'price_high':
        $order_by = "b.price DESC";
        break;
    case 'popular':
        $order_by = "b.views DESC";
        break;
    case 'newest':
    default:
        $order_by = "b.created_at DESC";
        break;
}

// Get books
$sql = "SELECT b.*, c.name as category_name, c.slug as category_slug 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE $where_clause 
        ORDER BY $order_by 
        LIMIT ? OFFSET ?";

$all_params = array_merge($params, [$limit, $offset]);
$all_types = $types . "ii";

$stmt = prepareStatement($conn, $sql);
mysqli_stmt_bind_param($stmt, $all_types, ...$all_params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Get categories for filter
$categories_sql = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_sql);
?>

<div class="container">
    <div class="filters-section">
        <h3>Filter Books</h3>
        <form method="GET" action="" class="filter-form" id="filterForm">
            <?php if($search): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            <?php endif; ?>
            
            <div class="filter-group">
                <label>Category</label>
                <select name="category" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                        <option value="<?php echo $cat['slug']; ?>" 
                                <?php echo $category == $cat['slug'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Price Range</label>
                <div style="display: flex; gap: 10px;">
                    <input type="number" name="min_price" placeholder="Min" 
                           value="<?php echo $min_price; ?>" class="form-control" min="0">
                    <input type="number" name="max_price" placeholder="Max" 
                           value="<?php echo $max_price; ?>" class="form-control" min="0">
                </div>
            </div>
            
            <div class="filter-group">
                <label>Sort By</label>
                <select name="sort" class="filter-select" onchange="this.form.submit()">
                    <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest</option>
                    <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary">Apply Filters</button>
            </div>
        </form>
    </div>
    
    <div class="books-header" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
        <h2>Books <?php echo $search ? "matching '$search'" : ''; ?></h2>
        <p>Showing <?php echo min($limit, $total_rows); ?> of <?php echo $total_rows; ?> books</p>
    </div>
    
    <div class="book-grid" id="bookGrid">
        <?php if(mysqli_num_rows($result) > 0): ?>
            <?php while($book = mysqli_fetch_assoc($result)): ?>
                <div class="book-card">
                    <?php if($book['discount_price']): ?>
                        <span class="book-badge">Sale</span>
                    <?php endif; ?>
                    <a href="book_details.php?id=<?php echo $book['id']; ?>" class="book-link">
                        <div class="book-image">
                            <img src="assets/uploads/books/<?php echo $book['cover_image'] ?? 'default-book.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($book['title']); ?>">
                        </div>
                        <div class="book-info">
                            <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                            <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                            <p class="book-category"><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></p>
                            <div class="book-price">
                                <span class="current-price">
                                    <?php echo formatPrice($book['discount_price'] ?? $book['price']); ?>
                                </span>
                                <?php if($book['discount_price']): ?>
                                    <span class="old-price"><?php echo formatPrice($book['price']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <div class="book-actions">
                        <button onclick="addToCart(<?php echo $book['id']; ?>)" class="btn-add-cart">
                            <i class="fas fa-shopping-cart"></i> Add to Cart
                        </button>
                        <button onclick="addToWishlist(<?php echo $book['id']; ?>)" class="btn-wishlist">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px;">
                <h3>No books found</h3>
                <p>Try adjusting your filters or search terms</p>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if($total_pages > 1): ?>
        <div id="pagination">
            <ul class="pagination">
                <?php if($page > 1): ?>
                    <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>">&laquo;</a></li>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if($i == $page): ?>
                        <li class="active"><span><?php echo $i; ?></span></li>
                    <?php else: ?>
                        <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a></li>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page+1])); ?>">&raquo;</a></li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>