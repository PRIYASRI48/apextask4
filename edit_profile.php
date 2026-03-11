<?php
require_once 'config/database.php';
include 'includes/auth.php';

$page_title = 'Edit Profile';
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $address = sanitize($conn, $_POST['address']);
    
    // Handle profile picture upload
    $profile_pic = $user['profile_pic'];
    
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['profile_pic']['type'];
        $file_size = $_FILES['profile_pic']['size'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_error = $_FILES['profile_pic']['error'];
        
        // Validate file
        if(!in_array($file_type, $allowed_types)) {
            $error = "Only JPG, PNG, and GIF files are allowed";
        } elseif($file_size > $max_size) {
            $error = "File size must be less than 5MB";
        } elseif($file_error === 0) {
            // Generate unique filename
            $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = 'assets/uploads/profiles/' . $new_filename;
            
            // Create directory if it doesn't exist
            if(!is_dir('assets/uploads/profiles')) {
                mkdir('assets/uploads/profiles', 0777, true);
            }
            
            if(move_uploaded_file($file_tmp, $upload_path)) {
                // Delete old file if not default
                if($profile_pic != 'default.jpg' && file_exists('assets/uploads/profiles/' . $profile_pic)) {
                    unlink('assets/uploads/profiles/' . $profile_pic);
                }
                $profile_pic = $new_filename;
            } else {
                $error = "Failed to upload file";
            }
        }
    }
    
    // Update database if no errors
    if(empty($error)) {
        $update_sql = "UPDATE users SET full_name = ?, phone = ?, address = ?, profile_pic = ? WHERE id = ?";
        $update_stmt = prepareStatement($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ssssi", $full_name, $phone, $address, $profile_pic, $user_id);
        
        if(mysqli_stmt_execute($update_stmt)) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['profile_pic'] = $profile_pic;
            $success = "Profile updated successfully";
            
            // Refresh user data
            $user['full_name'] = $full_name;
            $user['phone'] = $phone;
            $user['address'] = $address;
            $user['profile_pic'] = $profile_pic;
        } else {
            $error = "Failed to update profile";
        }
        mysqli_stmt_close($update_stmt);
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="form-container" style="max-width: 600px;">
        <h2>Edit Profile</h2>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="assets/uploads/profiles/<?php echo $user['profile_pic'] ?: 'default.jpg'; ?>" 
                 alt="Current Profile Picture" 
                 class="profile-pic-large"
                 onerror="this.src='assets/uploads/profiles/default.jpg'">
        </div>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="username">Username (cannot be changed)</label>
                <input type="text" id="username" class="form-control" 
                       value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="email">Email (cannot be changed)</label>
                <input type="email" id="email" class="form-control" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" 
                       value="<?php echo htmlspecialchars($user['full_name']); ?>">
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control" 
                       value="<?php echo htmlspecialchars($user['phone']); ?>">
            </div>
            
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="profile_pic">Profile Picture</label>
                <input type="file" id="profile_pic" name="profile_pic" class="form-control" accept="image/*">
                <small>Allowed: JPG, PNG, GIF (Max: 5MB)</small>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Update Profile</button>
        </form>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="profile.php" class="btn">View Profile</a>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>