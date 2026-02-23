<?php
if (!isset($_SESSION)) {
    session_start();
}

$userName = $_SESSION['user_name'] ?? 'Guest';
$userCurrency = $_SESSION['user_currency'] ?? '$';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<header class="analog-header">
    <div class="header-content">
        <div class="analog-brand">
            <div class="analog-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="3" y="4" width="18" height="16" rx="2" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 10L12 14L16 10" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8" y1="16" x2="16" y2="16" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="shop-name">
                <h1>LEDGER</h1>
                <div class="sub">analog expense tracker</div>
            </div>
        </div>

        <button class="mobile-menu-btn" onclick="toggleMenu()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 6H20M4 12H20M4 18H20" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </button>

        <nav class="analog-nav" id="mainNav">
            <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="16" height="16" rx="2" stroke="currentColor" stroke-width="2"/>
                        <path d="M8 8H16M8 12H16M8 16H12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span> ledger
            </a>
            <a href="add_expense.php" class="nav-item <?= $current_page == 'add_expense.php' ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V20M4 12H20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span> new entry
            </a>
            <a href="reports.php" class="nav-item <?= $current_page == 'reports.php' ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="16" height="16" rx="2" stroke="currentColor" stroke-width="2"/>
                        <path d="M4 16L8 12L12 16L20 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span> analysis
            </a>
            <a href="profile.php" class="nav-item <?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/>
                        <path d="M4 20V18C4 14.6863 6.68629 12 10 12H14C17.3137 12 20 14.6863 20 18V20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span> settings
            </a>
        </nav>

        <div class="user-section">
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                <div class="user-title">account holder</div>
            </div>
            <!-- Logout Button -->
            <a href="logout.php" class="logout-btn" title="Sign Out">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M15 4H20V20H15M8 8L4 12L8 16M4 12H16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </a>
        </div>
    </div>

    <?php if (isset($showStats) && $showStats): ?>
    <div class="analog-stats-bar">
        <div class="stat-item">
            <div class="stat-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="4" y="6" width="16" height="12" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 12H16M8 16H12" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="stat-details">
                <span class="stat-label">current period</span>
                <span class="stat-value"><?= date('M Y') ?></span>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="12" cy="12" r="8" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M12 8V12L15 15" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="stat-details">
                <span class="stat-label">activity level</span>
                <span class="stat-value">active</span>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="12" cy="12" r="6" stroke="#1a1a1a" stroke-width="2"/>
                    <path d="M8 8L16 16M16 8L8 16" stroke="#1a1a1a" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="stat-details">
                <span class="stat-label">currency</span>
                <span class="stat-value"><?= $userCurrency ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>