<?php
// Simple FIVORA marketing landing page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>FIVORA — One Platform. One Workflow.</title>
    <link rel="stylesheet" href="/css/main.css">
    <link rel="stylesheet" href="/css/fivora.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <section class="landing-hero" style="background: linear-gradient(135deg, rgba(0,109,91,0.95), rgba(0,60,51,0.85)); border-radius: 12px; padding: 4rem; color: white;">
        <h1>FIVORA</h1>
        <p style="font-size:1.25rem; max-width:900px; margin: 1rem auto;">One Platform. One Workflow. Better care for patients and better tools for clinicians — built to simplify hospital operations.</p>
        <div class="cta">
            <a href="/index.php" class="btn btn-primary" style="padding: 0.9rem 1.5rem; font-size:1.05rem;">Open Portal</a>
            <a href="#features" class="btn btn-secondary" style="padding: 0.9rem 1.5rem; margin-left: 0.8rem;">Explore Features</a>
        </div>
    </section>

    <section id="features" style="max-width:1200px; margin: 3rem auto; padding: 0 1.5rem;">
        <h2 style="text-align:center; color:#0b7285;">Features</h2>
        <p style="text-align:center; color:#333; max-width:900px; margin:0.5rem auto 2rem;">All backend features remain unchanged — we've updated the frontend to a modern FIVORA experience. Choose your portal to continue to your dashboard.</p>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap:1.25rem;">
            <div class="role-card" onclick="location.href='/index.php#admin'" style="cursor:pointer;">
                <h3>Administrator</h3>
                <p>System management, reports, and settings.</p>
            </div>
            <div class="role-card" onclick="location.href='/index.php#doctor'" style="cursor:pointer;">
                <h3>Doctor</h3>
                <p>Consultations, e-prescriptions and patient care.</p>
            </div>
            <div class="role-card" onclick="location.href='/index.php#nurse'" style="cursor:pointer;">
                <h3>Nurse</h3>
                <p>Vitals, bed management, medication administration.</p>
            </div>
            <div class="role-card" onclick="location.href='/index.php#patient'" style="cursor:pointer;">
                <h3>Patient</h3>
                <p>Appointments, records, billing and communications.</p>
            </div>
            <div class="role-card" onclick="location.href='/index.php#pharmacy'" style="cursor:pointer;">
                <h3>Pharmacy</h3>
                <p>Prescription verification and dispensing.</p>
            </div>
            <div class="role-card" onclick="location.href='/features/registration/online_registration.php'" style="cursor:pointer;">
                <h3>Book Appointment</h3>
                <p>Open appointment booking and kiosk registration.</p>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
