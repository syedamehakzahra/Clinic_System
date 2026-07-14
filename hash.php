<?php
$passwords = [
    'admin123' => password_hash('admin123', PASSWORD_DEFAULT),
    '12345'    => password_hash('12345', PASSWORD_DEFAULT),
];

foreach ($passwords as $plain => $hash) {
    echo "<p><strong>$plain</strong> = $hash</p>";
}
?>