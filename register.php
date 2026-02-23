<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include "config/database.php";

date_default_timezone_set('Asia/Kuala_Lumpur');

if(isset($_POST['register'])){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $currency = $_POST['currency'] ?? '$';
    $monthly_budget = floatval($_POST['monthly_budget'] ?? 2000);
    
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "Email already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, currency, monthly_budget) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssd", $name, $email, $hashed_password, $currency, $monthly_budget);
            
            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

$currencies = ['$', 'RM', '€', '£', '¥', 'S$'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - Ledger</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="register-container" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; flex-direction: column; padding: 20px 0;">
        <!-- Header with Logo Style -->
        <div class="register-header" style="text-align: center; margin-bottom: 40px; position: relative; animation: fadeIn 0.8s ease;">
            <!-- Main SVG Logo -->
            <svg width="100" height="100" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 20px; filter: drop-shadow(8px 8px 0 #5c4e42); transition: all 0.2s ease;">
                <circle cx="12" cy="8" r="4" stroke="#1a1a1a" stroke-width="2" fill="#f0eae2"/>
                <path d="M4 20V18C4 14.6863 6.68629 12 10 12H14C17.3137 12 20 14.6863 20 18V20" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round" fill="#f0eae2"/>
                <path d="M16 4L20 8M20 4L16 8" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                <circle cx="19" cy="5" r="1.5" fill="#5c4e42"/>
                <circle cx="5" cy="19" r="1.5" fill="#5c4e42"/>
            </svg>
            
            <h1 style="font-size: 62px; margin-bottom: 5px; text-shadow: 5px 5px 0 #b8aa9c, 7px 7px 0 #5c4e42; letter-spacing: 3px; background: linear-gradient(45deg, #1a1a1a, #3a3a3a); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; position: relative; display: inline-block;">
                CREATE ACCOUNT
            </h1>
            
            <!-- Decorative dots -->
            <div style="display: flex; justify-content: center; gap: 15px; margin: 20px 0 10px;">
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #1a1a1a;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #5c4e42;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #8b7a6b;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #b8aa9c;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #d4c9bc;"></span>
            </div>
            
            <div class="subtitle" style="font-size: 16px; letter-spacing: 4px; color: #5c4e42; display: inline-block; font-weight: 600; text-transform: uppercase; background: #f0eae2; padding: 8px 20px; border: 2px solid #1a1a1a; box-shadow: 4px 4px 0 #5c4e42; margin-top: 15px; border-left: none; text-align: center;">
                start tracking your expenses
            </div>
        </div>

        <!-- Register Card -->
        <div class="register-card" style="max-width: 500px; width: 100%; margin: 0 auto; animation: slideUp 0.6s ease;">
            <div class="card" style="padding: 35px 30px;">
                <?php if(isset($error)): ?>
                    <div class="error-message"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>your name</label>
                        <input type="text" name="name" placeholder="e.g., John Smith" required>
                    </div>
                    
                    <div class="form-group">
                        <label>email</label>
                        <input type="email" name="email" placeholder="your@email.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label>password</label>
                        <input type="password" name="password" placeholder="minimum 6 characters" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label>currency</label>
                            <select name="currency">
                                <?php foreach ($currencies as $cur): ?>
                                    <option value="<?= $cur ?>" <?= $cur == '$' ? 'selected' : '' ?>><?= $cur ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group half">
                            <label>monthly budget</label>
                            <input type="number" step="100" name="monthly_budget" value="2000" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="register" class="btn" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V20M4 12H20" stroke="white" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        create account
                    </button>
                </form>
                
                <div class="register-link" style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px dashed #8b7a6b; font-size: 14px; font-family: 'Courier New', monospace;">
                    <span style="color: #5c4e42;">already have an account? </span>
                    <a href="login.php" style="color: #1a1a1a; font-weight: 600; text-decoration: none; border-bottom: 2px solid #1a1a1a; padding-bottom: 2px; transition: all 0.2s ease;">sign in →</a>
                </div>
            </div>
            
            <!-- Decorative Elements -->
            <div style="display: flex; justify-content: center; gap: 10px; margin-top: 25px;">
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #1a1a1a; border: 1px solid #1a1a1a;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #5c4e42; border: 1px solid #1a1a1a;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #8b7a6b; border: 1px solid #1a1a1a;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #b8aa9c; border: 1px solid #1a1a1a;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #d4c9bc; border: 1px solid #1a1a1a;"></span>
            </div>
            
            <div class="register-quote" style="text-align: center; margin-top: 20px; font-size: 11px; color: #8b7a6b; letter-spacing: 2px; font-family: 'Courier New', monospace; text-transform: uppercase;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display: inline; margin: 0 5px;">
                    <path d="M4 8L8 4M20 16L16 20M4 16L8 20M20 8L16 4" stroke="#8b7a6b" stroke-width="2"/>
                </svg>
                join the ledger family
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display: inline; margin: 0 5px;">
                    <path d="M4 8L8 4M20 16L16 20M4 16L8 20M20 8L16 4" stroke="#8b7a6b" stroke-width="2"/>
                </svg>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>
</body>
</html>