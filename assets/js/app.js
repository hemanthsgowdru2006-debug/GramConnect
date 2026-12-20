/**
 * GramConnect 2.0 Client-Side Enhancements
 * Accessible mobile nav, password visibility toggle, dismissible alerts,
 * duplicate form submission prevention, and safe confirm dialogs.
 */
(function () {
    'use strict';

    // Mobile navigation toggle
    const navToggle = document.getElementById('nav-toggle');
    const siteNav = document.getElementById('site-nav');
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function () {
            const open = siteNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Dismissible alerts
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alert = btn.closest('.alert');
            if (alert) {
                alert.remove();
            }
        });
    });

    // Password visibility toggle
    document.querySelectorAll('.password-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden
                ? (btn.getAttribute('data-hide') || 'Hide')
                : (btn.getAttribute('data-show') || 'Show');
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // Prevent duplicate form submissions
    document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Skip if another handler (like confirm dialog) already cancelled submission
            if (event.defaultPrevented) return;
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            // Check native HTML5 validation
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                return;
            }
            form.dataset.submitting = '1';
            const submitBtns = form.querySelectorAll('button[type="submit"], button:not([type])');
            submitBtns.forEach(function (b) {
                setTimeout(function () { b.disabled = true; }, 0);
            });
            // Safety re-enable after 10s in case user cancels navigation
            setTimeout(function () {
                form.dataset.submitting = '0';
                submitBtns.forEach(function (b) { b.disabled = false; });
            }, 10000);
        });
    });

    // Confirmation prompts via data-confirm attribute
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                event.preventDefault();
                form.dataset.submitting = '0';
            }
        });
    });

    // Print buttons
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
})();
