<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$message = '';
$error = '';

// ── Handle Actions ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add_doctor') {
        $name    = trim($_POST['name']);
        $email   = trim($_POST['email']);
        $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
        $spec_id = (int) $_POST['specialization_id'];
        $exp     = (int) $_POST['experience_years'];
        $license = trim($_POST['license_number']);
        $phone   = trim($_POST['phone']);
        $bio     = trim($_POST['bio']);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'doctor')");
            $stmt->execute([$name, $email, $password]);
            $user_id = $pdo->lastInsertId();

            $stmt2 = $pdo->prepare("
                INSERT INTO doctors (user_id, specialization_id, license_number, experience_years, phone, bio, status)
                VALUES (?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt2->execute([$user_id, $spec_id, $license, $exp, $phone, $bio]);
            $message = "Doctor added successfully!";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }

    if ($_POST['action'] === 'toggle_status') {
        $doc_id = (int) $_POST['doctor_id'];
        $row = $pdo->prepare("SELECT status FROM doctors WHERE id = ?");
        $row->execute([$doc_id]);
        $current = $row->fetchColumn();
        $new_status = ($current === 'active') ? 'inactive' : 'active';
        $pdo->prepare("UPDATE doctors SET status = ? WHERE id = ?")->execute([$new_status, $doc_id]);
        $message = "Doctor status updated.";
    }

    if ($_POST['action'] === 'delete_doctor') {
        $doc_id  = (int) $_POST['doctor_id'];
        $user_id = (int) $_POST['user_id'];
        $pdo->prepare("DELETE FROM doctors WHERE id = ?")->execute([$doc_id]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
        header("Location: doctors.php?msg=deleted");
        exit();
    }
}

// ── Fetch all doctors ──────────────────────────────────────────
$doctors = $pdo->query("
    SELECT d.id, d.user_id, u.name, u.email,
           s.name AS specialization,
           d.license_number, d.experience_years,
           d.phone, d.status, d.created_at
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    LEFT JOIN specializations s ON d.specialization_id = s.id
    ORDER BY u.name ASC
")->fetchAll();

$specializations = $pdo->query("SELECT * FROM specializations ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors</title>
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
    <a href="doctors.php" class="active"><i class="fas fa-user-md me-2"></i> Doctors</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> Patients</a>
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="specializations.php"><i class="fas fa-stethoscope me-2"></i> Specializations</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Manage Doctors</h5>
        <span class="user-info">
            <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> Doctor deleted successfully.
        </div>
    <?php endif; ?>

    <!-- Add Doctor Form -->
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-user-plus me-2"></i> Add New Doctor
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add_doctor">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Dr. John Smith" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="doctor@clinic.com" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Login password" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Specialization</label>
                        <select name="specialization_id" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($specializations as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">License Number</label>
                        <input type="text" name="license_number" class="form-control" placeholder="LIC-12345" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Experience (years)</label>
                        <input type="number" name="experience_years" class="form-control" min="0" max="50" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="03XX-XXXXXXX">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Bio</label>
                        <textarea name="bio" class="form-control" rows="2" placeholder="Short doctor bio..."></textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Add Doctor
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Doctors Table -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-user-md me-2"></i> All Doctors</span>
            <span class="badge bg-light text-primary"><?= count($doctors) ?> Total</span>
        </div>
        <div class="card-body">

            <input type="text" id="searchDoctor" class="form-control mb-3" placeholder="Search by name or email...">

            <?php if (empty($doctors)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-user-md fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No doctors found. Add one above.</p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="doctorsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Specialization</th>
                            <th>License</th>
                            <th>Experience</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctors as $i => $doc): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <strong><?= htmlspecialchars($doc['name']) ?></strong>
                                <br>
                                <small class="text-muted"><?= htmlspecialchars($doc['email']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($doc['specialization'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($doc['license_number'] ?: 'N/A') ?></td>
                            <td><?= $doc['experience_years'] ? $doc['experience_years'] . ' yrs' : 'N/A' ?></td>
                            <td><?= htmlspecialchars($doc['phone'] ?: 'N/A') ?></td>
                            <td>
                                <span class="badge <?= $doc['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst($doc['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d M Y', strtotime($doc['created_at'])) ?></td>
                            <td>
                                <!-- Toggle Status -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="doctor_id" value="<?= $doc['id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= $doc['status'] === 'active' ? 'btn-warning' : 'btn-success' ?>">
                                        <i class="fas <?= $doc['status'] === 'active' ? 'fa-ban' : 'fa-check' ?>"></i>
                                    </button>
                                </form>
                                <!-- Delete -->
                                <form method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete Dr. <?= addslashes($doc['name']) ?>? This cannot be undone.')">
                                    <input type="hidden" name="action" value="delete_doctor">
                                    <input type="hidden" name="doctor_id" value="<?= $doc['id'] ?>">
                                    <input type="hidden" name="user_id" value="<?= $doc['user_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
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
document.getElementById('searchDoctor').addEventListener('input', function () {
    var filter = this.value.toLowerCase();
    var rows = document.querySelectorAll('#doctorsTable tbody tr');
    rows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>