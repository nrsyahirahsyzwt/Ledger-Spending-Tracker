# Ledger · Personal Finance Tracker

An analog-themed personal expense tracking application built with PHP and MySQL. Features a clean, technical aesthetic with SVG icons and retro design elements.

Just a little solo project after a while, still learning more!

## Features
- User registration and login with currency preference
- Add, edit, and delete expenses
- Categorize transactions
- Visual spending breakdown with Chart.js
- Monthly budget tracking
- Detailed reports and analysis
- Clean, responsive design with analog/terminal theme
- SVG icons throughout for a consistent technical look

## Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

## Installation
1. Clone this repository to your web directory
2. Create a MySQL database named `spending_tracker`
3. Import the database schema (see below)
4. Configure database connection in `config/database.php`
5. Access the application via your web browser
6. Register a new account and start tracking!

## Database Schema
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    currency VARCHAR(10) DEFAULT '$',
    monthly_budget DECIMAL(10,2) DEFAULT 2000.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    expense_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);