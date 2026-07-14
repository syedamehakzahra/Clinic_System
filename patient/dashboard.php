<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

// Get patient info
$stmt = $pdo->prepare("SELECT p.*, u.name, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

// Count appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$stmt->execute([$patient['id']]);
$total_appointments = $stmt->fetchColumn();

// Count pending appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'pending'");
$stmt->execute([$patient['id']]);
$pending_appointments = $stmt->fetchColumn();

// Count prescriptions
$stmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?");
$stmt->execute([$patient['id']]);
$total_prescriptions = $stmt->fetchColumn();

// Get recent appointments
$stmt = $pdo->prepare("
    SELECT a.*, d.id as doc_id, u.name as doctor_name, s.name as specialization, t.slot_datetime
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    JOIN time_slots t ON a.slot_id = t.id
    WHERE a.patient_id = ?
    ORDER BY t.slot_datetime DESC
    LIMIT 5
");
$stmt->execute([$patient['id']]);
$recent_appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard</title>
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
    <a href="dashboard.php" class="active"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="book_appointment.php"><i class="fas fa-calendar-plus me-2"></i> Book Appointment</a>
    <a href="my_appointments.php"><i class="fas fa-calendar-check me-2"></i> My Appointments</a>
    <a href="my_prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="my_records.php"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <!-- Top Navbar -->
    <div class="top-navbar">
        <h5 class="mb-0">Patient Dashboard</h5>
        <span class="user-info">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <!-- Stat Cards -->
    <div class="row">
        <div class="col-md-4">
            <div class="stat-card bg-blue">
                <h3><?= $total_appointments ?></h3>
                <p><i class="fas fa-calendar-alt me-1"></i> Total Appointments</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-orange">
                <h3><?= $pending_appointments ?></h3>
                <p><i class="fas fa-clock me-1"></i> Pending Appointments</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-green">
                <h3><?= $total_prescriptions ?></h3>
                <p><i class="fas fa-prescription me-1"></i> Prescriptions</p>
            </div>
        </div>
    </div>

    <!-- Recent Appointments -->
    <div class="card shadow mt-3">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-calendar-check me-2"></i> Recent Appointments
        </div>
        <div class="card-body">
            <?php if (empty($recent_appointments)): ?>
                <p class="text-muted text-center">No appointments yet.
                    <a href="book_appointment.php">Book one now!</a>
                </p>
            <?php else: ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Specialization</th>
                            <th>Date & Time</th>
                            <th>Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_appointments as $apt): ?>
                        <tr>
                            <td><?= htmlspecialchars($apt['doctor_name']) ?></td>
                            <td><?= htmlspecialchars($apt['specialization']) ?></td>
                            <td><?= date('d M Y, h:i A', strtotime($apt['slot_datetime'])) ?></td>
                            <td>
                                <span class="badge <?= $apt['type'] === 'emergency' ? 'bg-danger' : 'bg-secondary' ?>">
                                    <?= ucfirst($apt['type']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php
                                        echo match($apt['status']) {
                                            'pending'   => 'bg-warning text-dark',
                                            'confirmed' => 'bg-primary',
                                            'completed' => 'bg-success',
                                            'cancelled' => 'bg-danger',
                                            default     => 'bg-secondary'
                                        };
                                    ?>">
                                    <?= ucfirst($apt['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>