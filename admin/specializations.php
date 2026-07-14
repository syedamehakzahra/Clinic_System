<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$success = '';
$error   = '';

// Add specialization
if (isset($_POST['add_spec'])) {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);

    $stmt = $pdo->prepare("SELECT id FROM specializations WHERE name = ?");
    $stmt->execute([$name]);

    if ($stmt->fetch()) {
        $error = "Specialization already exists.";
    } else {
        $pdo->prepare("INSERT INTO specializations (name, description) VALUES (?, ?)")
            ->execute([$name, $description]);
        $success = "Specialization added successfully!";
    }
}

// Delete specialization
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM specializations WHERE id = ?")
        ->execute([$id]);
    header("Location: specializations.php?msg=deleted");
    exit();
}

// Edit specialization
if (isset($_POST['edit_spec'])) {
    $id          = $_POST['spec_id'];
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);

    $pdo->prepare("UPDATE specializations SET name = ?, description = ? WHERE id = ?")
        ->execute([$name, $description, $id]);
    $success = "Specialization updated successfully!";
}

// Get all specializations with doctor count
$specializations = $pdo->query("
    SELECT s.*, COUNT(d.id) as doctor_count
    FROM specializations s
    LEFT JOIN doctors d ON s.id = d.specialization_id
    GROUP BY s.id
    ORDER BY s.name ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Specializations</title>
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
    <a href="patients.php"><i class="fas fa-users me-2"></i> Patients</a>
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="specializations.php" class="active"><i class="fas fa-stethoscope me-2"></i> Specializations</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">Manage Specializations</h5>
        <span class="user-info">
            <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['name']) ?>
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
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> Specialization deleted.
        </div>
    <?php endif; ?>

    <div class="row">

        <!-- Add Form -->
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-plus me-2"></i> Add Specialization
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Name</label>
                            <input type="text" name="name"
                                class="form-control" required
                                placeholder="e.g. Neurologist">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea name="description" class="form-control"
                                rows="3"
                                placeholder="Short description..."></textarea>
                        </div>
                        <button type="submit" name="add_spec"
                            class="btn btn-primary w-100">
                            <i class="fas fa-plus me-2"></i> Add
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Specializations List -->
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-stethoscope me-2"></i> All Specializations
                    </span>
                    <span class="badge bg-light text-primary">
                        <?= count($specializations) ?> Total
                    </span>
                </div>
                <div class="card-body">

                    <?php if (empty($specializations)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-stethoscope fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No specializations found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Doctors</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($specializations as $i => $spec): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($spec['name']) ?></strong></td>
                                        <td class="text-muted small">
                                            <?= htmlspecialchars($spec['description'] ?? 'N/A') ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?= $spec['doctor_count'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-warning btn-sm mb-1"
                                                onclick="editSpec(<?= $spec['id'] ?>, '<?= htmlspecialchars($spec['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($spec['description'] ?? '', ENT_QUOTES) ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($spec['doctor_count'] == 0): ?>
                                            <a href="specializations.php?delete=<?= $spec['id'] ?>"
                                                class="btn btn-danger btn-sm mb-1"
                                                onclick="return confirm('Delete this specialization?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php else: ?>
                                            <button class="btn btn-danger btn-sm mb-1"
                                                disabled title="Cannot delete — has doctors assigned">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i> Edit Specialization
                </h5>
                <button type="button" class="btn-close btn-close-white"
                    data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="spec_id" id="editSpecId">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Name</label>
                        <input type="text" name="name" id="editSpecName"
                            class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" id="editSpecDesc"
                            class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_spec"
                        class="btn btn-primary">
                        <i class="fas fa-save me-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editSpec(id, name, description) {
    document.getElementById('editSpecId').value   = id;
    document.getElementById('editSpecName').value = name;
    document.getElementById('editSpecDesc').value = description;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
</body>
</html>