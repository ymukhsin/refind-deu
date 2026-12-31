# ReFind — Campus Lost & Found Platform

> "Lost something? ReFind it."

ReFind is a database-driven lost & found web application for Dong-Eui University. Students can report lost or found items, browse and search listings, claim found items, and track the return process — all built with procedural PHP, PDO, and MySQL for the Web Programming 2 course.

## 📸 Screenshots

| Home | Browse listings |
|:---:|:---:|
| ![Home page](docs/screenshots/home.png) | ![Browse listings](docs/screenshots/listings.png) |

![Listing details](docs/screenshots/detail.png)

## ⚡ Quick Info

| | |
|---|---|
| **App URL (XAMPP)** | `http://localhost/refind/public/` |
| **Stack** | PHP 8 (PDO), MySQL / MariaDB, HTML5 + CSS3, XAMPP |
| **Demo user** | `john@example.com` / `password` (also `sarah@`, `david@`, `emma@example.com`) |
| **Admin user** | `admin@refind.com` / `admin123` |
| **Status** | MVP complete — auth, listings, claims, returns, uploads, admin panel |

## 📌 Project Overview

| | |
|---|---|
| **Course** | Web Programming 2 (Course 505514) |
| **Institution** | Dong-Eui University |
| **Instructor** | Prof. Hamdi Abdurhman |

## 👥 Team Members & Roles

| Member | Role |
|---|---|
| Yigitaliev Mukhsinjon | Intro, Database & Auth |
| Yigitalieva Mubina | Claims & Returns |
| Abdumutallibov Muhammadali | Listings Management |
| Nuriddinov Asror | Admin & Moderation |

## 🧱 Tech Stack

- **Backend:** PHP 8 (PDO prepared statements)
- **Database:** MySQL / MariaDB (InnoDB)
- **Frontend:** HTML5, CSS3
- **Environment:** XAMPP (Apache + MySQL)

## ✨ Features

- **Authentication** — register, login, and logout with `password_hash()` / `password_verify()` and session handling.
- **Listings** — report lost or found items with category, location, date, and an optional image; browse, search, and filter.
- **Claims** — claim a found item, then approve or reject claims as the reporter.
- **Returns** — confirm a physical hand-over and track returned/received history.
- **File uploads** — validated JPG/PNG/WEBP images (MIME, extension, size, dimensions, unique filenames).
- **Admin panel** — monitor users, listings, claims, and returns; close listings (admin-only).

## 📁 Project Structure

```text
refind/
├── .gitignore
├── README.md
├── config/
│   ├── config.example.php     # configuration template
│   └── config.php             # local config (gitignored)
├── database/
│   └── schema.sql             # 6-table DDL + seed data
├── includes/
│   ├── auth.php               # session bootstrap + auth helpers
│   ├── db.php                 # PDO connection ($pdo)
│   ├── footer.php             # shared footer
│   └── header.php             # shared header / navigation
└── public/
    ├── index.php              # home / hero
    ├── login.php              # log in
    ├── logout.php             # log out
    ├── register.php           # create account
    ├── listings.php           # browse + search + filter
    ├── view-listing.php       # listing details
    ├── create-listing.php     # report an item (upload)
    ├── edit-listing.php       # edit own listing
    ├── delete-listing.php     # delete own listing (POST)
    ├── close-listing.php      # close own listing (POST)
    ├── create-claim.php       # claim a found item
    ├── my-listings.php        # my listings dashboard
    ├── my-claims.php          # claims I submitted
    ├── received-claims.php    # claims on my listings
    ├── review-claim.php       # approve / reject a claim (POST)
    ├── confirm-return.php     # confirm the return (POST)
    ├── my-returns.php         # return history
    ├── admin.php              # admin panel (role-gated)
    ├── admin-close-listing.php # admin close (POST)
    └── assets/
        ├── css/style.css      # navy / blue theme
        ├── js/                # (reserved)
        └── uploads/           # uploaded images (.gitkeep)
```

## 🗄️ Database Architecture

`schema.sql` defines six normalized InnoDB tables:

| Table | Purpose |
|---|---|
| `users` | Registered users — `role` admin/user, unique email & student ID, hashed passwords |
| `categories` | Item categories (7 seeded) |
| `locations` | Campus locations (4 seeded) |
| `listings` | Lost/found reports linked to a reporter, category, and location |
| `claims` | Ownership claims (unique per listing + claimant) |
| `returns` | Completed hand-overs of claimed items |

Foreign keys use `CASCADE` / `RESTRICT` / `SET NULL`; `claims` enforces a unique `(listing_id, claimant_id)` constraint and `returns` enforces a unique `claim_id`.

## ✅ Prerequisites

- **XAMPP** installed with **Apache** and **MySQL/MariaDB** (PHP 8.0 or newer included) — <https://www.apachefriends.org/>
- A web browser.
- The project folder inside XAMPP's web root, i.e. `C:\xampp\htdocs\refind`.

## 🚀 Local Setup (XAMPP)

### 1. Start XAMPP

Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**. Both status lights should turn green.

> If Apache or MySQL refuses to start, another program may be using port 80 or 3306 (Skype, IIS, another MySQL). Stop it, then start XAMPP again.

### 2. Put the project in `htdocs`

Clone the repository directly into XAMPP's web root:

```bash
git clone https://github.com/ymukhsin/refind-deu.git C:/xampp/htdocs/refind
```

Or download the ZIP from GitHub, extract it, and rename the folder to `refind` so the path becomes `C:\xampp\htdocs\refind`.

### 3. Create `config/config.php`

A fresh clone does **not** include `config/config.php` (it is gitignored so each developer keeps their own credentials). Create it from the template:

- **Windows (Command Prompt / PowerShell):**
  ```bash
  copy config\config.example.php config\config.php
  ```
- **macOS / Linux:**
  ```bash
  cp config/config.example.php config/config.php
  ```

The defaults already match a standard XAMPP install (`localhost`, database `refind`, user `root`, empty password). Only edit `config/config.php` if your MySQL `root` account has a password.

### 4. Create and import the database

1. Open **phpMyAdmin** at <http://localhost/phpmyadmin>.
2. Click the **Import** tab (do not select a database first — the script creates `refind` itself).
3. Click **Choose File**, select `database/schema.sql`, then click **Go** (Import).
4. Wait for the green *"Import has been successfully finished"* message.

Or from a terminal, run this from the project root:

```bash
mysql -u root -p < database/schema.sql
```

This creates the `refind` database, all six tables, and the demo/seed data.

### 5. Open the app

Visit:

```
http://localhost/refind/public/
```

The home page should load. Use **Browse Listings** to see the seeded items, or **Login** to sign in.

### 6. Log in

Use any account from [Demo Accounts](#-demo-accounts-seeded) below — for example `john@example.com` / `password`.

## 🧯 Troubleshooting

| Symptom | Fix |
|---|---|
| `require(config/config.php): failed to open stream` | Step 3 was skipped — copy `config/config.example.php` to `config/config.php`. |
| `Database connection failed. Check your MySQL settings.` | MySQL is not running (start it in XAMPP), or `config/config.php` has wrong `DB_USER` / `DB_PASS`. |
| `Access denied for user 'root'@'localhost'` | Your MySQL `root` has a password — set `DB_PASS` in `config/config.php` to match. |
| `Unknown database 'refind'` | The schema was not imported — repeat step 4. |
| Apache won't start | Port 80 is taken — stop the other program or change Apache's port. |
| MySQL won't start | Port 3306 is taken — stop the other MySQL service or change the port. |
| Directory listing or 404 | The folder must be exactly `C:\xampp\htdocs\refind`, and the URL must end with `/refind/public/`. |
| "Could not save the image" | `public/assets/uploads/` must be writable by Apache; the app creates it automatically on first upload. |

## 🔑 Demo Accounts (seeded)

| Role | Email | Password |
|---|---|---|
| User | `john@example.com` | `password` |
| User | `sarah@example.com` | `password` |
| User | `david@example.com` | `password` |
| User | `emma@example.com` | `password` |
| Admin | `admin@refind.com` | `admin123` |

## 🧭 Quick Walkthrough

After logging in, try the basic flow:

1. **Browse Listings** — the seeded items appear with type, category, location, and status.
2. **Report Item** — create a listing (optional image upload).
3. **Claim This Item** — as a *different* user, open a "Found" listing and submit a claim.
4. **Received Claims** — back on the reporter's account, approve the claim.
5. **Confirm Return** — record the hand-over; the listing becomes *resolved*.
6. **My Listings / My Claims / My Returns** — track everything from the dashboard.
7. **Admin Panel** — log in as `admin@refind.com` to browse users, listings, claims, and returns.

## 📈 Development Progress

- [x] Core scaffolding — directories, config, shared includes
- [x] PDO connection — `includes/db.php`
- [x] Database schema — `database/schema.sql` (6 tables + seed data)
- [x] Authentication — register / login / logout with hashed passwords
- [x] Item listings — report, browse/search, view, edit, delete
- [x] Claims & returns — claim, review, and confirm hand-over
- [x] File uploads — validated image uploads with unique filenames
- [x] Admin panel — role-gated moderation views
