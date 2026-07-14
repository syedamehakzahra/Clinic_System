<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('doctor');

$stmt = $pdo->prepare("
    SELECT d.*, u.name, u.email, s.name as specialization
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE d.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

$specializations = $pdo->query("SELECT * FROM specializations")->fetchAll();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = trim($_POST['name']);
    $phone            = trim($_POST['phone']);
    $bio              = trim($_POST['bio']);
    $experience_years = intval($_POST['experience_years']);
    $specialization_id = intval($_POST['specialization_id']);

    // Update users table
    $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
    $stmt->execute([$name, $_SESSION['user_id']]);

    // Update doctors table
    $stmt = $pdo->prepare("
        UPDATE doctors SET phone = ?, bio = ?,
        experience_years = ?, specialization_id = ?
        WHERE user_id = ?
    ");
    $stmt->execute([
        $phone, $bio, $experience_years,
        $specialization_id, $_SESSION['user_id']
    ]);

    // Update password if provided
    if (!empty($_POST['new_password'])) {
        $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $_SESSION['user_id']]);
    }

    $_SESSION['name'] = $name;
    $success = "Profile updated successfully!";

    // Refresh data
    $stmt = $pdo->prepare("
        SELECT d.*, u.name, u.email, s.name as specialization
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        JOIN specializations s ON d.specialization_id = s.id
        WHERE d.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $doctor = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Profile</title>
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
    <a href="prescriptions.php"><i class="fas fa-prescription me-2"></i> Prescriptions</a>
    <a href="schedule.php"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php" class="active"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Profile</h5>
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

    <div class="row">

        <!-- Profile Summary -->
        <div class="col-md-4">
            <div class="card shadow text-center p-4 mb-4">
                <div class="mb-3">
                    <i class="fas fa-user-md fa-5x text-primary"></i>
                </div>
                <h5 class="fw-bold">Dr. <?= htmlspecialchars($doctor['name']) ?></h5>
                <p class="text-muted mb-1">
                    <i class="fas fa-stethoscope me-1"></i>
                    <?= htmlspecialchars($doctor['specialization']) ?>
                </p>
                <p class="text-muted mb-1">
                    <i class="fas fa-envelope me-1"></i>
                    <?= htmlspecialchars($doctor['email']) ?>
                </p>
                <p class="text-muted mb-1">
                    <i class="fas fa-phone me-1"></i>
                    <?= $doctor['phone'] ? htmlspecialchars($doctor['phone']) : 'Not set' ?>
                </p>
                <span class="badge bg-success mt-2">Doctor</span>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <strong><?= $doctor['experience_years'] ?></strong>
                        <p class="text-muted small mb-0">Years Exp.</p>
                    </div>
                    <div class="col-6">
                        <strong><?= htmlspecialchars($doctor['license_number']) ?></strong>
                        <p class="text-muted small mb-0">License</p>
                    </div>
                </div>
                <?php if ($doctor['bio']): ?>
                <hr>
                <p class="text-muted small text-start">
                    <i class="fas fa-info-circle me-1"></i>
                    <?= htmlspecialchars($doctor['bio']) ?>
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Edit Form -->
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
                                    value="<?= htmlspecialchars($doctor['name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Phone</label>
                                <input type="text" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($doctor['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Specialization</label>
                                <select name="specialization_id" class="form-select" required>
                                    <?php foreach ($specializations as $spec): ?>
                                        <option value="<?= $spec['id'] ?>"
                                            <?= $doctor['specialization_id'] == $spec['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($spec['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Experience (years)</label>
                                <input type="number" name="experience_years" class="form-control"
                                    value="<?= $doctor['experience_years'] ?>" min="0" max="60">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Bio</label>
                            <textarea name="bio" class="form-control" rows="3"
                                placeholder="Write a short bio..."><?= htmlspecialchars($doctor['bio'] ?? '') ?></textarea>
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
                                <small id="passwordMatch" class="text-danger"
                                    style="display:none;">
                                    Passwords do not match!
                                </small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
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

document.getElementById('profileForm').addEventListener('submit', function(e) {
    var newPass     = document.getElementById('newPassword').value;
    var confirmPass = document.getElementById('confirmPassword').value;

    if (newPass && newPass !== confirmPass) {
        e.preventDefault();
        alert('Passwords do not match. Please check and try again.');
    }
});
</script>
</body>
</html>