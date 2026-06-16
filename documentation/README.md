# Hospital Management System (HMS)

A comprehensive web-based Hospital Management System built with PHP, MySQL, and Bootstrap. This system manages patient records, doctor schedules, appointments, and medical information efficiently.

## Features

### Admin Features
- ✅ Dashboard with statistics
- ✅ Manage Doctors (Add, Edit, Delete)
- ✅ Manage Patients (Add, Edit, Delete)
- ✅ Manage Appointments
- ✅ Manage Schedules
- ✅ Manage Specialties
- ✅ Generate Reports

### Doctor Features
- ✅ Dashboard with statistics
- ✅ View My Appointments
- ✅ View My Patients
- ✅ Manage My Schedules
- ✅ Mark Appointments Complete
- ✅ Profile Management

### Patient Features
- ✅ Dashboard with statistics
- ✅ Find Doctors
- ✅ Book Appointments
- ✅ View My Appointments
- ✅ View Medical Records
- ✅ Profile Management

## System Requirements

- **Web Server**: Apache with PHP 7.3+
- **Database**: MySQL 5.7+
- **Server Software**: XAMPP (recommended)
- **Browser**: Chrome, Firefox, Safari, Edge (latest versions)
- **OS**: Windows 7, 8, 10, 11 / macOS / Linux

## Hardware Requirements

- **Processor**: Intel Core i3 or higher
- **RAM**: 2 GB minimum (4 GB recommended)
- **Storage**: 40 GB or higher

## Installation Steps

### 1. Setup XAMPP

1. Download and install XAMPP from `https://www.apachefriends.org/`
2. Install in default directory (usually `C:\xampp` on Windows)
3. Start Apache and MySQL services from XAMPP Control Panel

### 2. Create Database

1. Open `http://localhost/phpmyadmin` in your browser
2. Click on "New" to create a new database
3. Enter database name: `edoc`
4. Select UTF-8 collation and create
5. Import the SQL dump:
   - Select the `edoc` database
   - Go to "Import" tab
   - Choose `database/hms_database.sql`
   - Click Import

### 3. Copy Project Files

1. Copy the Hospital Management System folder to `C:\xampp\htdocs\`
2. Rename the folder to `hms` (or keep your preferred name)

### 4. Configure Database Connection

The database configuration is already set in `config/connection.php`:
```php
$servername = "localhost";
$username = "root";
$password = "";
$database = "edoc";
```

If your MySQL has a password, update the `$password` variable.

### 5. Access the Application

Open `http://localhost/hms/` in your browser

## Demo Credentials

### Admin Login
- **Email**: admin@edoc.com
- **Password**: 123

### Doctor Login
- **Email**: doctor@edoc.com
- **Password**: 123

### Patient Login
- **Email**: patient@edoc.com
- **Password**: 123

## Project Structure

```
Hospital Management System/
├── index.php                 # Login & Registration page
├── logout.php                # Logout handler
├── config/
│   └── connection.php        # Database configuration
├── css/
│   └── main.css             # Main stylesheet
├── js/
│   └── validation.js        # Form validation
├── database/
│   └── hms_database.sql     # Database schema
├── admin/
│   ├── dashboard.php        # Admin dashboard
│   ├── doctors.php          # Manage doctors
│   ├── patients.php         # Manage patients
│   ├── appointments.php     # Manage appointments
│   ├── schedules.php        # Manage schedules
│   └── specialties.php      # Manage specialties
├── doctor/
│   ├── dashboard.php        # Doctor dashboard
│   ├── appointments.php     # View appointments
│   ├── patients.php         # View patients
│   └── schedules.php        # Manage schedules
└── patient/
    ├── dashboard.php        # Patient dashboard
    ├── doctors.php          # Find doctors
    ├── appointments.php     # Book appointments
    ├── medical_records.php  # View medical records
    └── profile.php          # User profile
```

## Database Schema

### Main Tables

1. **webuser** - User authentication and type management
2. **admin** - Administrator credentials
3. **doctor** - Doctor information and specialties
4. **patient** - Patient personal and medical information
5. **appointment** - Appointment records
6. **schedule** - Doctor schedules
7. **specialties** - Medical specialties
8. **medical_record** - Patient medical records
9. **billing** - Billing information

## API Endpoints (Core Functions)

### Authentication
- `POST /index.php` - Login user
- `POST /index.php` - Register patient
- `/logout.php` - Logout user

### Admin Operations
- `/admin/doctors.php` - CRUD operations for doctors
- `/admin/patients.php` - CRUD operations for patients
- `/admin/appointments.php` - View/manage appointments
- `/admin/schedules.php` - CRUD operations for schedules

### Doctor Operations
- `/doctor/appointments.php` - View appointments
- `/doctor/patients.php` - View assigned patients
- `/doctor/schedules.php` - Manage schedules

### Patient Operations
- `/patient/doctors.php` - Search doctors
- `/patient/appointments.php` - Book/view appointments
- `/patient/medical_records.php` - View medical records

## Key Features Explained

### User Roles
1. **Admin**: Full system control, manages all users and operations
2. **Doctor**: Manages schedule and views patients
3. **Patient**: Books appointments and views medical records

### Appointment System
- Patients can browse doctor schedules
- Patients can book appointments
- Doctors can confirm appointments
- Admin can manage all appointments

### Medical Records
- Doctors can add medical records for patients
- Patients can view their medical history
- Records include diagnosis, prescription, and notes

### Security Features
- User authentication with role-based access control
- Session management
- SQL prepared statements to prevent SQL injection
- Password hashing capability

## Troubleshooting

### Common Issues

1. **"Connection Failed" Error**
   - Check if MySQL is running
   - Verify database credentials in `config/connection.php`
   - Ensure database `edoc` exists

2. **White Blank Page**
   - Check PHP error logs
   - Enable error reporting in PHP
   - Verify MySQL connection

3. **Login Not Working**
   - Clear browser cookies
   - Check if tables have correct data
   - Verify session is enabled

## Future Enhancements

- Mobile app for patients
- SMS/Email notifications
- Telemedicine video consultation
- AI-based prescription recommendations
- Advanced reporting and analytics
- Insurance integration
- Billing system with payment gateway
- Laboratory management module
- Pharmacy inventory system

## Technologies Used

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.3+
- **Database**: MySQL 5.7+
- **Server**: Apache (via XAMPP)
- **Styling**: Custom CSS with responsive design

## License

This project is for educational purposes. Feel free to modify and distribute.

## Support

For issues or questions, please refer to the code comments or contact the development team.

## Credits

Developed as a comprehensive Hospital Management System project based on real-world healthcare requirements.

---

**Version**: 1.0
**Last Updated**: February 14, 2026

