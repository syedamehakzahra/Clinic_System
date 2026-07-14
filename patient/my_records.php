<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

// Get all medical records
$stmt = $pdo->prepare("
    SELECT mr.*, u.name as doctor_name, s.name as specialization
    FROM medical_records mr
    JOIN doctors d ON mr.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE mr.patient_id = ?
    ORDER BY mr.recorded_at DESC
");
$stmt->execute([$patient['id']]);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Medical Records</title>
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
    <a href="my_appointments.php"><i class="fas fa-calendar-check me-2"></i> My Appointments</a>
    <a href="my_prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="my_records.php" class="active"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Medical Records</h5>
        <span class="user-info">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if (empty($records)): ?>
        <div class="card shadow">
            <div class="card-body text-center py-5">
                <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                <p class="text-muted">No medical records found yet.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- Filter by type -->
        <div class="mb-3">
            <select class="form-select w-auto" id="filterType">
                <option value="all">All Record Types</option>
                <option value="lab_result">Lab Results</option>
                <option value="xray">X-Ray</option>
                <option value="scan">Scan</option>
                <option value="note">Doctor Notes</option>
                <option value="other">Other</option>
            </select>
        </div>

        <div class="row" id="recordsContainer">
            <?php foreach ($records as $record): ?>
            <div class="col-md-6 mb-4 record-item" data-type="<?= $record['record_type'] ?>">
                <div class="card shadow h-100">
                    <div class="card-header bg-primary text-white d-flex justify-content-between">
                        <span>
                            <?php
                            $icons = [
                                'lab_result' => 'fa-flask',
                                'xray'       => 'fa-x-ray',
                                'scan'       => 'fa-heartbeat',
                                'note'       => 'fa-notes-medical',
                                'other'      => 'fa-file-medical'
                            ];
                            $icon = $icons[$record['record_type']] ?? 'fa-file-medical';
                            ?>
                            <i class="fas <?= $icon ?> me-2"></i>
                            <?= ucfirst(str_replace('_', ' ', $record['record_type'])) ?>
                        </span>
                        <small><?= date('d M Y', strtotime($record['recorded_at'])) ?></small>
                    </div>
                    <div class="card-body">
                        <p class="mb-1">
                            <strong><i class="fas fa-user-md text-primary me-1"></i> Doctor:</strong>
                            <?= htmlspecialchars($record['doctor_name']) ?>
                        </p>
                        <p class="mb-1">
                            <strong><i class="fas fa-stethoscope text-primary me-1"></i> Specialization:</strong>
                            <?= htmlspecialchars($record['specialization']) ?>
                        </p>
                        <?php if ($record['content']): ?>
                        <p class="mb-1">
                            <strong><i class="fas fa-align-left text-primary me-1"></i> Notes:</strong>
                            <?= htmlspecialchars($record['content']) ?>
                        </p>
                        <?php endif; ?>
                        <?php if ($record['file_url']): ?>
                        <a href="<?= htmlspecialchars($record['file_url']) ?>"
                            target="_blank" class="btn btn-outline-primary btn-sm mt-2">
                            <i class="fas fa-download me-1"></i> View File
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Filter records by type using JavaScript
document.getElementById('filterType').addEventListener('change', function() {
    var selected = this.value;
    var items    = document.querySelectorAll('.record-item');

    items.forEach(function(item) {
        if (selected === 'all' || item.dataset.type === selected) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
});
</script>
</body>
</html>