<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set('Asia/Kuala_Lumpur');

$showStats = true;
$user_id = $_SESSION['user_id'];

$userQuery = $conn->prepare("SELECT name, currency, monthly_budget FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();

if ($user) {
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_currency'] = $user['currency'] ?? 'RM';
    
    $userName = $user['name'];
    $currency = $user['currency'] ?? 'RM';
    $monthly_budget = $user['monthly_budget'] ?? 2000;
} else {
    $userName = $_SESSION['user_name'] ?? 'User';
    $currency = $_SESSION['user_currency'] ?? 'RM';
    $monthly_budget = 2000;
}

$current_month = date('Y-m');
$month_start = $current_month . '-01';
$month_end = date('Y-m-t');

$expensesQuery = $conn->prepare("
    SELECT id, title, amount, category, expense_date
    FROM expenses 
    WHERE user_id = ? 
    ORDER BY expense_date DESC, id DESC
    LIMIT 10
");
$expensesQuery->bind_param("i", $user_id);
$expensesQuery->execute();
$expenses = $expensesQuery->get_result();

$monthlyQuery = $conn->prepare("
    SELECT 
        COUNT(*) as count,
        SUM(amount) as total,
        AVG(amount) as average,
        MAX(amount) as max,
        MIN(amount) as min
    FROM expenses 
    WHERE user_id = ? 
    AND expense_date BETWEEN ? AND ?
");
$monthlyQuery->bind_param("iss", $user_id, $month_start, $month_end);
$monthlyQuery->execute();
$monthlyData = $monthlyQuery->get_result()->fetch_assoc();

$monthly = is_array($monthlyData) ? $monthlyData : [
    'count' => 0, 'total' => 0, 'average' => 0, 'max' => 0, 'min' => 0
];

$monthly['count']   = $monthly['count']   ?? 0;
$monthly['total']   = $monthly['total']   ?? 0;
$monthly['average'] = $monthly['average'] ?? 0;
$monthly['max']     = $monthly['max']     ?? 0;
$monthly['min']     = $monthly['min']     ?? 0;

$categoryQuery = $conn->prepare("
    SELECT category, SUM(amount) as total
    FROM expenses 
    WHERE user_id = ? 
    GROUP BY category
    ORDER BY total DESC
");
$categoryQuery->bind_param("i", $user_id);
$categoryQuery->execute();
$categories = $categoryQuery->get_result();

$categoryLabels = [];
$categoryTotals = [];

if ($categories && $categories->num_rows > 0) {
    while ($cat = $categories->fetch_assoc()) {
        $categoryLabels[] = $cat['category'];
        $categoryTotals[] = $cat['total'];
    }
    $categories->data_seek(0);
}

$topCategoriesQuery = $conn->prepare("
    SELECT category, SUM(amount) as total
    FROM expenses 
    WHERE user_id = ? 
    GROUP BY category
    ORDER BY total DESC
    LIMIT 3
");
$topCategoriesQuery->bind_param("i", $user_id);
$topCategoriesQuery->execute();
$topCategories = $topCategoriesQuery->get_result()->fetch_all(MYSQLI_ASSOC);

$daysInMonth = date('t');
$dailyAvg = ($monthly['total'] ?? 0) / max($daysInMonth, 1);

$msg = $_GET['msg'] ?? '';
$messages = [
    'added' => 'Entry added successfully.',
    'updated' => 'Entry updated successfully.',
    'deleted' => 'Entry removed successfully.'
];
$message = $messages[$msg] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ledger - Personal Finance Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
    <?php include "includes/header.php"; ?>

    <div class="user-greeting">
        <div class="greeting-text">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1a1a1a" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><path d="M12 6V12L16 14"/>
            </svg>
            Hello <strong><?= htmlspecialchars($userName) ?></strong>! Let's track your expenses
        </div>
        <div class="live-datetime">
            <div class="live-time" id="liveTimeDisplay"><?= date('h:i:s A') ?></div>
            <div class="live-date"><?= date('l · j F Y') ?></div>
            <div class="live-timezone">MALAYSIA TIME · GMT+8</div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="success-message"><?= $message ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>monthly total</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($monthly['total'], 2) ?></p>
            <p class="stat-label"><?= $monthly['count'] ?> transactions</p>
        </div>
        <div class="stat-card">
            <h3>daily average</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($dailyAvg, 2) ?></p>
            <p class="stat-label">per day this month</p>
        </div>
        <div class="stat-card">
            <h3>largest</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($monthly['max'], 2) ?></p>
            <p class="stat-label">highest expense</p>
        </div>
        <div class="stat-card">
            <h3>average</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($monthly['average'], 2) ?></p>
            <p class="stat-label">per transaction</p>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">recent transactions</h2>
                <div style="display: flex; gap: 10px;">
                </div>
            </div>
            
            <?php if ($expenses->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>date</th>
                                <th>title</th>
                                <th>category</th>
                                <th>amount</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $expenses->fetch_assoc()): ?>
                            <tr>
                                <td><?= date('d M', strtotime($row['expense_date'])) ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><span class="category-pill"><?= $row['category'] ?></span></td>
                                <td><strong><?= $currency ?> <?= number_format($row['amount'], 2) ?></strong></td>
                                <td class="action-buttons">
                                    <a href="add_expense.php?edit=<?= $row['id'] ?>" class="btn-small">edit</a>
                                    <a href="delete_expense.php?id=<?= $row['id'] ?>" class="btn-small" onclick="return confirmDelete(event, '<?= htmlspecialchars($row['title']) ?>')">delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state" style="text-align: center; padding: 60px 20px;">
                    <h3>no transactions yet</h3>
                    <p>start tracking your expenses</p>
                    <a href="add_expense.php" class="btn">add first entry</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="right-column">
            <div class="card">
                <h2>breakdown</h2>
                <?php if (!empty($categoryLabels)): ?>
                    <canvas id="expenseChart" style="max-height: 220px; margin-bottom: 20px;"></canvas>
                <?php else: ?>
                    <div class="no-data-box" style="height: 220px; display: flex; align-items: center; justify-content: center; background: #d4c9bc; margin-bottom: 20px;">
                        <p>no data to display</p>
                    </div>
                <?php endif; ?>
                
                <div class="budget-container">
                    <div class="budget-header" style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span class="budget-label">monthly budget</span>
                        <span class="budget-numbers"><?= $currency ?> <?= number_format($monthly['total'], 0) ?> / <?= number_format($monthly_budget, 0) ?></span>
                    </div>
                    <div class="progress-bar" style="height: 10px; background: #eee; border-radius: 5px; overflow: hidden;">
                        <?php 
                        $percentage = min(100, (($monthly['total']) / max($monthly_budget, 1)) * 100);
                        $color = ($percentage >= 100) ? '#ff4444' : (($percentage > 80) ? '#ffbb33' : '#00C851');
                        ?>
                        <div class="progress-fill" style="width: <?= $percentage ?>%; height: 100%; background: <?= $color ?>;"></div>
                    </div>
                </div>
            </div>
            
            <div class="card" style="background: #d4c9bc;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <h3 style="font-size: 14px; margin-bottom: 10px;">top categories</h3>
                        <?php foreach ($topCategories as $cat): ?>
                            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px;">
                                <span><?= htmlspecialchars($cat['category']) ?></span>
                                <span style="font-weight: 600;"><?= $currency ?> <?= number_format($cat['total'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <h3 style="font-size: 14px; margin-bottom: 10px;">summary</h3>
                        <p style="font-size: 13px;">transactions: <strong><?= $monthly['count'] ?></strong></p>
                        <p style="font-size: 13px;">period: <strong><?= date('M Y') ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>
<script src="assets/js/script.js"></script>
<script>
<?php if (!empty($categoryLabels)): ?>
new Chart(document.getElementById('expenseChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($categoryLabels) ?>,
        datasets: [{
            data: <?= json_encode($categoryTotals) ?>,
            backgroundColor: ['#1a1a1a', '#3a3a3a', '#5c4e42', '#8b7a6b', '#b8aa9c', '#d4c9bc'],
            borderWidth: 2,
            borderColor: '#f0eae2'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 11 } } }
        }
    }
});
<?php endif; ?>
</script>
</body>
</html>