# Simple Auth (PHP)

Modern, minimal PHP authentication starter with login, signup, and a styled dashboard. Uses MySQL (mysqli), sessions, and a glassmorphism UI.

## Features
- Signup with email + hashed password (`password_hash`)
- Login with redirect to dashboard and session storage
- Flash messages (auto-hide success on login)
- Task list on dashboard (add, mark done, delete)
- Responsive, modern CSS with background image

## Requirements
- PHP 8.x (CLI server works)
- MySQL 5.7+/MariaDB
- Windows PowerShell (commands below)

## Setup
1. Create `.env` in the project root:
   ```env
   DB_HOST=localhost
   DB_USER=your_user
   DB_PASS=your_password
   DB_NAME=simple_auth
   ```
2. Create the database and tables (first run will auto-create `users`; `tasks` can be created manually):
   ```sql
   CREATE DATABASE IF NOT EXISTS simple_auth CHARACTER SET utf8mb4;
   USE simple_auth;
   -- Users table (auto-created by app if missing)
   CREATE TABLE IF NOT EXISTS users (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     email VARCHAR(255) NOT NULL UNIQUE,
     password_hash VARCHAR(255) NOT NULL,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   ) ENGINE=InnoDB;

   -- Tasks table
   CREATE TABLE IF NOT EXISTS tasks (
     id INT AUTO_INCREMENT PRIMARY KEY,
     user_id INT NOT NULL,
     title VARCHAR(255) NOT NULL,
     is_done TINYINT(1) DEFAULT 0,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
   ) ENGINE=InnoDB;
   ```

## Run
```powershell
cd D:\simple-auth
php -S localhost:8000
```
Open:
- `http://localhost:8000/register.php` — sign up (stores to DB, then redirects)
- `http://localhost:8000/login.php` — log in (redirects to dashboard)
- `http://localhost:8000/dashboard.php` — task board

## Project Structure
```
config.php       # DB connection + session_start()
login.php        # Auth + redirect to dashboard
register.php     # Signup + redirect to login with flash
dashboard.php    # Welcome, stats, add/complete/delete tasks
logout.php       # Destroy session
styles.css       # Global theme + layout
```

## Notes
- Keep `.env` out of Git (already ignored).
- Passwords are stored with `password_hash` and verified with `password_verify`.
- If your existing users table uses a different password column, login auto-detects common names (e.g., `password_hash`, `password`).

## Deploy to GitHub
```powershell
cd D:\simple-auth
git init
git add .
git commit -m "Initial commit: simple-auth"
git remote add origin https://github.com/<your-username>/simple-auth.git
git branch -M main
git push -u origin main
```

## Customize
- Background image: change in `styles.css` `body { background: ... url('...') }`.
- Theme colors: edit CSS variables in `:root`.
