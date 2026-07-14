<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('doctor');

$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

// Get all unique patients of this doctor
$stmt = $pdo->prepare("
    SELECT DISTINCT u.name, u.email, p.id as patient_id,
           p.gender, p.blood_type, p.phone, p.date_of_birth,
           COUNT(a.id) as total_appointments,
           MAX(t.slot_datetime) as last_visit
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN time_slots t ON a.slot_id = t.id
    WHERE a.doctor_id = ? AND a.status != 'cancelled'
    GROUP BY p.id
    ORDER BY last_visit DESC
");
$stmt->execute([$doctor['id']]);
$patients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand">
        <i class="fas fa-hospital-alt"></i> Smart Clinic
    </div>
    <a href="dashboard.php"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="schedule.php"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php" class="active"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Patients</h5>
        <span class="user-info">
            <i class="fas fa-user-md"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users me-2"></i> All My Patients</span>
            <span class="badge bg-light text-primary"><?= count($patients) ?> Total</span>
        </div>
        <div class="card-body">

            <!-- Search Box (JS) -->
            <input type="text" id="searchPatient" class="form-control mb-3"
                placeholder="Search by name or email...">

            <?php if (empty($patients)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No patients found yet.</p>
                </div>
            <?php else: ?>
                <div class="row" id="patientsContainer">
                    <?php foreach ($patients as $pat): ?>
                    <div class="col-md-6 mb-4 patient-card">
                        <div class="card border shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3">
                                        <i class="fas fa-user-circle fa-3x text-primary"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold">
                                            <?= htmlspecialchars($pat['name']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?= htmlspecialchars($pat['email']) ?>
                                        </small>
                                    </div>
                                </div>

                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <strong class="text-primary">
                                            <?= $pat['blood_type'] ?? 'N/A' ?>
                                        </strong>
                                        <p class="text-muted small mb-0">Blood Type</p>
                                    </div>
                                    <div class="col-4">
                                        <strong class="text-primary">
                                            <?= $pat['gender'] ? ucfirst($pat['gender']) : 'N/A' ?>
                                        </strong>
                                        <p class="text-muted small mb-0">Gender</p>
                                    </div>
                                    <div class="col-4">
                                        <strong class="text-primary">
                                            <?= $pat['total_appointments'] ?>
                                        </strong>
                                        <p class="text-muted small mb-0">Visits</p>
                                    </div>
                                </div>

                                <p class="text-muted small mb-1">
                                    <i class="fas fa-phone me-1"></i>
                                    <?= $pat['phone'] ? htmlspecialchars($pat['phone']) : 'No phone' ?>
                                </p>
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-clock me-1"></i>
                                    Last visit:
                                    <?= date('d M Y', strtotime($pat['last_visit'])) ?>
                                </p>

                                <a href="prescriptions.php?patient_id=<?= $pat['patient_id'] ?>"
                                    class="btn btn-outline-primary btn-sm w-100">
                                    <i class="fas fa-prescription me-1"></i> View Prescriptions
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live search by name or email
document.getElementById('searchPatient').addEventListener('input', function() {
    var filter  = this.value.toLowerCase();
    var cards   = document.querySelectorAll('.patient-card');

    cards.forEach(function(card) {
        var text = card.textContent.toLowerCase();
        card.style.display = text.includes(filter) ? 'block' : 'none';
    });
});
</script>
</body>
</html>