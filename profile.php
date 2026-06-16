<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include 'system/config/connection.php';
/** @var mysqli $database */

$usertype = $_SESSION['usertype'];

if ($usertype == 'a') {
    // Admin profile
    $email = $_SESSION['email'];
    $result = $database->query("SELECT * FROM admin WHERE aemail = '$email'");
    $user = $result->fetch_assoc();
    $dashboard_url = "dashboard.php";
} elseif ($usertype == 'd') {
    // Doctor profile
    $docid = $_SESSION['docid'];
    $result = $database->query("SELECT * FROM doctor WHERE docid = $docid");
    $user = $result->fetch_assoc();
    $dashboard_url = "dashboard.php";
} elseif ($usertype == 'p') {
    // Patient profile
    $pid = $_SESSION['pid'];
    $result = $database->query("SELECT * FROM patient WHERE pid = $pid");
    $user = $result->fetch_assoc();
    $dashboard_url = "dashboard.php";
} else {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">🏥 HMS</div>
        <ul class="navbar-menu">
            <li><a href="<?php echo $dashboard_url; ?>">Dashboard</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="max-width: 600px; margin: 50px auto;">
        <h1>My Profile</h1>

        <?php if ($user): ?>
        <div class="card">
            <div class="card-header">Profile Information</div>
            <div class="card-body">
                <table class="table">
                    <tbody>
                        <?php
                        foreach ($user as $key => $value) {
                            $display_key = ucfirst(str_replace('_', ' ', $key));
                            echo "<tr>";
                            echo "<td><strong>" . $display_key . "</strong></td>";
                            echo "<td>" . htmlspecialchars($value) . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <a href="<?php echo $dashboard_url; ?>" class="btn btn-primary">Back to Dashboard</a>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Profile not found</div>
        <?php endif; ?>
    </div>
</body>
</html>
