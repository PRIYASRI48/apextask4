
<?php
require_once 'config/database.php';

$page_title = 'Shopping Cart';
include 'includes/header.php';

$user_id = $_SESSION['user_id'] ?? null;
$session_id = session_id();

// Handle quantity updates
if(isset($_POST['update_cart'])) {
    $cart_id = (int)$_POST['cart_id'];
    $quantity = (int)$_POST['quantity'];
    
    if($quantity > 0) {
        $update_sql = "UPDATE cart SET quantity = ? WHERE id = ?";
        $update_stmt = prepareStatement($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ii", $quantity, $cart_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    }
}

// Handle item removal
if(isset($_GET['remove'])) {
    $cart_id = (int)$_GET['remove'];
    
    $delete_sql = "DELETE FROM cart WHERE id = ?";
    $delete_stmt = prepareStatement($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "i", $cart_id);
    mysqli_stmt_execute($delete_stmt);
    mysqli_stmt_close($delete_stmt);
    
    redirect('cart.php');
}

// Clear cart
if(isset($_GET['clear'])) {
    if($user_id) {
        $clear_sql = "DELETE FROM cart WHERE user_id = ?";
        $clear_stmt = prepareStatement($conn, $clear_sql);
        mysqli_stmt_bind_param($clear_stmt, "i", $user_id);
    } else {
        $clear_sql = "DELETE FROM cart WHERE session_id = ?";
        $clear_stmt = prepareStatement($conn, $clear_sql);
        mysqli_stmt_bind_param($clear_stmt, "s", $session_id);
    }
    mysqli_stmt_execute($clear_stmt);
    mysqli_stmt_close($clear_stmt);
    
    redirect('cart.php');
}

// Get cart items
if($user_id) {
    $cart_sql = "SELECT c.*, b.title, b.author, b.price, b.discount_price, b.cover_image 
                 FROM cart c 
                 JOIN books b ON c.book_id = b.id 
                 WHERE c.user_id = ?";
    $cart_stmt = prepareStatement($conn, $cart_sql);
    mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
} else {
    $cart_sql = "SELECT c.*, b.title, b.author, b.price, b.discount_price, b.cover_image 
                 FROM cart c 
                 JOIN books b ON c.book_id = b.id 
                 WHERE c.session_id = ?";
    $cart_stmt = prepareStatement($conn, $cart_sql);
    mysqli_stmt_bind_param($cart_stmt, "s", $session_id);
}

mysqli_stmt_execute($cart_stmt);
$cart_result = mysqli_stmt_get_result($cart_stmt);

// Calculate totals
$subtotal = 0;
$cart_items = [];
while($item = mysqli_fetch_assoc($cart_result)) {
    $price = $item['discount_price'] ?? $item['price'];
    $item_total = $price * $item['quantity'];
    $subtotal += $item_total;
    $item['item_total'] = $item_total;
    $cart_items[] = $item;
}
mysqli_stmt_close($cart_stmt);

$shipping = 50; // Fixed shipping
$total = $subtotal + $shipping;
?>

<div class="container">
    <h1>Shopping Cart</h1>
    
    <?php if(empty($cart_items)): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 10px;">
            <i class="fas fa-shopping-cart" style="font-size: 5rem; color: #ddd; margin-bottom: 20px;"></i>
            <h3>Your cart is empty</h3>
            <p style="margin: 20px 0;">Looks like you haven't added any books to your cart yet.</p>
            <a href="books.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: var(--shadow);">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <img src="assets/uploads/books/<?php echo $item['cover_image'] ?? 'default-book.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                             style="width: 60px; height: 80px; object-fit: cover;">
                                        <div>
                                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                            <p>by <?php echo htmlspecialchars($item['author']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($item['discount_price']): ?>
                                        <span style="color: var(--secondary-color); font-weight: bold;">
                                            <?php echo formatPrice($item['discount_price']); ?>
                                        </span>
                                        <br>
                                        <span style="text-decoration: line-through; color: #999; font-size: 0.9rem;">
                                            <?php echo formatPrice($item['price']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--secondary-color); font-weight: bold;">
                                            <?php echo formatPrice($item['price']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: flex; align-items: center; gap: 5px;">
                                        <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                               min="1" max="10" style="width: 60px; padding: 5px;">
                                        <button type="submit" name="update_cart" class="btn" style="padding: 5px 10px;">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </form>
                                </td>
                                <td style="font-weight: bold; color: var(--secondary-color);">
                                    <?php echo formatPrice($item['item_total']); ?>
                                </td>
                                <td>
                                    <a href="?remove=<?php echo $item['id']; ?>" class="btn btn-danger" style="padding: 5px 10px;"
                                       onclick="return confirm('Remove this item from cart?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                    <a href="books.php" class="btn btn-secondary">Continue Shopping</a>
                    <a href="?clear=1" class="btn btn-danger" onclick="return confirm('Clear your entire cart?')">
                        Clear Cart
                    </a>
                </div>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: var(--shadow);">
                <h3>Order Summary</h3>
                
                <div style="margin: 20px 0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Shipping:</span>
                        <span><?php echo formatPrice($shipping); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: bold; font-size: 1.2rem;">
                        <span>Total:</span>
                        <span style="color: var(--secondary-color);"><?php echo formatPrice($total); ?></span>
                    </div>
                </div>
                
                <?php if(isLoggedIn()): ?>
                    <a href="checkout.php" class="btn btn-primary" style="width: 100%; padding: 15px;">
                        Proceed to Checkout
                    </a>
                <?php else: ?>
                    <p style="color: #999; margin-bottom: 10px;">Please login to checkout</p>
                    <a href="login.php" class="btn btn-primary" style="width: 100%; padding: 15px;">
                        Login to Checkout
                    </a>
                <?php endif; ?>
                
                <div style="margin-top: 20px; text-align: center;">
                    <p>We accept:</p>
                    <div style="display: flex; justify-content: center; gap: 10px; font-size: 2rem;">
                        <i class="fab fa-cc-visa" style="color: #1a1f71;"></i>
                        <i class="fab fa-cc-mastercard" style="color: #eb001b;"></i>
                        <i class="fab fa-cc-amex" style="color: #2e77bb;"></i>
                        <i class="fab fa-cc-paypal" style="color: #003087;"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>