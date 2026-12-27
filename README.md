# ICT with Faz: Academy Portal

A web portal for **ICT with Faz**, an A/L ICT academy (teacher MFF. Fazna). The teacher runs the whole academy from one dashboard, and students get their recordings, notes, timetable, online classes and exam results in one place.

**Live site:** https://ictwithfaz.com.lk

![Home page](docs/screenshots/01-home.png)

## Features

**Teacher (admin)**
- Dashboard: students, classes, recordings and notes; classes coming up (with "Live now"); recent exams; students waiting for approval
- Classes, each with its own six-letter join code
- **Recordings** from YouTube or Google Drive, played inside the site, with who watched each one
- **Notes**: Google Drive PDFs, Google Docs/Slides, or typed notes
- **Timetable**: weekly class times, online (Zoom/Google Meet link) or in person (place)
- **Announcements** to a class
- **Exams** with a Google Form or Drive link; enter marks for every student on one page; class average and highest mark
- **Students**: approve sign-ups, block, delete, reset password, remove from a class, see each student's progress

**Student**
- Sign up, wait for approval, join a class with its code
- Dashboard: next class with a **Join online class** button (red while the class is live), continue watching, announcements, upcoming exams
- Each class: recordings, notes, timetable, exams with their own marks, announcements
- My timetable and **My progress** (recordings watched, exam marks, class average, change since the last exam)

**Security**
- Passwords stored with `password_hash` (bcrypt); PDO prepared statements everywhere
- CSRF token on every form; session ID renewed at login
- Login locks for 15 minutes after 8 wrong passwords for one account, with a looser limit per network
- Content Security Policy and other security headers
- Role checks on every page; students only see classes they've joined
- The starting teacher password must be changed at first login
- `.sql` and `.md` files can't be opened from the browser; folder listing is off

## Screenshots

| Teacher dashboard | Class page |
|---|---|
| ![Teacher dashboard](docs/screenshots/03-teacher-dashboard.png) | ![Class page](docs/screenshots/04-teacher-class.png) |
| **Exam marks** | **Student dashboard** |
| ![Exam marks](docs/screenshots/06-exam-marks.png) | ![Student dashboard](docs/screenshots/07-student-dashboard.png) |
| **Student progress** | **On a phone** |
| ![Student progress](docs/screenshots/09-student-progress.png) | ![Phone view](docs/screenshots/10-phone.png) |

The screenshots use made-up sample students.

## Tech
PHP 8, MySQL/MariaDB, HTML, CSS, JavaScript. No framework, no build step.

## Run it on your computer (XAMPP)
1. Copy the folder into `C:\xampp\htdocs\ictwithfaz`.
2. Copy `config.sample.php` to `config.php`. The sample is already set for XAMPP (`root`, no password).
3. Start Apache and MySQL in XAMPP.
4. Open `http://localhost/phpmyadmin`, create a database called `classrec`, and import `database.sql`.
5. Open `http://localhost/ictwithfaz` and log in as `teacher@example.com` with the starting password `StartHere@123`. The site asks you to set a new password.

## Put it live (InfinityFree or any PHP host)
1. Create a hosting account and a MySQL database.
2. Import `database.sql` in phpMyAdmin (only once: importing it again deletes all data).
3. Copy `config.sample.php` to `config.php` and fill in the four database values.
4. Upload everything except `database.sql`, `README.md` and `docs/` into `htdocs`.
5. Log in as the teacher with `StartHere@123` and set a strong new password straight away.
6. After SSL is set up, uncomment the https lines in `.htaccess`.

Files (videos, PDFs) stay on YouTube or Google Drive; the site stores only the links, so free hosting limits don't matter.

## Folder layout
```
admin/              teacher pages
student/            student pages
includes/           database connection, helpers, header and footer
assets/             style.css, app.js, logo and icons
docs/screenshots/   images for this README
config.sample.php   copy to config.php and add your database settings
database.sql        tables and the starting teacher account (no student data)
```

Built by [Fathima Fazila](https://fazz143.github.io).
