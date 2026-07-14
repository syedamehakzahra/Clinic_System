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

// Add new schedule
if (isset($_POST['add_schedule'])) {
    $day        = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time   = $_POST['end_time'];

    // Check duplicate
    $stmt = $pdo->prepare("SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?");
    $stmt->execute([$doctor['id'], $day]);

    if ($stmt->fetch()) {
        $error = "Schedule for $day already exists.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)");
        $stmt->execute([$doctor['id'], $day, $start_time, $end_time]);
        $success = "Schedule added for $day!";
    }
}

// Delete schedule
if (isset($_GET['delete'])) {
    $schedule_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM doctor_schedules WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$schedule_id, $doctor['id']]);
    header("Location: schedule.php?msg=deleted");
    exit();
}

// Generate time slots
if (isset($_POST['generate_slots'])) {
    $schedule_id = $_POST['schedule_id'];
    $date        = $_POST['slot_date'];
    $interval    = intval($_POST['interval']);

    // Get schedule
    $stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$schedule_id, $doctor['id']]);
    $schedule = $stmt->fetch();

    if ($schedule) {
        $start = strtotime($date . ' ' . $schedule['start_time']);
        $end   = strtotime($date . ' ' . $schedule['end_time']);
        $count = 0;

        while ($start < $end) {
            $slot_datetime = date('Y-m-d H:i:s', $start);

            // Check if slot already exists
            $stmt2 = $pdo->prepare("SELECT id FROM time_slots WHERE doctor_id = ? AND slot_datetime = ?");
            $stmt2->execute([$doctor['id'], $slot_datetime]);

            if (!$stmt2->fetch()) {
                $stmt2 = $pdo->prepare("INSERT INTO time_slots (doctor_id, schedule_id, slot_datetime) VALUES (?, ?, ?)");
                $stmt2->execute([$doctor['id'], $schedule_id, $slot_datetime]);
                $count++;
            }

            $start += $interval * 60;
        }

        $success = "$count time slots generated successfully!";
    }
}

// Get schedules
$stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$stmt->execute([$doctor['id']]);
$schedules = $stmt->fetchAll();

// Get upcoming slots
$stmt = $pdo->prepare("
    SELECT t.*, ds.day_of_week 
    FROM time_slots t
    JOIN doctor_schedules ds ON t.schedule_id = ds.id
    WHERE t.doctor_id = ? AND t.slot_datetime >= NOW()
    ORDER BY t.slot_datetime ASC
    LIMIT 20
");
$stmt->execute([$doctor['id']]);
$upcoming_slots = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule</title>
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
    <a href="schedule.php" class="active"><i class="fas fa-clock me-2"></i> My Schedule</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> My Patients</a>
    <a href="profile.php"><i class="fas fa-user me-2"></i> My Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <div class="top-navbar">
        <h5 class="mb-0">My Schedule</h5>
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
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-warning">
            <i class="fas fa-trash me-2"></i> Schedule deleted.
        </div>
    <?php endif; ?>

    <div class="row">

        <!-- Add Schedule -->
        <div class="col-md-5">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-plus me-2"></i> Add Weekly Schedule
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Day of Week</label>
                            <select name="day_of_week" class="form-select" required>
                                <option value="">-- Select Day --</option>
                                <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day): ?>
                                    <option value="<?= $day ?>"><?= $day ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Start Time</label>
                            <input type="time" name="start_time" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">End Time</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>
                        <button type="submit" name="add_schedule" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-2"></i> Add Schedule
                        </button>
                    </form>
                </div>
            </div>

            <!-- Generate Slots -->
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-clock me-2"></i> Generate Time Slots
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Select Schedule</label>
                            <select name="schedule_id" class="form-select" required>
                                <option value="">-- Select Schedule --</option>
                                <?php foreach ($schedules as $sch): ?>
                                    <option value="<?= $sch['id'] ?>">
                                        <?= $sch['day_of_week'] ?>
                                        (<?= date('h:i A', strtotime($sch['start_time'])) ?>
                                        - <?= date('h:i A', strtotime($sch['end_time'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Date</label>
                            <input type="date" name="slot_date" class="form-control"
                                min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Slot Interval (minutes)</label>
                            <select name="interval" class="form-select">
                                <option value="15">15 minutes</option>
                                <option value="20">20 minutes</option>
                                <option value="30" selected>30 minutes</option>
                                <option value="45">45 minutes</option>
                                <option value="60">1 hour</option>
                            </select>
                        </div>
                        <button type="submit" name="generate_slots" class="btn btn-success w-100">
                            <i class="fas fa-magic me-2"></i> Generate Slots
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Schedules & Slots -->
        <div class="col-md-7">

            <!-- Weekly Schedules -->
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-calendar-week me-2"></i> My Weekly Schedules
                </div>
                <div class="card-body">
                    <?php if (empty($schedules)): ?>
                        <p class="text-muted text-center">No schedules added yet.</p>
                    <?php else: ?>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Day</th>
                                    <th>Start</th>
                                    <th>End</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $sch): ?>
                                <tr>
                                    <td><strong><?= $sch['day_of_week'] ?></strong></td>
                                    <td><?= date('h:i A', strtotime($sch['start_time'])) ?></td>
                                    <td><?= date('h:i A', strtotime($sch['end_time'])) ?></td>
                                    <td>
                                        <span class="badge <?= $sch['is_available'] ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $sch['is_available'] ? 'Available' : 'Unavailable' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="schedule.php?delete=<?= $sch['id'] ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Delete this schedule?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Slots -->
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-clock me-2"></i> Upcoming Time Slots
                </div>
                <div class="card-body">
                    <?php if (empty($upcoming_slots)): ?>
                        <p class="text-muted text-center">No upcoming slots generated yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Day</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_slots as $slot): ?>
                                    <tr>
                                        <td><?= date('d M Y, h:i A', strtotime($slot['slot_datetime'])) ?></td>
                                        <td><?= $slot['day_of_week'] ?></td>
                                        <td>
                                            <span class="badge <?= $slot['is_booked'] ? 'bg-danger' : 'bg-success' ?>">
                                                <?= $slot['is_booked'] ? 'Booked' : 'Available' ?>
                                            </span>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Validate time range before submit
document.querySelector('form').addEventListener('submit', function(e) {
    var start = document.querySelector('[name="start_time"]');
    var end   = document.querySelector('[name="end_time"]');

    if (start && end && start.value && end.value) {
        if (start.value >= end.value) {
            e.preventDefault();
            alert('End time must be after start time.');
        }
    }
});
</script>
</body>
</html>