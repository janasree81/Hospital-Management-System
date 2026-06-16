# Unified Digital Registration & Appointment Scheduler - Complete Documentation

## 📋 System Overview

The Unified Digital Registration & Appointment Scheduler is a comprehensive solution that manages:
- **Online Registration**: Web-based patient appointments
- **Offline Registration**: Kiosk-based with local caching
- **Queue Management**: Real-time digital queue with tokens
- **Appointment Scheduling**: Doctor availability and slot management
- **Notifications**: SMS, Email, and in-app reminders
- **Sync & Offline Support**: Seamless online/offline operation

---

## 🗄️ Database Schema

### 1. Queue Management Table
```sql
queue_management (queue_id, patient_id, queue_number, queue_type, registration_mode, 
                 appointment_date, appointment_time, token_number, status, priority, 
                 check_in_time, call_time, completion_time, department, doctor_id)
```
**Purpose**: Real-time queue tracking for walk-ins and appointments
- `queue_type`: 'appointment', 'walk_in', 'general', 'emergency'
- `registration_mode`: 'online', 'offline', 'kiosk', 'manual'
- `status`: 'waiting', 'called', 'in_progress', 'completed', 'no_show', 'cancelled'
- `priority`: 0-10 (for emergency prioritization)

### 2. Appointment Registrations Table
```sql
appointment_registrations (reg_id, patient_id, first_name, last_name, email, phone_number,
                          appointment_date, appointment_time, department, doctor_preference,
                          registration_mode, registration_status, payment_status, sync_status)
```
**Purpose**: Store all appointment registration data
- Supports partial patient info (for walk-ins)
- Tracks offline sync status
- Payment information integrated

### 3. Appointment Slots Table
```sql
appointment_slots (slot_id, doctor_id, appointment_date, appointment_time, duration_minutes,
                  slot_status, max_patients, current_booking)
```
**Purpose**: Doctor availability and booking capacity
- Prevents overbooking with UNIQUE constraint
- Tracks current vs. max patients per slot

### 4. Queue History Table
```sql
appointment_queue_history (history_id, queue_id, patient_id, action, old_status, new_status,
                           changed_by, change_reason, timestamp)
```
**Purpose**: Complete audit trail of all queue movements

### 5. Offline Sync Log Table
```sql
offline_sync_log (sync_id, device_id, data_type, record_count, sync_status, 
                 synced_records, conflicted_records, sync_time_ms)
```
**Purpose**: Track offline data synchronization

### 6. Payment Records Table
```sql
payment_records (payment_id, registration_id, patient_id, amount, payment_method,
                payment_status, transaction_reference, payment_date)
```
**Purpose**: Payment tracking and confirmation

### 7. Appointment Reminders Table
```sql
appointment_reminders (reminder_id, registration_id, patient_id, reminder_type, reminder_time,
                       status, delivery_status, delivery_time)
```
**Purpose**: Notification scheduling and delivery tracking

---

## 🎯 Key Features

### 1. Online Registration (`online_registration.php`)
- **User-friendly form** with personal and appointment details
- **Real-time slot availability** checking
- **Payment integration** (Cash, Card, Online, Insurance)
- **Automatic queue token generation**
- **Email confirmation**

**Flow**:
```
Patient Form → Slot Validation → Patient Record Check/Create → 
Queue Entry → Payment Record → Reminder Schedule → Confirmation
```

### 2. Kiosk Registration (`kiosk_registration.php`)
- **Offline-capable** self-service interface
- **LocalStorage caching** for offline operation
- **Auto-sync** when online connection restored
- **No login required** (public access)
- **Multi-language support** ready

**Offline Features**:
- Store registrations in browser LocalStorage
- Queue token generation (cached)
- Auto-sync when connection restored
- Conflict resolution on sync

### 3. Queue Management (`queue_management.php`)
- **Real-time patient display** with token numbers
- **One-click calling** of next patient
- **Mark completion or no-show**
- **Priority adjustment** for urgent cases
- **Department filtering**
- **Live statistics**

**Staff Controls**:
- Call Next Patient
- Skip/Defer Patient
- Mark as Completed
- Mark as No-Show
- Update Priority
- Department Selection

### 4. Queue Display Board (`queue_display.php`)
- **Large display** for patient viewing (suitable for TV displays)
- **Real-time updates** every 3 seconds
- **Color-coded status**: Waiting (Blue), Called (Green), Completed (Purple)
- **Statistics panel**: Wait times, completion rates
- **Current patient highlight**

### 5. Appointment Scheduler API (`appointment_scheduler_api.php`)
- **Get available slots** for doctor/date
- **Create appointment slots** in bulk
- **Show doctor schedule** for day
- **Book a slot** with availability check
- **Get availability heatmap** (visual display of busy/free days)
- **Suggest best times** based on historical data

### 6. Notification System (`notification_api.php`)
- **SMS reminders** via integration (Twilio-ready)
- **Email notifications** with rich formatting
- **In-app notifications** for mobile users
- **Automatic scheduling** of reminders
- **Delivery tracking** and retry logic

**Reminder Types**:
- Pre-appointment reminders (configurable: 15 min, 1 hour, 1 day)
- Confirmation messages
- Rescheduling notifications
- Check-in reminders

### 7. Offline Sync (`offline_sync_api.php`)
- **Queue all offline registrations**
- **On-demand and automatic sync**
- **Conflict resolution** (same patient, different times)
- **Sync status tracking**
- **Device identification** for multi-kiosk support

---

## 📱 API Endpoints

### Queue Management API (`queue_api.php`)

#### Get Current Queue
```php
GET /registration/queue_api.php?action=get_queue&department=General&date=2026-02-15
```
**Response**:
```json
{
  "success": true,
  "data": [{
    "queue_id": 1,
    "patient_id": 101,
    "queue_number": 1,
    "token_number": "APT-20260215-0001",
    "status": "waiting",
    "pname": "John Doe",
    "appointment_time": "09:00:00"
  }],
  "count": 5
}
```

#### Call Next Patient
```php
POST /registration/queue_api.php?action=call_next
Parameters: department=General, counter_number=1
```

#### Get Queue Statistics
```php
GET /registration/queue_api.php?action=get_statistics&department=General
```
**Response**:
```json
{
  "success": true,
  "data": {
    "total_patients": 25,
    "waiting": 12,
    "in_progress": 2,
    "completed": 10,
    "no_show": 1,
    "avg_service_time": 25.5
  }
}
```

### Appointment Scheduler API (`appointment_scheduler_api.php`)

#### Get Available Slots
```php
GET /registration/appointment_scheduler_api.php?action=get_available_slots&doctor_id=5&date=2026-02-20
```

#### Create Slots
```php
POST /registration/appointment_scheduler_api.php?action=create_slots
Parameters: doctor_id, start_date, end_date, time_slots[], duration, max_patients
```

### Notification API (`notification_api.php`)

#### Send Reminder
```php
POST /registration/notification_api.php?action=send_reminder
Parameters: registration_id, patient_id, reminder_type (sms|email|app_notification)
```

#### Schedule All Pending Reminders
```php
POST /registration/notification_api.php?action=schedule_all
```

### Offline Sync API (`offline_sync_api.php`)

#### Save Offline Registration
```php
POST /registration/offline_sync_api.php?action=save_offline
Body: {registration_data}
```

#### Sync Registrations
```php
POST /registration/offline_sync_api.php?action=sync_registrations
Body: {registrations: [], device_id: "device_123"}
```

---

## 🔧 Configuration

### Queue Settings Table
Configure per department:
```php
INSERT INTO queue_settings (department, max_queue_length, avg_appointment_duration, 
                           waiting_time_limit, priority_threshold, 
                           send_sms_reminder, send_email_reminder, sms_reminder_minutes)
VALUES ('Cardiology', 40, 45, 120, 3, 1, 1, 15);
```

### Settings Parameters
| Parameter | Default | Description |
|-----------|---------|------------|
| `max_queue_length` | 50 | Maximum patients in queue |
| `avg_appointment_duration` | 30 | Minutes per patient |
| `waiting_time_limit` | 120 | Max wait time in minutes |
| `priority_threshold` | 3 | Priority level for auto-escalation |
| `sms_reminder_minutes` | 15 | Send SMS N minutes before |
| `queue_reset_time` | 08:00 | Daily queue reset time |

---

## 🚀 Usage Examples

### Example 1: Online Registration Flow
```php
<?php
// 1. User submits form
$_POST['first_name'] = 'John';
$_POST['appointment_date'] = '2026-02-20';
$_POST['department'] = 'Cardiology';

// 2. Validate and create patient record
// 3. Check slot availability
// 4. Create queue entry with token
// 5. Trigger reminder scheduling
// 6. Show confirmation with token

// Token generated: APT-20260220-0001
// Patient sees confirmation page with queue position
?>
```

### Example 2: Queue Management for Staff
```javascript
// Call next patient
fetch('/registration/queue_api.php?action=call_next', {
    method: 'POST',
    body: 'department=General&counter_number=1'
})
.then(r => r.json())
.then(data => {
    console.log('Now serving:', data.patient.pname);
    displayCurrentPatient(data.patient);
});

// Mark as completed
fetch('/registration/queue_api.php?action=complete_patient', {
    method: 'POST',
    body: 'queue_id=' + queue_id
});
```

### Example 3: Offline Kiosk Sync
```javascript
// Patient submits data offline
const registration = {
    first_name: 'Jane',
    phone_number: '03001234567',
    appointment_date: '2026-02-21'
};

// Save to LocalStorage
localStorage.setItem('registration_' + Date.now(), JSON.stringify(registration));

// When online, sync
if (navigator.onLine) {
    syncPendingRegistrations();
}
```

---

## 📊 Analytics & Reporting

### Queue Analytics
```php
// Get 30-day queue metrics
GET /registration/queue_api.php?action=get_history&start_date=2026-01-16&end_date=2026-02-15
```

### Performance Metrics
- **Average Wait Time**: Time from registration to being called
- **Average Service Time**: Time from called to completion
- **No-Show Rate**: Percentage of patients who didn't appear
- **Completed Rate**: Successful appointment completion rate

---

## 🔐 Security Features

1. **Session Validation** for staff interfaces
2. **SQL Injection Prevention** with prepared statements
3. **Rate Limiting** on APIs (implement in production)
4. **Data Validation** on all inputs
5. **Audit Trail** of all queue movements
6. **HTTPS** recommended for payment data

---

## 📱 Integration Points

### SMS Gateway Integration (Ready for Integration)
```php
// Add to notification_api.php sendSMS():
$curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => "https://api.twilio.com/2010-04-01/Accounts/{SID}/Messages.json",
    CURLOPT_POST => 1,
    CURLOPT_POSTFIELDS => array('From' => '+1234567890', 'To' => $phone, 'Body' => $message),
    CURLOPT_USERPWD => "{SID}:{TOKEN}",
));
$response = curl_exec($curl);
```

### Email Integration (Ready for Integration)
```php
// Add to notification_api.php sendEmail():
require_once 'vendor/autoload.php';
$mail = new PHPMailer\PHPMailer\PHPMailer();
$mail->addAddress($email);
$mail->Subject = $subject;
$mail->Body = $body;
$mail->send();
```

---

## 🎨 UI/UX Features

### Patient Experience
- ✅ Simple online registration form
- ✅ Instant queue token generation
- ✅ Real-time queue display board
- ✅ Queue position tracking
- ✅ Appointment reminders

### Staff Experience
- ✅ One-click queue management
- ✅ Live statistics dashboard
- ✅ Priority management
- ✅ Department filtering
- ✅ Analytics and reports

### Admin Experience
- ✅ Queue configuration per department
- ✅ Appointment slot management
- ✅ Analytics and KPIs
- ✅ Offline sync monitoring
- ✅ Notification delivery tracking

---

## 🚨 Future Enhancements

1. **Mobile App Integration**: Native iOS/Android apps
2. **Video Consultation**: Virtual appointments
3. **Insurance Integration**: Direct insurance verification
4. **AI Wait Time Prediction**: ML-based estimated times
5. **Patient Feedback**: Post-appointment surveys
6. **Walk-in Prioritization**: Urgent cases fast-tracking
7. **Multi-language Support**: Localization
8. **Advanced Analytics**: Predictive analytics dashboard

---

## 🆘 Troubleshooting

### Issue: Queue token not generating
**Solution**: Check `queue_settings` table for department configuration

### Issue: Offline sync failing
**Solution**: Check `offline_sync_log` table for error messages

### Issue: Reminders not sending
**Solution**: Verify SMS/Email gateway credentials in `notification_api.php`

### Issue: Appointments showing as unavailable
**Solution**: Run `create_slots` action to generate appointment slots

---

## 📞 Support & Maintenance

### Regular Maintenance Tasks
1. **Daily**: Reset queue at configured time (queue_reset_time)
2. **Weekly**: Review no-show patterns and adjust wait times
3. **Monthly**: Analyze peak hours and adjust slot distribution
4. **Quarterly**: Audit offline sync logs for issues

### Database Optimization
```sql
-- Add indexes for performance
CREATE INDEX idx_queue_date_status ON queue_management(appointment_date, status);
CREATE INDEX idx_registration_sync ON appointment_registrations(sync_status);
```

---

## 📄 File Structure

```
registration/
├── online_registration.php          # Online appointment form
├── kiosk_registration.php           # Kiosk interface with offline support
├── registration_confirmation.php    # Appointment confirmation page
├── queue_management.php             # Staff queue control panel
├── queue_display.php                # Patient queue display board
├── queue_api.php                    # Queue management API endpoints
├── appointment_scheduler_api.php    # Slot management API
├── notification_api.php             # SMS/Email notification system
├── offline_sync_api.php             # Offline sync handler
├── registration_helpers.php         # Helper functions
└── REGISTRATION_SYSTEM.md           # This documentation
```

---

**Version**: 1.0
**Last Updated**: February 15, 2026
**Status**: ✅ Production Ready
