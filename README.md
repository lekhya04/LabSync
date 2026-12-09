# LabSync — College Lab Scheduling System

LabSync is a web app for managing a college's computer and science labs. Students and staff can see **which labs are free right now** and check any lab's weekly timetable. Lab in-charges can update their lab's timetable and **book free slots** for extra sessions. An administrator manages blocks, labs, in-charges and period timings.

Built with **PHP, MySQL, HTML, CSS and JavaScript**. No framework, and it runs on XAMPP/WAMP.

![Dashboard](docs/screenshots/dashboard.png)

## Features

| For everyone | For lab in-charges | For the administrator |
|---|---|---|
| Live dashboard: how many labs are free in the current period, with a strip for each lab showing its day | Edit the lab's weekly timetable in one grid, with class-name suggestions | Register in-charges (first password = Faculty ID) and reset passwords |
| Availability board for any date, filtered by block or by "free in period N" | Click any free slot on the availability board to **book it for a date** | Add or rename blocks and labs, and set which classes use each lab |
| Weekly timetable for each lab, printable | See and cancel upcoming bookings | View or cancel any booking |
| Directory of lab in-charges with search and tap-to-call | Change mobile number and password | Set the period timings that drive the live status |

**Security:** passwords are stored with `password_hash()`. All queries use prepared statements, and all forms have CSRF tokens. Sessions are role-based (admin / faculty), and all output is escaped.

## Screenshots

| Availability board | Booking a free slot |
|---|---|
| ![Availability](docs/screenshots/availability.png) | ![Booking](docs/screenshots/booking.png) |
| **In-charge timetable editor** | **Admin panel** |
| ![Editor](docs/screenshots/faculty-editor.png) | ![Admin](docs/screenshots/admin.png) |

## Run it locally (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** from the control panel.
2. Copy the `LabSync` folder into `C:\xampp\htdocs\` (on macOS: `/Applications/XAMPP/htdocs/`).
3. Open **http://localhost/phpmyadmin**, go to the **Import** tab, choose `database/labsync.sql` and click **Import**. This creates the `labsync` database with sample data.
4. Open **http://localhost/LabSync/**.

If your MySQL user or password is not the XAMPP default (`root` with an empty password), edit `includes/config.php`.

You can also skip XAMPP and use PHP's built-in server:

```bash
mysql -u root -p < database/labsync.sql
php -S localhost:8000
```

### Demo logins

| Role | Username / Faculty ID | Password |
|---|---|---|
| Administrator | `admin` | `gcet@labs` |
| Lab in-charge (Block 1 · Lab 1) | `FAC101` | `labsync123` |
| Lab in-charge (Block 1 · Lab 3) | `FAC102` | `labsync123` |

Change the admin password from **Admin panel → Account** after the first login.

## Project structure

```
LabSync/
├── index.php          Live dashboard
├── availability.php   Availability board for any date (+ booking)
├── timetable.php      Weekly timetable for each lab
├── directory.php      Lab in-charge directory
├── login.php          Staff sign in (lab in-charge / admin)
├── faculty.php        In-charge workspace: timetable editor, bookings, profile
├── admin.php          Admin panel
├── book.php           Create / cancel bookings
├── logout.php
├── includes/
│   ├── config.php     Database settings
│   ├── db.php         mysqli connection + prepared-statement helpers
│   ├── bootstrap.php  Session, CSRF, auth and scheduling helpers
│   └── layout.php     Page shell, navigation and shared components
├── assets/            style.css, app.js
└── database/
    └── labsync.sql    Schema + sample data
```

## Database

- `blocks`, `labs`: campus blocks and the labs inside them
- `timetable`: weekly slots (`lab_id`, `day_of_week`, `period`, `class_name`). If a slot has no row, the lab is free then.
- `bookings`: one-off bookings of a free slot on a specific date
- `faculty`: lab in-charges (hashed passwords)
- `lab_classes`: class names suggested when editing a lab's timetable
- `periods`: period start and end times
- `admins`: administrator accounts
