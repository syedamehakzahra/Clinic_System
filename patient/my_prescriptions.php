<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

// Get all prescriptions with doctor info
$stmt = $pdo->prepare("
    SELECT p.*, u.name as doctor_name, s.name as specialization,
           a.notes as appointment_notes
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    JOIN appointments a ON p.appointment_id = a.id
    WHERE p.patient_id = ?
    ORDER BY p.issued_at DESC
");
$stmt->execute([$patient['id']]);
$prescriptions = $stmt->fetchAll();

// FIX: Load ALL prescription items in ONE query instead of N queries inside loop
// This prevents the N+1 query performance problem
$prescription_ids = array_column($prescriptions, 'id');
$items_by_prescription = [];

if (!empty($prescription_ids)) {
    $placeholders = implode(',', array_fill(0, count($prescription_ids), '?'));
    $stmt2 = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id IN ($placeholders) ORDER BY id ASC");
    $stmt2->execute($prescription_ids);
    foreach ($stmt2->fetchAll() as $item) {
        $items_by_prescription[$item['prescription_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prescriptions</title>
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
    <a href="my_prescriptions.php" class="active"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="my_records.php"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Prescriptions</h5>
        <span class="user-info">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if (empty($prescriptions)): ?>
        <div class="card shadow">
            <div class="card-body text-center py-5">
                <i class="fas fa-prescription fa-3x text-muted mb-3"></i>
                <p class="text-muted">No prescriptions found yet.</p>
                <a href="book_appointment.php" class="btn btn-primary">
                    <i class="fas fa-calendar-plus me-2"></i> Book an Appointment
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($prescriptions as $pres): ?>

        <!-- FIX: Added id="prescription-<?= $pres['id'] ?>" for correct print targeting -->
        <div class="card shadow mb-4" id="prescription-<?= $pres['id'] ?>">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span>
                    <i class="fas fa-prescription me-2"></i>
                    Prescription #<?= $pres['id'] ?>
                </span>
                <span class="small">
                    <i class="fas fa-calendar me-1"></i>
                    <?= date('d M Y', strtotime($pres['issued_at'])) ?>
                </span>
            </div>
            <div class="card-body">

                <!-- Doctor Info -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1">
                            <strong><i class="fas fa-user-md text-primary me-2"></i>Doctor:</strong>
                            <?= htmlspecialchars($pres['doctor_name']) ?>
                        </p>
                        <p class="mb-1">
                            <strong><i class="fas fa-stethoscope text-primary me-2"></i>Specialization:</strong>
                            <?= htmlspecialchars($pres['specialization']) ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1">
                            <strong><i class="fas fa-diagnoses text-primary me-2"></i>Diagnosis:</strong>
                            <?= htmlspecialchars($pres['diagnosis']) ?>
                        </p>
                        <?php if ($pres['instructions']): ?>
                        <p class="mb-1">
                            <strong><i class="fas fa-info-circle text-primary me-2"></i>Instructions:</strong>
                            <?= htmlspecialchars($pres['instructions']) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- FIX: Use pre-loaded items array instead of querying inside loop -->
                <?php $items = $items_by_prescription[$pres['id']] ?? []; ?>

                <?php if (!empty($items)): ?>
                <h6 class="text-primary mt-3 mb-2">
                    <i class="fas fa-pills me-2"></i> Medicines
                </h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Medicine</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Duration</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($item['medicine_name']) ?></td>
                                <td><?= htmlspecialchars($item['dosage']) ?></td>
                                <td><?= htmlspecialchars($item['frequency']) ?></td>
                                <td><?= $item['duration_days'] ? $item['duration_days'] . ' days' : 'N/A' ?></td>
                                <td><?= $item['notes'] ? htmlspecialchars($item['notes']) : '-' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Print Button -->
                <div class="text-end mt-2">
                    <!-- FIX: Pass prescription ID, not array index -->
                    <button class="btn btn-outline-primary btn-sm"
                        onclick="printPrescription(<?= $pres['id'] ?>)">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
                </div>

            </div>
        </div>

        <?php endforeach; ?>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// FIX: Use getElementById with prescription ID instead of broken array index approach
function printPrescription(id) {
    var card = document.getElementById('prescription-' + id);
    if (!card) {
        alert('Could not find prescription to print.');
        return;
    }
    var win = window.open('', '', 'width=800,height=600');
    win.document.write('<html><head><title>Prescription #' + id + '</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
    win.document.write('<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">');
    win.document.write('</head><body class="p-4">');
    win.document.write(card.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    win.print();
}
</script>
</body>
</html>