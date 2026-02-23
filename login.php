<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include "config/database.php";

date_default_timezone_set('Asia/Kuala_Lumpur');

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password, currency FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 1){
        $user = $result->fetch_assoc();

        if(password_verify($password, $user['password'])){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_currency'] = $user['currency'] ?? '$';
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "Email not found.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Ledger</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="login-container" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; flex-direction: column;">
        <!-- Logo Section - Enhanced -->
        <div class="logo-section" style="text-align: center; margin-bottom: 40px; position: relative; animation: fadeIn 0.8s ease;">
            <!-- Main Logo SVG - Bigger and Better -->
            <svg width="120" height="120" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 20px; filter: drop-shadow(8px 8px 0 #5c4e42); transition: all 0.2s ease;">
                <!-- Background ledger -->
                <rect x="2" y="4" width="20" height="16" rx="2" stroke="#1a1a1a" stroke-width="2" fill="#f0eae2"/>
                <!-- Ledger lines -->
                <line x1="6" y1="8" x2="18" y2="8" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                <line x1="6" y1="12" x2="18" y2="12" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                <line x1="6" y1="16" x2="14" y2="16" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                <!-- Arrow down -->
                <path d="M8 10L12 14L16 10" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                <!-- Decorative circles -->
                <circle cx="19" cy="5" r="2" fill="#1a1a1a" stroke="#8b7a6b" stroke-width="1"/>
                <circle cx="5" cy="19" r="2" fill="#1a1a1a" stroke="#8b7a6b" stroke-width="1"/>
                <!-- Additional details -->
                <circle cx="12" cy="2" r="1.5" fill="#5c4e42"/>
                <circle cx="22" cy="12" r="1.5" fill="#5c4e42"/>
            </svg>
            
            <h1 style="font-size: 72px; margin-bottom: 5px; text-shadow: 6px 6px 0 #b8aa9c, 8px 8px 0 #5c4e42; letter-spacing: 4px; background: linear-gradient(45deg, #1a1a1a, #3a3a3a); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; position: relative; display: inline-block; font-family: 'Courier New', monospace;">
                LEDGER
            </h1>
            
            <!-- Subtitle with diamond below -->
            <div style="margin: 15px 0 20px;">
                <div class="subtitle" style="font-size: 16px; letter-spacing: 4px; color: #5c4e42; display: inline-block; font-weight: 600; text-transform: uppercase; background: #f0eae2; padding: 8px 20px; border: 2px solid #1a1a1a; box-shadow: 4px 4px 0 #5c4e42; font-family: 'Courier New', monospace;">
                    analog expense tracker
                </div>
            </div>
            
            <!-- Decorative diamonds - moved BELOW subtitle -->
            <div style="display: flex; justify-content: center; gap: 15px; margin-top: 10px;">
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #1a1a1a; display: inline-block;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #5c4e42; display: inline-block;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #8b7a6b; display: inline-block;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #b8aa9c; display: inline-block;"></span>
                <span style="width: 12px; height: 12px; transform: rotate(45deg); border: 2px solid #1a1a1a; background: #d4c9bc; display: inline-block;"></span>
            </div>
        </div>
        
        <!-- Login Card - Centered -->
        <div class="login-card" style="max-width: 420px; width: 100%; margin: 0 auto; animation: slideUp 0.6s ease;">
            <div class="card" style="padding: 35px 30px;">
                <?php if(isset($error)): ?>
                    <div class="error-message" style="margin-bottom: 25px; text-align: center; font-size: 13px; padding: 14px 20px; background: #e8d5cc; color: #7a3e2e; border: 2px solid #1a1a1a; font-family: 'Courier New', monospace; text-transform: uppercase; letter-spacing: 1px; box-shadow: 5px 5px 0 #5c4e42;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a1a1a; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; font-family: 'Courier New', monospace; border-left: 3px solid #8b7a6b; padding-left: 8px;">email</label>
                        <div class="input-wrapper" style="position: relative;">
                            <input type="email" name="email" placeholder="your@email.com" required style="width: 100%; padding: 16px 20px; border: 2px solid #1a1a1a; background: #f0eae2; font-family: 'Courier New', monospace; font-size: 14px; color: #1a1a1a; box-shadow: 4px 4px 0 #5c4e42 inset;">
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a1a1a; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; font-family: 'Courier New', monospace; border-left: 3px solid #8b7a6b; padding-left: 8px;">password</label>
                        <div class="input-wrapper" style="position: relative;">
                            <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 16px 20px; border: 2px solid #1a1a1a; background: #f0eae2; font-family: 'Courier New', monospace; font-size: 14px; color: #1a1a1a; box-shadow: 4px 4px 0 #5c4e42 inset;">
                        </div>
                    </div>
                    
                    <button type="submit" name="login" class="btn" style="width: 100%; padding: 16px 30px; font-size: 16px; margin-top: 10px; justify-content: center; display: flex; align-items: center; background: #5c4e42; color: #f0eae2; border: 3px solid #1a1a1a; box-shadow: 5px 5px 0 #1a1a1a; font-family: 'Courier New', monospace; text-transform: uppercase; letter-spacing: 2px; cursor: pointer;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-right: 8px;">
                            <path d="M15 4H20V20H15M8 8L4 12L8 16M4 12H16" stroke="white" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        sign in
                    </button>
                </form>
                
                <div class="register-link" style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px dashed #8b7a6b; font-size: 14px; font-family: 'Courier New', monospace;">
                    <span style="color: #5c4e42;">new user? </span>
                    <a href="register.php" style="color: #1a1a1a; font-weight: 600; text-decoration: none; border-bottom: 2px solid #1a1a1a; padding-bottom: 2px;">create account →</a>
                </div>
            </div>
            
            <!-- Decorative Elements -->
            <div style="display: flex; justify-content: center; gap: 10px; margin-top: 25px;">
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #1a1a1a; border: 1px solid #1a1a1a; display: inline-block;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #5c4e42; border: 1px solid #1a1a1a; display: inline-block;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #8b7a6b; border: 1px solid #1a1a1a; display: inline-block;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #b8aa9c; border: 1px solid #1a1a1a; display: inline-block;"></span>
                <span style="width: 8px; height: 8px; transform: rotate(45deg); background: #d4c9bc; border: 1px solid #1a1a1a; display: inline-block;"></span>
            </div>
            
            <div class="login-quote" style="text-align: center; margin-top: 20px; font-size: 11px; color: #8b7a6b; letter-spacing: 2px; font-family: 'Courier New', monospace; text-transform: uppercase;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display: inline; margin: 0 5px;">
                    <path d="M4 8L8 4M20 16L16 20M4 16L8 20M20 8L16 4" stroke="#8b7a6b" stroke-width="2"/>
                </svg>
                track. analyze. repeat.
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