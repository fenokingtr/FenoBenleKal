(() => {
    'use strict';

    // 1. Toast auto-dismiss & manual close
    document.querySelectorAll('.toast').forEach((toast) => {
        const closeBtn = toast.querySelector('.toast-close');
        const dismiss = () => toast.remove();
        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }
        window.setTimeout(dismiss, 4500);
    });

    // 2. Mobile sidebar drawer
    const menuBtn = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('open');
    };

    menuBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        overlay?.classList.toggle('open');
    });
    overlay?.addEventListener('click', closeSidebar);

    // 3. Live client-side user list filter in user panel
    const personFilter = document.querySelector('[data-person-filter]');
    if (personFilter) {
        const items = Array.from(document.querySelectorAll('[data-person-item]'));
        const emptyHint = document.querySelector('[data-person-empty]');

        personFilter.addEventListener('input', () => {
            const q = personFilter.value.trim().toLocaleLowerCase('tr-TR');
            let visible = 0;

            items.forEach((item) => {
                const name = (item.getAttribute('data-person-name') || '').toLocaleLowerCase('tr-TR');
                const matched = q === '' || name.includes(q);
                item.style.display = matched ? '' : 'none';
                if (matched) visible++;
            });

            if (emptyHint) {
                emptyHint.style.display = visible === 0 ? '' : 'none';
            }
        });
    }

    // 4. Message textarea live character counter & Ctrl+Enter submit
    document.querySelectorAll('[data-char-target]').forEach((textarea) => {
        const max = parseInt(textarea.getAttribute('maxlength') || '1000', 10);
        const counterId = textarea.getAttribute('data-char-target');
        const counter = counterId ? document.getElementById(counterId) : null;

        const updateCounter = () => {
            if (!counter) return;
            const len = textarea.value.length;
            counter.textContent = `${len} / ${max}`;
            counter.classList.toggle('near-limit', len >= max * 0.85 && len < max);
            counter.classList.toggle('at-limit', len >= max);
        };

        textarea.addEventListener('input', updateCounter);
        updateCounter();

        textarea.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                const form = textarea.closest('form');
                if (form && textarea.value.trim() !== '') {
                    form.requestSubmit();
                }
            }
        });
    });

    // 5. Accessible modals (open, edit prefill, close on backdrop / Escape)
    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('open');
        const firstInput = modal.querySelector('input:not([type="hidden"]), textarea');
        window.setTimeout(() => firstInput?.focus(), 40);
    };

    const closeAllModals = () => {
        document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-modal-open');
            if (!modalId) return;

            if (modalId === 'editUserModal') {
                const form = document.getElementById('editUserForm');
                if (form) {
                    form.querySelector('[name="user_id"]').value = trigger.getAttribute('data-user-id') || '';
                    form.querySelector('[name="name"]').value = trigger.getAttribute('data-user-name') || '';
                    form.querySelector('[name="surname"]').value = trigger.getAttribute('data-user-surname') || '';
                    form.querySelector('[name="login_code"]').value = trigger.getAttribute('data-user-code') || '';
                }
            }
            openModal(modalId);
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', closeAllModals);
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) {
                closeAllModals();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllModals();
            closeSidebar();
        }
    });

    // 6. Random readable login code generator
    const generateCode = () => {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        const bytes = new Uint8Array(8);
        window.crypto.getRandomValues(bytes);
        let raw = '';
        for (let i = 0; i < bytes.length; i++) {
            raw += alphabet[bytes[i] % alphabet.length];
        }
        return `${raw.slice(0, 4)}-${raw.slice(4)}`;
    };

    document.querySelectorAll('[data-generate-code]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-generate-code');
            const input = targetId ? document.getElementById(targetId) : null;
            if (input) {
                input.value = generateCode();
                input.focus();
            }
        });
    });

    // 7. One-click copy login code
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const original = btn.getAttribute('title') || 'Kopyala';
                btn.setAttribute('title', 'Kopyalandı');
                btn.classList.add('badge-success');
                window.setTimeout(() => {
                    btn.setAttribute('title', original);
                    btn.classList.remove('badge-success');
                }, 1400);
            } catch {
                // Clipboard unavailable in insecure context
            }
        });
    });

    // 8. Delete confirmation on forms with data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Bu işlemi onaylıyor musunuz?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
