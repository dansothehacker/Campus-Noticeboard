# 🎓 Campus Notice Board & Event Management System

A full-stack web application built for university campuses to manage notices, events, and RSVPs across departments. Built with PHP, MySQL, and vanilla HTML/CSS/JS.

🌐 **Live Demo:** [campusnoticeboard.infinityfreeapp.com](https://campusnoticeboard.infinityfreeapp.com)

---

## 📸 Screenshots

> _Add your screenshots here by dragging images into this section on GitHub_

| Notice Board | Events Page |
|---|---|
| ![Notice Board](screenshots/noticeboard.png) | ![Events](screenshots/events.png) |

| Login Page | My RSVPs |
|---|---|
| ![Login](screenshots/login.png) | ![RSVPs](screenshots/rsvps.png) |

| Admin Dashboard |
|---|
| ![Admin](screenshots/admin.png) |

---

## ✨ Features

### 👨‍🎓 Students
- Browse and search approved notices by category or department
- View upcoming campus events
- RSVP to events and manage their registrations
- Cancel RSVPs with confirmation prompt
- View past and upcoming RSVP history

### 👨‍🏫 Staff / Lecturers
- Submit notices for admin approval
- Create and submit events for admin approval
- View status of their submitted posts

### 🛡️ Admins
- Approve or reject notices and events
- Manage users — activate, suspend, change roles
- View full audit log of all admin actions
- Pin important notices to the top of the board

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2 |
| Database | MySQL 8 |
| Frontend | HTML5, CSS3, Vanilla JS |
| Server | Apache (XAMPP locally, InfinityFree in production) |
| Fonts | Playfair Display, Source Sans 3 (Google Fonts) |

---

## 🗄️ Database Schema

The database has 8 tables:

- `users` — students, staff, and admins with role-based access
- `departments` — university departments
- `categories` — notice and event categories
- `notices` — campus announcements with approval workflow
- `events` — campus events with capacity and RSVP support
- `rsvps` — student event registrations
- `category_subscriptions` — user notification preferences
- `notification_queue` — email notification queue
- `audit_log` — immutable log of all admin actions

---

## 🚀 Getting Started (Local Setup)

### Prerequisites
- XAMPP (PHP 8.2+ and MySQL)
- Git

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/dansothehacker/campus-noticeboard.git
   ```

2. **Move to your XAMPP htdocs folder**
   ```bash
   mv campus-noticeboard /path/to/xampp/htdocs/campus
   ```

3. **Set up the database**
   - Open phpMyAdmin at `http://localhost/phpmyadmin`
   - Create a new database called `campus_noticeboard`
   - Import `campus_noticeboard_schema.sql`

4. **Configure the database connection**
   ```bash
   cp db.example.php db.php
   ```
   Then open `db.php` and fill in your credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'campus_noticeboard');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

5. **Visit the site**
   ```
   http://localhost/campus
   ```

### Default Test Accounts

| Role | Email | Password |
|---|---|---|
| Admin | admin@university.ac | Admin@1234 |
| Staff | j.chikwanda@university.ac | Staff@1234 |
| Student | d.mwangi@university.ac | Student@1234 |

> ⚠️ Change these passwords immediately in production.

---

## 🔒 Security Features

- bcrypt password hashing
- PDO prepared statements (SQL injection prevention)
- CSRF token protection on all forms
- Role-based access control (student / staff / admin)
- Session regeneration every 30 minutes
- Errors logged silently — never exposed to the browser
- HTTPS enforced via redirect

---

## 📁 Project Structure

```
campus/
├── index.php               # Main notice board
├── events.php              # Events listing
├── event.php               # Single event detail + RSVP
├── my_rsvps.php            # Student RSVP manager
├── login.php               # Login page
├── register.php            # Student registration
├── logout.php              # Session destroy
├── RSVP.php                # RSVP handler
├── db.php                  # Database connection (not in repo)
├── db.example.php          # DB config template
├── security.php            # CSRF + role guard helpers
├── admin/
│   ├── dashboard.php       # Admin overview
│   ├── approve.php         # Approval queue
│   └── manage_users.php    # User management
├── errors/
│   └── 403.php             # Access denied page
└── campus_noticeboard_schema.sql
```

---

## 🤝 Contributing

This is a personal learning project but contributions and suggestions are welcome. Feel free to open an issue or submit a pull request.

---

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

---

## 👤 Author

**Danso** — [@dansothehacker](https://github.com/dansothehacker)

> Built as a first full-stack project — from localhost to live deployment. 🚀
