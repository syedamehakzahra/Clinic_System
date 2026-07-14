<?php
// ajax/get_doctors.php
// Called by book_appointment.php via fetch() when specialization is selected
session_start();
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireRole('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['specialization_id'])) {
    echo '<option value="">-- Select Doctor --</option>';
    exit;
}

$specialization_id = (int) $_POST['specialization_id'];

$stmt = $pdo->prepare("
    SELECT d.id, u.name, d.experience_years, d.consultation_fee
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    WHERE d.specialization_id = ? AND d.is_active = 1
    ORDER BY u.name ASC
");
$stmt->execute([$specialization_id]);
$doctors = $stmt->fetchAll();

if (empty($doctors)) {
    echo '<option value="">No doctors available for this specialization</option>';
    exit;
}

echo '<option value="">-- Select Doctor --</option>';
foreach ($doctors as $doc) {
    $label = htmlspecialchars($doc['name']);
    if ($doc['experience_years']) {
        $label .= ' (' . $doc['experience_years'] . ' yrs exp)';
    }
    if ($doc['consultation_fee']) {
        $label .= ' — Rs. ' . number_format($doc['consultation_fee']);
    }
    echo '<option value="' . $doc['id'] . '">' . $label . '</option>';
}
?>