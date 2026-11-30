# ReFind — Campus Lost & Found Platform

> "Lost something? ReFind it."

ReFind is a database-driven lost & found web application for Dong-Eui University. Students can report lost or found items, browse and search listings, claim found items, and track the return process — all built with procedural PHP, PDO, and MySQL for the Web Programming 2 course.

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
| Yigitaliev Mukhsinjon | Backend Lead |
| Yigitalieva Mubina | Database Lead |
| Abdumutallibov Muhammadali | Frontend Lead |
| Nuriddinov Asror | Auth & Security Lead |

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
    ├── admin-close-listing.php# admin close (POST)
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

## 🚀 Local Setup (XAMPP)

1. **Clone into the web root**

   ```bash
   git clone <repository-url> C:/xampp/htdocs/refind
   ```

2. **Create your local config**

   ```bash
   copy config/config.example.php config/config.php
   ```

   Defaults target local XAMPP MySQL (`localhost`, database `refind`, user `root`, empty password).

3. **Import the database** — open `http://localhost/phpmyadmin`, then import `database/schema.sql`. It creates the `refind` database, all six tables, and the seed data.

   Or from a terminal:

   ```bash
   mysql -u root -p < database/schema.sql
   ```

4. **Open the app**

   ```
   http://localhost/refind/public/
   ```

## 🔑 Demo Accounts (seeded)

| Role | Email | Password |
|---|---|---|
| User | `john@example.com` | `password` |
| User | `sarah@example.com` | `password` |
| User | `david@example.com` | `password` |
| User | `emma@example.com` | `password` |
| Admin | `admin@refind.com` | `admin123` |

## 📈 Development Progress

- [x] Core scaffolding — directories, config, shared includes
- [x] PDO connection — `includes/db.php`
- [x] Database schema — `database/schema.sql` (6 tables + seed data)
- [x] Authentication — register / login / logout with hashed passwords
- [x] Item listings — report, browse/search, view, edit, delete
- [x] Claims & returns — claim, review, and confirm hand-over
- [x] File uploads — validated image uploads with unique filenames
- [x] Admin panel — role-gated moderation views
