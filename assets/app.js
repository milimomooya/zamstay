// ZAMSTAY Application Interactions & Frontend Helpers

document.addEventListener('DOMContentLoaded', () => {
    // 1. Modal Trigger Handlers
    const modalTriggers = document.querySelectorAll('[data-modal-target]');
    modalTriggers.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = btn.getAttribute('data-modal-target');
            const modal = document.getElementById(targetId);
            if (modal) {
                modal.classList.add('active');
            }
        });
    });

    const modalCloses = document.querySelectorAll('[data-modal-close]');
    modalCloses.forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('active');
            }
        });
    });

    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('active');
            }
        });
    });

    // 2. Demo Login Buttons Handler
    const demoButtons = document.querySelectorAll('[data-demo-role]');
    demoButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const role = btn.getAttribute('data-demo-role');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');

            if (emailInput && passwordInput) {
                if (role === 'admin') {
                    emailInput.value = 'admin@zamstay.co.zm';
                    passwordInput.value = 'Password123!';
                } else if (role === 'student') {
                    emailInput.value = 'student@unza.zm';
                    passwordInput.value = 'Password123!';
                } else if (role === 'owner') {
                    emailInput.value = 'owner@zamstay.co.zm';
                    passwordInput.value = 'Password123!';
                }
            }
        });
    });

    const passwordToggle = document.querySelector('.password-toggle');
    const passwordField = document.getElementById('password');
    if (passwordToggle && passwordField) {
        passwordToggle.addEventListener('click', () => {
            const isVisible = passwordField.type === 'text';
            passwordField.type = isVisible ? 'password' : 'text';
            passwordToggle.textContent = isVisible ? 'Show' : 'Hide';
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
        });
    }

    const requestedDemo = new URLSearchParams(window.location.search).get('demo');
    if (requestedDemo && ['student', 'owner', 'admin'].includes(requestedDemo)) {
        document.querySelector(`[data-demo-role="${requestedDemo}"]`)?.click();
    }

    // 3. Dynamic Star Rating Handler
    const starInputs = document.querySelectorAll('.star-rating-picker input');
    starInputs.forEach(input => {
        input.addEventListener('change', () => {
            const val = input.value;
            document.querySelectorAll('.star-rating-picker label').forEach((lbl, idx) => {
                if (idx < val) {
                    lbl.style.color = '#f59e0b';
                } else {
                    lbl.style.color = '#64748b';
                }
            });
        });
    });

    // 4. Live Search Filter Helper for Houses Page
    const filterInput = document.getElementById('liveSearchInput');
    if (filterInput) {
        filterInput.addEventListener('input', () => {
            const term = filterInput.value.toLowerCase();
            const houseCards = document.querySelectorAll('.house-card-item');

            houseCards.forEach(card => {
                const text = card.textContent.toLowerCase();
                if (text.includes(term)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
});
