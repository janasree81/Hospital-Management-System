# Hospital Management System - Quick Reference Guide

## 📋 Table of Contents

- [File Structure](#file-structure)
- [Login Credentials](#login-credentials)
- [Database Tables](#database-tables)
- [API Endpoints](#api-endpoints)
- [Common Tasks](#common-tasks)
- [Troubleshooting](#troubleshooting)
- [Key Files](#key-files)

---

## 📁 File Structure

```
Hospital Management System/
│
├── 📄 index.php                    ← START HERE (Login page)
├── 📄 logout.php                   
├── 📄 profile.php                  
│
├── 📁 config/
│   └── connection.php              ← Database connection
│
├── 📁 css/
│   └── main.css                    ← All styles
│
├── 📁 js/
│   └── validation.js               ← Form validation
│
├── 📁 database/
│   └── hms_database.sql            ← Import this to database
│
├── 📁 admin/                       ← Admin Panel
│   ├── dashboard.php
│   ├── doctors.php
│   ├── patients.php
│   ├── appointments.php
│   ├── schedules.php
│   ├── specialties.php
│   ├── reports.php
│   └── [edit/delete pages]
│
├── 📁 doctor/                      ← Doctor Panel
│   ├── dashboard.php
│   ├── appointments.php
│   ├── patients.php
│   ├── schedules.php
│   └── [action pages]
│
├── 📁 patient/                     ← Patient Panel
│   ├── dashboard.php
│   ├── doctors.php
│   ├── appointments.php
│   ├── medical_records.php
│   └── [action pages]
│
├── 📄 README.md
├── 📄 SETUP_GUIDE.md
└── 📄 PROJECT_STATUS.md
```

---

## 🔐 Login Credentials

### Admin Account
```
Email:    admin@edoc.com
Password: 123
```

### Doctor Account
```
Email:    doctor@edoc.com
Password: 123
```

### Patient Account
```
Email:    patient@edoc.com
Password: 123
```

---

## 🗄️ Database Tables

### Quick Reference

| Table | Purpose | Key Fields |
|-------|---------|-----------|
| `webuser` | Authentication | email, usertype |
| `admin` | Admin profiles | aid, aname, aemail |
| `doctor` | Doctor info | docid, docname, specialization |
| `patient` | Patient info | pid, pname, pnic, pdob |
| `appointment` | Bookings | appointmentid, pid, docid, status |
| `schedule` | Availability | scheduleid, docid, date, time |
| `medical_record` | Patient history | id, pid, diagnosis, prescription |
| `billing` | Payment info | id, pid, amount, status |
| `specialties` | Medical fields | id, sname |

---

## 🔗 API Endpoints (Routes)

### Admin Routes
```
GET  /admin/dashboard.php              → Dashboard + Stats
GET  /admin/doctors.php                → List & Create Doctors
GET  /admin/edit_doctor.php?id=X       → Edit Doctor Form
GET  /admin/delete_doctor.php?id=X     → Delete Doctor
GET  /admin/patients.php               → List & Create Patients
GET  /admin/edit_patient.php?id=X      → Edit Patient Form
GET  /admin/delete_patient.php?id=X    → Delete Patient
GET  /admin/appointments.php           → List Appointments
GET  /admin/edit_appointment.php?id=X  → Edit Status
GET  /admin/delete_appointment.php?id=X → Delete Appointment
GET  /admin/schedules.php              → List & Create Schedules
GET  /admin/edit_schedule.php?id=X     → Edit Schedule
GET  /admin/delete_schedule.php?id=X   → Delete Schedule
GET  /admin/specialties.php            → View Specialties
GET  /admin/reports.php                → View Reports
```

### Doctor Routes
```
GET  /doctor/dashboard.php             → Dashboard + Stats
GET  /doctor/appointments.php          → List Appointments
GET  /doctor/mark_appointment.php?id=X → Mark Complete
GET  /doctor/patients.php              → List Patients
GET  /doctor/schedules.php             → List & Create Schedules
GET  /doctor/edit_schedule.php?id=X    → Edit Schedule
GET  /doctor/delete_schedule.php?id=X  → Delete Schedule
```

### Patient Routes
```
GET  /patient/dashboard.php            → Dashboard + Profile
GET  /patient/doctors.php              → Browse Doctors
GET  /patient/appointments.php         → Book & List Appointments
GET  /patient/cancel_appointment.php?id=X → Cancel Booking
GET  /patient/medical_records.php      → View Medical History
```

### Common Routes
```
GET  /index.php                        → Login/Register
GET  /logout.php                       → Logout
GET  /profile.php                      → User Profile
```

---

## 📝 Common Tasks

### How to Add a Doctor (as Admin)
1. Login: http://localhost/hms/
2. Navigate to: Admin → Manage Doctors
3. Click: "Add New Doctor"
4. Fill form and submit

### How to Book an Appointment (as Patient)
1. Login: http://localhost/hms/
2. Click: "Find Doctors"
3. Select a doctor
4. Click: "Book Appointment"
5. Choose available time slot

### How to View Appointments (as Doctor)
1. Login: http://localhost/hms/
2. Navigate to: Doctor → Appointments
3. View upcoming appointments
4. Click "Mark Complete" when done

### How to Import Database
1. Open: http://localhost/phpmyadmin/
2. Create database: `edoc`
3. Select `edoc` database
4. Click: Import tab
5. Choose: `database/hms_database.sql`
6. Click: Import

---

## 🔧 Key Files to Remember

| File | Edit For |
|------|----------|
| `config/connection.php` | MySQL credentials |
| `css/main.css` | Change colors/styling |
| `database/hms_database.sql` | Database structure |
| `index.php` | Login page customization |
| `admin/dashboard.php` | Admin dashboard content |
| `doctor/dashboard.php` | Doctor dashboard content |
| `patient/dashboard.php` | Patient dashboard content |

---

## 🎨 CSS Variables (in main.css)

```css
--primary: #1e88e5        /* Button color */
--secondary: #26c6da      /* Accent color */
--success: #43a047        /* Success badge */
--danger: #e53935         /* Danger/Delete button */
--warning: #ffa726        /* Warning badge */
--dark: #333333           /* Dark text */
--light: #f5f5f5          /* Light background */
```

---

## ⚙️ Configuration

### Database Connection (`config/connection.php`)
```php
$servername = "localhost";
$username = "root";
$password = "";           // MySQL password
$database = "edoc";       // Database name
```

### Session Variables After Login
```php
$_SESSION['email']    // User email
$_SESSION['usertype'] // 'a'=admin, 'd'=doctor, 'p'=patient
$_SESSION['name']     // User full name
$_SESSION['docid']    // Doctor ID (if doctor)
$_SESSION['pid']      // Patient ID (if patient)
```

---

## 🚨 Troubleshooting Quick Guide

| Problem | Solution |
|---------|----------|
| "Connection Failed" | Check MySQL is running in XAMPP |
| Blank page | Enable PHP error reporting |
| Login fails | Clear cookies, verify database has demo data |
| 404 Not Found | Check folder name is `hms` |
| Database import fails | Verify `edoc` database exists |
| Buttons not working | Check browser console for JS errors |

### Check Status
- MySQL running? → XAMPP Control Panel, click "Start" MySQL
- Apache running? → XAMPP Control Panel, click "Start" Apache
- Files in place? → Check `C:\xampp\htdocs\hms\`
- Database imported? → Open phpMyAdmin, select `edoc` database

---

## 📊 Session Management

### Login Process
1. User submits email/password on `index.php`
2. System checks `webuser` table for email
3. If found, verifies role-specific table (doctor/patient/admin)
4. Sets session variables
5. Redirects to appropriate dashboard

### Session Verification (on protected pages)
```php
if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'role') {
    header("Location: ../index.php");
    exit;
}
```

### Logout Process
1. Click "Logout" button
2. Redirects to `logout.php`
3. `session_destroy()` is called
4. Redirects to `index.php`

---

## 🔒 Security Features Implemented

- ✅ Prepared statements (prevent SQL injection)
- ✅ htmlspecialchars() (prevent XSS)
- ✅ Session validation (prevent unauthorized access)
- ✅ Role-based access control (RBAC)
- ✅ Input validation

---

## 📱 Responsive Breakpoints

```css
Desktop: >= 1024px
Tablet:  768px - 1023px
Mobile:  < 768px

All pages work on:
- Desktop browsers
- Tablets
- Mobile phones
```

---

## 📚 Important Classes & IDs

### CSS Classes
```css
.btn            /* Button styling */
.btn-primary    /* Primary button (blue) */
.btn-danger     /* Danger button (red) */
.badge          /* Status badge */
.badge.success  /* Success badge (green) */
.badge.danger   /* Danger badge (red) */
.alert          /* Alert message */
.alert-success  /* Success alert */
.alert-danger   /* Danger alert */
.table          /* Table styling */
.card           /* Card container */
.modal          /* Modal/dialog */
```

### HTML IDs
```html
id="addDoctorModal"        <!-- Add doctor modal -->
id="addPatientModal"       <!-- Add patient modal -->
id="addScheduleModal"      <!-- Add schedule modal -->
id="bookAppointmentModal"  <!-- Book appointment modal -->
```

---

## 🖱️ Common JavaScript Functions

```javascript
openModal(modalId)      // Open modal by ID
closeModal(modalId)     // Close modal by ID
bookAppointment(id)     // Book appointment
confirmDelete()         // Confirm deletion
```

---

## 📞 Support

- See `SETUP_GUIDE.md` for installation help
- Check `README.md` for overview
- Review `PROJECT_STATUS.md` for detailed status
- Check file comments for specific function documentation

---

## 🎯 Next Steps

1. ✅ Copy project to `C:\xampp\htdocs\hms\`
2. ✅ Start Apache and MySQL
3. ✅ Create `edoc` database
4. ✅ Import `hms_database.sql`
5. ✅ Open `http://localhost/hms/`
6. ✅ Login with demo credentials
7. ✅ Start exploring!

---

## 📌 Remember

- Always backup your database before making changes
- Update passwords before production use
- Use HTTPS in production
- Enable error logging
- Regular data maintenance

---

**Happy coding! 🚀**

*For more details, refer to the complete documentation files.*

