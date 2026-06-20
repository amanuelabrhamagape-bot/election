# INTL-VOTE — International National Online Voting System

Enterprise-grade government election platform built with **HTML5**, **Tailwind CSS**, **JavaScript**, **PHP**, and **MySQLi**.

## Features

- Secure voter registration with biometric simulation, OTP, CAPTCHA, and AI fraud detection
- Multi-factor authentication, session management, and login monitoring
- Encrypted voting with blockchain-style transaction hashes and digital receipts
- Real-time results, analytics, and Chart.js visualizations
- Admin panel with RBAC, voter approval, election management, and security center
- WCAG accessibility, dark/light mode, multilingual support, AI chatbot
- International observer portal and public API

## Requirements

- PHP 8.1+
- MySQL 5.7+ / MariaDB
- Apache (XAMPP recommended)
- Extensions: mysqli, openssl, fileinfo, json

## Installation (XAMPP)

1. Place project in `C:\xampp\htdocs\Election`
2. Start **Apache** and **MySQL** in XAMPP Control Panel
3. Import database:
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Import `database/election_db.sql`
4. Configure `includes/config.php` if needed (default: root/no password)
5. Visit: **http://localhost/Election/**

## Default Credentials

| Role | Username/Email | Password |
|------|----------------|----------|
| Admin | `superadmin` | `password` |
| Observer | `observer@election-monitor.org` | `password` |

## Project Structure

```
Election/
├── index.php, register.php, login.php, vote.php, results.php ...
├── admin/           # Admin dashboard
├── api/             # REST endpoints (results)
├── assets/          # CSS, JS, images
├── includes/        # Config, auth, bootstrap
├── security/        # Security & fraud detection
├── database/        # SQL schema
├── uploads/         # Voter documents
├── logs/            # Audit & email simulation logs
└── backups/         # System backups
```

## Voting Flow

1. **Register** → OTP verification → Admin approval
2. **Login** → MFA OTP → Dashboard
3. **Biometric verification** → **Vote** → Encrypted ballot + receipt
4. View **Live Results**

## Security Notes (Production)

- Change `ENCRYPTION_KEY` and `VOTE_ENCRYPTION_KEY` in `config.php`
- Enable HTTPS and set `session.cookie_secure = 1`
- Use strong database credentials
- Configure real SMTP/SMS providers
- Conduct professional security audit before live elections

## License

Government election system — deployment subject to national electoral regulations.
