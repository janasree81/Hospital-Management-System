# Consultation & E-Prescription Platform: Quick Reference

## 📁 File Structure

```
modules/consultation/
├── consultation_schema.sql              (~500 lines)   ✅ Database schema
├── ConsultationManager.php              (~450 lines)   ✅ Consultation orchestration
├── DrugInteractionChecker.php           (~400 lines)   ✅ Interaction analysis
├── PrescriptionValidator.php            (~400 lines)   ✅ 10-point validation
├── PrescriptionEngine.php               (~350 lines)   ✅ Prescription lifecycle
├── consultation_dashboard.php            (~750 lines)   ✅ Doctor UI
├── consultation_apis.php                (~450 lines)   ✅ 23 REST endpoints
├── init_consultation_system.php         (~300 lines)   ✅ Database init
└── CONSULTATION_PLATFORM_DOCUMENTATION.md            ✅ Full docs

pharmacy/
├── prescription_verification.php        (~400 lines)   ✅ Pharmacy UI
└── (integration with consultation system)

```

## 🚀 Quick Start (5 Steps)

```
1. Initialize Database
   → http://localhost/hms/modules/consultation/init_consultation_system.php
   → All 18 tables created with sample data

2. Access Doctor Dashboard
   → http://localhost/hms/doctor/consultation_dashboard.php
   → Create consultation → Add drugs → Check interactions → Sign

3. Test API Endpoints
   → POST: /consultation_apis.php?action=create_consultation
   → GET: /consultation_apis.php?action=search_drugs

4. Access Pharmacy Interface
   → http://localhost/hms/pharmacy/prescription_verification.php
   → Verify pending prescriptions → Dispense → Patient notified

5. Monitor System
   → Database: emr_audit_log table
   → Notifications: consultation_notifications table
```

## 🔑 Key Classes & Methods

### ConsultationManager
```php
$manager = new ConsultationManager($database);

$manager->createConsultation($patient_id, $doctor_id, $type, $chief_complaint);
$manager->updateConsultationNotes($consultation_id, $notes, $vital_signs);
$manager->addDiagnosis($consultation_id, $icd_code, $description, $severity);
$manager->orderInvestigation($consultation_id, $type, $tests, $urgency);
$manager->createReferral($consultation_id, $type, $department, $reason);
```

### DrugInteractionChecker
```php
$checker = new DrugInteractionChecker($database);

$result = $checker->checkMultiDrugInteractions($drug_ids, $patient_data);
// Returns: {risk_level, interactions, contraindications, warnings}

$pair = $checker->checkDrugPair($drug_id_1, $drug_id_2);
$contra = $checker->checkContraindications($drug_id, $patient_data);
```

### PrescriptionValidator
```php
$validator = new PrescriptionValidator($database, $checker);

$result = $validator->validatePrescription($prescription_id);
// Returns: {valid, errors[], warnings[], critical_flags[], requires_override}
```

### PrescriptionEngine
```php
$engine = new PrescriptionEngine($database);

$rx_id = $engine->createPrescription($consultation_id, $patient_id, $doctor_id);
$engine->addDrugToPrescription($rx_id, $drug_id, $dose, $frequency);
$engine->signPrescription($rx_id, $password);
$engine->sendToPharmacy($rx_id);
```

## 📊 Database Tables (18 Total)

**Drug Formulary (5)**: drugs_formulary, drug_brands, drug_interactions, drug_contraindications, drugs_dosage_guidelines

**Consultation (3)**: consultations, consultation_diagnoses, cross_consultations

**Prescriptions (4)**: prescriptions, prescription_items, prescription_validations, prescription_history

**Investigations (2)**: investigation_orders, investigation_results

**Referrals (1)**: referrals

**Pharmacy (1)**: pharmacy_orders

**Notifications (1)**: consultation_notifications

**Audit (1)**: emr_audit_log

**Configuration (1)**: consultation_settings

## 🔗 API Endpoints (23 Total)

**Consultation**: create, update, add_diagnosis, get

**Prescription**: create, add_drug, sign, send_to_pharmacy, validate, get

**Drug Search**: search, get_drug_brands, check_interactions, get_drug_info

**Investigation**: order_investigation

**Referral**: create_referral, create_cross_consultation

**Utility**: get_recent_patients, get_consultation_history, get_patient_info

## 📋 Prescription Validation Checklist

```
1. ✓ Expiry date valid?
2. ✓ Patient allergies clear?
3. ✓ Drug interactions checked? (multi-drug)
4. ✓ Dose within guidelines?
5. ✓ No duplicate drug class?
6. ✓ No drug-condition contraindication?
7. ✓ Lab values compatible? (renal/hepatic)
8. ✓ Quantity/duration reasonable?
9. ✓ Refill count OK?
10. ✓ Digital signature present?
```

## ⚠️ Severity Levels

**Drug Interactions**: 0=none, 1-24=low, 25-49=moderate, 50-74=high, 75+=critical

**Diagnoses**: mild, moderate, severe, critical

**Prescriptions**: info, warning, critical

**Investigations**: routine, urgent, stat

## 🔐 Security

- Prepared statements (MySQLi)
- Session authentication
- Digital signatures (SHA256)
- EMR audit logging
- Password verification

## 🐛 Common Issues & Fixes

| Issue | Cause | Fix |
|-------|-------|-----|
| Drug not found | Database not initialized | Run init_consultation_system.php |
| Interactions not checking | DrugInteractionChecker not loaded | Add include in consultation_apis.php |
| Prescription won't sign | Wrong password | Verify doctor session |
| Pharmacy order missing | DB constraint issue | Check pharmacy_orders table, foreign keys |
| Vitals not saving | Invalid JSON | Validate JSON format before update |

## 📱 Frontend Components

- 5-tab dashboard (Consultation, E-Prescription, Investigation, Referral, Drug Search)
- AJAX drug autocomplete
- Real-time interaction checking
- Signature pad (Canvas)
- Responsive design (mobile-friendly)
- Color-coded alerts
- Recent patients sidebar

## 💾 Data Flow

```
Doctor UI
  ↓
Consultation API (/consultation_apis.php)
  ↓
Manager Classes
  ├─ ConsultationManager
  ├─ PrescriptionEngine
  ├─ DrugInteractionChecker
  └─ PrescriptionValidator
  ↓
Database (18 tables)
  ├─ Prescriptions & Items
  ├─ Drug Information
  ├─ Validations & Flags
  ├─ Pharmacy Orders
  ├─ Investigations
  ├─ Audit Log
  └─ Notifications
  ↓
Pharmacy UI (prescription_verification.php)
  ↓
Patient Notifications
```

## 📈 Performance Tips

- Drug search is debounced (300ms)
- Database indexes on: patient_id, status, drug_name
- Pagination recommended for result sets > 100 rows
- Cache recently used drugs (localStorage)
- Lazy load investigation results

## 🔄 Integration Checklist

- [ ] Database initialized
- [ ] Doctor dashboard tested
- [ ] Drug search working
- [ ] Drug interactions checking
- [ ] Prescription validation working
- [ ] Digital signatures working
- [ ] Pharmacy interface tested
- [ ] Patient notifications configured
- [ ] EMR audit logging active
- [ ] All 23 API endpoints tested

## 📞 Support & Troubleshooting

**API Status Check**:
```bash
curl -X GET "http://localhost/hms/doctor/consultation_apis.php?action=search_drugs" \
  -H "Content-Type: application/json" \
  -d '{"search_term":"paracetamol"}'
```

**Database Health Check**:
```sql
SELECT COUNT(*) as total_tables FROM information_schema.tables 
WHERE table_schema = 'edoc' AND table_name LIKE 'consultation%' OR table_name LIKE 'prescription%' OR table_name LIKE 'drug%';
```

**Logging**:
- Check `emr_audit_log` table for all actions
- Check `consultation_notifications` for delivery status
- Check `prescription_validations` for validation history

## 📚 Related Systems

- **Counter System**: HMS queue management (separate module)
- **Patient Management**: Patient registration & medical history
- **Pharmacy System**: Prescription dispensing workflow
- **Lab System**: Investigation ordering & results
- **Admin Dashboard**: System analytics & reports

---

**Last Updated**: January 2024 | **Version**: 1.0 | **Status**: ✅ Production Ready

