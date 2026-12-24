document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const openBtn = document.querySelector('[data-open-sidebar]');
    const closeBtn = document.querySelector('[data-close-sidebar]');
    if (openBtn) openBtn.addEventListener('click', () => body.classList.add('sidebar-open'));
    if (closeBtn) closeBtn.addEventListener('click', () => body.classList.remove('sidebar-open'));

    const joinModals = document.querySelectorAll('.join-modal');
    const closeJoinModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.hidden = true;
        if (![...joinModals].some((item) => item.classList.contains('is-open'))) {
            body.classList.remove('join-modal-open');
        }
    };
    const openJoinModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        joinModals.forEach((item) => closeJoinModal(item));
        modal.hidden = false;
        modal.classList.add('is-open');
        body.classList.add('join-modal-open');
        const focusable = modal.querySelector('input, button, a');
        if (focusable) focusable.focus();
    };
    document.querySelectorAll('[data-open-join]').forEach((el) => {
        el.addEventListener('click', () => openJoinModal(el.getAttribute('data-open-join')));
    });
    document.querySelectorAll('[data-close-join]').forEach((el) => {
        el.addEventListener('click', () => closeJoinModal(el.closest('.join-modal')));
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        joinModals.forEach((modal) => closeJoinModal(modal));
    });
    const opened = document.querySelector('.join-modal.is-open');
    if (opened) {
        opened.hidden = false;
        body.classList.add('join-modal-open');
    }

    const syncPayMethod = (form) => {
        if (!form) return;
        const method = form.querySelector('input[name="payment_method"]:checked')?.value || '';
        const hint = form.querySelector('[data-pay-hint]');
        if (hint) hint.hidden = method !== '';
        form.querySelectorAll('[data-pay-account]').forEach((box) => {
            box.hidden = box.getAttribute('data-pay-account') !== method;
        });
        const suffix = form.querySelector('[data-cbe-suffix]');
        if (suffix) suffix.hidden = method !== 'cbe';
        const reference = form.querySelector('[data-pay-reference]');
        if (reference) {
            reference.placeholder = method === 'telebirr'
                ? 'Telebirr transaction number'
                : method === 'cbe'
                    ? 'CBE receipt ID or receipt link'
                    : 'Telebirr number or CBE receipt ID';
        }
    };
    document.querySelectorAll('.pay-form').forEach((form) => {
        syncPayMethod(form);
        form.querySelectorAll('[data-pay-method]').forEach((input) => {
            input.addEventListener('change', () => syncPayMethod(form));
        });
    });

    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            const message = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    if (window.Chart && window.DASH_CHARTS) {
        Object.entries(window.DASH_CHARTS).forEach(([id, config]) => {
            const canvas = document.getElementById(id);
            if (!canvas) return;
            new Chart(canvas, config);
        });
    }

    const startDate = document.getElementById('startDate');
    const frequency = document.getElementById('contributionFrequency');
    const members = document.getElementById('totalMembers');
    const endDate = document.getElementById('endDatePreview');
    const payoutPreview = document.getElementById('payoutFrequencyPreview');

    function addFrequency(start, freq, steps) {
        const date = new Date(start + 'T00:00:00');
        if (Number.isNaN(date.getTime()) || steps < 0) return '';
        if (freq === 'daily') date.setDate(date.getDate() + steps);
        else if (freq === 'weekly') date.setDate(date.getDate() + steps * 7);
        else if (freq === 'biweekly') date.setDate(date.getDate() + steps * 14);
        else if (freq === 'monthly') date.setMonth(date.getMonth() + steps);
        else return '';
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return date.getFullYear() + '-' + month + '-' + day;
    }

    function refreshEqubSchedule() {
        if (!startDate || !frequency || !members || !endDate) return;
        const total = parseInt(members.value || '0', 10);
        endDate.value = startDate.value && total >= 2 ? addFrequency(startDate.value, frequency.value, total - 1) : '';
        if (payoutPreview) {
            payoutPreview.value = frequency.options[frequency.selectedIndex]?.text || 'Same as contribution frequency';
        }
    }

    [startDate, frequency, members].forEach((el) => {
        if (el) el.addEventListener('input', refreshEqubSchedule);
        if (el) el.addEventListener('change', refreshEqubSchedule);
    });
    refreshEqubSchedule();
});
