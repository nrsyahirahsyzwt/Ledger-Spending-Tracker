<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get current user data
$userQuery = $conn->prepare("SELECT name, email, currency, monthly_budget FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();

// Handle form submission
if (isset($_POST['update_settings'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $currency = $_POST['currency'];
    $monthly_budget = floatval($_POST['monthly_budget']);
    
    if (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } else {
        $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkEmail->bind_param("si", $email, $user_id);
        $checkEmail->execute();
        $checkEmail->store_result();
        
        if ($checkEmail->num_rows > 0) {
            $error = "Email already in use by another account.";
        } else {
            $update = $conn->prepare("UPDATE users SET name = ?, email = ?, currency = ?, monthly_budget = ? WHERE id = ?");
            $update->bind_param("sssdi", $name, $email, $currency, $monthly_budget, $user_id);
            
            if ($update->execute()) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_currency'] = $currency;
                $message = "Settings updated successfully.";
                
                // Refresh user data
                $user['name'] = $name;
                $user['email'] = $email;
                $user['currency'] = $currency;
                $user['monthly_budget'] = $monthly_budget;
            } else {
                $error = "Failed to update settings.";
            }
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $passQuery = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $passQuery->bind_param("i", $user_id);
    $passQuery->execute();
    $passResult = $passQuery->get_result();
    $passData = $passResult->fetch_assoc();
    
    if (!password_verify($current, $passData['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $updatePass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updatePass->bind_param("si", $hashed, $user_id);
        
        if ($updatePass->execute()) {
            $message = "Password changed successfully.";
        } else {
            $error = "Failed to change password.";
        }
    }
}

// Handle account deletion
if (isset($_POST['delete_account'])) {
    $confirm_delete = $_POST['confirm_delete'] ?? '';
    
    if ($confirm_delete === 'DELETE') {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete all expenses first
            $deleteExpenses = $conn->prepare("DELETE FROM expenses WHERE user_id = ?");
            $deleteExpenses->bind_param("i", $user_id);
            $deleteExpenses->execute();
            
            // Delete user account
            $deleteUser = $conn->prepare("DELETE FROM users WHERE id = ?");
            $deleteUser->bind_param("i", $user_id);
            $deleteUser->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Destroy session
            session_destroy();
            header("Location: register.php?msg=deleted");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to delete account: " . $e->getMessage();
        }
    } else {
        $error = "Type DELETE to confirm account deletion.";
    }
}

$currencies = ['$', 'RM', '€', '£', '¥', 'S$'];

// Set Malaysian timezone
date_default_timezone_set('Asia/Kuala_Lumpur');
?>

<!DOCTYPE html>
<html>
<head>
    <title>Settings - Ledger</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <?php include "includes/header.php"; ?>

    <!-- Page Header - Only H1 -->
    <div style="margin-bottom: 30px;">
        <h1>settings</h1>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="success-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Settings Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
        <!-- Profile Settings -->
        <div class="card">
            <h2 style="display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="4" y="4" width="16" height="16" rx="2" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 8H16M8 12H16M8 16H12" stroke="#1a1a1a" stroke-width="2"/>
                </svg>
                profile settings
            </h2>
            
            <!-- Subtitle moved inside card -->
            <p class="card-subtitle" style="margin-top: -10px; margin-bottom: 20px; color: #5c4e42; font-family: 'Courier New', monospace; font-size: 13px; border-bottom: 1px dashed #8b7a6b; padding-bottom: 8px;">
                manage your account preferences
            </p>
            
            <form method="POST">
                <div class="form-group">
                    <label>name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label>email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group half">
                        <label>currency</label>
                        <select name="currency">
                            <?php foreach ($currencies as $cur): ?>
                                <option value="<?= $cur ?>" <?= (isset($user['currency']) && $cur == $user['currency']) ? 'selected' : '' ?>><?= $cur ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group half">
                        <label>monthly budget</label>
                        <input type="number" step="100" name="monthly_budget" value="<?= htmlspecialchars($user['monthly_budget'] ?? 2000) ?>" required>
                    </div>
                </div>
                
                <button type="submit" name="update_settings" class="btn" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    update settings
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card">
            <h2 style="display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="5" y="8" width="14" height="10" rx="2" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 8V6C8 3.79086 9.79086 2 12 2C14.2091 2 16 3.79086 16 6V8" stroke="#1a1a1a" stroke-width="2"/>
                </svg>
                change password
            </h2>
            
            <!-- Subtitle for password card -->
            <p class="card-subtitle" style="margin-top: -10px; margin-bottom: 20px; color: #5c4e42; font-family: 'Courier New', monospace; font-size: 13px; border-bottom: 1px dashed #8b7a6b; padding-bottom: 8px;">
                update your login credentials
            </p>
            
            <form method="POST">
                <div class="form-group">
                    <label>current password</label>
                    <input type="password" name="current_password" placeholder="••••••••" required>
                </div>
                
                <div class="form-group">
                    <label>new password</label>
                    <input type="password" name="new_password" placeholder="minimum 6 characters" required>
                </div>
                
                <div class="form-group">
                    <label>confirm new password</label>
                    <input type="password" name="confirm_password" placeholder="re-enter new password" required>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-secondary" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    change password
                </button>
            </form>
        </div>
    </div>

    <!-- Account Statistics -->
    <div class="card" style="margin-top: 25px;">
        <h2 style="display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="4" y="4" width="16" height="16" rx="2" stroke="#1a1a1a" stroke-width="2"/>
                <path d="M4 16L8 12L12 16L20 8" stroke="#1a1a1a" stroke-width="2"/>
            </svg>
            account statistics
        </h2>
        
        <!-- Subtitle for stats card -->
        <p class="card-subtitle" style="margin-top: -10px; margin-bottom: 20px; color: #5c4e42; font-family: 'Courier New', monospace; font-size: 13px; border-bottom: 1px dashed #8b7a6b; padding-bottom: 8px;">
            your activity overview
        </p>
        
        <?php
        $statsQuery = $conn->prepare("
            SELECT 
                COUNT(*) as total_transactions,
                COALESCE(SUM(amount), 0) as total_spent,
                MIN(expense_date) as first_transaction,
                MAX(expense_date) as last_transaction
            FROM expenses 
            WHERE user_id = ?
        ");
        $statsQuery->bind_param("i", $user_id);
        $statsQuery->execute();
        $stats = $statsQuery->get_result()->fetch_assoc();
        
        $catCountQuery = $conn->prepare("SELECT COUNT(DISTINCT category) as cat_count FROM expenses WHERE user_id = ?");
        $catCountQuery->bind_param("i", $user_id);
        $catCountQuery->execute();
        $catCount = $catCountQuery->get_result()->fetch_assoc();
        
        // Get join date
        $joinQuery = $conn->prepare("SELECT created_at FROM users WHERE id = ?");
        $joinQuery->bind_param("i", $user_id);
        $joinQuery->execute();
        $joinResult = $joinQuery->get_result();
        $joinData = $joinResult->fetch_assoc();
        ?>
        
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
            <div>
                <div style="font-size: 11px; color: #5c4e42; text-transform: uppercase; letter-spacing: 1px;">total transactions</div>
                <div style="font-size: 28px; font-weight: 600; color: #1a1a1a; font-family: 'Courier New';"><?= number_format($stats['total_transactions'] ?? 0) ?></div>
            </div>
            <div>
                <div style="font-size: 11px; color: #5c4e42; text-transform: uppercase; letter-spacing: 1px;">total spent</div>
                <div style="font-size: 28px; font-weight: 600; color: #1a1a1a; font-family: 'Courier New';"><?= htmlspecialchars($user['currency'] ?? '$') ?> <?= number_format($stats['total_spent'] ?? 0, 0) ?></div>
            </div>
            <div>
                <div style="font-size: 11px; color: #5c4e42; text-transform: uppercase; letter-spacing: 1px;">categories used</div>
                <div style="font-size: 28px; font-weight: 600; color: #1a1a1a; font-family: 'Courier New';"><?= number_format($catCount['cat_count'] ?? 0) ?></div>
            </div>
            <div>
                <div style="font-size: 11px; color: #5c4e42; text-transform: uppercase; letter-spacing: 1px;">member since</div>
                <div style="font-size: 16px; font-weight: 600; color: #1a1a1a; font-family: 'Courier New'; margin-top: 6px;">
                    <?= $joinData ? date('M Y', strtotime($joinData['created_at'])) : 'N/A' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Danger Zone -->
    <div class="card" style="margin-top: 25px; border-color: #7a3e2e; box-shadow: 8px 8px 0 #7a3e2e;">
        <h2 style="color: #7a3e2e; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 9V13M12 17H12.01M3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12Z" stroke="#7a3e2e" stroke-width="2"/>
            </svg>
            danger zone
        </h2>
        
        <!-- Subtitle for danger zone -->
        <p class="card-subtitle" style="margin-top: -10px; margin-bottom: 20px; color: #7a3e2e; font-family: 'Courier New', monospace; font-size: 13px; border-bottom: 1px dashed #7a3e2e; padding-bottom: 8px;">
            irreversible actions
        </p>
        
        <details style="margin-top: 15px;">
            <summary style="cursor: pointer; color: #7a3e2e; font-weight: 600; font-family: 'Courier New';">delete account</summary>
            
            <div style="margin-top: 20px; padding: 20px; background: #f0eae2; border: 2px solid #7a3e2e;">
                <p style="margin-bottom: 15px; color: #1a1a1a;">This action <strong>cannot</strong> be undone. All your transactions and data will be permanently deleted.</p>
                
                <form method="POST" onsubmit="return confirm('Are you absolutely sure? This cannot be undone.')">
                    <div class="form-group">
                        <label style="color: #7a3e2e;">type DELETE to confirm</label>
                        <input type="text" name="confirm_delete" placeholder="DELETE" style="border-color: #7a3e2e;" required>
                    </div>
                    
                    <button type="submit" name="delete_account" class="btn" style="background: #7a3e2e; box-shadow: 5px 5px 0 #4a2a1f; display: flex; align-items: center; gap: 8px; justify-content: center;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 6H20M6 6V20C6 21.1046 6.89543 22 8 22H16C17.1046 22 18 21.1046 18 20V6" stroke="white" stroke-width="2"/>
                            <path d="M10 11V17M14 11V17" stroke="white" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        permanently delete account
                    </button>
                </form>
            </div>
        </details>
    </div>
</div>

<?php include "includes/footer.php"; ?>
<script src="assets/js/chart.js"></script>
</body>
</html>