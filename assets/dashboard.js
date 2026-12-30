/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const openBtn = document.querySelector('[data-open-sidebar]');
    const closeBtn = document.querySelector('[data-close-sidebar]');
    const closeSidebar = () => body.classList.remove('sidebar-open');
    if (openBtn) openBtn.addEventListener('click', () => body.classList.add('sidebar-open'));
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    document.querySelectorAll('.dash-sidebar a').forEach((link) => {
        link.addEventListener('click', closeSidebar);
    });
    document.addEventListener('click', (event) => {
        if (!body.classList.contains('sidebar-open')) return;
        if (event.target.closest('.dash-sidebar') || event.target.closest('[data-open-sidebar]')) return;
        closeSidebar();
    });
    const topbar = document.querySelector('.dash-topbar');
    const syncTopbarHeight = () => {
        const height = topbar && getComputedStyle(topbar).display !== 'none' ? topbar.offsetHeight : 0;
        document.documentElement.style.setProperty('--dash-topbar-h', height + 'px');
    };
    syncTopbarHeight();
    window.addEventListener('resize', syncTopbarHeight);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncTopbarHeight);
    }
    document.querySelectorAll('.table-wrap table').forEach((table) => {
        const headers = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (cell.hasAttribute('colspan')) return;
                cell.setAttribute('data-label', headers[index] || '');
            });
        });
    });

    const joinModals = document.querySelectorAll('.join-modal');
    const closeJoinModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.hidden = true;
        if (![...joinModals].some((item) => item.classList.contains('is-open'))) {
            body.classList.remove('join-modal-open');
        }
    };
    const syncAgreementRead = (modal) => {
        if (!modal) return;
        const box = modal.querySelector('[data-agreement-scroll]');
        const check = modal.querySelector('[data-agreement-check]');
        const hint = modal.querySelector('[data-agreement-hint]');
        if (!box || !check) return;
        const reachedEnd = box.scrollHeight <= box.clientHeight + 8 || box.scrollTop + box.clientHeight >= box.scrollHeight - 8;
        check.disabled = !reachedEnd;
        if (!reachedEnd) check.checked = false;
        if (hint) hint.hidden = reachedEnd;
    };
    const openJoinModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        joinModals.forEach((item) => closeJoinModal(item));
        modal.hidden = false;
        modal.classList.add('is-open');
        body.classList.add('join-modal-open');
        const box = modal.querySelector('[data-agreement-scroll]');
        if (box) box.scrollTop = 0;
        window.requestAnimationFrame(() => syncAgreementRead(modal));
        if (box) box.focus();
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
    joinModals.forEach((modal) => {
        const box = modal.querySelector('[data-agreement-scroll]');
        const check = modal.querySelector('[data-agreement-check]');
        if (check) check.disabled = true;
        if (box) box.addEventListener('scroll', () => syncAgreementRead(modal));
    });
    const opened = document.querySelector('.join-modal.is-open');
    if (opened) {
        opened.hidden = false;
        body.classList.add('join-modal-open');
        window.requestAnimationFrame(() => syncAgreementRead(opened));
    } else if (!document.querySelector('.ceremony')) {
        const dueModal = document.querySelector('.join-modal[data-auto-open]');
        if (dueModal) openJoinModal(dueModal.id);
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
                ? ((window.I18N && window.I18N.telebirrRef) || 'Telebirr transaction number')
                : method === 'cbe'
                    ? ((window.I18N && window.I18N.cbeRef) || 'CBE receipt ID or receipt link')
                    : ((window.I18N && window.I18N.defaultRef) || 'Telebirr number or CBE receipt ID');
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
            const message = el.getAttribute('data-confirm') || (window.I18N && window.I18N.confirm) || 'Are you sure?';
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
            payoutPreview.value = frequency.options[frequency.selectedIndex]?.text || ((window.I18N && window.I18N.sameFrequency) || 'Same as contribution frequency');
        }
    }

    [startDate, frequency, members].forEach((el) => {
        if (el) el.addEventListener('input', refreshEqubSchedule);
        if (el) el.addEventListener('change', refreshEqubSchedule);
    });
    refreshEqubSchedule();

    const payoutDate = document.getElementById('payoutDate');
    if (startDate && payoutDate) {
        if (!payoutDate.value && startDate.value) {
            payoutDate.value = startDate.value;
        }
        startDate.addEventListener('change', () => {
            if (!payoutDate.value || payoutDate.dataset.followStart === '1') {
                payoutDate.value = startDate.value;
                payoutDate.dataset.followStart = '1';
            }
        });
        payoutDate.addEventListener('change', () => {
            payoutDate.dataset.followStart = payoutDate.value === startDate.value ? '1' : '0';
        });
    }

    document.querySelectorAll('[data-draw-spinner]').forEach((panel) => {
        setupDrawSpinner(panel);
    });
});

function setupDrawSpinner(panel) {
    let payload = {};
    try {
        payload = JSON.parse(panel.getAttribute('data-draw-spinner') || '{}');
    } catch (error) {
        payload = {};
    }
    const names = Array.isArray(payload.names) && payload.names.length ? payload.names : [((window.I18N && window.I18N.waitingMembers) || 'Waiting for members')];
    const disk = panel.querySelector('[data-draw-disk]');
    const hub = panel.querySelector('[data-draw-hub]');
    const nameEl = panel.querySelector('[data-draw-name]');
    const statusEl = panel.querySelector('[data-draw-status]');
    const spinBtn = panel.querySelector('[data-draw-spin]');
    const replayBtn = panel.querySelector('[data-draw-replay]');
    if (!disk || !nameEl) return;
    const runDraw = async (fromAuto) => {
        if ((!payload.canSpin && !payload.autoSpin) || spinning) return;
        if (!fromAuto && !window.confirm((window.I18N && window.I18N.spinConfirm) || 'Spin the payout draw now? Members will receive an SMS with the winner.')) return;
        if (spinBtn) spinBtn.disabled = true;
        if (statusEl) statusEl.textContent = (window.I18N && window.I18N.spinningDraw) || 'Spinning the payout draw...';
        try {
            const body = new FormData();
            body.set('csrf', payload.csrf || '');
            body.set('equb_id', String(payload.equbId || ''));
            const response = await fetch('../api/equb-draw.php', { method: 'POST', body, credentials: 'same-origin' });
            const data = await response.json();
            if (!data.ok || !data.winner || !data.winner.full_name) {
                throw new Error(data.message || ((window.I18N && window.I18N.drawFailed) || 'The draw could not be completed.'));
            }
            spinTo(data.winner.full_name, () => {
                if (statusEl) statusEl.textContent = ((window.I18N && window.I18N.drawnForPayout) || '{name} was drawn for this payout.').replace('{name}', data.winner.full_name);
                window.setTimeout(() => window.location.reload(), 900);
            });
        } catch (error) {
            if (spinBtn) spinBtn.disabled = false;
            if (hub) hub.textContent = (window.I18N && window.I18N.spinHub) || 'Spin';
            if (statusEl) statusEl.textContent = error.message || ((window.I18N && window.I18N.drawFailed) || 'The draw could not be completed.');
        }
    };

    const slice = 360 / names.length;
    disk.style.background = 'conic-gradient(' + names.map((_, index) => {
        const color = index % 2 === 0 ? '#0f6b52' : '#c9a227';
        return color + ' ' + (index * slice) + 'deg ' + ((index + 1) * slice) + 'deg';
    }).join(', ') + ')';
    disk.innerHTML = names.map((name, index) => {
        const angle = (index * slice) + (slice / 2);
        return '<span class="draw-wheel-label" style="transform: rotate(' + angle + 'deg) translateY(-78px) rotate(' + (-angle) + 'deg)">' + escapeDrawName(name) + '</span>';
    }).join('');

    let spinning = false;
    const spinTo = (winner, done) => {
        if (spinning) return;
        spinning = true;
        const winnerIndex = Math.max(0, names.findIndex((name) => name === winner));
        const target = (360 * 6) + (360 - ((winnerIndex * slice) + (slice / 2)));
        disk.classList.add('is-spinning');
        disk.style.transform = 'rotate(0deg)';
        if (hub) hub.textContent = '...';
        let ticks = 0;
        const ticker = window.setInterval(() => {
            nameEl.textContent = names[ticks % names.length];
            ticks += 1;
        }, 80);
        window.requestAnimationFrame(() => {
            disk.classList.remove('is-spinning');
            disk.style.transform = 'rotate(' + target + 'deg)';
        });
        window.setTimeout(() => {
            window.clearInterval(ticker);
            nameEl.textContent = winner;
            if (hub) hub.textContent = (window.I18N && window.I18N.winHub) || 'Win';
            spinning = false;
            if (typeof done === 'function') done();
        }, 3500);
    };

    if (replayBtn) {
        replayBtn.addEventListener('click', () => {
            if (!payload.winner) return;
            if (statusEl) statusEl.textContent = (window.I18N && window.I18N.replayingDraw) || 'Replaying the payout draw spinner...';
            spinTo(payload.winner, () => {
                if (statusEl) statusEl.textContent = ((window.I18N && window.I18N.winnerLabel) || 'Winner: {name}').replace('{name}', payload.winner);
            });
        });
    }

    if (spinBtn) {
        spinBtn.addEventListener('click', () => {
            runDraw(false);
        });
    }
    if (payload.autoSpin) {
        window.setTimeout(() => runDraw(true), 400);
    }
}

function escapeDrawName(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function startCeremonyConfetti(canvas) {
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    const colors = ['#c9a227', '#0f6b52', '#ffffff', '#dbb43a', '#9b2c2c'];
    const resize = () => {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    };
    resize();
    window.addEventListener('resize', resize);
    const pieces = Array.from({ length: 90 }, () => ({
        x: Math.random() * canvas.width,
        y: Math.random() * canvas.height - canvas.height,
        r: 4 + Math.random() * 6,
        c: colors[Math.floor(Math.random() * colors.length)],
        v: 1.4 + Math.random() * 2.4,
        a: Math.random() * Math.PI,
    }));
    const tick = () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach((piece) => {
            piece.y += piece.v;
            piece.a += 0.04;
            if (piece.y > canvas.height + 10) {
                piece.y = -10;
                piece.x = Math.random() * canvas.width;
            }
            ctx.save();
            ctx.translate(piece.x, piece.y);
            ctx.rotate(piece.a);
            ctx.fillStyle = piece.c;
            ctx.fillRect(-piece.r / 2, -piece.r / 2, piece.r, piece.r * 0.6);
            ctx.restore();
        });
        window.requestAnimationFrame(tick);
    };
    tick();
}

document.querySelectorAll('[data-ceremony]').forEach((ceremony) => {
    startCeremonyConfetti(ceremony.querySelector('[data-confetti]'));
});

const paySuccess = document.querySelector('[data-pay-success]');
if (paySuccess) {
    const closePaySuccess = () => paySuccess.remove();
    paySuccess.querySelector('[data-close-pay-success]')?.addEventListener('click', closePaySuccess);
    paySuccess.addEventListener('click', (event) => {
        if (event.target === paySuccess) closePaySuccess();
    });
}

const equbTabs = document.querySelectorAll('.equb-tabs a');
if (equbTabs.length) {
    const setActiveTab = (hash) => {
        equbTabs.forEach((tab) => {
            tab.classList.toggle('is-active', tab.getAttribute('href') === hash);
        });
    };
    setActiveTab(window.location.hash || '#edit');
    equbTabs.forEach((tab) => {
        tab.addEventListener('click', () => setActiveTab(tab.getAttribute('href')));
    });
    window.addEventListener('hashchange', () => setActiveTab(window.location.hash || '#edit'));
}
