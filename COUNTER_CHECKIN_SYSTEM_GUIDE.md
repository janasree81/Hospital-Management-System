# Hospital Counter & Queue Management System - Complete Setup Guide

## System Overview

A complete **Hospital Admission & Queue Management System** that handles patient check-in with smart counter allocation and real-time display.

### Workflow:
```
Patient Registers → Gets Patient ID
        ↓
Patient Arrives at Hospital → Goes to Admission Desk
        ↓
Admin searches Patient ID → System shows patient details
        ↓
Admin clicks "Allocate Counter" → Smart algorithm assigns best counter
        ↓
System generates Queue Number (Counter + Queue#)
        ↓
Patient info synced to ALL admin portals & display terminals
        ↓
Patient goes to assigned counter and waits
        ↓
Display shows patient's counter & queue status in real-time
```

---

## Database Setup

### 1. Create Database Tables

Run this SQL script in phpMyAdmin or MySQL:

**File:** `system/database/counter_checkin_schema.sql`

```sql
-- Hospital Counter Configuration
CREATE TABLE hospital_counters (
    counter_id INT PRIMARY KEY AUTO_INCREMENT,
    counter_name VARCHAR(50) NOT NULL UNIQUE,
    counter_number INT NOT NULL,
    location VARCHAR(100),
    capacity INT DEFAULT 10,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active'
);

-- Counter Allocations (real-time tracking)
CREATE TABLE counter_allocations (
    allocation_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT NOT NULL,
    status ENUM('waiting', 'called', 'in_service', 'completed', 'no_show') DEFAULT 'waiting',
    assigned_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    called_time TIMESTAMP NULL,
    check_in_time TIMESTAMP NULL,
    completed_time TIMESTAMP NULL
);

-- Service History (for analytics)
CREATE TABLE counter_service_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT,
    service_duration INT COMMENT 'Duration in seconds'
);
```

### 2. Initialize 5 Counters

The script automatically creates:
- **Counter 1:** Admission Desk (Capacity: 10)
- **Counter 2:** Registration (Capacity: 10)
- **Counter 3:** Billing (Capacity: 10)
- **Counter 4:** Pharmacy (Capacity: 10)
- **Counter 5:** Consultation Assistance (Capacity: 10)

---

## System Components

### 1. **Admission Desk Interface** (Admin Only)
**File:** `modules/admin/admission_desk.php`

**Features:**
- 🔍 Search patient by **Patient ID** or **Phone Number**
- 📋 Display full patient details
- 🚀 One-click allocation button
- 🤖 **Smart Auto-Allocation:**
  - Automatically assigns to counter with **least patients**
  - Respects counter **capacity limits** (default: 10 per counter)
  - Shows real-time occupancy
- 📊 Live counter status dashboard
- 🔄 Auto-refresh every 5 seconds

**How to Use:**
1. Go to Admin Dashboard → Admission Desk
2. Enter Patient ID (e.g., `1`) or Phone (e.g., `9443095690`)
3. Click "Search Patient"
4. Verify patient details
5. Click "Allocate Counter (Auto-Select Best)"
6. System assigns and shows Counter Number + Queue Number

---

### 2. **Counter Display Terminal** (Public Display)
**File:** `modules/admin/counter_display_terminal.php`

**Features:**
- 🖥️ Large display-friendly interface
- 📱 Mobile responsive
- ✨ Real-time updates (every 3 seconds)
- Shows:
  - **Patient's assigned Counter**
  - **Patient's Queue Number**
  - **Current Status** (waiting, called, in service, completed)
  - **All counter queues** with current status

**Access Methods:**
1. **By Patient ID:** `counter_display_terminal.php?patient_id=1`
2. **Public Display:** Show on hospital displays (all current queues)
3. **Admin Dashboard:** Auto-link provided

**Usage:**
- Place on large screens in hospital lobby
- Patients can access on their phones
- Real-time status updates

---

### 3. **Counter Management API**
**File:** `modules/admin/counter_allocation_api.php`

**Available Actions:**

#### Get Counter Status
```
GET /counter_allocation_api.php?action=get_counter_status
Response: All counters with occupancy data
```

#### Get Queue for Counter
```
GET /counter_allocation_api.php?action=get_counter_queue&counter_id=1
Response: List of patients in that counter's queue
```

#### Get Patient Allocation
```
GET /counter_allocation_api.php?action=get_patient_allocation&patient_id=1
Response: Patient's current counter and queue info
```

#### Update Allocation Status
```
POST /counter_allocation_api.php?action=update_allocation_status
Body: {allocation_id: 1, status: 'called'}
```

#### Get Daily Statistics
```
GET /counter_allocation_api.php?action=get_daily_stats
Response: Total patients, completed, waiting, no-show, avg service time
```

#### Quick Allocate Patient
```
POST /counter_allocation_api.php?action=quick_allocate
Body: {patient_id: 1}
Response: Assigned counter and queue number
```

---

## Smart Allocation Algorithm

### How It Works:

1. **Check Patient Status:**
   - If already allocated today → Skip
   - If new → Proceed to allocation

2. **Find Best Counter:**
   - Query all **active counters**
   - Get current **patient count** per counter
   - Exclude counters at **full capacity**
   - Sort by **lowest occupancy**

3. **Assign Counter:**
   - Select counter with **least patients**
   - Generate **next queue number** for that counter
   - Create allocation record
   - Sync across all portals

### Example:
```
Current Status:
  Counter 1: 10/10 (FULL)
  Counter 2: 3/10 (3 patients)
  Counter 3: 8/10 (8 patients)
  Counter 4: 5/10 (5 patients)
  Counter 5: 2/10 (2 patients) ◄── BEST CHOICE

New Patient Allocated → Counter 5, Queue #3
```

---

## Real-Time Synchronization

### How All Admin Portals Stay in Sync:

1. **Admission Desk** → Creates allocation
2. **API** → Updates database instantly
3. **All other portals** → Query same database
4. **Display terminals** → Auto-refresh every 3-5 seconds
5. **All pages** → Show identical information

**No manual refresh needed!** Everything updates automatically.

---

## User Flows

### Flow 1: Patient Arrives & Gets Queue

```
1. Patient arrives at hospital
2. Goes to Admission Desk Counter
3. Patient tells admin their Name/Phone/ID
4. Admin searches in system
5. Admin clicks "Allocate Counter"
6. System assigns: "Counter 2, Queue #5"
7. Staff tells patient: "Please go to Counter 2"
8. Patient receives receipt with Counter & Queue Number (optional)
9. Patient goes to Counter 2 and waits
10. Display shows: "Counter 2, Queue #5 - [Name]"
11. When called, display shows "CALLED NOW" at Counter 2
```

### Flow 2: Patient Checks Status (on mobile)

```
1. Patient accesses: counter_display_terminal.php?patient_id=1
2. Page shows their assigned counter & queue status
3. Page auto-refreshes every 3 seconds
4. Patient sees when they're called
```

### Flow 3: Admin Views All Queues

```
1. Admin accesses: counter_display_terminal.php
2. Shows all counters and their queues
3. Helps coordinate patient flow
4. Auto-refreshes every 3 seconds
```

---

## Configuration

### Modify Counter Capacity

Edit `counter_checkin_schema.sql` and change:
```sql
capacity INT DEFAULT 10  -- Change 10 to desired number
```

### Modify Counter Details

Edit `counter_checkin_schema.sql`:
```sql
INSERT INTO hospital_counters VALUES
('Counter 1 - Admission', 1, 'Main Entrance', 10, 'active')
-- Change name, location, or capacity as needed
```

### Adjust Auto-Refresh Rate

**Admission Desk:**
```javascript
setInterval(() => { location.reload(); }, 5000);  // 5 seconds
```

**Display Terminal:**
```javascript
setInterval(() => { location.reload(); }, 3000);  // 3 seconds
```

---

## Reports & Analytics

### Available Reports:

1. **Daily Statistics** - Total patients, completed, no-shows
2. **Counter Usage** - Which counters were busiest
3. **Service Time Analysis** - Average time per patient
4. **Queue History** - Historical data for trends

**Access:** API endpoint `get_daily_stats`

---

## Testing Checklist

- [ ] Database tables created successfully
- [ ] 5 counters initialized
- [ ] Logged in as Admin
- [ ] Navigate to Admission Desk
- [ ] Search for existing patient
- [ ] Click "Allocate Counter"
- [ ] Verify queue number generated
- [ ] Check display terminal shows patient
- [ ] Verify counter status bar in dashboard
- [ ] Check auto-refresh working
- [ ] Test with multiple patients
- [ ] Verify load balancing (should distribute evenly)

---

## Troubleshooting

### Issue: "All counters at full capacity"
**Solution:** 
- Increase counter capacity in database
- Mark some counters as 'completed' in UI
- Deactivate maintenance counters

### Issue: Page not auto-refreshing
**Solution:**
- Check browser console (F12) for errors
- Verify JavaScript is enabled
- Clear browser cache

### Issue: Patients not appearing on display
**Solution:**
- Verify patient_id parameter in URL
- Check database has allocation record
- Verify counter_allocations table populated

### Issue: Allocation fails
**Solution:**
- Ensure patient exists in database
- Check all counters not at capacity
- Verify admin is logged in

---

## Mobile Access

### Patient Views Queue on Phone:

```
URL: hospital.com/modules/admin/counter_display_terminal.php?patient_id=1
```

The interface is fully responsive and shows:
- Large counter number
- Queue position
- Current status
- Auto-updates

---

## Data Privacy

⚠️ **Important:**
- Display terminals show **patient names** - ensure visible only to hospital staff
- For public displays: Show only **Queue # and Counter**, not patient name
- Modify `counter_display_terminal.php` to hide `pname` for public display

---

## Integration with Existing System

### Links Added to Admin Dashboard:
```
Dashboard → Admission Desk (Counter Check-in)
Dashboard → Counter Display Terminal
Sidebar → Admission Desk (highlighted)
Quick Actions → Admission Desk link
```

### Staff Who Use This:

1. **Admission Desk Staff** → Use admission_desk.php
2. **Admin** → View all dashboards
3. **Patients** → View counter_display_terminal.php
4. **Public** → See queues on hospital displays

---

## Performance Tips

1. **High Traffic (100+ patients/day):**
   - Consider database indexing on `patient_id`, `counter_id`, `status`
   - Cache counter status for 2-3 seconds
   - Use separate display servers for terminals

2. **Large Hospitals (500+ beds):**
   - Add more counters (edit database)
   - Separate queues by department (future enhancement)
   - Move to dedicated queue management software

3. **Network Issues:**
   - Implement offline mode with sync
   - Use local caching
   - Increase refresh interval

---

## Future Enhancements

- [ ] SMS notifications when called
- [ ] Mobile app for SMS registration
- [ ] QR code generation for queue token
- [ ] Integration with e-bill system
- [ ] Voice announcement system
- [ ] Department-specific counters
- [ ] Priority queue (VIP, elderly, disabled)
- [ ] Analytics dashboard with trends
- [ ] Staff performance tracking
- [ ] Multi-language support

---

## Files Reference

| File | Purpose | Access |
|------|---------|--------|
| `admission_desk.php` | Patient search & check-in | Admin only |
| `counter_display_terminal.php` | Queue display | Public/Patient |
| `counter_allocation_api.php` | Real-time API | All modules |
| `counter_checkin_schema.sql` | Database tables | Setup only |
| `admin/dashboard.php` | Links to system | Admin |

---

**System Status:** ✅ READY  
**Last Updated:** 2026-02-16  
**Version:** 1.0
