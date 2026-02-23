<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "config/database.php";

$user_id = $_SESSION['user_id'];
$selected_month = $_GET['month'] ?? date('Y-m');
$month_start = $selected_month . '-01';
$month_end = date('Y-m-t', strtotime($month_start));

$userQuery = $conn->prepare("SELECT currency FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();
$currency = $user['currency'] ?? '$';

$summaryQuery = $conn->prepare("
    SELECT 
        COUNT(*) as transaction_count,
        SUM(amount) as total_spent,
        AVG(amount) as avg_transaction,
        MAX(amount) as max_transaction,
        MIN(amount) as min_transaction
    FROM expenses 
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?
");
$summaryQuery->bind_param("iss", $user_id, $month_start, $month_end);
$summaryQuery->execute();
$summary = $summaryQuery->get_result()->fetch_assoc();

$grand_total = $summary['total_spent'] ?? 0;

$categoryQuery = $conn->prepare("
    SELECT category, COUNT(*) as count, SUM(amount) as total
    FROM expenses 
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?
    GROUP BY category
    ORDER BY total DESC
");
$categoryQuery->bind_param("iss", $user_id, $month_start, $month_end);
$categoryQuery->execute();
$categories = $categoryQuery->get_result();

$dailyQuery = $conn->prepare("
    SELECT expense_date, SUM(amount) as daily_total
    FROM expenses 
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?
    GROUP BY expense_date
    ORDER BY expense_date
");
$dailyQuery->bind_param("iss", $user_id, $month_start, $month_end);
$dailyQuery->execute();
$dailyTotals = $dailyQuery->get_result();

$showStats = true;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Analysis - Ledger</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
    <?php include "includes/header.php"; ?>

    <h1>expense analysis</h1>
    <p class="subtitle">detailed breakdown for <?= date('F Y', strtotime($month_start)) ?></p>

    <!-- Month selector -->
    <div class="card" style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; flex: 1;">
            <div style="flex: 1;">
                <input type="month" name="month" value="<?= $selected_month ?>" style="width: auto;">
            </div>
        </form>

    </div>

    <!-- Summary cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>total spent</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($summary['total_spent'] ?? 0, 2) ?></p>
            <p class="stat-label"><?= date('F Y', strtotime($month_start)) ?></p>
        </div>
        <div class="stat-card">
            <h3>transactions</h3>
            <p class="stat-value"><?= $summary['transaction_count'] ?? 0 ?></p>
            <p class="stat-label">total entries</p>
        </div>
        <div class="stat-card">
            <h3>average</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($summary['avg_transaction'] ?? 0, 2) ?></p>
            <p class="stat-label">per transaction</p>
        </div>
        <div class="stat-card">
            <h3>largest</h3>
            <p class="stat-value"><?= $currency ?> <?= number_format($summary['max_transaction'] ?? 0, 2) ?></p>
            <p class="stat-label">highest expense</p>
        </div>
    </div>

    <!-- Category breakdown and daily chart -->
    <div class="dashboard-grid">
        <div class="card">
            <h2>category breakdown</h2>
            <?php if ($categories->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>category</th>
                                <th>count</th>
                                <th>total</th>
                                <th>% of total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            while ($cat = $categories->fetch_assoc()): 
                                $percentage = $grand_total > 0 ? ($cat['total'] / $grand_total * 100) : 0;
                            ?>
                            <tr>
                                <td><span class="category-pill"><?= htmlspecialchars($cat['category']) ?></span></td>
                                <td><?= $cat['count'] ?></td>
                                <td><?= $currency ?> <?= number_format($cat['total'], 2) ?></td>
                                <td><?= number_format($percentage, 1) ?>%</td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 10px;">
                        <circle cx="12" cy="12" r="8" stroke="#5c4e42" stroke-width="2"/>
                        <path d="M12 8V12L15 15" stroke="#5c4e42" stroke-width="2"/>
                    </svg>
                    <p style="color: #5c4e42;">no entries this month</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>daily pattern</h2>
            <?php if ($dailyTotals->num_rows > 0): ?>
                <canvas id="dailyChart" style="max-height: 300px;"></canvas>
            <?php else: ?>
                <div style="text-align: center; padding: 60px;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 10px;">
                        <rect x="4" y="4" width="16" height="16" rx="2" stroke="#5c4e42" stroke-width="2"/>
                        <path d="M8 8H16M8 12H16M8 16H12" stroke="#5c4e42" stroke-width="2"/>
                    </svg>
                    <p style="color: #5c4e42;">no daily data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Additional Insights -->
    <div class="analog-specials">
        <div class="special-item">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4 16L8 12L12 16L20 8" stroke="#1a1a1a" stroke-width="2"/>
                    <rect x="4" y="4" width="16" height="16" rx="2" stroke="#1a1a1a" stroke-width="2"/>
                </svg>
                <h4 style="margin: 0;">highest day</h4>
            </div>
            <?php

            $dailyTotals->data_seek(0);
            $maxDay = null;
            $maxAmount = 0;
            while ($day = $dailyTotals->fetch_assoc()) {
                if ($day['daily_total'] > $maxAmount) {
                    $maxAmount = $day['daily_total'];
                    $maxDay = $day['expense_date'];
                }
            }
            if ($maxDay):
            ?>
            <p style="font-size: 18px; font-weight: 600;"><?= date('j F', strtotime($maxDay)) ?></p>
            <p><?= $currency ?> <?= number_format($maxAmount, 2) ?></p>
            <?php else: ?>
            <p>no data</p>
            <?php endif; ?>
        </div>
        
        <div class="special-item">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="12" cy="12" r="8" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M12 8V12L15 15" stroke="#1a1a1a" stroke-width="2"/>
                </svg>
                <h4 style="margin: 0;">daily average</h4>
            </div>
            <?php 
            $daysInMonth = date('t', strtotime($month_start));
            $dailyAvg = ($summary['total_spent'] ?? 0) / $daysInMonth;
            ?>
            <p style="font-size: 24px; font-weight: 600;"><?= $currency ?> <?= number_format($dailyAvg, 2) ?></p>
            <p>per day this month</p>
        </div>
        
        <div class="special-item">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4 4H20V20H4V4Z" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 16L16 8M16 16L8 8" stroke="#1a1a1a" stroke-width="2"/>
                </svg>
                <h4 style="margin: 0;">spending level</h4>
            </div>
            <?php

            $budgetQuery = $conn->prepare("SELECT monthly_budget FROM users WHERE id = ?");
            $budgetQuery->bind_param("i", $user_id);
            $budgetQuery->execute();
            $budgetResult = $budgetQuery->get_result();
            $budgetData = $budgetResult->fetch_assoc();
            $monthly_budget = $budgetData['monthly_budget'] ?? 2000;
            
            $percentage = $grand_total > 0 ? min(100, ($grand_total / $monthly_budget) * 100) : 0;
            
            if ($percentage > 80) {
                $level = 'HIGH';
                $desc = 'above average';
                $color = '#7a3e2e';
            } elseif ($percentage > 50) {
                $level = 'MODERATE';
                $desc = 'within range';
                $color = '#8b7a6b';
            } else {
                $level = 'LOW';
                $desc = 'below average';
                $color = '#5c4e42';
            }
            ?>
            <p style="font-size: 20px; font-weight: 600; color: <?= $color ?>;"><?= $level ?></p>
            <p><?= $desc ?> (<?= number_format($percentage, 1) ?>% of budget)</p>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>

<script>
<?php if ($dailyTotals->num_rows > 0): ?>

const dailyLabels = [<?php 
    $dailyTotals->data_seek(0);
    $labels = [];
    while ($day = $dailyTotals->fetch_assoc()) {
        $labels[] = "'" . date('j M', strtotime($day['expense_date'])) . "'";
    }
    echo implode(',', $labels);
?>];

const dailyData = [<?php 
    $dailyTotals->data_seek(0);
    $values = [];
    while ($day = $dailyTotals->fetch_assoc()) {
        $values[] = $day['daily_total'];
    }
    echo implode(',', $values);
?>];

new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: dailyLabels,
        datasets: [{
            label: 'Daily Spending',
            data: dailyData,
            backgroundColor: '#5c4e42',
            borderRadius: 0,
            borderColor: '#1a1a1a',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => '<?= $currency ?> ' + ctx.raw.toFixed(2)
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: value => '<?= $currency ?>' + value,
                    font: { family: 'Courier New' }
                },
                grid: {
                    color: '#b8aa9c',
                    borderColor: '#1a1a1a'
                }
            },
            x: {
                ticks: {
                    font: { family: 'Courier New' }
                },
                grid: {
                    display: false
                }
            }
        }
    }
});
<?php endif; ?>
</script>
</body>
</html>