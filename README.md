# Student Academic Portal and Learning Management System

This is a basic PHP and MySQL academic project for a Software Engineering degree proposal. The system helps university students manage courses, daily learning records, assignments, timetable, calendar, documents, announcements, search, and profile information in one centralized web portal.

## Main Features

- Private mode for personal use, with optional user registration/login code retained
- Dashboard with courses, assignments, recent learning records, and announcements
- Course management
- Daily learning record management with course and date filtering
- Assignment tracking with deadline and status
- Weekly timetable
- Monthly calendar using FullCalendar.js
- Smart calendar with Apple Calendar / ICS subscription support
- Document upload, download, and delete
- Announcement viewing and searching
- Search for courses, learning records, and documents
- User profile update and password change

## Technology Stack

- Frontend: HTML5, CSS3, Bootstrap 5, JavaScript, FullCalendar.js
- Backend: PHP
- Database: MySQL
- Server: Apache using XAMPP

## Folder Structure

```text
app/
  footer.php
  header.php
  helpers.php
config/
  database.php
database/
  schema.sql
public/
  assets/css/style.css
  uploads/
  *.php
```

## XAMPP Setup

1. Copy this project folder into your XAMPP `htdocs` folder.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin.
4. Import `database/schema.sql`.
5. Check database settings in `config/database.php`.
6. Open the system in your browser:

```text
http://localhost/student-academic-portal/public/
```

If your folder name is different, replace `student-academic-portal` with your actual folder name.

## Default Database Settings

```php
$host = 'localhost';
$dbName = 'student_academic_portal';
$username = 'root';
$password = '';
```

These settings match the common default XAMPP MySQL setup.

## GitHub Upload

After creating a GitHub repository, run these commands inside the project folder:

```bash
git init
git add .
git commit -m "Initial student academic portal project"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY.git
git push -u origin main
```

Replace `YOUR_USERNAME` and `YOUR_REPOSITORY` with your actual GitHub username and repository name.

## Notes

This project is a complete basic version suitable for academic demonstration. More advanced improvements can include lecturer accounts, admin management, notifications, email reminders, file size validation, and role-based access control.

Private mode is enabled by default through `APP_PRIVATE_MODE` in `config/database.php` and `app/helpers.php`. The app automatically uses the owner account with `user_id = 1`, so you can open the portal directly without logging in.

## Apple Calendar Sync

The Smart Calendar page generates a personal `.ics` subscription link.

1. Open `Calendar`.
2. Click `Add to Apple Calendar`, or copy the subscription URL into Apple Calendar.

The feed includes assignment due dates, weekly timetable classes, and reminder alerts. Assignment reminders trigger 1 day before the due date, while class reminders trigger 30 minutes before the class starts.

For local testing, Apple Calendar can subscribe to the link from the same Mac. If Apple Calendar rejects a `localhost` URL, deploy the project to a public PHP host and subscribe to that public `calendar_feed.php` URL instead. For iPhone syncing, the URL must be reachable from the iPhone.
