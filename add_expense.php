<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$edit_mode = false;
$expense_data = null;

$userQuery = $conn->prepare("SELECT currency FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();
$currency = $user['currency'] ?? '$';

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $edit_mode = true;
        $expense_data = $result->fetch_assoc();
    }
}

if(isset($_POST['submit'])){
    $title = trim($_POST['title']);
    $amount = floatval($_POST['amount']);
    $category = $_POST['category'];
    $date = $_POST['date'];
    $notes = trim($_POST['notes'] ?? '');
    
    if ($edit_mode && isset($_POST['expense_id'])) {
        $expense_id = intval($_POST['expense_id']);
        $stmt = $conn->prepare("UPDATE expenses SET title=?, amount=?, category=?, expense_date=?, notes=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sdsssii", $title, $amount, $category, $date, $notes, $expense_id, $user_id);
        $redirect_msg = "updated";
    } else {
        $stmt = $conn->prepare("INSERT INTO expenses (user_id, title, amount, category, expense_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsss", $user_id, $title, $amount, $category, $date, $notes);
        $redirect_msg = "added";
    }
    
    if ($stmt->execute()) {
        header("Location: index.php?msg=" . $redirect_msg);
        exit();
    } else {
        $error = "Failed to save entry. Please try again.";
    }
}

$categories = [
    'Essentials',
    'Food & Dining',
    'Transportation', 
    'Entertainment',
    'Shopping',
    'Health',
    'Education',
    'Other'
];

$showStats = false;
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $edit_mode ? 'Edit' : 'Add' ?> Entry - Ledger</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <?php include "includes/header.php"; ?>

    <h1><?= $edit_mode ? 'edit entry' : 'new entry' ?></h1>
    <p class="subtitle"><?= $edit_mode ? 'update' : 'record' ?> a transaction</p>

    <div class="card">
        <?php if (isset($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" onsubmit="return validateExpenseForm(this)">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="expense_id" value="<?= $expense_data['id'] ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>title</label>
                <input type="text" name="title" placeholder="e.g., Groceries, Monthly rent" 
                       value="<?= $edit_mode ? htmlspecialchars($expense_data['title']) : '' ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>amount (<?= $currency ?>)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" 
                           value="<?= $edit_mode ? $expense_data['amount'] : '' ?>" required>
                </div>
                
                <div class="form-group half">
                    <label>date</label>
                    <input type="date" name="date" 
                           value="<?= $edit_mode ? $expense_data['expense_date'] : date('Y-m-d') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>category</label>
                <select name="category" required>
                    <option value="">-- select category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat ?>" 
                            <?= ($edit_mode && $expense_data['category'] == $cat) ? 'selected' : '' ?>>
                            <?= $cat ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>notes (optional)</label>
                <textarea name="notes" placeholder="Add additional details..."><?= $edit_mode ? htmlspecialchars($expense_data['notes'] ?? '') : '' ?></textarea>
            </div>
            
            <div class="btn-group">
                <button type="submit" name="submit" class="btn" style="display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <?= $edit_mode ? 'update' : 'save' ?>
                </button>
                <a href="index.php" class="btn btn-secondary" style="display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 6L6 18M6 6L18 18" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php include "includes/footer.php"; ?>
<script src="assets/js/script.js"></script>
</body>
</html>