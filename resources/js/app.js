import './bootstrap';

// Global UI Helpers for Ninja Heroes Modern Web Portal
document.addEventListener('DOMContentLoaded', () => {
    // Password visibility toggle buttons: [data-toggle-password="#targetId"]
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            const isPwd = target.type === 'password';
            target.type = isPwd ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isPwd);
                icon.classList.toggle('fa-eye-slash', isPwd);
            }
        });
    });

    // Dismissible flash alerts: [data-dismiss-alert]
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('[role="alert"], [role="status"], .alert-box');
            if (alertBox) {
                alertBox.style.opacity = '0';
                alertBox.style.transform = 'translateY(-6px)';
                setTimeout(() => alertBox.remove(), 220);
            }
        });
    });
});
