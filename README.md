# GUVI Internship Project — Register › Login › Profile

## Tech Stack
| Layer | Technology |
|---|---|
| Frontend | HTML5, Bootstrap 5, jQuery AJAX |
| Styling | CSS3 (separate `css/style.css`) |
| Backend | PHP 8+ |
| Auth DB | MySQL (PDO + Prepared Statements) |
| Profile DB | MongoDB (via `mongodb/mongodb` library) |
| Session Store | Redis |

---

## Folder Structure
```
project/
├── assets/
│   └── schema.sql          ← MySQL DDL
├── css/
│   └── style.css
├── js/
│   ├── login.js
│   ├── profile.js
│   └── register.js
├── php/
│   ├── config.php          ← DB connections (MySQL, MongoDB, Redis)
│   ├── login.php
│   ├── profile.php
│   └── register.php
├── index.html              ← Redirects to login or profile
├── login.html
├── profile.html
└── register.html
```

---

## Prerequisites
- PHP 8.1+ with extensions: `pdo_mysql`, `redis` (phpredis), `mongodb`
- MySQL 8+
- MongoDB 6+
- Redis 7+
- Composer

---

## Setup

### 1. Install PHP Dependencies
```bash
composer require mongodb/mongodb
```

### 2. MySQL
```bash
mysql -u root -p < assets/schema.sql
```
Then update `php/config.php`:
```php
define('MYSQL_PASS', 'your_actual_password');
```

### 3. MongoDB
Make sure `mongod` is running on `localhost:27017`.  
The `guvi_profiles` database and `profiles` collection are created automatically.

### 4. Redis
Make sure `redis-server` is running on `localhost:6379`.

### 5. Serve
```bash
# From project root
php -S localhost:8000
```
Then open: http://localhost:8000

---

## Flow
```
Register (register.html)
  └─→ POST /php/register.php
        ├── Validate input
        ├── Store credentials in MySQL (prepared statement)
        └── Create empty profile doc in MongoDB

Login (login.html)
  └─→ POST /php/login.php
        ├── Verify password against MySQL hash
        ├── Generate secure token (random_bytes)
        ├── Store token in Redis: session:<user_id> (TTL 24h)
        └── Return token → saved to localStorage

Profile (profile.html)
  └─→ GET  /php/profile.php  (X-Session-Token header)
        └── Redis validates token → fetch from MongoDB
  └─→ POST /php/profile.php  (X-Session-Token header)
        └── Redis validates token → update MongoDB + MySQL name

Logout
  └─→ DELETE /php/login.php
        └── Delete Redis key → localStorage cleared
```

---

## Key Constraints Met
| Requirement | Implementation |
|---|---|
| Separate HTML / JS / CSS / PHP files | ✅ Fully separate |
| jQuery AJAX only (no form submit) | ✅ All requests via `$.ajax()` |
| Bootstrap forms | ✅ Bootstrap 5 grid & components |
| MySQL with Prepared Statements | ✅ PDO prepared statements everywhere |
| MongoDB for profile details | ✅ `profiles` collection in `guvi_profiles` |
| Session in localStorage (no PHP session) | ✅ Token stored client-side |
| Session validated via Redis | ✅ `session:<user_id>` key checked on every request |