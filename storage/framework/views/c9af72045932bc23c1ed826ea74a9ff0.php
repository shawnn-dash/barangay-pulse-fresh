<script>
    // Password show/hide toggles: <button type="button" data-toggle-password="#inputId">
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    });
    // Submission feedback + protection against double submits.
    document.querySelectorAll('form[data-auth-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.disabled) return;
            btn.dataset.label = btn.innerHTML;
            btn.textContent = 'Please wait…';
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
        });
    });
    // Restore the button if the page is shown again from the back/forward cache.
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-auth-form] button[type="submit"]').forEach(function (btn) {
            if (btn.dataset.label) { btn.innerHTML = btn.dataset.label; }
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
        });
    });
</script>
<?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/auth/partials/form-scripts.blade.php ENDPATH**/ ?>