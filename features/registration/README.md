# 🏥 Unified Digital Registration & Appointment Scheduler

## Quick Start Guide

Welcome to the Hospital Management System's **Unified Digital Registration & Appointment Scheduler** - a comprehensive solution for managing patient registrations, appointments, and queue operations.

---

## 📌 What's Included

This system provides:
- ✅ **Online Registration**: Web-based appointment booking
- ✅ **Kiosk Registration**: Self-service terminals with offline support
- ✅ **Queue Management**: Real-time digital queue with tokens
- ✅ **Staff Interface**: One-click queue control
- ✅ **Patient Display Board**: Real-time queue status
- ✅ **Appointment Scheduler**: Doctor availability management
- ✅ **Automated Reminders**: SMS, Email, and In-app notifications
- ✅ **Offline Sync**: Seamless online/offline operation
- ✅ **Analytics & Reporting**: Comprehensive statistics

---

## 🚀 Getting Started

### Step 1: Database Setup
The system requires the following tables. Run this SQL to create them:

```bash
# Import the schema file
mysql -u root edoc < database/registration_queue_schema.sql

# Or manually create tables (see REGISTRATION_SYSTEM.md)
```

**Tables Created**:
- `queue_management` - Real-time queue tracking
- `appointment_registrations` - Registration records
- `appointment_slots` - Doctor availability
- `payment_records` - Payment tracking
- `appointment_reminders` - Notification scheduling
- `offline_sync_log` - Sync tracking
- `queue_settings` - System configuration

### Step 2: Access the System

**For Patients**:
```
Online Registration: /registration/online_registration.php
Kiosk Terminal: /registration/kiosk_registration.php
```

**For Staff**:
```
Queue Management: /registration/queue_management.php
Queue Display: /registration/queue_display.php
```

**For Admins**:
```
Admin Dashboard: /registration/admin_dashboard.php
```

### Step 3: Create Initial Appointment Slots
Use the Admin Dashboard to create appointment slots for doctors:
1. Select Doctor
2. Set Date Range
3. Select Time Slots (09:00, 10:00, etc.)
4. Click "Create Slots"

---

## 📱 System Features

### 1. Online Registration
**URL**: `/registration/online_registration.php`

**User Flow**:
1. Patient fills personal information form
2. Selects appointment date/time/department
3. Chooses payment method
4. Submits registration
5. Receives queue token (e.g., APT-20260215-0001)
6. Views confirmation page

**Captured Data**:
- Personal: Name, Email, Phone, DOB, Gender, Address
- Medical: Department, Doctor preference, Reason
- Payment: Method, Amount (Rs. 25)

### 2. Kiosk Registration
**URL**: `/registration/kiosk_registration.php`

**Features**:
- ✅ No login required (public access)
- ✅ **Offline Mode**: Works without internet
- ✅ LocalStorage caching for offline registrations
- ✅ Auto-sync when online
- ✅ Large touch-friendly interface
- ✅ Queue token printing support

**Offline Workflow**:
```
Registration → Saved locally → Token generated
       ↓
   [When Online] → Auto-sync → Confirmation
```

### 3. Queue Management (Staff)
**URL**: `/registration/queue_management.php`

**Staff Controls**:
- 📢 **Call Next Patient**: Automatically calls the next patient
- ⏭️ **Skip/Defer**: Postpone patient to end of queue
- ✓ **Mark Completed**: Patient has been seen
- ✗ **Mark No-Show**: Patient didn't appear
- 📊 **View Statistics**: Live queue metrics

**Department Filtering**: Filter by department to manage multiple queues

### 4. Real-Time Queue Display
**URL**: `/registration/queue_display.php`

**Displayed Information**:
- Current patient being served (highlighted)
- Queue list with token numbers
- Real-time statistics
- Average wait times
- No-show rate

**Best For**: Large display screens in hospital waiting areas

### 5. Admin Dashboard
**URL**: `/registration/admin_dashboard.php`

**Admin Features**:
- 📊 Today's statistics (Appointments, Completed, No-show, Waiting)
- 📅 Create appointment slots in bulk
- 📋 View recent registrations
- 🏥 Department-wise statistics
- 📈 Analytics and KPIs

---

## 🔌 API Reference

### Queue API
```php
// Get current queue
GET /registration/queue_api.php?action=get_queue&department=General

// Call next patient
POST /registration/queue_api.php?action=call_next
    department=General, counter_number=1

// Get statistics
GET /registration/queue_api.php?action=get_statistics&department=General

// Mark patient complete
POST /registration/queue_api.php?action=complete_patient
    queue_id=5

// Mark patient no-show
POST /registration/queue_api.php?action=no_show
    queue_id=5
```

### Appointment Scheduler API
```php
// Get available slots
GET /registration/appointment_scheduler_api.php?action=get_available_slots
    &doctor_id=5&date=2026-02-20

// Create slots
POST /registration/appointment_scheduler_api.php?action=create_slots
    doctor_id=5, start_date=2026-02-15, end_date=2026-02-28
    time_slots[]=09:00, time_slots[]=10:00

// Get doctor schedule
GET /registration/appointment_scheduler_api.php?action=get_doctor_schedule
    &doctor_id=5&date=2026-02-15
```

### Notification API
```php
// Send reminder
POST /registration/notification_api.php?action=send_reminder
    registration_id=10, patient_id=5, reminder_type=sms

// Schedule all pending
POST /registration/notification_api.php?action=schedule_all

// Get stats
GET /registration/notification_api.php?action=stats&range=7 days
```

### Offline Sync API
```php
// Save offline registration
POST /registration/offline_sync_api.php?action=save_offline
    {registration_data}

// Sync registrations
POST /registration/offline_sync_api.php?action=sync_registrations
    {registrations: [], device_id: "device_123"}
```

---

## 📊 Sample Data

### Generate Test Queue Using Admin Dashboard:

**Step 1**: Create more slots
- Doctor: Dr. Ahmed (from dropdown)
- Start Date: 2026-02-15
- End Date: 2026-02-20
- Select all time slots
- Click "Create Slots"

**Step 2**: Register patients
- Use Online Registration or Kiosk
- Select created dates/times
- Complete registration

**Step 3**: Manage Queue
- Open Queue Management
- View registered patients
- Click "Call Next Patient"
- Observe token number appearing
- Mark as Completed or No-Show

---

## 🧮 Configuration

### Queue Settings Per Department

Edit `queue_settings` table:
```sql
UPDATE queue_settings SET
    max_queue_length = 50,
    avg_appointment_duration = 30,
    waiting_time_limit = 120,
    send_sms_reminder = 1,
    sms_reminder_minutes = 15
WHERE department = 'Cardiology';
```

### Key Settings
| Setting | Default | Description |
|---------|---------|------------|
| `max_queue_length` | 50 | Max patients per day |
| `avg_appointment_duration` | 30 | Minutes per patient |
| `waiting_time_limit` | 120 | Max acceptable wait (min) |
| `sms_reminder_minutes` | 15 | Send SMS before appointment |
| `queue_reset_time` | 08:00 | Daily reset time |

---

## 🔐 Security

The system includes:
- ✅ SQL injection prevention (prepared statements)
- ✅ Session validation for staff/admin
- ✅ Audit trail of all queue movements
- ✅ Data validation on all inputs
- ✅ Role-based access control

---

## 📈 Analytics & Reports

### Access Queue Analytics

**API Endpoint**:
```php
GET /registration/queue_api.php?action=get_history
    &start_date=2026-01-15&end_date=2026-02-15&department=Cardiology
```

**Metrics Available**:
- Total patients processed
- Completion rate
- No-show rate
- Average wait time
- Average service time
- Peak hours analysis

---

## 🚨 Common Tasks

### Create Appointment Slots
1. Go to `/registration/admin_dashboard.php`
2. Fill form:
   - Select Doctor
   - Set Date Range
   - Select Times (check boxes)
   - Set Duration (30 min default)
3. Click "Create Slots"
4. Confirm: Slots created successfully

### Handle Patient Who Didn't Show Up
1. Open `/registration/queue_management.php`
2. Patient's token is displayed
3. Click "Mark as No-Show"
4. Automatically calls next patient

### View Queue Statistics
1. Open `/registration/queue_display.php` (for patient display)
2. Or use Admin Dashboard for detailed stats
3. Or call API: `queue_api.php?action=get_statistics`

### Send Appointment Reminder
1. Go to Admin Dashboard
2. Use API: 
```php
POST /registration/notification_api.php?action=send_reminder
    registration_id=5, patient_id=101, reminder_type=sms
```

### Export Queue Report
```php
// Use helper function in registration_helpers.php
exportQueueDataToCSV('2026-01-15', '2026-02-15', 'queue_report.csv');
```

---

## 📋 File Structure

```
registration/
├── online_registration.php          # Patient online booking
├── kiosk_registration.php           # Public kiosk interface
├── registration_confirmation.php    # Confirmation page
├── queue_management.php             # Staff queue control
├── queue_display.php                # Patient queue display
├── admin_dashboard.php              # Admin management
├── queue_api.php                    # Queue APIs
├── appointment_scheduler_api.php    # Scheduler APIs
├── notification_api.php             # Notification system
├── offline_sync_api.php             # Sync APIs
├── registration_helpers.php         # Helper functions
├── REGISTRATION_SYSTEM.md           # Full documentation
└── README.md                        # This file
```

---

## 🆘 Troubleshooting

### Issue: "Connection refused" when creating slots
**Solution**: Ensure database connection is properly configured in `../config/connection.php`

### Issue: Offline mode not working on kiosk
**Solution**: 
- Check browser LocalStorage support
- Ensure browser cache is not disabled
- Check browser console for errors (F12 → Console)

### Issue: Reminders not sending
**Solution**:
- Check SMS gateway configuration (set up Twilio API)
- Verify phone numbers are in correct format
- Check `appointment_reminders` table for failed entries
- Verify email settings if using email reminders

### Issue: Slots showing as fully booked
**Solution**:
- Check `appointment_slots` table
- Reduce `max_patients` if needed
- Create more slots for peak hours
- Verify slot creation completed successfully

### Issue: Queue not updating in real-time
**Solution**:
- Refresh page manually (auto-refreshes every 3 seconds)
- Check browser network tab (F12 → Network) for API errors
- Verify internet connection
- Check server error logs

---

## 📞 Integration Ready

This system is ready to integrate with:
- **SMS**: Twilio, AWS SNS, Kaleyodigital
- **Email**: PHPMailer, SendGrid
- **Payment**: Stripe, Razorpay, JazzCash
- **Analytics**: Google Analytics, Mixpanel

---

## 📚 Related Files

- **Database Schema**: `database/registration_queue_schema.sql`
- **Documentation**: `registration/REGISTRATION_SYSTEM.md`
- **Helper Functions**: `registration/registration_helpers.php`
- **Main Config**: `config/connection.php`

---

## ✅ Verification Checklist

Before going live:
- [ ] Database tables created
- [ ] Appointment slots generated for next month
- [ ] Queue reset time configured
- [ ] Payment settings configured
- [ ] SMS/Email gateway integrated (if using)
- [ ] Staff trained on queue management
- [ ] Display boards tested in waiting area
- [ ] Online registration form tested
- [ ] Backup strategy in place
- [ ] Monitoring/alerts set up

---

## 🆙 Version History

**v1.0** (Feb 15, 2026)
- ✅ Initial release
- ✅ Online booking
- ✅ Offline kiosk support
- ✅ Queue management
- ✅ Real-time display
- ✅ SMS/Email reminders
- ✅ Admin dashboard

---

## 📄 License

Part of Hospital Management System v1.1

---

## 🤝 Support

For detailed technical documentation, see: `registration/REGISTRATION_SYSTEM.md`

For API reference, see: `registration/REGISTRATION_SYSTEM.md` → API Endpoints section

---

**Ready to get started?** 
1. Run database setup SQL
2. Create appointment slots via admin dashboard
3. Share kiosk link with front desk staff
4. Start registering patients!

Welcome to the digital registration revolution! 🚀
