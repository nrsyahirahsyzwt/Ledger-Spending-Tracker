function toggleMenu() {
    const nav = document.getElementById('mainNav');
    if (nav) {
        nav.classList.toggle('show');
    }
}

document.addEventListener('click', function(event) {
    const nav = document.getElementById('mainNav');
    const menuBtn = document.querySelector('.mobile-menu-btn');
    
    if (nav && menuBtn && nav.classList.contains('show')) {
        if (!nav.contains(event.target) && !menuBtn.contains(event.target)) {
            nav.classList.remove('show');
        }
    }
});

function updateMalaysianClock() {
    const now = new Date();
    
    const timeStr = now.toLocaleTimeString('en-MY', {
        timeZone: 'Asia/Kuala_Lumpur',
        hour12: true,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    
    const dateStr = now.toLocaleDateString('en-MY', {
        timeZone: 'Asia/Kuala_Lumpur',
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    }).replace(/,/g, ' ·');
    
    const clockTime = document.getElementById('clockTime');
    const clockDate = document.getElementById('clockDate');
    const statsClock = document.getElementById('statsClock');
    const liveTimeDisplay = document.getElementById('liveTimeDisplay');
    
    if (clockTime) clockTime.textContent = timeStr;
    if (clockDate) clockDate.textContent = dateStr;
    if (statsClock) statsClock.textContent = timeStr;
    if (liveTimeDisplay) liveTimeDisplay.textContent = timeStr;
}

document.addEventListener('DOMContentLoaded', function() {
    updateMalaysianClock();
    setInterval(updateMalaysianClock, 1000);
    
    const messages = document.querySelectorAll('.success-message, .error-message');
    messages.forEach(function(message) {
        setTimeout(function() {
            message.style.transition = 'opacity 0.4s ease';
            message.style.opacity = '0';
            setTimeout(function() {
                if (message.parentNode) {
                    message.style.display = 'none';
                }
            }, 400);
        }, 5000);
    });

    const currentPage = window.location.pathname.split('/').pop() || 'index.php';
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(function(item) {
        const href = item.getAttribute('href');
        if (href === currentPage) {
            item.classList.add('active');
        }
    });
});

function confirmDelete(event, expenseTitle = '') {
    const message = expenseTitle 
        ? `Remove "${expenseTitle}" from your ledger?`
        : 'Remove this expense from your records?';
    
    if (!confirm(message)) {
        event.preventDefault();
        return false;
    }
    return true;
}

function formatCurrency(amount, currency = '$') {
    return currency + ' ' + parseFloat(amount).toFixed(2);
}

function updateBudgetProgress(spent, budget = 2000) {
    const percentage = Math.min(100, (spent / budget) * 100);
    let status = 'normal';
    let level = 'medium';
    let message = '';
    
    if (percentage > 100) {
        status = 'exceeded';
        level = 'critical';
        message = 'budget exceeded';
    } else if (percentage > 80) {
        status = 'warning';
        level = 'high';
        message = 'approaching limit';
    } else if (percentage > 50) {
        level = 'moderate';
        message = 'on track';
    } else {
        level = 'low';
        message = 'under budget';
    }
    
    return {
        percentage: percentage,
        status: status,
        level: level,
        message: message,
        remaining: budget - spent
    };
}

function validateExpenseForm(form) {
    const title = form.querySelector('[name="title"]')?.value.trim();
    const amount = form.querySelector('[name="amount"]')?.value;
    const date = form.querySelector('[name="date"]')?.value;
    const category = form.querySelector('[name="category"]')?.value;
    
    if (!title) {
        alert('Please enter a title');
        return false;
    }
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount');
        return false;
    }
    
    if (!date) {
        alert('Please select a date');
        return false;
    }
    
    if (!category) {
        alert('Please select a category');
        return false;
    }
    
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const expenseForm = document.querySelector('form[action*="add_expense.php"]');
    if (expenseForm) {
        expenseForm.addEventListener('submit', function(e) {
            if (!validateExpenseForm(this)) {
                e.preventDefault();
            }
        });
    }
});