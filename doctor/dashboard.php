<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('doctor');

// Get doctor info
$stmt = $pdo->prepare("
    SELECT d.*, u.name, u.email, s.name as specialization
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE d.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

// Count today's appointments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM appointments a
    JOIN time_slots t ON a.slot_id = t.id
    WHERE a.doctor_id = ? AND DATE(t.slot_datetime) = CURDATE()
    AND a.status != 'cancelled'
");
$stmt->execute([$doctor['id']]);
$today_appointments = $stmt->fetchColumn();

// Count total appointments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND status != 'cancelled'
");
$stmt->execute([$doctor['id']]);
$total_appointments = $stmt->fetchColumn();

// Count pending appointments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND status = 'pending'
");
$stmt->execute([$doctor['id']]);
$pending_appointments = $stmt->fetchColumn();

// Count total patients
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT patient_id) FROM appointments 
    WHERE doctor_id = ? AND status != 'cancelled'
");
$stmt->execute([$doctor['id']]);
$total_patients = $stmt->fetchColumn();

// Get today's appointments list
$stmt = $pdo->prepare("
    SELECT a.*, u.name as patient_name, t.slot_datetime
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN time_slots t ON a.slot_id = t.id
    WHERE a.doctor_id = ? AND DATE(t.slot_datetime) = CURDATE()
    AND a.status != 'cancelled'
    ORDER BY t.slot_datetime ASC
");
$stmt->execute([$doctor['id']]);
$today_list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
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
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="schedule.php"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Doctor Dashboard</h5>
        <span class="user-info">
            <i class="fas fa-user-md"></i>
            Dr. <?= htmlspecialchars($doctor['name']) ?>
            <small class="text-muted ms-1">(<?= htmlspecialchars($doctor['specialization']) ?>)</small>
        </span>
    </div>

    <!-- Stat Cards -->
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card bg-blue">
                <h3><?= $today_appointments ?></h3>
                <p><i class="fas fa-calendar-day me-1"></i> Today's Appointments</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-orange">
                <h3><?= $pending_appointments ?></h3>
                <p><i class="fas fa-clock me-1"></i> Pending</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-green">
                <h3><?= $total_appointments ?></h3>
                <p><i class="fas fa-calendar-check me-1"></i> Total Appointments</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-red">
                <h3><?= $total_patients ?></h3>
                <p><i class="fas fa-users me-1"></i> Total Patients</p>
            </div>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="card shadow mt-3">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-calendar-day me-2"></i> Today's Appointments</span>
            <a href="appointments.php" class="btn btn-light btn-sm">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($today_list)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No appointments today.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Patient</th>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_list as $i => $apt): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <i class="fas fa-user text-primary me-1"></i>
                                    <?= htmlspecialchars($apt['patient_name']) ?>
                                </td>
                                <td><?= date('h:i A', strtotime($apt['slot_datetime'])) ?></td>
                                <td>
                                    <span class="badge <?= $apt['type'] === 'emergency' ? 'bg-danger' : 'bg-secondary' ?>">
                                        <?= ucfirst($apt['type']) ?>
                                    </span>
                                </td>
                                <td><?= $apt['reason'] ? htmlspecialchars(substr($apt['reason'], 0, 30)) . '...' : 'N/A' ?></td>
                                <td>
                                    <span class="badge
                                        <?php echo match($apt['status']) {
                                            'pending'   => 'bg-warning text-dark',
                                            'confirmed' => 'bg-primary',
                                            'completed' => 'bg-success',
                                            'cancelled' => 'bg-danger',
                                            default     => 'bg-secondary'
                                        }; ?>">
                                        <?= ucfirst($apt['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="appointments.php?id=<?= $apt['id'] ?>"
                                        class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>