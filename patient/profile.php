<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('patient');

$stmt = $pdo->prepare("
    SELECT p.*, u.name, u.email 
    FROM patients p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name              = trim($_POST['name']);
    $phone             = trim($_POST['phone']);
    $date_of_birth     = $_POST['date_of_birth'];
    $gender            = $_POST['gender'];
    $blood_type        = $_POST['blood_type'];
    $address           = trim($_POST['address']);
    $emergency_contact = trim($_POST['emergency_contact']);

    // FIX: Server-side password validation — never rely on JS alone
    $password_ok = true;
    if (!empty($_POST['new_password'])) {
        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $error      = "Passwords do not match.";
            $password_ok = false;
        } elseif (strlen($_POST['new_password']) < 6) {
            $error      = "Password must be at least 6 characters.";
            $password_ok = false;
        }
    }

    if ($password_ok) {
        // Update users table
        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->execute([$name, $_SESSION['user_id']]);

        // Update patients table
        $stmt = $pdo->prepare("
            UPDATE patients SET 
            phone = ?, date_of_birth = ?, gender = ?, 
            blood_type = ?, address = ?, emergency_contact = ?
            WHERE user_id = ?
        ");
        $stmt->execute([
            $phone, $date_of_birth, $gender,
            $blood_type, $address, $emergency_contact,
            $_SESSION['user_id']
        ]);

        // FIX: Only update password if new one was provided AND passed validation
        if (!empty($_POST['new_password'])) {
            $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$new_password, $_SESSION['user_id']]);
        }

        $_SESSION['name'] = $name;
        $success = "Profile updated successfully!";

        // Refresh patient data after update
        $stmt = $pdo->prepare("
            SELECT p.*, u.name, u.email 
            FROM patients p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $patient = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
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
    <a href="my_records.php"><i class="fas fa-file-medical me-2"></i> Medical Records</a>
    <a href="profile.php" class="active"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Profile</h5>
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

    <div class="row">

        <!-- Profile Summary Card -->
        <div class="col-md-4">
            <div class="card shadow text-center p-4 mb-4">
                <div class="mb-3">
                    <i class="fas fa-user-circle fa-5x text-primary"></i>
                </div>
                <h5 class="fw-bold"><?= htmlspecialchars($patient['name']) ?></h5>
                <p class="text-muted mb-1">
                    <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($patient['email']) ?>
                </p>
                <p class="text-muted mb-1">
                    <i class="fas fa-phone me-1"></i>
                    <?= $patient['phone'] ? htmlspecialchars($patient['phone']) : 'Not set' ?>
                </p>
                <span class="badge bg-primary mt-2">Patient</span>

                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <strong><?= htmlspecialchars($patient['blood_type'] ?? 'N/A') ?></strong>
                        <p class="text-muted small mb-0">Blood Type</p>
                    </div>
                    <div class="col-6">
                        <strong><?= $patient['gender'] ? ucfirst($patient['gender']) : 'N/A' ?></strong>
                        <p class="text-muted small mb-0">Gender</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile Form -->
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-edit me-2"></i> Edit Profile
                </div>
                <div class="card-body">
                    <form method="POST" id="profileForm">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Full Name</label>
                                <input type="text" name="name" class="form-control"
                                    value="<?= htmlspecialchars($patient['name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Phone</label>
                                <input type="text" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($patient['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control"
                                    value="<?= htmlspecialchars($patient['date_of_birth'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">-- Select --</option>
                                    <option value="male"   <?= $patient['gender'] === 'male'   ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= $patient['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                                    <option value="other"  <?= $patient['gender'] === 'other'  ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Blood Type</label>
                                <select name="blood_type" class="form-select">
                                    <option value="">-- Select --</option>
                                    <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                                        <option value="<?= $bt ?>" <?= ($patient['blood_type'] ?? '') === $bt ? 'selected' : '' ?>>
                                            <?= $bt ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Emergency Contact</label>
                                <input type="text" name="emergency_contact" class="form-control"
                                    value="<?= htmlspecialchars($patient['emergency_contact'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($patient['address'] ?? '') ?></textarea>
                        </div>

                        <hr>
                        <h6 class="text-primary mb-3">
                            <i class="fas fa-lock me-2"></i> Change Password (optional)
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">New Password</label>
                                <input type="password" name="new_password"
                                    class="form-control" id="newPassword"
                                    placeholder="Leave blank to keep current">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Confirm Password</label>
                                <input type="password" name="confirm_password"
                                    class="form-control" id="confirmPassword"
                                    placeholder="Repeat new password">
                                <small id="passwordMatch" class="text-danger" style="display:none;">
                                    Passwords do not match!
                                </small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="saveBtn">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live password match indicator
document.getElementById('confirmPassword').addEventListener('input', function() {
    var newPass     = document.getElementById('newPassword').value;
    var confirmPass = this.value;
    var matchMsg    = document.getElementById('passwordMatch');

    if (confirmPass && newPass !== confirmPass) {
        matchMsg.style.display = 'inline';
    } else {
        matchMsg.style.display = 'none';
    }
});

// FIX: JS validation is a UX helper only — PHP does the real check
// But we still prevent obvious mistakes on the frontend too
document.getElementById('profileForm').addEventListener('submit', function(e) {
    var newPass     = document.getElementById('newPassword').value;
    var confirmPass = document.getElementById('confirmPassword').value;

    if (newPass && newPass !== confirmPass) {
        e.preventDefault();
        alert('Passwords do not match. Please check and try again.');
        return;
    }

    if (newPass && newPass.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters.');
        return;
    }
});
</script>
</body>
</html>