<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

// ── Stat counts ──────────────────────────────────────────────
$total_patients      = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$total_doctors       = $pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$total_appointments  = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$pending_appointments= $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$total_users         = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_prescriptions = $pdo->query("SELECT COUNT(*) FROM prescriptions")->fetchColumn();

// ── Chart: appointments by status ────────────────────────────
$apt_by_status = $pdo->query("
    SELECT status, COUNT(*) as total
    FROM appointments
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$status_labels = json_encode(array_keys($apt_by_status));
$status_data   = json_encode(array_values($apt_by_status));

// ── Chart: appointments per day (last 7 days) ─────────────────
$daily_raw = $pdo->query("
    SELECT DATE(t.slot_datetime) as day, COUNT(*) as total
    FROM appointments a
    JOIN time_slots t ON a.slot_id = t.id
    WHERE t.slot_datetime >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(t.slot_datetime)
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_KEY_PAIR);

$daily_labels = [];
$daily_data   = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $daily_labels[] = date('d M', strtotime($day));
    $daily_data[]   = $daily_raw[$day] ?? 0;
}
$daily_labels_json = json_encode($daily_labels);
$daily_data_json   = json_encode($daily_data);

// ── Chart: doctors per specialization ────────────────────────
$spec_raw = $pdo->query("
    SELECT s.name, COUNT(d.id) as total
    FROM specializations s
    LEFT JOIN doctors d ON d.specialization_id = s.id
    GROUP BY s.id, s.name
    ORDER BY total DESC
")->fetchAll();

$spec_labels = json_encode(array_column($spec_raw, 'name'));
$spec_data   = json_encode(array_column($spec_raw, 'total'));

// ── Recent appointments ───────────────────────────────────────
$recent_apts = $pdo->query("
    SELECT a.status, a.type,
           pu.name as patient_name,
           du.name as doctor_name,
           t.slot_datetime
    FROM appointments a
    JOIN patients p  ON a.patient_id = p.id
    JOIN users   pu  ON p.user_id    = pu.id
    JOIN doctors d   ON a.doctor_id  = d.id
    JOIN users   du  ON d.user_id    = du.id
    JOIN time_slots t ON a.slot_id   = t.id
    ORDER BY a.id DESC
    LIMIT 8
")->fetchAll();

// ── Recent registered users ───────────────────────────────────
$recent_users = $pdo->query("
    SELECT name, email, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Smart Clinic</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ── STAT CARDS ── */
        .stat-card {
            border-radius: 14px;
            padding: 18px 16px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.13);
            transition: transform .2s, box-shadow .2s;
            min-height: 90px;
            overflow: hidden;        /* nothing bleeds out */
            width: 100%;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }
        .stat-card .icon {
            font-size: 1.9rem;
            opacity: .85;
            flex-shrink: 0;          /* icon never squishes */
        }
        .stat-card .info {
            min-width: 0;            /* allow text to truncate if needed */
        }
        .stat-card h2 {
            font-size: 1.7rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.1;
            white-space: nowrap;
        }
        .stat-card p {
            margin: 0;
            font-size: .78rem;
            opacity: .92;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ── GRADIENTS ── */
        .bg-blue   { background: linear-gradient(135deg,#4e73df,#224abe); }
        .bg-green  { background: linear-gradient(135deg,#1cc88a,#13855c); }
        .bg-orange { background: linear-gradient(135deg,#f6c23e,#dda20a); }
        .bg-red    { background: linear-gradient(135deg,#e74a3b,#be2617); }
        .bg-purple { background: linear-gradient(135deg,#8b5cf6,#6d28d9); }
        .bg-teal   { background: linear-gradient(135deg,#36b9cc,#258391); }

        /* ── CHART CARDS ── */
        .chart-card {
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.08);
            padding: 20px;
            background: #fff;
            height: 100%;
        }
        .chart-card h6 {
            font-weight: 600;
            color: #444;
            margin-bottom: 14px;
            font-size: .88rem;
        }

        /* ── TABLE / LIST CARDS ── */
        .card {
            border-radius: 14px;
            border: none;
        }
        .card-header {
            border-radius: 14px 14px 0 0 !important;
            font-weight: 600;
            font-size: .9rem;
        }

        /* ── RESPONSIVE: extra-small screens ── */
        @media (max-width: 575px) {
            .stat-card { padding: 14px 12px; min-height: 80px; }
            .stat-card .icon { font-size: 1.5rem; }
            .stat-card h2 { font-size: 1.4rem; }
        }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<div class="sidebar">
    <div class="brand">
        <i class="fas fa-hospital-alt"></i> Smart Clinic
    </div>
    <a href="dashboard.php" class="active"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="doctors.php"><i class="fas fa-user-md me-2"></i> Doctors</a>
    <a href="patients.php"><i class="fas fa-users me-2"></i> Patients</a>
    <a href="appointments.php"><i class="fas fa-calendar-check me-2"></i> Appointments</a>
    <a href="specializations.php"><i class="fas fa-stethoscope me-2"></i> Specializations</a>
    <a href="users.php"><i class="fas fa-user-shield me-2"></i> Users</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- ── Main Content ── -->
<div class="main-content">

    <!-- Top navbar -->
    <div class="top-navbar">
        <h5 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h5>
        <span class="user-info">
            <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['name']) ?>
        </span>
    </div>

    <!-- ── ROW 1: Stat Cards (3 per row on md, 2 on sm, 1 on xs) ── -->
    <div class="row g-3 mb-4">

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-blue">
                <div class="icon"><i class="fas fa-users"></i></div>
                <div class="info">
                    <h2><?= $total_patients ?></h2>
                    <p>Patients</p>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-green">
                <div class="icon"><i class="fas fa-user-md"></i></div>
                <div class="info">
                    <h2><?= $total_doctors ?></h2>
                    <p>Doctors</p>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-orange">
                <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="info">
                    <h2><?= $total_appointments ?></h2>
                    <p>Appointments</p>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-red">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <div class="info">
                    <h2><?= $pending_appointments ?></h2>
                    <p>Pending</p>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-purple">
                <div class="icon"><i class="fas fa-prescription"></i></div>
                <div class="info">
                    <h2><?= $total_prescriptions ?></h2>
                    <p>Prescriptions</p>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-4 col-6">
            <div class="stat-card bg-teal">
                <div class="icon"><i class="fas fa-user-circle"></i></div>
                <div class="info">
                    <h2><?= $total_users ?></h2>
                    <p>Total Users</p>
                </div>
            </div>
        </div>

    </div><!-- /row stat cards -->

    <!-- ── ROW 2: Charts ── -->
    <div class="row g-3 mb-4">

        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="chart-card">
                <h6><i class="fas fa-chart-bar text-primary me-2"></i>Appointments — Last 7 Days</h6>
                <canvas id="dailyChart" height="200"></canvas>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
            <div class="chart-card">
                <h6><i class="fas fa-chart-pie text-success me-2"></i>By Status</h6>
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6">
            <div class="chart-card">
                <h6><i class="fas fa-stethoscope text-warning me-2"></i>Doctors / Specialization</h6>
                <canvas id="specChart" height="200"></canvas>
            </div>
        </div>

    </div><!-- /row charts -->

    <!-- ── ROW 3: Recent Appointments + Recent Users ── -->
    <div class="row g-3">

        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-calendar-check me-2"></i>Recent Appointments
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_apts)): ?>
                        <p class="text-muted text-center py-4">No appointments yet.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_apts as $apt): ?>
                                <tr>
                                    <td><?= htmlspecialchars($apt['patient_name']) ?></td>
                                    <td><?= htmlspecialchars($apt['doctor_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($apt['slot_datetime'])) ?></td>
                                    <td>
                                        <span class="badge <?= $apt['type'] === 'emergency' ? 'bg-danger' : 'bg-secondary' ?>">
                                            <?= ucfirst($apt['type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php
                                            echo match($apt['status']) {
                                                'pending'   => 'bg-warning text-dark',
                                                'confirmed' => 'bg-primary',
                                                'completed' => 'bg-success',
                                                'cancelled' => 'bg-danger',
                                                default     => 'bg-secondary'
                                            };
                                        ?>">
                                            <?= ucfirst($apt['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-end">
                    <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-user-plus me-2"></i>Recent Users
                </div>
                <ul class="list-group list-group-flush">
                    <?php if (empty($recent_users)): ?>
                        <li class="list-group-item text-muted text-center">No users yet.</li>
                    <?php else: ?>
                        <?php foreach ($recent_users as $u): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div style="min-width:0">
                                <i class="fas fa-user-circle text-primary me-2"></i>
                                <strong><?= htmlspecialchars($u['name']) ?></strong>
                                <br>
                                <small class="text-muted"><?= htmlspecialchars($u['email']) ?></small>
                            </div>
                            <span class="badge ms-2 flex-shrink-0 <?php
                                echo match($u['role']) {
                                    'admin'  => 'bg-danger',
                                    'doctor' => 'bg-success',
                                    default  => 'bg-primary'
                                };
                            ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
                <div class="card-footer text-end">
                    <a href="users.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
            </div>
        </div>

    </div><!-- /row 3 -->

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: <?= $daily_labels_json ?>,
        datasets: [{
            label: 'Appointments',
            data: <?= $daily_data_json ?>,
            backgroundColor: 'rgba(78,115,223,.7)',
            borderColor: '#4e73df',
            borderWidth: 1,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $status_labels ?>,
        datasets: [{
            data: <?= $status_data ?>,
            backgroundColor: ['#f6c23e','#4e73df','#1cc88a','#e74a3b','#858796'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
        cutout: '65%'
    }
});

new Chart(document.getElementById('specChart'), {
    type: 'bar',
    data: {
        labels: <?= $spec_labels ?>,
        datasets: [{
            label: 'Doctors',
            data: <?= $spec_data ?>,
            backgroundColor: 'rgba(28,200,138,.7)',
            borderColor: '#1cc88a',
            borderWidth: 1,
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>

</body>
</html>