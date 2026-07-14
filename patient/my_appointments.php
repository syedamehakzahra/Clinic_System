<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

// Cancel appointment
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $apt_id = $_GET['cancel'];
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ?");
    $stmt->execute([$apt_id, $patient['id']]);
    header("Location: my_appointments.php?msg=cancelled");
    exit();
}

// Get all appointments
$stmt = $pdo->prepare("
    SELECT a.*, u.name as doctor_name, s.name as specialization, t.slot_datetime
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    JOIN time_slots t ON a.slot_id = t.id
    WHERE a.patient_id = ?
    ORDER BY t.slot_datetime DESC
");
$stmt->execute([$patient['id']]);
$appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments</title>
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
    <a href="book_appointment.php"><i class="fas fa-calendar-plus me-2"></i> Book Appointment</a>
    <a href="my_appointments.php" class="active"><i class="fas fa-calendar-check me-2"></i> My Appointments</a>
    <a href="my_prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="my_records.php"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Appointments</h5>
        <span class="user-info">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
        <div class="alert alert-warning">
            <i class="fas fa-times-circle me-2"></i> Appointment cancelled successfully.
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-calendar-check me-2"></i> All My Appointments</span>
            <a href="book_appointment.php" class="btn btn-light btn-sm">
                <i class="fas fa-plus me-1"></i> Book New
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($appointments)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No appointments found.</p>
                    <a href="book_appointment.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus me-2"></i> Book an Appointment
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $i => $apt): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><i class="fas fa-user-md text-primary me-1"></i>
                                    <?= htmlspecialchars($apt['doctor_name']) ?>
                                </td>
                                <td><?= htmlspecialchars($apt['specialization']) ?></td>
                                <td><?= date('d M Y, h:i A', strtotime($apt['slot_datetime'])) ?></td>
                                <td>
                                    <span class="badge <?= $apt['type'] === 'emergency' ? 'bg-danger' : 'bg-secondary' ?>">
                                        <?= ucfirst($apt['type']) ?>
                                    </span>
                                </td>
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
                                    <?php if ($apt['status'] === 'pending' || $apt['status'] === 'confirmed'): ?>
                                        <a href="#" class="btn btn-danger btn-sm"
                                            onclick="confirmCancel(<?= $apt['id'] ?>)">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">No action</span>
                                    <?php endif; ?>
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
<script>
function confirmCancel(id) {
    if (confirm('Are you sure you want to cancel this appointment?')) {
        window.location.href = 'my_appointments.php?cancel=' + id;
    }
}
</script>
</body>
</html>