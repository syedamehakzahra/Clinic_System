<?php
session_start();
require_once 'includes/auth.php';

if (isLoggedIn()) redirectByRole();
?>

<?php require_once 'includes/header.php'; ?>

<div class="row justify-content-center text-center mt-5">
    <div class="col-md-8">
        <h1 class="display-4 text-primary">
            <i class="fas fa-hospital-alt"></i> Smart Clinic System
        </h1>
        <p class="lead text-muted mt-3">
            A modern clinic management system for patients, doctors and admins.
        </p>
        <hr>
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card shadow text-center p-3">
                    <i class="fas fa-user-injured fa-3x text-primary mb-3"></i>
                    <h5>Patients</h5>
                    <p class="text-muted">Book appointments and view prescriptions</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow text-center p-3">
                    <i class="fas fa-user-md fa-3x text-success mb-3"></i>
                    <h5>Doctors</h5>
                    <p class="text-muted">Manage schedules and write prescriptions</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow text-center p-3">
                    <i class="fas fa-user-shield fa-3x text-warning mb-3"></i>
                    <h5>Admin</h5>
                    <p class="text-muted">Manage the entire clinic system</p>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <a href="login.php" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
            <a href="register.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-user-plus"></i> Register
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>