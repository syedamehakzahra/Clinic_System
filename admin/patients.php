<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

// Delete patient
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'patient'")->execute([$user_id]);
    header("Location: patients.php?msg=deleted");
    exit();
}

// Get all patients
$patients = $pdo->query("
    SELECT p.*, u.name, u.email, u.created_at,
           COUNT(a.id) as total_appointments
    FROM patients p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN appointments a ON p.id = a.patient_id
    GROUP BY p.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients</title>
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
    <a href="doctors.php"><i class="fas fa-user-md me-2"></i> Doctors</a>
    <a href="patients.php" class="active"><i class="fas fa-users me-2"></i> Patients</a>
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="specializations.php"><i class="fas fa-stethoscope me-2"></i> Specializations</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Manage Patients</h5>
        <span class="user-info">
            <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> Patient deleted successfully.
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users me-2"></i> All Patients</span>
            <span class="badge bg-light text-primary"><?= count($patients) ?> Total</span>
        </div>
        <div class="card-body">

            <input type="text" id="searchPatient"
                class="form-control mb-3"
                placeholder="Search by name or email...">

            <?php if (empty($patients)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No patients found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="patientsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Blood Type</th>
                                <th>Phone</th>
                                <th>Appointments</th>
                                <th>Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $i => $pat): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($pat['name']) ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($pat['email']) ?>
                                    </small>
                                </td>
                                <td><?= $pat['gender'] ? ucfirst($pat['gender']) : 'N/A' ?></td>
                                <td>
                                    <span class="badge bg-danger">
                                        <?= $pat['blood_type'] ?? 'N/A' ?>
                                    </span>
                                </td>
                                <td><?= $pat['phone'] ?? 'N/A' ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= $pat['total_appointments'] ?>
                                    </span>
                                </td>
                                <td><?= date('d M Y', strtotime($pat['created_at'])) ?></td>
                                <td>
                                    <a href="patients.php?delete=<?= $pat['user_id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this patient? All their data will be lost.')">
                                        <i class="fas fa-trash"></i>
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
<script>
document.getElementById('searchPatient').addEventListener('input', function() {
    var filter = this.value.toLowerCase();
    var rows   = document.querySelectorAll('#patientsTable tbody tr');
    rows.forEach(function(row) {
        var text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>