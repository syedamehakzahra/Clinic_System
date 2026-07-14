<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

$specializations = $pdo->query("SELECT * FROM specializations ORDER BY name ASC")->fetchAll();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot_id   = (int) $_POST['slot_id'];
    $doctor_id = (int) $_POST['doctor_id'];
    $type      = in_array($_POST['type'], ['normal', 'emergency']) ? $_POST['type'] : 'normal';
    $reason    = trim($_POST['reason']);

    // FIX: Wrap in transaction with FOR UPDATE lock to prevent race conditions
    // Two patients clicking "Confirm" at the same millisecond won't both succeed
    try {
        $pdo->beginTransaction();

        // Lock the row so no other request can book it simultaneously
        $stmt = $pdo->prepare("SELECT * FROM time_slots WHERE id = ? AND is_booked = 0 FOR UPDATE");
        $stmt->execute([$slot_id]);
        $slot = $stmt->fetch();

        if (!$slot) {
            $pdo->rollBack();
            $error = "Sorry, this slot is no longer available. Please choose another.";
        } else {
            // Insert the appointment
            $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, slot_id, type, reason) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$patient['id'], $doctor_id, $slot_id, $type, $reason]);

            // Mark slot as booked
            $stmt = $pdo->prepare("UPDATE time_slots SET is_booked = 1 WHERE id = ?");
            $stmt->execute([$slot_id]);

            $pdo->commit();
            $success = "Appointment booked successfully!";
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Booking failed due to a system error. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment</title>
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
    <a href="book_appointment.php" class="active"><i class="fas fa-calendar-plus me-2"></i> Book Appointment</a>
    <a href="my_appointments.php"><i class="fas fa-calendar-check me-2"></i> My Appointments</a>
    <a href="my_prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="my_records.php"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Book Appointment</h5>
        <span class="user-info">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-calendar-plus me-2"></i> Book a New Appointment
        </div>
        <div class="card-body">
            <form method="POST" id="appointmentForm">

                <div class="mb-3">
                    <label class="form-label fw-bold">Step 1 — Select Specialization</label>
                    <select class="form-select" id="specialization_id" required>
                        <option value="">-- Select Specialization --</option>
                        <?php foreach ($specializations as $spec): ?>
                            <option value="<?= $spec['id'] ?>">
                                <?= htmlspecialchars($spec['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Step 2 — Select Doctor</label>
                    <select class="form-select" id="doctor_id" name="doctor_id" required disabled>
                        <option value="">-- Select Doctor --</option>
                    </select>
                    <small id="doctor_loading" class="text-muted" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i> Loading doctors...
                    </small>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Step 3 — Select Available Time Slot</label>
                    <select class="form-select" id="slot_id" name="slot_id" required disabled>
                        <option value="">-- Select Time Slot --</option>
                    </select>
                    <small id="slot_loading" class="text-muted" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i> Loading slots...
                    </small>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Appointment Type</label>
                    <select class="form-select" name="type" required>
                        <option value="normal">Normal</option>
                        <option value="emergency">Emergency</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Reason for Visit</label>
                    <textarea name="reason" class="form-control" rows="3"
                        placeholder="Describe your symptoms or reason..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                    <i class="fas fa-calendar-check me-2"></i> Confirm Appointment
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Step 1: Specialization changes → load doctors
document.getElementById('specialization_id').addEventListener('change', function() {
    var spec_id      = this.value;
    var doctorSelect = document.getElementById('doctor_id');
    var slotSelect   = document.getElementById('slot_id');
    var docLoading   = document.getElementById('doctor_loading');

    doctorSelect.innerHTML  = '<option value="">-- Select Doctor --</option>';
    doctorSelect.disabled   = true;
    slotSelect.innerHTML    = '<option value="">-- Select Time Slot --</option>';
    slotSelect.disabled     = true;

    if (spec_id === '') return;

    docLoading.style.display = 'inline';

    fetch('ajax/get_doctors.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'specialization_id=' + encodeURIComponent(spec_id)
    })
    .then(function(response) { return response.text(); })
    .then(function(data) {
        docLoading.style.display = 'none';
        doctorSelect.innerHTML   = data;
        doctorSelect.disabled    = false;
    })
    .catch(function() {
        docLoading.style.display = 'none';
        doctorSelect.innerHTML   = '<option value="">Error loading doctors</option>';
    });
});

// Step 2: Doctor changes → load slots
document.getElementById('doctor_id').addEventListener('change', function() {
    var doctor_id   = this.value;
    var slotSelect  = document.getElementById('slot_id');
    var slotLoading = document.getElementById('slot_loading');

    slotSelect.innerHTML = '<option value="">-- Select Time Slot --</option>';
    slotSelect.disabled  = true;

    if (doctor_id === '') return;

    slotLoading.style.display = 'inline';

    fetch('ajax/get_slots.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'doctor_id=' + encodeURIComponent(doctor_id)
    })
    .then(function(response) { return response.text(); })
    .then(function(data) {
        slotLoading.style.display = 'none';
        slotSelect.innerHTML      = data;
        slotSelect.disabled       = false;
    })
    .catch(function() {
        slotLoading.style.display = 'none';
        slotSelect.innerHTML      = '<option value="">Error loading slots</option>';
    });
});

// Step 3: Validate before submit
document.getElementById('appointmentForm').addEventListener('submit', function(e) {
    var doctor = document.getElementById('doctor_id').value;
    var slot   = document.getElementById('slot_id').value;

    if (!doctor || !slot) {
        e.preventDefault();
        alert('Please select a doctor and a time slot before confirming.');
        return;
    }

    // Disable button to prevent double-submit
    document.getElementById('submitBtn').disabled    = true;
    document.getElementById('submitBtn').innerHTML   = '<i class="fas fa-spinner fa-spin me-2"></i> Booking...';
});
</script>

</body>
</html>