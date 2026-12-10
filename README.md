<div align="center">
  <h1>FenoBenleKal</h1>
  <p><strong>Private Anonymous Messaging Web App for Closed Groups</strong></p>
  <p>
    <img src="https://img.shields.io/badge/PHP-8.0+-111114?style=for-the-badge&labelColor=17171c&logo=php&logoColor=e11d48" alt="PHP 8+" />
    <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-111114?style=for-the-badge&labelColor=17171c&logo=mysql&logoColor=f4f4f6" alt="MySQL PDO" />
    <img src="https://img.shields.io/badge/UI-Noir%20Minimal-111114?style=for-the-badge&labelColor=17171c" alt="Noir Minimal UI" />
    <a href="./LICENSE">
      <img src="https://img.shields.io/badge/License-MIT-e11d48?style=for-the-badge&labelColor=111114" alt="MIT License" />
    </a>
  </p>
</div>

---

**FenoBenleKal (Benle Kal)** is a lightweight, privacy-focused anonymous messaging web application designed for closed communities such as classrooms, friend circles, and small teams—built with zero frontend framework bloat and a crisp **Noir Minimal** interface.

---

## Highlights

- **Strict Message Privacy**: Members can only read anonymous messages sent *to* them and messages they have personally sent; messages addressed to other users are never publicly exposed.
- **Single-Screen User Console**: Left pane with an unread-badged Inbox and live-searchable member directory; right pane for composing private messages (with character counter and `Ctrl+Enter` shortcut) and tracking sent notes.
- **Single-Screen Admin Console**: Summary KPI counters, tabbed Users / Messages views, modal user creation & editing, automatic access-code generation with one-click copy, unified search, moderation deletion, and admin code rotation.
- **Security & Reliability**:
  - PDO prepared statements (`utf8mb4`)
  - CSRF token protection on mutations & logout
  - Session fixation hardening & login brute-force rate limiting
  - Post-Redirect-Get (PRG) form flow with flash toasts
  - Full UTF-8 / Turkish character handling and zero Bootstrap/framework overhead

---

## Prerequisites

- **PHP 8.0+** (`pdo_mysql`, `mbstring`)
- **MySQL 5.7+** or **MariaDB 10.3+**
- Apache, Nginx, or PHP's built-in development server (`php -S`)

---

## Installation

1. Clone the repository into your web server root:
   ```bash
   git clone https://github.com/fenokingtr/FenoBenleKal.git
   cd FenoBenleKal
   ```
2. Import the database schema:
   ```bash
   mysql -u root -p < database.sql
   ```
3. Configure database credentials in `config.php` or via environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Sign in with the default admin access code `admin123`, then immediately update it via the top bar's **Admin Code** button.

### Upgrading from an Older Schema
If migrating from an earlier version, add the soft-delete and read-status columns to `messages`:

```sql
ALTER TABLE messages
  ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message,
  ADD COLUMN deleted_by_sender TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read,
  ADD COLUMN deleted_by_receiver TINYINT(1) NOT NULL DEFAULT 0 AFTER deleted_by_sender;
```

---

## Project Structure

```text
FenoBenleKal/
├── config.php              # PDO MySQL connection & application constants
├── database.sql            # utf8mb4 schema & default admin seed
├── index.php               # Access-code login screen
├── logout.php              # CSRF-protected logout handler
├── includes/
│   ├── bootstrap.php       # Sessions, CSRF, flash toasts, rate-limiting & helpers
│   └── layout.php          # Shared HTML shell, toast & footer partials
├── assets/
│   ├── css/app.css         # Noir Minimal design system
│   └── js/app.js           # Live search, char counter, modals & clipboard copy
├── user/
│   └── index.php           # Single-screen member console
└── admin/
    └── index.php           # Tabbed administrator dashboard
```

---

## License

MIT License — see [LICENSE](./LICENSE) for details.

---

<div align="center">
  <sub>Built by <a href="https://github.com/fenokingtr"><strong>Bedrettin Kökcü (FenoKingTR)</strong></a> · <a href="https://fenokingtr.xyz">fenokingtr.xyz</a></sub>
</div>
