// ============================================================
// Smart Clinic System — Global JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // Auto hide alerts after 4 seconds
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity   = '0';
            setTimeout(function () {
                alert.remove();
            }, 500);
        }, 4000);
    });

    // Active sidebar link highlight
    var currentUrl = window.location.href;
    var sidebarLinks = document.querySelectorAll('.sidebar a');
    sidebarLinks.forEach(function (link) {
        if (link.href === currentUrl) {
            link.classList.add('active');
        }
    });

    // Confirm before any delete action
    var deleteLinks = document.querySelectorAll('a[href*="delete"]');
    deleteLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to delete this? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // Tooltip initialization (Bootstrap)
    var tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // Table row clickable highlight
    var tableRows = document.querySelectorAll('table tbody tr');
    tableRows.forEach(function (row) {
        row.addEventListener('mouseover', function () {
            this.style.cursor = 'pointer';
        });
    });

    // Form input focus effect
    var inputs = document.querySelectorAll('.form-control, .form-select');
    inputs.forEach(function (input) {
        input.addEventListener('focus', function () {
            this.style.borderColor  = '#0d6efd';
            this.style.boxShadow    = '0 0 0 0.2rem rgba(13,110,253,0.15)';
        });
        input.addEventListener('blur', function () {
            this.style.borderColor = '';
            this.style.boxShadow   = '';
        });
    });

    // Back to top button
    var backToTop = document.createElement('button');
    backToTop.innerHTML   = '<i class="fas fa-arrow-up"></i>';
    backToTop.className   = 'btn btn-primary';
    backToTop.id          = 'backToTop';
    backToTop.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        display: none;
        z-index: 999;
        border-radius: 50%;
        width: 45px;
        height: 45px;
        padding: 0;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    `;
    document.body.appendChild(backToTop);

    window.addEventListener('scroll', function () {
        if (window.scrollY > 300) {
            backToTop.style.display = 'block';
        } else {
            backToTop.style.display = 'none';
        }
    });

    backToTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

});