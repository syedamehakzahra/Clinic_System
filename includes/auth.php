<?php
// includes/auth.php
// Shared across all roles — handles session checks and routing

function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

// Redirect logged-in user to their correct dashboard
function redirectByRole(): void {
    $role = $_SESSION['role'] ?? '';

    // FIX: Make sure each role goes to its OWN dashboard
    switch ($role) {
        case 'admin':
            header("Location: /clinic_system/admin/dashboard.php");
            break;
        case 'doctor':
            header("Location: /clinic_system/doctor/dashboard.php");
            break;
        case 'patient':
        default:
            header("Location: /clinic_system/patient/dashboard.php");
            break;
    }
    exit();
}

// Call at the top of any role-protected page
// Usage: requireRole('admin');  requireRole('doctor');  requireRole('patient');
function requireRole(string $role): void {
    if (!isLoggedIn()) {
        header("Location: /clinic_system/login.php");
        exit();
    }

    // FIX: If wrong role tries to access this page, send them to their own dashboard
    if ($_SESSION['role'] !== $role) {
        redirectByRole();
    }
}
?>