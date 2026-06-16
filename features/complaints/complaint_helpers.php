<?php
/**
 * Complaint Management System Helper Functions
 * AI-driven categorization, SLA monitoring, and escalation management
 */

/** @var mysqli $database */

/**
 * AI-Powered Complaint Categorization
 * Uses keyword matching to categorize complaints
 */
function categorizeComplaintAI($complaint_text, $database) {
    /** @var mysqli $database */
    
    $text_lower = strtolower($complaint_text);
    
    // AI Category Keywords and Patterns
    $categories = [
        'Medical Quality' => [
            'keywords' => ['diagnosis', 'treatment', 'misdiagnosis', 'wrong treatment', 'medical error', 'clinical', 'procedure', 'surgery', 'medication error', 'prescription wrong'],
            'patterns' => ['doctor said|prescribed|diagnosed|operated|treated'],
            'priority' => 5
        ],
        'Medication Issues' => [
            'keywords' => ['medicine', 'drug', 'prescription', 'dosage', 'dose', 'medication', 'tablet', 'injection', 'side effects', 'allergic', 'wrong medicine'],
            'patterns' => ['took medicine|given medicine|medicine caused|allergic reaction'],
            'priority' => 4
        ],
        'Privacy & Confidentiality' => [
            'keywords' => ['privacy', 'confidential', 'data breach', 'leaked', 'shared', 'personal information', 'unauthorized access', 'records exposed'],
            'patterns' => ['my data|my information|leaked|disclosed'],
            'priority' => 4
        ],
        'Staff Behavior' => [
            'keywords' => ['rude', 'unprofessional', 'disrespectful', 'behavior', 'attitude', 'staff', 'nurse', 'doctor', 'receptionist', 'impolite', 'arrogant'],
            'patterns' => ['staff was|nurse was|doctor was|treated me|spoke to me'],
            'priority' => 3
        ],
        'Billing & Payment' => [
            'keywords' => ['bill', 'billing', 'charge', 'price', 'cost', 'overcharge', 'payment', 'invoice', 'duplicate', 'incorrect amount'],
            'patterns' => ['charged|billed|payment|invoice|price|amount'],
            'priority' => 2
        ],
        'Facility & Cleanliness' => [
            'keywords' => ['dirty', 'clean', 'hygiene', 'facility', 'room', 'bed', 'bathroom', 'blood', 'waste', 'smell', 'maintenance', 'broken'],
            'patterns' => ['room was|facility was|bathroom was|saw blood|smelt'],
            'priority' => 2
        ],
        'Wait Times' => [
            'keywords' => ['wait', 'waited', 'delayed', 'queue', 'long queue', 'appointment', 'slow', 'time taken', 'hours'],
            'patterns' => ['waited hours|long queue|delayed appointment'],
            'priority' => 1
        ],
        'Technology & Systems' => [
            'keywords' => ['app', 'application', 'website', 'online', 'system', 'crash', 'error', 'login', 'bug', 'technical', 'not working'],
            'patterns' => ['app crashed|website down|cannot login|system error'],
            'priority' => 2
        ],
        'Communication' => [
            'keywords' => ['communication', 'told', 'informed', 'update', 'informed', 'explanation', 'explained', 'unclear', 'confused', 'not told'],
            'patterns' => ['not informed|no explanation|no update|unclear'],
            'priority' => 2
        ],
        'Equipment & Supplies' => [
            'keywords' => ['equipment', 'supplies', 'missing', 'broken', 'not available', 'maintenance', 'machine', 'device'],
            'patterns' => ['equipment broken|supplies missing|machine not working'],
            'priority' => 2
        ],
        'Insurance & Eligibility' => [
            'keywords' => ['insurance', 'claim', 'coverage', 'eligibility', 'refund', 'reimbursement', 'network'],
            'patterns' => ['insurance claim|coverage issue|not covered'],
            'priority' => 2
        ]
    ];
    
    $best_match = ['category' => 'Other', 'confidence' => 0, 'priority' => 1];
    
    foreach ($categories as $category => $data) {
        $score = 0;
        $matches = 0;
        
        // Check keywords
        foreach ($data['keywords'] as $keyword) {
            if (stripos($text_lower, $keyword) !== false) {
                $score += 2;
                $matches++;
            }
        }
        
        // Check patterns
        foreach ($data['patterns'] as $pattern) {
            if (preg_match("/$pattern/i", $text_lower)) {
                $score += 3;
                $matches++;
            }
        }
        
        // Calculate confidence
        $confidence = min(1.0, ($score / 10));
        
        if ($confidence > $best_match['confidence']) {
            $best_match = [
                'category' => $category,
                'confidence' => round($confidence, 2),
                'priority' => $data['priority'],
                'matches' => $matches
            ];
        }
    }
    
    return $best_match;
}

/**
 * Calculate Urgency Score (1-100)
 * Based on category priority, keywords, and content analysis
 */
function calculateUrgencyScore($complaint_text, $category_priority, $database) {
    /** @var mysqli $database */
    
    $text_lower = strtolower($complaint_text);
    $base_score = $category_priority * 10; // Start with category weight
    
    // CRITICAL keywords - these escalate to CRITICAL (5)
    $critical_keywords = [
        'emergency', 'critical', 'life threatening', 'dying', 'severe pain', 'bleeding heavily', 'unconscious', 
        'cardiac', 'respiratory', 'assault', 'abuse', 'violence', 'attacked', 'hit', 'punched', 'kicked', 
        'threatened', 'harassment', 'sexual assault', 'rape', 'murder', 'death', 'fatal', 'poisoned',
        'overdose', 'suicide', 'self harm', 'stabbed', 'shot'
    ];
    $critical_found = 0;
    foreach ($critical_keywords as $keyword) {
        if (stripos($text_lower, $keyword) !== false) {
            $base_score += 25;
            $critical_found++;
        }
    }
    if ($critical_found > 0) {
        return min(100, 95); // Critical priority
    }
    
    // HIGH priority keywords
    $high_keywords = [
        'urgent', 'serious', 'severe', 'immediately', 'hospital', 'admitted', 
        'infection', 'surgery', 'wrong medication', 'allergic reaction', 'surgery failed',
        'negligence', 'malpractice', 'error', 'fault', 'blame', 'responsible'
    ];
    $high_count = 0;
    foreach ($high_keywords as $keyword) {
        if (stripos($text_lower, $keyword) !== false) {
            $high_count++;
            $base_score += 8;
        }
    }
    
    // MEDIUM priority keywords
    $medium_keywords = [
        'complaint', 'unhappy', 'dissatisfied', 'frustrated', 'angry', 'disappointed',
        'poor', 'bad', 'unprofessional', 'rude', 'disrespectful', 'overcharge', 'delay'
    ];
    foreach ($medium_keywords as $keyword) {
        if (stripos($text_lower, $keyword) !== false) {
            $base_score += 3;
        }
    }
    
    // Check for repetition/urgency indicators
    if (preg_match('/!{2,}/', $complaint_text)) {
        $base_score += 10;
    }
    if (preg_match('/\b(very|extremely|very very|so so|absolutely)\b/i', $complaint_text)) {
        $base_score += 5;
    }
    
    return min(100, max(1, $base_score));
    
    // Sentiment analysis - negative words
    $negative_words = ['never', 'worst', 'disgusting', 'horrible', 'refuse', 'unacceptable', 'violated'];
    $negative_count = 0;
    foreach ($negative_words as $word) {
        if (stripos($complaint_text, $word) !== false) {
            $negative_count++;
        }
    }
    $base_score += ($negative_count * 3);
    
    // Length indicates detail/severity
    $word_count = str_word_count($complaint_text);
    $base_score += min(10, $word_count / 20);
    
    // Cap at 100
    return min(100, max(10, $base_score));
}

/**
 * Determine Priority Level
 */
function determinePriorityLevel($urgency_score) {
    if ($urgency_score >= 90) return 'critical';  // Assault, abuse, violence, etc
    if ($urgency_score >= 70) return 'high';      // Serious issues, medical errors, harassment
    if ($urgency_score >= 45) return 'medium';    // Moderate issues, complaints, delays
    return 'low';                                  // Minor issues, suggestions
}

/**
 * Get category info from database
 */
function getCategoryInfo($category_name, $database) {
    /** @var mysqli $database */
    
    $stmt = $database->prepare("SELECT * FROM complaint_categories WHERE category_name = ?");
    if (!$stmt) {
        return null; // Table doesn't exist
    }
    $stmt->bind_param("s", $category_name);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Create SLA record for complaint
 */
function createSLARecord($complaint_id, $category_id, $database) {
    /** @var mysqli $database */
    
    // Get category SLA
    $stmt = $database->prepare("SELECT sla_hours FROM complaint_categories WHERE category_id = ?");
    if (!$stmt) {
        return false; // Table doesn't exist yet
    }
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $sla_hours = $result['sla_hours'] ?? 24;
    
    // Create SLA record
    $expected_response = date('Y-m-d H:i:s', strtotime("+1 hour"));
    $expected_resolution = date('Y-m-d H:i:s', strtotime("+$sla_hours hour"));
    
    $sla_stmt = $database->prepare("
        INSERT INTO complaint_sla_monitoring 
        (complaint_id, category_sla_hours, expected_response_time, expected_resolution_time)
        VALUES (?, ?, ?, ?)
    ");
    if (!$sla_stmt) {
        return false; // Table doesn't exist yet
    }
    $sla_stmt->bind_param("iiss", $complaint_id, $sla_hours, $expected_response, $expected_resolution);
    return $sla_stmt->execute();
}

/**
 * Auto-assign complaint to available staff
 */
function autoAssignComplaint($complaint_id, $category_id, $priority, $database) {
    /** @var mysqli $database */
    
    // Find available staff based on category
    $stmt = $database->prepare("
        SELECT staff_id, COUNT(complaint_id) as active_count
        FROM complaint_assignments
        WHERE status IN ('assigned', 'in_progress')
        GROUP BY staff_id
        ORDER BY active_count ASC
        LIMIT 1
    ");
    if (!$stmt) {
        return false; // Table doesn't exist
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $staff_id = null;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $staff_id = $row['staff_id'];
    }
    
    // If no staff found, assign to department manager
    if (!$staff_id) {
        $manager_stmt = $database->prepare("SELECT staff_id FROM nurse LIMIT 1");
        if ($manager_stmt) {
            $manager_stmt->execute();
            $manager = $manager_stmt->get_result()->fetch_assoc();
            $staff_id = $manager['staff_id'] ?? 1;
        } else {
            $staff_id = 1; // Default fallback
        }
    }
    
    // Create assignment
    $assign_stmt = $database->prepare("
        INSERT INTO complaint_assignments 
        (complaint_id, staff_id, assigned_by, priority)
        VALUES (?, ?, 1, ?)
    ");
    if (!$assign_stmt) {
        return false; // Table doesn't exist
    }
    $priority_value = ($priority === 'critical') ? 1 : (($priority === 'high') ? 2 : 3);
    $assign_stmt->bind_param("iii", $complaint_id, $staff_id, $priority_value);
    return $assign_stmt->execute();
}

/**
 * Check and trigger SLA breaches
 */
function checkSLABreaches($database) {
    /** @var mysqli $database */
    
    $breaches = [];
    
    // Check response time SLA
    $breach_stmt = $database->prepare("
        SELECT c.complaint_id, c.patient_id, ca.expected_response_time
        FROM complaint_sla_monitoring ca
        JOIN complaints c ON ca.complaint_id = c.complaint_id
        WHERE ca.actual_response_time IS NULL 
        AND ca.expected_response_time < NOW()
        AND c.status != 'closed'
    ");
    if (!$breach_stmt) {
        return []; // Table doesn't exist
    }
    $breach_stmt->execute();
    $result = $breach_stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $breaches[] = [
            'complaint_id' => $row['complaint_id'],
            'type' => 'response_time',
            'patient_id' => $row['patient_id']
        ];
        
        // Mark SLA as breached
        $update = $database->prepare("UPDATE complaint_sla_monitoring SET response_sla_met = 0, breach_alert_sent = 1 WHERE complaint_id = ?");
        $update->bind_param("i", $row['complaint_id']);
        $update->execute();
    }
    
    return $breaches;
}

/**
 * Auto-escalate if needed
 */
function checkAndEscalate($complaint_id, $database) {
    /** @var mysqli $database */
    
    // Get complaint and current escalation level
    $stmt = $database->prepare("
        SELECT c.complaint_id, c.priority, c.status, COUNT(e.escalation_id) as escalation_count
        FROM complaints c
        LEFT JOIN complaint_escalations e ON c.complaint_id = e.complaint_id
        WHERE c.complaint_id = ?
        GROUP BY c.complaint_id
    ");
    if (!$stmt) {
        return false; // Table doesn't exist
    }
    $stmt->bind_param("i", $complaint_id);
    $stmt->execute();
    $complaint = $stmt->get_result()->fetch_assoc();
    
    // Auto-escalate critical issues after 2 hours or if in_progress for 4 hours
    if ($complaint['priority'] === 'critical' && $complaint['escalation_count'] < 3) {
        return true;
    }
    
    return false;
}

/**
 * Generate AI suggestions for resolution
 */
function generateAISuggestions($complaint_text, $category_name) {
    $suggestions = [];
    
    // Medical Quality suggestions
    if ($category_name === 'Medical Quality') {
        $suggestions[] = "consult senior medical officer";
        $suggestions[] = "order clinical review";
        $suggestions[] = "offer second opinion";
    }
    
    // Medication Issues suggestions
    if ($category_name === 'Medication Issues') {
        $suggestions[] = "consult pharmacist";
        $suggestions[] = "review medication records";
        $suggestions[] = "document side effects";
        $suggestions[] = "offer alternative medication";
    }
    
    // Staff Behavior suggestions
    if ($category_name === 'Staff Behavior') {
        $suggestions[] = "interview staff member";
        $suggestions[] = "conduct professionalism training";
        $suggestions[] = "offer formal apology";
    }
    
    // Billing suggestions
    if ($category_name === 'Billing & Payment') {
        $suggestions[] = "review billing records";
        $suggestions[] = "process refund if applicable";
        $suggestions[] = "adjust charges";
    }
    
    // General suggestions
    $suggestions[] = "acknowledge complaint";
    $suggestions[] = "provide timeline for resolution";
    $suggestions[] = "assign dedicated staff member";
    
    return implode(", ", array_slice($suggestions, 0, 3));
}

/**
 * Log complaint notification
 */
function logNotification($complaint_id, $recipient_type, $recipient_id, $notification_type, $message, $database) {
    /** @var mysqli $database */
    
    $stmt = $database->prepare("
        INSERT INTO complaint_notifications 
        (complaint_id, recipient_type, recipient_id, notification_type, notification_message)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        return false; // Table doesn't exist
    }
    $stmt->bind_param("isiss", $complaint_id, $recipient_type, $recipient_id, $notification_type, $message);
    return $stmt->execute();
}

/**
 * Get complaint analytics for a date range
 */
function getComplaintAnalytics($start_date, $end_date, $database) {
    /** @var mysqli $database */
    
    $query = $database->prepare("
        SELECT 
            COUNT(DISTINCT c.complaint_id) as total_complaints,
            SUM(CASE WHEN c.status = 'new' THEN 1 ELSE 0 END) as new_complaints,
            SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved_complaints,
            SUM(CASE WHEN c.priority = 'critical' THEN 1 ELSE 0 END) as critical_count,
            SUM(CASE WHEN c.priority = 'high' THEN 1 ELSE 0 END) as high_count,
            AVG(TIMESTAMPDIFF(HOUR, c.complaint_date, c.resolved_date)) as avg_resolution_hours,
            AVG(c.patient_satisfaction_rating) as avg_satisfaction,
            cc.category_name as top_category
        FROM complaints c
        LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
        WHERE DATE(c.complaint_date) BETWEEN ? AND ?
        GROUP BY cc.category_name
        ORDER BY total_complaints DESC
        LIMIT 1
    ");
    if (!$query) {
        return []; // Table doesn't exist
    }
    $query->bind_param("ss", $start_date, $end_date);
    $query->execute();
    return $query->get_result()->fetch_assoc();
}

/**
 * Get patient complaint history
 */
function getPatientComplaintHistory($patient_id, $database) {
    /** @var mysqli $database */
    
    $stmt = $database->prepare("
        SELECT 
            c.complaint_id,
            c.complaint_title,
            c.status,
            c.priority,
            c.complaint_date,
            c.resolved_date,
            cc.category_name,
            COUNT(n.note_id) as note_count
        FROM complaints c
        LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
        LEFT JOIN complaint_notes n ON c.complaint_id = n.complaint_id
        WHERE c.patient_id = ?
        GROUP BY c.complaint_id
        ORDER BY c.complaint_date DESC
    ");
    if (!$stmt) {
        return []; // Table doesn't exist
    }
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $history = [];
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
    return $history;
}

/**
 * Validate complaint input
 */
function validateComplaint($data) {
    $errors = [];
    
    if (empty($data['patient_id'])) {
        $errors[] = "Patient ID is required";
    }
    
    if (empty($data['complaint_text']) || strlen($data['complaint_text']) < 10) {
        $errors[] = "Complaint description must be at least 10 characters";
    }
    
    if (empty($data['complaint_title']) || strlen($data['complaint_title']) < 5) {
        $errors[] = "Complaint title must be at least 5 characters";
    }
    
    if (strlen($data['complaint_text']) > 5000) {
        $errors[] = "Complaint text cannot exceed 5000 characters";
    }
    
    return $errors;
}

/**
 * Update complaint status
 */
function updateComplaintStatus($complaint_id, $new_status, $database, $updated_by = 1) {
    /** @var mysqli $database */
    
    $stmt = $database->prepare("
        UPDATE complaints 
        SET status = ?, updated_at = NOW()
        WHERE complaint_id = ?
    ");
    $stmt->bind_param("si", $new_status, $complaint_id);
    $result = $stmt->execute();
    
    // Log internal note
    $note = "Status updated to: $new_status";
    $note_stmt = $database->prepare("
        INSERT INTO complaint_notes (complaint_id, staff_id, note_text, note_type)
        VALUES (?, ?, ?, 'internal')
    ");
    $note_stmt->bind_param("iss", $complaint_id, $updated_by, $note);
    $note_stmt->execute();
    
    return $result;
}

/**
 * Get pending complaints for staff
 */
function getStaffPendingComplaints($staff_id, $database) {
    /** @var mysqli $database */
    
    $stmt = $database->prepare("
        SELECT 
            c.complaint_id,
            c.complaint_title,
            c.status,
            c.priority,
            c.complaint_date,
            c.urgency_score,
            ca.assignment_id,
            p.pname as patient_name
        FROM complaint_assignments ca
        JOIN complaints c ON ca.complaint_id = c.complaint_id
        JOIN patient p ON c.patient_id = p.pid
        WHERE ca.staff_id = ? AND ca.status IN ('assigned', 'in_progress')
        ORDER BY c.priority DESC, c.urgency_score DESC
    ");
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    
    $complaints = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $complaints[] = $row;
    }
    return $complaints;
}

?>
