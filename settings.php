<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Settings";
$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = '';

// Get user data
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get cycle data
$cycle_data = getCycleData($user_id);

// Get notification settings
$stmt = $conn->prepare("SELECT push_enabled, email_enabled, notification_time FROM notification_settings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notification_settings = $result->fetch_assoc();

if (!$notification_settings) {
    // Default notification settings
    $notification_settings = [
        'push_enabled' => 1,
        'email_enabled' => 0,
        'notification_time' => '09:00:00'
    ];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        // Validation
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        // Check if email already exists (if changed)
        if ($email !== $user['email']) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = "Email already exists";
            }
        }
        
        // Update profile if no errors
        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $user['name'] = $name;
                $user['email'] = $email;
                $success_message = "Profile updated successfully!";
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        }
    } elseif (isset($_POST['update_cycle'])) {
        // Update cycle settings
        $last_period = $_POST['last_period'];
        $cycle_length = $_POST['cycle_length'];
        $period_length = $_POST['period_length'];
        
        // Validation
        if (empty($last_period)) {
            $errors[] = "Last period date is required";
        }
        
        if (empty($cycle_length)) {
            $errors[] = "Cycle length is required";
        }
        
        if (empty($period_length)) {
            $errors[] = "Period length is required";
        }
        
        // Update cycle settings if no errors
        if (empty($errors)) {
            if ($cycle_data) {
                // Update existing settings
                $stmt = $conn->prepare("UPDATE cycle_settings SET last_period = ?, cycle_length = ?, period_length = ? WHERE user_id = ?");
                $stmt->bind_param("siii", $last_period, $cycle_length, $period_length, $user_id);
            } else {
                // Insert new settings
                $stmt = $conn->prepare("INSERT INTO cycle_settings (user_id, last_period, cycle_length, period_length) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isii", $user_id, $last_period, $cycle_length, $period_length);
            }
            
            if ($stmt->execute()) {
                $cycle_data = [
                    'last_period' => $last_period,
                    'cycle_length' => $cycle_length,
                    'period_length' => $period_length
                ];
                $success_message = "Cycle settings updated successfully!";
            } else {
                $errors[] = "Failed to update cycle settings. Please try again.";
            }
        }
    } elseif (isset($_POST['update_notifications'])) {
        // Update notification settings
        $push_enabled = isset($_POST['push_enabled']) ? 1 : 0;
        $email_enabled = isset($_POST['email_enabled']) ? 1 : 0;
        $notification_time = $_POST['notification_time'];
        
        // Update or insert notification settings
        $stmt = $conn->prepare("SELECT id FROM notification_settings WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing settings
            $stmt = $conn->prepare("UPDATE notification_settings SET push_enabled = ?, email_enabled = ?, notification_time = ? WHERE user_id = ?");
            $stmt->bind_param("iisi", $push_enabled, $email_enabled, $notification_time, $user_id);
        } else {
            // Insert new settings
            $stmt = $conn->prepare("INSERT INTO notification_settings (user_id, push_enabled, email_enabled, notification_time) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $user_id, $push_enabled, $email_enabled, $notification_time);
        }
        
        if ($stmt->execute()) {
            $notification_settings = [
                'push_enabled' => $push_enabled,
                'email_enabled' => $email_enabled,
                'notification_time' => $notification_time
            ];
            $success_message = "Notification settings updated successfully!";
        } else {
            $errors[] = "Failed to update notification settings. Please try again.";
        }
    } elseif (isset($_POST['update_password'])) {
        // Update password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validation
        if (empty($current_password)) {
            $errors[] = "Current password is required";
        }
        
        if (empty($new_password)) {
            $errors[] = "New password is required";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
        
        // Verify current password
        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_password = $result->fetch_assoc()['password'];
            
            if (!password_verify($current_password, $user_password)) {
                $errors[] = "Current password is incorrect";
            }
        }
        
        // Update password if no errors
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $success_message = "Password updated successfully!";
            } else {
                $errors[] = "Failed to update password. Please try again.";
            }
        }
    }
}

include_once 'includes/header.php';
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Settings</h1>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab" aria-controls="profile" aria-selected="true">Profile</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="cycle-tab" data-bs-toggle="tab" data-bs-target="#cycle" type="button" role="tab" aria-controls="cycle" aria-selected="false">Cycle Settings</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab" aria-controls="notifications" aria-selected="false">Notifications</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="account-tab" data-bs-toggle="tab" data-bs-target="#account" type="button" role="tab" aria-controls="account" aria-selected="false">Account</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="settingsTabsContent">
                <!-- Profile Tab -->
                <div class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="birth_date" class="form-label">Birth Date</label>
                            <input type="date" class="form-control" id="birth_date" name="birth_date">
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Profile</button>
                    </form>
                </div>
                
                <!-- Cycle Settings Tab -->
                <div class="tab-pane fade" id="cycle" role="tabpanel" aria-labelledby="cycle-tab">
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-3">
                            <label for="last_period" class="form-label">First Day of Last Period</label>
                            <input type="date" class="form-control" id="last_period" name="last_period" value="<?php echo $cycle_data ? $cycle_data['last_period'] : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cycle_length" class="form-label">Average Cycle Length (days)</label>
                            <select class="form-select" id="cycle_length" name="cycle_length" required>
                                <?php for ($i = 21; $i <= 35; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($cycle_data && $cycle_data['cycle_length'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?> days</option>
                                <?php endfor; ?>
                            </select>
                            <div class="form-text">The average cycle length is 28 days, but can range from 21 to 35 days</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="period_length" class="form-label">Average Period Length (days)</label>
                            <select class="form-select" id="period_length" name="period_length" required>
                                <?php for ($i = 2; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($cycle_data && $cycle_data['period_length'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?> days</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <button type="submit" name="update_cycle" class="btn btn-primary">Save Cycle Settings</button>
                    </form>
                </div>
                
                <!-- Notifications Tab -->
                <div class="tab-pane fade" id="notifications" role="tabpanel" aria-labelledby="notifications-tab">
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="push_enabled" name="push_enabled" <?php echo $notification_settings['push_enabled'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="push_enabled">Push Notifications</label>
                            <div class="form-text">Receive notifications on your device</div>
                        </div>
                        
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="email_enabled" name="email_enabled" <?php echo $notification_settings['email_enabled'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="email_enabled">Email Notifications</label>
                            <div class="form-text">Receive notifications via email</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notification_time" class="form-label">Notification Time</label>
                            <select class="form-select" id="notification_time" name="notification_time">
                                <?php 
                                $selected_hour = date('G', strtotime($notification_settings['notification_time']));
                                for ($i = 0; $i < 24; $i++): 
                                    $time_format = $i == 0 ? '12 AM' : ($i < 12 ? $i . ' AM' : ($i == 12 ? '12 PM' : ($i - 12) . ' PM'));
                                ?>
                                    <option value="<?php echo sprintf('%02d:00:00', $i); ?>" <?php echo $selected_hour == $i ? 'selected' : ''; ?>><?php echo $time_format; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <button type="submit" name="update_notifications" class="btn btn-primary">Save Notification Settings</button>
                    </form>
                </div>
                
                <!-- Account Tab -->
                <div class="tab-pane fade" id="account" role="tabpanel" aria-labelledby="account-tab">
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <div class="form-text">Password must be at least 6 characters long</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">Delete Account</button>
                            <button type="submit" name="update_password" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Account Modal -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteAccountModalLabel">Delete Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete your account? This action cannot be undone and all your data will be permanently deleted.</p>
                    <form action="delete_account.php" method="POST">
                        <div class="mb-3">
                            <label for="delete_password" class="form-label">Enter your password to confirm</label>
                            <input type="password" class="form-control" id="delete_password" name="password" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="delete_account_form" class="btn btn-danger">Delete Account</button>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>
