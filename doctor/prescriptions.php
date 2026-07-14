<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('doctor');

$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

$success = '';
$error   = '';

// Handle new prescription submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'];
    $patient_id     = $_POST['patient_id'];
    $diagnosis      = trim($_POST['diagnosis']);
    $instructions   = trim($_POST['instructions']);
    $medicines      = $_POST['medicine_name'] ?? [];

    if (empty($diagnosis)) {
        $error = "Diagnosis is required.";
    } elseif (empty($medicines)) {
        $error = "At least one medicine is required.";
    } else {
        // Insert prescription
        $stmt = $pdo->prepare("
            INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, diagnosis, instructions)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$appointment_id, $doctor['id'], $patient_id, $diagnosis, $instructions]);
        $prescription_id = $pdo->lastInsertId();

        // Insert medicines
        for ($i = 0; $i < count($medicines); $i++) {
            if (!empty($medicines[$i])) {
                $stmt = $pdo->prepare("
                    INSERT INTO prescription_items 
                    (prescription_id, medicine_name, dosage, frequency, duration_days, notes)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $prescription_id,
                    $medicines[$i],
                    $_POST['dosage'][$i],
                    $_POST['frequency'][$i],
                    $_POST['duration_days'][$i],
                    $_POST['med_notes'][$i]
                ]);
            }
        }

        // Mark appointment as completed
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
        $stmt->execute([$appointment_id]);

        $success = "Prescription saved successfully!";
    }
}

// Get appointment info if coming from appointments page
$apt_id     = $_GET['apt_id'] ?? null;
$patient_id = $_GET['patient_id'] ?? null;
$appointment = null;
$patient     = null;

if ($apt_id) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as patient_name, t.slot_datetime,
               p.id as patient_id, p.blood_type, p.gender
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        JOIN time_slots t ON a.slot_id = t.id
        WHERE a.id = ? AND a.doctor_id = ?
    ");
    $stmt->execute([$apt_id, $doctor['id']]);
    $appointment = $stmt->fetch();
}

// Get all prescriptions by this doctor
$stmt = $pdo->prepare("
    SELECT pr.*, u.name as patient_name, t.slot_datetime
    FROM prescriptions pr
    JOIN patients p ON pr.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON pr.appointment_id = a.id
    JOIN time_slots t ON a.slot_id = t.id
    WHERE pr.doctor_id = ?
    ORDER BY pr.issued_at DESC
");
$stmt->execute([$doctor['id']]);
$prescriptions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions</title>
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
    <a href="prescriptions.php" class="active"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="schedule.php"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Prescriptions</h5>
        <span class="user-info">
            <i class="fas fa-user-md"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?= $success ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($appointment): ?>
    <!-- Write Prescription Form -->
    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white">
            <i class="fas fa-prescription me-2"></i>
            Write Prescription for <?= htmlspecialchars($appointment['patient_name']) ?>
        </div>
        <div class="card-body">
            <div class="alert alert-info mb-3">
                <strong>Appointment:</strong>
                <?= date('d M Y, h:i A', strtotime($appointment['slot_datetime'])) ?>
                | <strong>Type:</strong> <?= ucfirst($appointment['type']) ?>
                | <strong>Reason:</strong> <?= htmlspecialchars($appointment['reason'] ?? 'N/A') ?>
            </div>

            <form method="POST" id="prescriptionForm">
                <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                <input type="hidden" name="patient_id" value="<?= $appointment['patient_id'] ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Diagnosis</label>
                    <textarea name="diagnosis" class="form-control" rows="2"
                        placeholder="Enter diagnosis..." required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Instructions</label>
                    <textarea name="instructions" class="form-control" rows="2"
                        placeholder="General instructions for patient..."></textarea>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-primary mb-0">
                        <i class="fas fa-pills me-2"></i> Medicines
                    </h6>
                    <button type="button" class="btn btn-success btn-sm" id="addMedicine">
                        <i class="fas fa-plus me-1"></i> Add Medicine
                    </button>
                </div>

                <div id="medicinesContainer">
                    <!-- Medicine Row Template -->
                    <div class="medicine-row border rounded p-3 mb-3">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="form-label small fw-bold">Medicine Name</label>
                                <input type="text" name="medicine_name[]"
                                    class="form-control form-control-sm"
                                    placeholder="e.g. Paracetamol" required>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label small fw-bold">Dosage</label>
                                <input type="text" name="dosage[]"
                                    class="form-control form-control-sm"
                                    placeholder="e.g. 500mg" required>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label small fw-bold">Frequency</label>
                                <select name="frequency[]" class="form-select form-select-sm">
                                    <option>Once daily</option>
                                    <option>Twice daily</option>
                                    <option>Three times daily</option>
                                    <option>Four times daily</option>
                                    <option>Every 8 hours</option>
                                    <option>As needed</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label small fw-bold">Duration (days)</label>
                                <input type="number" name="duration_days[]"
                                    class="form-control form-control-sm"
                                    placeholder="e.g. 7" min="1">
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label small fw-bold">Notes</label>
                                <input type="text" name="med_notes[]"
                                    class="form-control form-control-sm"
                                    placeholder="e.g. After meals">
                            </div>
                            <div class="col-md-1 mb-2 d-flex align-items-end">
                                <button type="button"
                                    class="btn btn-danger btn-sm remove-medicine">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-2">
                    <i class="fas fa-save me-2"></i> Save Prescription
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- All Prescriptions -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list me-2"></i> All Prescriptions
        </div>
        <div class="card-body">
            <?php if (empty($prescriptions)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-prescription fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No prescriptions written yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Patient</th>
                                <th>Diagnosis</th>
                                <th>Date</th>
                                <th>Medicines</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prescriptions as $i => $pres): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($pres['patient_name']) ?></td>
                                <td><?= htmlspecialchars(substr($pres['diagnosis'], 0, 40)) ?>...</td>
                                <td><?= date('d M Y', strtotime($pres['issued_at'])) ?></td>
                                <td>
                                    <?php
                                    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM prescription_items WHERE prescription_id = ?");
                                    $stmt2->execute([$pres['id']]);
                                    echo $stmt2->fetchColumn() . ' medicine(s)';
                                    ?>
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
// Add medicine row dynamically
document.getElementById('addMedicine') &&
document.getElementById('addMedicine').addEventListener('click', function() {
    var container  = document.getElementById('medicinesContainer');
    var firstRow   = container.querySelector('.medicine-row');
    var newRow     = firstRow.cloneNode(true);

    // Clear inputs in new row
    newRow.querySelectorAll('input').forEach(function(input) {
        input.value = '';
    });

    container.appendChild(newRow);
    attachRemoveEvents();
});

function attachRemoveEvents() {
    document.querySelectorAll('.remove-medicine').forEach(function(btn) {
        btn.onclick = function() {
            var rows = document.querySelectorAll('.medicine-row');
            if (rows.length > 1) {
                this.closest('.medicine-row').remove();
            } else {
                alert('At least one medicine is required.');
            }
        };
    });
}

attachRemoveEvents();
</script>
</body>
</html>