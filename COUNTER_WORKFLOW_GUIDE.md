# Hospital Counter & Queue Management System - Complete Workflow

## 1. COMPLETE PATIENT JOURNEY

```
┌─────────────────────────────────────────────────────────────────┐
│                    PATIENT JOURNEY FLOWCHART                     │
└─────────────────────────────────────────────────────────────────┘

STEP 1: PATIENT REGISTRATION
├─ Online Registration (Website)
│  └─ register.php → Patient fills form → Gets PID (e.g., P001)
├─ Kiosk Registration (Hospital)
│  └─ kiosk_registration.php → Patient fills form → Gets PID
└─ Offline Registration (Mobile)
   └─ Patient fills form offline → Syncs to system

                           ↓

STEP 2: PATIENT ARRIVES AT HOSPITAL
├─ Patient at Hospital Entrance
├─ Goes to ADMISSION DESK
└─ Staff has patient's PID (or phone number)

                           ↓

STEP 3: ADMISSION DESK CHECK-IN (Admin Process)
├─ Admin opens: admission_desk.php
├─ Searches patient by:
│  ├─ Patient ID (PID)
│  └─ Phone Number
├─ Patient details appear (Name, Phone, Email, Address)
├─ Admin clicks: "Allocate Counter" button
└─ System intelligently selects best counter

                           ↓

STEP 4: SMART COUNTER ALLOCATION (Backend Process)
├─ System queries: GET all active counters
├─ System checks: Current occupancy of each counter
├─ Algorithm compares:
│  ├─ Counter 1: 6 patients (60% capacity)
│  ├─ Counter 2: 3 patients (30% capacity) ← BEST
│  ├─ Counter 3: 8 patients (80% capacity)
│  ├─ Counter 4: 2 patients (20% capacity) ← SECOND BEST
│  └─ Counter 5: 10 patients (FULL - SKIP)
├─ System selects: Counter 2 (least occupied)
├─ System generates: Queue Number (e.g., 4 for Counter 2)
└─ Stores in: counter_allocations table

                           ↓

STEP 5: PATIENT RECEIVES TICKET/NOTIFICATION
├─ Display shows: "Your Counter: 2, Queue #: 4"
├─ Patient receives number/token
└─ Patient proceeds to Counter 2 area

                           ↓

STEP 6: REAL-TIME QUEUE DISPLAY
├─ Public Display Terminal (counter_display_terminal.php)
├─ Shows all counters:
│  ├─ Counter 1: 6 patients (Showing: Queue #1, #2, #3, #4, #5, #6)
│  ├─ Counter 2: 4 patients (Showing: Queue #1, #2, #3, #4) ← PATIENT HERE
│  ├─ Counter 3: 8 patients
│  ├─ Counter 4: 2 patients
│  └─ Counter 5: FULL (10 patients)
├─ Updates every 3 seconds (auto-refresh)
└─ Shows status: "WAITING", "CALLED NOW" (blinking), "IN SERVICE"

                           ↓

STEP 7: PATIENT MOBILE VIEW (Optional)
├─ Patient scans QR or opens app
├─ URL: counter_display_terminal.php?patient_id=P002
├─ Shows:
│  ├─ My Counter: 2
│  ├─ My Queue #: 4
│  ├─ Current Position: 4th (with real-time update)
│  └─ Status: WAITING / CALLED NOW / IN SERVICE
└─ Updates every 3 seconds

                           ↓

STEP 8: COUNTER STAFF OPERATIONS
├─ Counter Staff opens: counter_allocation_api.php endpoints
├─ Staff calls: UPDATE patient status → "CALLED NOW"
│  ├─ Display terminal shows: "Queue #4 - CALLED NOW" (blinking)
│  ├─ Patient notifies staff is ready
│  └─ Patient goes to counter
├─ Staff marks: "IN SERVICE"
│  ├─ Display shows: "Queue #4 - IN SERVICE"
│  └─ Patient being served
└─ Staff completes: "COMPLETED"
   ├─ Display shows: "Queue #5 - CALLED NOW"
   └─ Next patient called

                           ↓

STEP 9: REAL-TIME SYNC ACROSS SYSTEM
├─ Admission Desk sees:
│  ├─ Counter 2: NOW 3 patients (was 4, one completed)
│  └─ Can allocate next patient to Counter 2 or...
│     (if Counter 2 becomes full, allocate to Counter 4)
├─ All displays update simultaneously
└─ No manual refresh needed

                           ↓

STEP 10: END OF PATIENT JOURNEY
├─ Patient completed service
├─ Status marked: "COMPLETED"
├─ Record stored in: counter_service_history
├─ Analytics tracked:
│  ├─ Service duration: 15 minutes
│  ├─ Wait time: 5 minutes
│  ├─ Peak hours analyzed
│  └─ Staff performance tracked
└─ Counter capacity freed for next patient
```

---

## 2. STEP-BY-STEP IMPLEMENTATION WORKFLOW

### PHASE 1: DATABASE INITIALIZATION
```
1. Admin runs: counter_system_setup.php
   ├─ Creates table: hospital_counters (5 counters)
   ├─ Initializes: Counter 1-5 with capacity=10
   └─ Sets status: 'active' for all counters

2. Creates tables:
   ├─ counter_allocations (tracks real-time assignments)
   ├─ counter_service_history (analytics)
   └─ Foreign keys linked to patient table
```

**Database State After Setup:**
```
hospital_counters table:
┌──────────┬─────────────────────────┬────────────┬─────────────────┬──────┐
│ counter_id │ counter_name             │ counter_number │ location        │ capacity │
├──────────┼─────────────────────────┼────────────┼─────────────────┼──────┤
│ 1        │ Counter 1 - Admission   │ 1          │ Main Entrance   │ 10   │
│ 2        │ Counter 2 - Registration│ 2          │ Ground Floor    │ 10   │
│ 3        │ Counter 3 - Billing     │ 3          │ Ground Floor    │ 10   │
│ 4        │ Counter 4 - Pharmacy    │ 4          │ Ground Floor    │ 10   │
│ 5        │ Counter 5 - Consultation│ 5          │ First Floor     │ 10   │
└──────────┴─────────────────────────┴────────────┴─────────────────┴──────┘
```

---

### PHASE 2: ADMISSION DESK WORKFLOW
```
ADMIN OPENS: admission_desk.php
     │
     ├─ Dashboard loads
     └─ Shows 5 Active Counters with Live Occupancy

ADMIN SEARCHES FOR PATIENT:
     ├─ Input: Patient ID (P001) OR Phone (555-1234)
     ├─ System queries: SELECT FROM patient WHERE pid OR ptel
     └─ Patient details display:
        ├─ Name: John Smith
        ├─ Age: 45
        ├─ Phone: 555-1234
        ├─ Email: john@example.com
        └─ Address: 123 Main St

ADMIN CLICKS: "ALLOCATE COUNTER"
     ├─ System executes Smart Algorithm:
     │  ├─ Query all active counters
     │  ├─ Count current patients in each
     │  ├─ Compare occupancy:
     │  │  Counter 1: 5 (50%)
     │  │  Counter 2: 2 (20%) ← SELECT THIS
     │  │  Counter 3: 7 (70%)
     │  │  Counter 4: 3 (30%)
     │  │  Counter 5: 10 (100% - SKIP)
     │  ├─ Get queue_number for Counter 2:
     │  │  Current max queue = 5
     │  │  New queue = 6
     │  └─ Create allocation record
     │
     ├─ INSERT INTO counter_allocations:
     │  ├─ patient_id: 1 (P001)
     │  ├─ counter_id: 2
     │  ├─ queue_number: 6
     │  ├─ status: 'waiting'
     │  └─ assigned_time: NOW()
     │
     └─ RESPONSE: "✓ Allocated - Counter 2, Queue #6"

ADMIN SEES UPDATE:
     ├─ Counter 2 now shows: 3 patients (was 2)
     ├─ Live occupancy updates
     └─ Ready for next patient
```

---

### PHASE 3: REAL-TIME DISPLAY TERMINAL
```
DISPLAY TERMINAL LOADS: counter_display_terminal.php
     │
     ├─ Auto-runs every 3 seconds:
     │  └─ GET counter_allocation_api.php?action=get_counter_status
     │
     ├─ Receives JSON:
     │  {
     │    "counters": [
     │      {"counter_id": 1, "name": "Admission", "queue": [Q1, Q2, Q3, Q4, Q5], "status": "active"},
     │      {"counter_id": 2, "name": "Registration", "queue": [Q1, Q2, Q3, **Q4**], "status": "called"},
     │      {"counter_id": 3, "name": "Billing", "queue": [Q1, Q2, Q3, Q4, Q5, Q6, Q7], "status": "active"},
     │      ...
     │    ]
     │  }
     │
     └─ DISPLAYS:
        ┌─────────────────────────────┐
        │   HOSPITAL QUEUE DISPLAY    │
        ├─────────────────────────────┤
        │ COUNTER 1      │ COUNTER 2   │
        │ Admission      │ Registration│
        │ ═════════════  │ ═════════════│
        │ 1  2  3  4  5  │ 1  2  3  4  │
        │                │         ↑    │
        │                │ CALLED   │    │ ← Patient goes here
        │                │         Now   │
        ├─────────────────────────────┤
        │ COUNTER 3      │ COUNTER 4   │
        │ Billing        │ Pharmacy    │
        │ 1  2  3  4  5  │ 1  2  3     │
        │ 6  7           │             │
        ├─────────────────────────────┤
        │ COUNTER 5                   │
        │ Consultation - FULL         │
        │ 1  2  3  4  5  6  7  8  9 10│
        └─────────────────────────────┘
```

---

### PHASE 4: PATIENT MOBILE APP WORKFLOW
```
PATIENT OPENS: counter_display_terminal.php?patient_id=P001
     │
     ├─ API calls: counter_allocation_api.php?action=get_patient_allocation&patient_id=1
     │
     ├─ Receives JSON:
     │  {
     │    "allocated": true,
     │    "counter_id": 2,
     │    "counter_name": "Registration",
     │    "queue_number": 6,
     │    "current_serving": 3,
     │    "people_before_me": 3,
     │    "status": "waiting",
     │    "estimated_wait": "5-7 minutes"
     │  }
     │
     └─ DISPLAYS:
        ┌──────────────────────────────┐
        │ 🏥 YOUR COUNTER ASSIGNMENT   │
        ├──────────────────────────────┤
        │                              │
        │  Counter: 2                  │
        │  Location: Registration      │
        │                              │
        │  Your Queue #: 6             │
        │                              │
        │  Status: WAITING             │
        │  Now Serving: Queue #3       │
        │                              │
        │  People Before You: 3        │
        │  Estimated Wait: 5-7 min     │
        │                              │
        │  🔄 Updates every 3 seconds  │
        │                              │
        └──────────────────────────────┘

WHEN PATIENT CALLED:
     └─ Status changes to "CALLED NOW"
        ├─ Display blinks/animates
        ├─ Notification triggers
        └─ Patient knows to proceed to counter
```

---

### PHASE 5: COUNTER STAFF OPERATIONS
```
COUNTER STAFF INTERFACE: counter_allocation_api.php

ACTION 1: CALL NEXT PATIENT
     ├─ API: update_allocation_status
     ├─ Params: queue_number=6, status='called'
     ├─ Updates: counter_allocations SET status='called', called_time=NOW()
     ├─ INSTANTANEOUS: All displays update→ "Queue #6 CALLED NOW"
     └─ Patient sees animated notification

ACTION 2: START SERVICE
     ├─ API: update_allocation_status
     ├─ Params: queue_number=6, status='in_service'
     ├─ Updates: counter_allocations SET status='in_service', check_in_time=NOW()
     └─ Display shows: "Queue #6 IN SERVICE"

ACTION 3: MARK COMPLETE
     ├─ API: update_allocation_status
     ├─ Params: queue_number=6, status='completed'
     ├─ Updates: counter_allocations SET status='completed', completed_time=NOW()
     ├─ Calculates: service_duration = completed_time - check_in_time
     ├─ Moves record to: counter_service_history (for analytics)
     ├─ Counter 2 occupancy decreases: 3 → 2
     ├─ Next patient: "Queue #7 CALLED NOW"
     └─ All displays auto-update
```

---

## 3. SMART ALLOCATION ALGORITHM

```
Algorithm: ASSIGN_PATIENT_TO_COUNTER(patient_id)

INPUT: patient_id
OUTPUT: counter_id, queue_number

STEP 1: GET ALL ACTIVE COUNTERS
   SELECT * FROM hospital_counters 
   WHERE status='active' 
   ORDER BY counter_id

STEP 2: FOR EACH COUNTER, COUNT CURRENT PATIENTS
   FOR EACH counter IN active_counters:
     patient_count = SELECT COUNT(*) 
                     FROM counter_allocations 
                     WHERE counter_id=counter.id 
                     AND status IN ('waiting','called','in_service')
     
     IF patient_count >= counter.capacity:
       SKIP (counter full)
     ELSE:
       available_counters[] = {counter, patient_count}

STEP 3: FIND COUNTER WITH LEAST PATIENTS
   best_counter = MIN(available_counters[] by patient_count)

STEP 4: GENERATE QUEUE NUMBER
   queue_number = MAX(SELECT queue_number 
                      FROM counter_allocations 
                      WHERE counter_id=best_counter.id) + 1

STEP 5: CREATE ALLOCATION RECORD
   INSERT INTO counter_allocations:
     patient_id ← patient_id
     counter_id ← best_counter.id
     queue_number ← queue_number
     status ← 'waiting'
     assigned_time ← NOW()

STEP 6: RETURN SUCCESS
   RETURN {
     counter_id: best_counter.id,
     queue_number: queue_number,
     message: "Successfully allocated"
   }

EXAMPLE EXECUTION:
   
Input: patient_id = 1

Step 2 Results:
  Counter 1: 6 patients → available
  Counter 2: 2 patients → available
  Counter 3: 7 patients → available
  Counter 4: 3 patients → available
  Counter 5: 10 patients → SKIP (full)

Step 3: 
  Minimum = Counter 2 (2 patients)
  
Step 4:
  Current max queue for Counter 2 = 5
  New queue_number = 6

Step 5:
  INSERT (patient_id=1, counter_id=2, queue_number=6, status='waiting')

Output:
  ✓ Counter 2, Queue #6
```

---

## 4. DATABASE SCHEMA RELATIONSHIPS

```
patient table (existing)
├─ pid (PK)
├─ pname
├─ ptel
├─ pemail
└─ paddr
  │
  │ REFERENCES
  │
  └──→ counter_allocations (FK: patient_id=pid)
       ├─ allocation_id (PK)
       ├─ patient_id (FK)
       ├─ counter_id (FK)
       ├─ queue_number
       ├─ status (waiting/called/in_service/completed/no_show)
       ├─ arrival_time
       ├─ called_time
       ├─ check_in_time
       ├─ completed_time
       └─ assigned_by_admin_id
         │
         └──→ hospital_counters (FK: counter_id)
              ├─ counter_id (PK)
              ├─ counter_name (Admission, Registration, Billing, etc.)
              ├─ counter_number (1-5)
              ├─ location
              ├─ capacity (10)
              ├─ status (active/inactive/maintenance)
              └─ description

counter_service_history (for analytics)
├─ history_id (PK)
├─ allocation_id (FK)
├─ patient_id (FK)
├─ counter_id (FK)
├─ queue_number
├─ service_duration (in seconds)
├─ status
└─ created_at
```

---

## 5. API ENDPOINTS USED IN WORKFLOW

```
counter_allocation_api.php - 7 Endpoints

1. GET_COUNTER_STATUS
   GET /counter_allocation_api.php?action=get_counter_status
   Returns: All 5 counters with current occupancy
   Used by: Display terminals, Admission desk

2. GET_COUNTER_QUEUE
   GET /counter_allocation_api.php?action=get_counter_queue&counter_id=2
   Returns: Queue numbers for specific counter (1-10)
   Used by: Counter display, Staff interface

3. GET_PATIENT_ALLOCATION
   GET /counter_allocation_api.php?action=get_patient_allocation&patient_id=1
   Returns: Patient's current counter and queue number
   Used by: Patient mobile app, Display terminal

4. UPDATE_ALLOCATION_STATUS
   POST /counter_allocation_api.php?action=update_allocation_status
   Body: {queue_number, status, counter_id}
   Returns: Updated allocation record
   Used by: Counter staff to call/complete patients

5. GET_DAILY_STATS
   GET /counter_allocation_api.php?action=get_daily_stats
   Returns: Daily analytics (avg wait time, throughput, etc.)
   Used by: Admin dashboard, Analytics

6. SEARCH_PATIENT
   GET /counter_allocation_api.php?action=search_patient&search=P001
   Returns: Patient details
   Used by: Admission desk search

7. QUICK_ALLOCATE
   POST /counter_allocation_api.php?action=quick_allocate
   Body: {patient_id}
   Returns: Auto-allocated counter and queue
   Used by: Admission desk quick allocation
```

---

## 6. COMPLETE USER STORIES

### User Story 1: Patient Registration
```
AS A Patient (Online)
I WANT TO register with my details
SO THAT I get a unique Patient ID (PID)

WORKFLOW:
1. Visit: register.php
2. Fill form (name, age, phone, email, address, appointment)
3. System validates input
4. System inserts into patient table
5. System returns: "✓ Registered - Your Patient ID: P001"
6. Patient saves PID (shown on receipt or email)

OUTCOME: Patient has PID for check-in
```

### User Story 2: Hospital Check-In
```
AS AN Admin
I WANT TO allocate counters to arriving patients
SO THAT queues are balanced and wait times minimized

WORKFLOW:
1. Patient arrives at hospital, gives PID (P001) to admin
2. Admin opens: admission_desk.php
3. Admin searches: Patient ID = P001
4. Patient details appear
5. Admin clicks: "Allocate Counter"
6. System runs smart algorithm:
   - Checks all 5 counters
   - Finds Counter 2 has lowest occupancy (2 patients, capacity 10)
   - Generates queue number: 6
   - Creates allocation record
7. System returns: "✓ Counter 2, Queue #6"
8. Admin prints/gives ticket to patient

OUTCOME: Patient knows which counter to go to
```

### User Story 3: Patient Views Queue Status
```
AS A Patient
I WANT TO know my current queue position
SO THAT I know when I'll be called

WORKFLOW:
1. Patient receives notification: "Counter 2, Queue #6"
2. Patient opens app or scans QR
3. Opens: counter_display_terminal.php?patient_id=P001
4. Sees:
   - Counter: 2 (Registration)
   - Queue #: 6
   - Currently Serving: 3 (so 3 people before me)
   - Estimated Wait: 5 minutes
5. App auto-updates every 3 seconds
6. When status changes to "CALLED NOW" → Display blinks/animates
7. Patient goes to Counter 2

OUTCOME: Patient knows when to go to counter
```

### User Story 4: Counter Staff Calls Patient
```
AS Counter Staff (Counter 2)
I WANT TO manage my queue
SO THAT I can serve patients efficiently

WORKFLOW:
1. Staff sees queue display showing: Queue #1, #2, #3, #4, #5, #6
2. Staff calls first patient: "Queue Number 1"
3. Patient approaches counter
4. Staff marks in system: UPDATE status='called' for Queue #1
5. All displays update instantly:
   - Display shows: "Queue #1 - CALLED" (blinking)
   - Patient's mobile shows: "Status: CALLED"
   - Admin sees: Counter 2 has "1 in service"
6. Staff completes service: UPDATE status='completed'
7. System automatically:
   - Records service time: 15 minutes
   - Moves to history (for analytics)
   - Shows: "Queue #2 - CALLED NOW"
   - Counter 2 occupancy: 6 → 5
8. Next patient approaches

OUTCOME: Smooth patient flow, staff stays organized
```

### User Story 5: Admin Views Real-Time Analytics
```
AS AN Admin
I WANT TO see live queue status
SO THAT I can manage resource allocation

WORKFLOW:
1. Admin opens: admission_desk.php (home page)
2. Live Dashboard shows:
   ├─ Counter 1 (Admission): 5/10 (50%)
   ├─ Counter 2 (Registration): 3/10 (30%)
   ├─ Counter 3 (Billing): 8/10 (80%)
   ├─ Counter 4 (Pharmacy): 2/10 (20%)
   └─ Counter 5 (Consultation): 10/10 (FULL)
3. Admin can:
   - See which counters are overwhelmed
   - Allocate staff to busy counters
   - Calculate wait times
   - Make real-time decisions
4. Dashboard auto-updates every 5 seconds

OUTCOME: Admin has visibility into system operations
```

---

## 7. END-TO-END TIMELINE EXAMPLE

```
TIME        ACTION                              INSTANT UPDATES
─────────────────────────────────────────────────────────────────

09:00 AM    Patient arrives, PID: P001
            Admin searches: "P001"
            → Displays: "John Smith, 45, 555-1234"

09:01 AM    Admin clicks: "Allocate Counter"
            → System runs smart algorithm
            → Algorithm Result:
              - Checks counters:
                Counter 1: 5 patients
                Counter 2: 2 patients ← BEST
                Counter 3: 8 patients
                Counter 4: 3 patients
                Counter 5: 10 patients (FULL)
              - Selects: Counter 2
              - Queue #: 6

09:02 AM    System allocates: P001 → Counter 2, Queue #6
            → ADMISSION DESK updates:
              - Counter 2 shows: 3/10 (was 2/10)
            → DISPLAY TERMINAL updates:
              - Counter 2 queue shows: 1,2,3,4,5,6 (new)
            → PATIENT'S MOBILE updates:
              - Shows: Counter 2, Queue #6, 3 people before me

09:03 AM    Patient walks to Counter 2

09:04 AM    Counter staff calls: "Queue #1"
            → INSTANT UPDATE:
              - All displays show: "Queue #1 - CALLED"
              - Display animates/blinks
              - Patient #1 goes to counter

09:05 AM    Counter staff marks: "IN SERVICE"
            → Counter 2 queue shows: 2,3,4,5,6 (Queue #1 in service)

09:06 AM    Counter staff completes: "COMPLETED" for Queue #1
            → SYSTEM RECORDS:
              - Service time: 1 minute
              - Saves to counter_service_history
              - Counter 2 occupancy: 3 → 2
              - System calls: "Queue #2"
            → ALL DISPLAYS UPDATE:
              - Counter 2 queue: 2,3,4,5,6
              - Display shows: "Queue #2 - CALLED NOW"

09:07 AM    Counter staff calls: "Queue #2"
09:08 AM    Counter staff marks: "CALLED"
09:09 AM    Counter staff marks: "IN SERVICE"

09:15 AM    Counter staff completes: "COMPLETED" for Queue #2
            → System calls: "Queue #3"
            → ADMISSION DESK sees:
              - Counter 2 capacity freed: 2 → 1
              - Can now allocate new patients there

09:20 AM    New patient arrives, PID: P042
            → Admin allocates to Counter 2 (still has capacity)
            → System assigns: P042 → Counter 2, Queue #7

...continues throughout the day...

DAILY ANALYTICS (Generated automatically):
├─ Total patients served: 87
├─ Average wait time: 6 minutes
├─ Average service time: 12 minutes
├─ Busiest counter: Counter 3 (Billing)
├─ Peak hours: 10 AM - 12 PM
└─ No-show rate: 2%
```

---

## 8. TESTING WORKFLOW

### Test Case 1: Basic Allocation
```
1. Admin opens: admission_desk.php
2. Searches: Patient ID = 1
3. Clicks: "Allocate Counter"
4. Expects: ✓ Counter 2, Queue #6
5. Verify:
   ├─ counter_allocations table has new record
   ├─ Admission desk shows updated occupancy
   ├─ Display terminal shows new queue number
   └─ Patient can see allocation on mobile
```

### Test Case 2: Multiple Allocations (Load Balancing)
```
1. Allocate 3 patients:
   - P001 → Counter ? (should be Counter 2: least occupied)
   - P002 → Counter ? (should be Counter 4: now least occupied)
   - P003 → Counter ? (should be Counter 5 or best available)

2. Verify load distribution:
   ├─ Patients evenly spread across counters
   ├─ Full counter (10 patients) skipped
   └─ Algorithm selects minimum occupancy
```

### Test Case 3: Status Updates
```
1. Allocate patient → Counter 2, Queue #6
2. Counter staff calls patient → UPDATE status='called'
3. Verify:
   ├─ Display terminal shows "Queue #6 - CALLED"
   ├─ Display animates/blinks
   ├─ Patient's mobile shows "Status: CALLED"
   └─ All updates within 3 seconds

4. Counter staff marks IN SERVICE
5. Verify:
   ├─ Display shows "Queue #6 - IN SERVICE"
   └─ Patient's mobile updates

6. Counter staff completes
7. Verify:
   ├─ Record moved to counter_service_history
   ├─ Counter occupancy decreases
   ├─ Next queue called automatically
   └─ Service analytics recorded
```

---

## 9. TROUBLESHOOTING WORKFLOW

| Issue | Cause | Solution |
|-------|-------|----------|
| "No available counters" | All counters full | Wait for completion or mark as no-show |
| Patient not found | Invalid PID | Verify with patient or create new registration |
| Display not updating | API not responding | Check database connection |
| Status stuck on "waiting" | Staff forgot to call | Counter staff clicks "Call Patient" |
| Multiple allocations for same patient | Data integrity issue | Check counter_allocations table for duplicates |

---

## 10. SYSTEM FILES CHECKLIST

✅ **Database Files:**
- counter_checkin_schema.sql - Database tables and structure

✅ **Admin Interface:**
- admission_desk.php - Patient search and allocation

✅ **API:**
- counter_allocation_api.php - Real-time operations (7 endpoints)

✅ **Display:**
- counter_display_terminal.php - Public and patient displays

✅ **Setup:**
- counter_system_setup.php - One-click initialization

✅ **Documentation:**
- COUNTER_CHECKIN_SYSTEM_GUIDE.md - Setup and API docs
- COUNTER_WORKFLOW_GUIDE.md - This file (complete workflow)

---

## 11. NEXT STEPS

1. **Run Setup Script:**
   ```
   http://localhost/hms/modules/admin/counter_system_setup.php
   ```

2. **Test Basic Workflow:**
   - Open Admission Desk
   - Search for patient
   - Allocate counter
   - Verify in Display Terminal

3. **Test Load Balancing:**
   - Allocate 10+ patients
   - Verify even distribution

4. **Test Real-Time Updates:**
   - Allocate patient
   - Mark as "called"
   - Verify instant updates on all displays

5. **Review Analytics:**
   - Check counter_service_history
   - Generate daily reports
   - Identify bottlenecks

---

**System Status: ✅ COMPLETE & READY TO USE**
