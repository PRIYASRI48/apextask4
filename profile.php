<?php
require_once 'config/database.php';
include 'includes/auth.php';

$page_title = 'My Profile';
include 'includes/header.php';
?>

<div class="container">
    <div class="profile-container" style="max-width: 800px; margin: 0 auto;">
        <div class="profile-header" style="text-align: center; margin-bottom: 30px;">
            <img src="assets/uploads/profiles/<?php echo $user['profile_pic'] ?: 'default.jpg'; ?>" 
                 alt="Profile Picture" 
                 class="profile-pic-large"
                 onerror="this.src='assets/uploads/profiles/default.jpg'">
            <h2><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h2>
            <p class="text-muted">Member since <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
        </div>
        
        <div class="profile-details" style="background: white; padding: 30px; border-radius: 10px; box-shadow: var(--shadow);">
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 15px; margin-bottom: 20px;">
                <div style="font-weight: bold; color: var(--primary-color);">Username:</div>
                <div><?php echo htmlspecialchars($user['username']); ?></div>
                
                <div style="font-weight: bold; color: var(--primary-color);">Email:</div>
                <div><?php echo htmlspecialchars($user['email']); ?></div>
                
                <div style="font-weight: bold; color: var(--primary-color);">Full Name:</div>
                <div><?php echo htmlspecialchars($user['full_name'] ?: 'Not provided'); ?></div>
                
                <div style="font-weight: bold; color: var(--primary-color);">Phone:</div>
                <div><?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></div>
                
                <div style="font-weight: bold; color: var(--primary-color);">Address:</div>
                <div><?php echo nl2br(htmlspecialchars($user['address'] ?: 'Not provided')); ?></div>
                
                <div style="font-weight: bold; color: var(--primary-color);">Account Type:</div>
                <div>
                    <span class="status-badge <?php echo $user['role']; ?>">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="edit_profile.php" class="btn btn-primary">Edit Profile</a>
                <a href="change_password.php" class="btn btn-secondary">Change Password</a>
                <a href="dashboard.php" class="btn">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>