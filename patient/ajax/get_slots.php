<?php
// ajax/get_slots.php
// Called by book_appointment.php via fetch() when doctor is selected
session_start();
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireRole('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['doctor_id'])) {
    echo '<option value="">-- Select Time Slot --</option>';
    exit;
}

$doctor_id = (int) $_POST['doctor_id'];

// Only show future slots that are not booked
$stmt = $pdo->prepare("
    SELECT id, slot_datetime
    FROM time_slots
    WHERE doctor_id = ?
      AND is_booked = 0
      AND slot_datetime > NOW()
    ORDER BY slot_datetime ASC
    LIMIT 30
");
$stmt->execute([$doctor_id]);
$slots = $stmt->fetchAll();

if (empty($slots)) {
    echo '<option value="">No available slots for this doctor</option>';
    exit;
}

echo '<option value="">-- Select Time Slot --</option>';
foreach ($slots as $slot) {
    $datetime = strtotime($slot['slot_datetime']);
    $label    = date('D, d M Y — h:i A', $datetime);
    echo '<option value="' . $slot['id'] . '">' . htmlspecialchars($label) . '</option>';
}
?>