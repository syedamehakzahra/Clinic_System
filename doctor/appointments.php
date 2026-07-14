<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('doctor');

// Get doctor info
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

// Update appointment status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $apt_id = $_GET['id'];
    $action = $_GET['action'];

    $allowed = ['confirmed', 'completed', 'cancelled'];
    if (in_array($action, $allowed)) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$action, $apt_id, $doctor['id']]);
    }
    header("Location: appointments.php?msg=" . $action);
    exit();
}

// Filter by status
$filter = $_GET['filter'] ?? 'all';
$where  = "WHERE a.doctor_id = ?";
if ($filter !== 'all') {
    $where .= " AND a.status = '$filter'";
}

// Get all appointments
$stmt = $pdo->prepare("
    SELECT a.*, u.name as patient_name, t.slot_datetime,
           p.blood_type, p.gender
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN time_slots t ON a.slot_id = t.id
    $where
    ORDER BY t.slot_datetime DESC
");
$stmt->execute([$doctor['id']]);
$appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments</title>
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
    <a href="appointments.php" class="active"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="schedule.php"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Appointments</h5>
        <span class="user-info">
            <i class="fas fa-user-md"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            Appointment marked as <strong><?= ucfirst($_GET['msg']) ?></strong> successfully.
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="mb-3">
        <a href="appointments.php?filter=all"
            class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm me-1">
            All
        </a>
        <a href="appointments.php?filter=pending"
            class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?> btn-sm me-1">
            Pending
        </a>
        <a href="appointments.php?filter=confirmed"
            class="btn <?= $filter === 'confirmed' ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm me-1">
            Confirmed
        </a>
        <a href="appointments.php?filter=completed"
            class="btn <?= $filter === 'completed' ? 'btn-success' : 'btn-outline-success' ?> btn-sm me-1">
            Completed
        </a>
        <a href="appointments.php?filter=cancelled"
            class="btn <?= $filter === 'cancelled' ? 'btn-danger' : 'btn-outline-danger' ?> btn-sm">
            Cancelled
        </a>
    </div>

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-calendar-check me-2"></i> Appointments
        </div>
        <div class="card-body">
            <?php if (empty($appointments)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No appointments found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="appointmentsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Patient</th>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $i => $apt): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <i class="fas fa-user text-primary me-1"></i>
                                    <?= htmlspecialchars($apt['patient_name']) ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= $apt['gender'] ? ucfirst($apt['gender']) : '' ?>
                                        <?= $apt['blood_type'] ? '| ' . $apt['blood_type'] : '' ?>
                                    </small>
                                </td>
                                <td><?= date('d M Y, h:i A', strtotime($apt['slot_datetime'])) ?></td>
                                <td>
                                    <span class="badge <?= $apt['type'] === 'emergency' ? 'bg-danger' : 'bg-secondary' ?>">
                                        <?= ucfirst($apt['type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $apt['reason']
                                        ? htmlspecialchars(substr($apt['reason'], 0, 40)) . '...'
                                        : 'N/A' ?>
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
                                    <?php if ($apt['status'] === 'pending'): ?>
                                        <a href="appointments.php?action=confirmed&id=<?= $apt['id'] ?>"
                                            class="btn btn-primary btn-sm mb-1"
                                            onclick="return confirm('Confirm this appointment?')">
                                            <i class="fas fa-check"></i> Confirm
                                        </a>
                                        <a href="appointments.php?action=cancelled&id=<?= $apt['id'] ?>"
                                            class="btn btn-danger btn-sm mb-1"
                                            onclick="return confirm('Cancel this appointment?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php elseif ($apt['status'] === 'confirmed'): ?>
                                        <a href="appointments.php?action=completed&id=<?= $apt['id'] ?>"
                                            class="btn btn-success btn-sm mb-1"
                                            onclick="return confirm('Mark as completed?')">
                                            <i class="fas fa-check-double"></i> Complete
                                        </a>
                                        <a href="prescriptions.php?apt_id=<?= $apt['id'] ?>&patient_id=<?= $apt['patient_id'] ?>"
                                            class="btn btn-warning btn-sm mb-1">
                                            <i class="fas fa-prescription"></i> Prescribe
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
// Live search filter
document.addEventListener('DOMContentLoaded', function() {
    var searchBox = document.createElement('input');
    searchBox.type = 'text';
    searchBox.className = 'form-control mb-3';
    searchBox.placeholder = 'Search by patient name...';

    var table = document.getElementById('appointmentsTable');
    if (table) {
        table.parentNode.insertBefore(searchBox, table);

        searchBox.addEventListener('input', function() {
            var filter = this.value.toLowerCase();
            var rows   = table.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                var name = row.cells[1].textContent.toLowerCase();
                row.style.display = name.includes(filter) ? '' : 'none';
            });
        });
    }
});
</script>
</body>
</html>