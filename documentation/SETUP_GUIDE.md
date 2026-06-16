# Hospital Management System - Setup Guide

## Quick Start Guide

This document provides step-by-step instructions to install and run the Hospital Management System.

---

## Prerequisites

Before you begin, ensure you have the following installed:

- **XAMPP** (or Apache + MySQL + PHP separately)
- **Web Browser** (Chrome, Firefox, Safari, or Edge)
- **Basic understanding** of PHP and MySQL

## Step 1: Download and Install XAMPP

1. Visit https://www.apachefriends.org/
2. Download the latest version of XAMPP for your operating system
3. Run the installer and follow the installation wizard
4. Accept all default settings during installation
5. Choose installation directory (usually `C:\xampp` on Windows)
6. Complete the installation

## Step 2: Start XAMPP Services

### On Windows:
1. Open XAMPP Control Panel
2. Click "Start" next to **Apache**
3. Click "Start" next to **MySQL**
4. Wait for both services to show as running (green indicators)

### On macOS/Linux:
```bash
sudo /Applications/XAMPP/xamppfiles/bin/xampp start
```

## Step 3: Setup the Database

### Method 1: Using phpMyAdmin (Recommended)

1. Open your browser and go to: `http://localhost/phpmyadmin/`
2. Login with default credentials (username: `root`, password: empty)
3. On the left panel, click "New" to create a new database
4. Enter database name: `edoc`
5. Select UTF-8 collation from the dropdown
6. Click "Create"
7. Select the `edoc` database (click on it in left sidebar)
8. Click on the "Import" tab
9. Click "Choose File" and select `database/hms_database.sql` from the project folder
10. Click "Import"
11. You should see a success message

### Method 2: Using Command Line

```bash
# Open MySQL
mysql -u root -h localhost

# Inside MySQL prompt
CREATE DATABASE edoc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edoc;
SOURCE path/to/hms_database.sql;
EXIT;
```

## Step 4: Copy Project Files

1. Navigate to your XAMPP htdocs folder:
   - **Windows**: `C:\xampp\htdocs\`
   - **macOS**: `/Applications/XAMPP/xamppfiles/htdocs/`
   - **Linux**: `/opt/lampp/htdocs/`

2. Paste the entire "Hospital Management System" folder into htdocs
3. Rename the folder to `hms` (optional but recommended)

## Step 5: Access the Application

1. Open your web browser
2. Go to: `http://localhost/hms/`
3. You should see the login page

## Step 6: Test the Installation

### Admin Login:
- **Email**: admin@edoc.com
- **Password**: 123

### Doctor Login:
- **Email**: doctor@edoc.com
- **Password**: 123

### Patient Login:
- **Email**: patient@edoc.com
- **Password**: 123

---

## Configuration

### Database Configuration

If your MySQL has a password or is running on a different host, update `config/connection.php`:

```php
$servername = "localhost";      // Your server hostname
$username = "root";             // MySQL username
$password = "";                 // MySQL password (leave empty if none)
$database = "edoc";             // Database name
```

### File Permissions

Ensure the project folder has proper permissions:

**Windows**: No special configuration needed

**macOS/Linux**:
```bash
chmod -R 755 /path/to/hms
chmod -R 777 /path/to/hms/uploads  # If uploads folder exists
```

---

## Project Structure

```
Hospital Management System/
├── README.md                    # Project documentation
├── SETUP_GUIDE.md              # This file
├── index.php                   # Login page (starting point)
├── logout.php                  # Logout handler
├── profile.php                 # User profile page
│
├── config/
│   └── connection.php          # Database connection settings
│
├── css/
│   └── main.css               # Main stylesheet
│
├── js/
│   └── validation.js          # Form validation
│
├── database/
│   └── hms_database.sql       # Database schema (import this)
│
├── admin/                      # Admin panel modules
│   ├── dashboard.php          # Admin dashboard
│   ├── doctors.php            # Manage doctors
│   ├── patients.php           # Manage patients
│   ├── appointments.php       # Manage appointments
│   ├── schedules.php          # Manage schedules
│   ├── specialties.php        # View specialties
│   ├── reports.php            # View reports
│   ├── edit_doctor.php        # Edit doctor (action page)
│   ├── delete_doctor.php      # Delete doctor (action page)
│   ├── edit_patient.php       # Edit patient (action page)
│   ├── delete_patient.php     # Delete patient (action page)
│   ├── edit_appointment.php   # Edit appointment (action page)
│   ├── delete_appointment.php # Delete appointment (action page)
│   ├── edit_schedule.php      # Edit schedule (action page)
│   └── delete_schedule.php    # Delete schedule (action page)
│
├── doctor/                     # Doctor panel modules
│   ├── dashboard.php          # Doctor dashboard
│   ├── appointments.php       # View appointments
│   ├── patients.php           # View patients
│   ├── schedules.php          # Manage schedules
│   ├── mark_appointment.php   # Mark appointment complete (action page)
│   ├── edit_schedule.php      # Edit schedule (action page)
│   └── delete_schedule.php    # Delete schedule (action page)
│
└── patient/                    # Patient panel modules
    ├── dashboard.php          # Patient dashboard
    ├── doctors.php            # Find/list doctors
    ├── appointments.php       # Book/manage appointments
    ├── medical_records.php    # View medical records
    └── cancel_appointment.php # Cancel appointment (action page)
```

---

## Troubleshooting

### Issue: "Connection Failed" Error

**Solution:**
1. Verify MySQL service is running in XAMPP Control Panel
2. Check database credentials in `config/connection.php`
3. Ensure database `edoc` exists and has tables
4. Check MySQL port (default: 3306)

### Issue: Blank White Page

**Solution:**
1. Check PHP error logs in XAMPP
2. Enable error reporting in PHP configuration
3. Verify internet connectivity for any external resources
4. Check file permissions (chmod 755)

### Issue: Login Not Working

**Solution:**
1. Clear browser cookies and cache
2. Verify credentials in database (check `webuser` table)
3. Check that demo data was imported correctly
4. Verify session is enabled in PHP

### Issue: 404 Not Found

**Solution:**
1. Verify folder name in htdocs (should be `hms` or what you named it)
2. Check URL matches your folder name: `http://localhost/hms/`
3. Verify all files are in correct subdirectories
4. Check Apache is running and configured correctly

### Issue: Database Import Failed

**Solution:**
1. Verify database `edoc` is created and selected
2. Check file size (should be < 100KB)
3. Verify SQL file is not corrupted
4. Try importing from MySQL command line instead
5. Check character encoding is UTF-8

---

## Security Notes

⚠️ **Important Security Considerations:**

1. **Change default passwords** - Update demo user passwords before production
2. **Enable HTTPS** - Use SSL/TLS in production environments
3. **Hash passwords** - Implement bcrypt or similar for password hashing
4. **Input validation** - All user inputs are validated (can be enhanced)
5. **CSRF protection** - Not currently implemented (add tokens)
6. **Rate limiting** - Implement to prevent brute force attacks

---

## Default Database Credentials

The system comes with sample data. Update these before going live:

### Admin Account
- Email: admin@edoc.com
- Password: 123

### Doctor Account
- Email: doctor@edoc.com
- Password: 123

### Patient Account
- Email: patient@edoc.com
- Password: 123

---

## Database Tables Overview

### webuser
Stores authentication data for all users
```sql
email (VARCHAR, PRIMARY KEY)
usertype (CHAR - 'a'=admin, 'd'=doctor, 'p'=patient)
```

### admin
Administrator profiles
```sql
aid (INT, PRIMARY KEY)
aname (VARCHAR)
aemail (VARCHAR, UNIQUE)
apassword (VARCHAR)
```

### doctor
Doctor profiles
```sql
docid (INT, PRIMARY KEY, AUTO_INCREMENT)
docname (VARCHAR)
docemail (VARCHAR, UNIQUE)
docpassword (VARCHAR)
doctitle (VARCHAR)
doctel (VARCHAR)
specialization (VARCHAR)
docnic (VARCHAR)
docstatus (INT - 1=active, 0=inactive)
```

### patient
Patient profiles
```sql
pid (INT, PRIMARY KEY, AUTO_INCREMENT)
pname (VARCHAR)
pemail (VARCHAR, UNIQUE)
ppassword (VARCHAR)
pnic (VARCHAR)
pphone (VARCHAR)
pdob (DATE)
padress (VARCHAR)
pstatus (INT - 1=active, 0=inactive)
```

### appointment
Appointment records
```sql
appointmentid (INT, PRIMARY KEY, AUTO_INCREMENT)
pid (INT, FOREIGN KEY -> patient)
docid (INT, FOREIGN KEY -> doctor)
scheduleid (INT, FOREIGN KEY -> schedule)
apponum (VARCHAR)
appstatus (VARCHAR - Pending/Confirmed/Cancelled/Completed)
```

### schedule
Doctor schedules
```sql
scheduleid (INT, PRIMARY KEY, AUTO_INCREMENT)
docid (INT, FOREIGN KEY -> doctor)
doctitle (VARCHAR)
scheduledate (DATE)
scheduletime (TIME)
nop (INT - number of patients)
schedstatus (INT - 1=active, 0=inactive)
```

### medical_record
Patient medical records
```sql
id (INT, PRIMARY KEY, AUTO_INCREMENT)
pid (INT, FOREIGN KEY -> patient)
docid (INT, FOREIGN KEY -> doctor)
date (DATE)
diagnosis (TEXT)
prescription (TEXT)
notes (TEXT)
```

### billing
Billing information
```sql
id (INT, PRIMARY KEY, AUTO_INCREMENT)
pid (INT, FOREIGN KEY -> patient)
docid (INT, FOREIGN KEY -> doctor)
appointmentid (INT, FOREIGN KEY -> appointment)
amount (DECIMAL)
status (VARCHAR)
date (DATE)
```

### specialties
Medical specialties
```sql
id (INT, PRIMARY KEY, AUTO_INCREMENT)
sname (VARCHAR, UNIQUE)
```

---

## Features by User Role

### Admin Features
- View dashboard with system statistics
- Create, read, update, delete doctors
- Create, read, update, delete patients
- View and manage appointments
- Create, read, update, delete schedules
- View medical specialties
- Generate system reports

### Doctor Features
- View personal dashboard
- View all appointments
- Mark appointments as complete
- View list of patients
- Create, read, update, delete personal schedules
- Access medical records

### Patient Features
- View personal dashboard
- Find and browse available doctors
- Book appointments with available schedules
- View booking history
- Cancel appointments
- View medical records

---

## Common Tasks

### How to Add a New Doctor
1. Login as admin
2. Go to "Manage Doctors"
3. Click "Add New Doctor" button
4. Fill in the form with doctor details
5. Select specialization from dropdown
6. Click "Add Doctor"

### How to Book an Appointment (Patient)
1. Login as patient
2. Go to "Find Doctors"
3. Select a doctor to book with
4. Go to "Book Appointment"
5. Select available schedule
6. Click "Book" and confirm

### How to Create a Schedule (Doctor)
1. Login as doctor
2. Go to "My Schedules"
3. Click "Add Schedule"
4. Fill in date, time, and patient slots
5. Click "Add Schedule"

---

## Performance Tips

- Clean up old appointment records periodically
- Optimize database indexes for large datasets
- Use pagination for large data lists
- Cache frequently accessed data
- Monitor database query performance

---

## Support and Documentation

For more information:
- See [README.md](README.md) for project overview
- Check code comments in PHP files
- Review database schema in [database/hms_database.sql](database/hms_database.sql)

---

## Getting Help

If you encounter issues:

1. Check the Troubleshooting section above
2. Review error messages carefully
3. Check Apache/MySQL logs in XAMPP
4. Verify all files are in correct locations
5. Ensure database is properly imported

---

**Last Updated**: February 14, 2026
**Version**: 1.0
**Developed for**: Hospital Management System
