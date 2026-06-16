# 🔧 HMS Features Status & Setup Guide

## ✅ What's NOT Enabled & How to Enable

The registration system you showed has **7 main modules** but they need **database tables** to work.

---

## 🚀 Quick Setup (1 Step)

**Visit this URL once as admin**:
```
http://localhost/hms/registration/setup_registration_system.php
```

This will:
- ✅ Create all 7 database tables
- ✅ Initialize system settings
- ✅ Set up user query system
- ✅ Enable all registration features

**That's it!** All features will be ready to use.

---

## 📋 Features That Will Be Enabled

### 1. **Online Registration** 
- ✅ URL: `/registration/online_registration.php`
- ✅ Web-based appointment booking
- ✅ Patient information collection
- ✅ Date/time slot selection

### 2. **Kiosk Registration**
- ✅ URL: `/registration/kiosk_registration.php`
- ✅ Self-service terminals
- ✅ Offline support with sync
- ✅ Touch-screen friendly

### 3. **Queue Management**
- ✅ URL: `/registration/queue_management.php`
- ✅ Staff can call patients
- ✅ Real-time queue updates
- ✅ Token number generation
- ✅ Priority handling

### 4. **Queue Display Board**
- ✅ URL: `/registration/queue_display.php`
- ✅ Patient display with current token
- ✅ Next token notification
- ✅ Average wait time

### 5. **Admin Dashboard**
- ✅ URL: `/registration/admin_dashboard.php`
- ✅ Registration statistics
- ✅ Queue analytics
- ✅ Performance metrics

### 6. **Patient Query System** ⭐ NEW
- ✅ URL: `/patient/raise_query.php`
- ✅ Patients submit queries/complaints
- ✅ Track submission history
- ✅ Get updates from admin

### 7. **Doctor Issue Reporting** ⭐ NEW
- ✅ URL: `/doctor/raise_query.php`
- ✅ Report system bugs/issues
- ✅ Feature requests
- ✅ Track issue status

### 8. **Nurse Report System** ⭐ NEW
- ✅ URL: `/nurse/raise_query.php`
- ✅ Patient care concerns
- ✅ Equipment issues
- ✅ Workflow feedback

---

## 📊 Database Tables That Will Be Created

| Table Name | Purpose |
|---|---|
| `queue_management` | Real-time queue tracking |
| `appointment_registrations` | Appointment records |
| `appointment_slots` | Doctor availability |
| `appointment_reminders` | SMS/Email notifications |
| `offline_sync_log` | Sync tracking for kiosks |
| `queue_settings` | System configuration |
| `user_query_submissions` | Patient/Doctor/Nurse queries |

---

## 🎯 How to Verify It's Working

### Test 1: Online Registration
```
1. Go to http://localhost/hms/registration/online_registration.php
2. Fill form and submit
3. Should see confirmation and queue number
```

### Test 2: Patient Query
```
1. Log in as patient
2. Click "📝 Raise Query" button
3. Submit a test query
4. Check submission history
```

### Test 3: Queue Display
```
1. Go to http://localhost/hms/registration/queue_display.php
2. Should show queue board
3. Create test registration and see it in queue
```

### Test 4: Admin Panel
```
1. Log in as admin
2. Visit http://localhost/hms/registration/admin_dashboard.php
3. See registration statistics and queue metrics
```

---

## ⚠️ Important Notes

1. **Setup is One-Time**: You only run the setup page once
2. **Data Persists**: All tables remain after setup
3. **No Data Loss**: Running setup again is safe (skips existing tables)
4. **Admin Only**: Setup page requires admin login

---

## 🔗 Quick Links

| Feature | Link |
|---|---|
| **Setup All Features** (Run This First!) | `http://localhost/hms/registration/setup_registration_system.php` |
| Patient Registration | `http://localhost/hms/registration/online_registration.php` |
| Queue Management | `http://localhost/hms/registration/queue_management.php` |
| Queue Display Board | `http://localhost/hms/registration/queue_display.php` |
| Admin Dashboard | `http://localhost/hms/registration/admin_dashboard.php` |
| Patient Raise Query | `http://localhost/hms/patient/raise_query.php` |
| Doctor Report Issue | `http://localhost/hms/doctor/raise_query.php` |
| Nurse Submit Report | `http://localhost/hms/nurse/raise_query.php` |

---

## ✨ What Happens After Setup

✅ Patients can register for appointments online
✅ Kiosk terminals work for self-service registration
✅ Real-time queue management for staff
✅ Queue display board for waiting patients
✅ Automated SMS/Email reminders (when configured)
✅ Offline sync for kiosk operations
✅ Patients can submit queries/complaints
✅ Doctors can report system issues
✅ Nurses can submit operational reports
✅ Admins can view and manage all submissions

---

## 📞 Support

If any feature doesn't work after setup:
1. Check browser console for errors (F12)
2. Clear browser cache (Ctrl+Shift+Delete)
3. Verify database connection works
4. Check if role-based access is correct (You must be logged in as correct role)

