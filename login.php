<?php
require_once 'config/database.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if(empty($username) || empty($password)) {
        $error = "Please enter username and password";
    } else {
        // First, check what columns exist in your users table
        $check_sql = "SHOW COLUMNS FROM users";
        $check_result = mysqli_query($conn, $check_sql);
        $columns = [];
        while($column = mysqli_fetch_assoc($check_result)) {
            $columns[] = $column['Field'];
        }
        
        // Debug: Uncomment to see available columns
        // echo "<pre>Available columns: " . print_r($columns, true) . "</pre>";
        
        // Fix the SQL query - remove role_name join if roles table doesn't exist
        // or adjust based on your actual table structure
        $sql = "SELECT * FROM users WHERE username = ? OR email = ? AND status = 'active'";
        
        $stmt = mysqli_prepare($conn, $sql);
        
        if($stmt === false) {
            // If prepare fails, show the error
            die("SQL Error: " . mysqli_error($conn) . "<br>Query: " . $sql);
        }
        
        mysqli_stmt_bind_param($stmt, "ss", $username, $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if($row = mysqli_fetch_assoc($result)) {
            if(password_verify($password, $row['password'])) {
                // Set session variables based on available columns
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['full_name'] = $row['full_name'] ?? $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role'] ?? 'user'; // Default to 'user' if role column doesn't exist
                $_SESSION['profile_pic'] = $row['profile_pic'] ?? 'default.jpg';
                
                // Update last login if column exists
                if(in_array('last_login', $columns)) {
                    $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                    $update_stmt = mysqli_prepare($conn, $update_sql);
                    if($update_stmt) {
                        mysqli_stmt_bind_param($update_stmt, "i", $row['id']);
                        mysqli_stmt_execute($update_stmt);
                        mysqli_stmt_close($update_stmt);
                    }
                }
                
                // Set remember me cookie
                if($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                    // Store token in database if you have a remember_tokens table
                }
                
                // Redirect based on role
                if($_SESSION['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid username or password";
            }
        } else {
            $error = "Invalid username or password";
        }
        mysqli_stmt_close($stmt);
    }
}

$page_title = 'Login';
include 'includes/header.php';
?>

<div class="container">
    <div class="form-container">
        <h2>Login to Your Account</h2>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registration successful! Please login.</div>
        <?php endif; ?>
        
        <?php if(isset($_GET['loggedout'])): ?>
            <div class="alert alert-info">You have been logged out successfully.</div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" id="username" name="username" class="form-control" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center;">
                    <input type="checkbox" name="remember"> Remember Me
                </label>
                <a href="forgot_password.php" style="color: #3498db;">Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>