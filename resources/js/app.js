import './bootstrap';

const SEVERITY_BADGE_MAP = {
    critical: 'inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-800',
    warning: 'inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800',
    info: 'inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800',
};

const DEFAULT_BADGE_CLASS =
    'inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700';

function initMobileNavigation() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');

    if (!toggle || !menu) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
        const nextState = !isExpanded;
        toggle.setAttribute('aria-expanded', String(nextState));
        menu.classList.toggle('hidden', !nextState);
    });
}

function initPasswordToggles() {
    const toggles = document.querySelectorAll('[data-password-toggle]');

    toggles.forEach((button) => {
        const targetId = button.getAttribute('data-password-toggle');
        if (!targetId) {
            return;
        }

        const input = document.getElementById(targetId);
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const isHidden = input.getAttribute('type') === 'password';
            input.setAttribute('type', isHidden ? 'text' : 'password');
            button.setAttribute('aria-pressed', String(isHidden));
            button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            const labelSpan = button.querySelector('[data-password-toggle-label]');
            if (labelSpan) {
                labelSpan.textContent = isHidden ? 'Hide' : 'Show';
            }
        });
    });
}

function initIdleCountdown() {
    const badge = document.getElementById('session-idle-countdown');
    if (!badge) {
        return;
    }

    const timeoutMinutes = Number.parseInt(badge.getAttribute('data-idle-minutes') || '15', 10);
    const totalSeconds = Math.max(60, (Number.isNaN(timeoutMinutes) ? 15 : timeoutMinutes) * 60);
    const deadlineMs = Date.now() + totalSeconds * 1000;

    const valueEl = document.getElementById('session-idle-value');

    function getRemainingSeconds() {
        return Math.max(0, Math.ceil((deadlineMs - Date.now()) / 1000));
    }

    function renderCountdown() {
        const remainingSeconds = getRemainingSeconds();
        const mins = Math.floor(remainingSeconds / 60);
        const secs = remainingSeconds % 60;
        const formatted = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

        if (valueEl) {
            valueEl.textContent = formatted;
        } else {
            badge.textContent = `Idle timeout: ${formatted}`;
        }

        const isWarning = remainingSeconds <= 120;
        badge.classList.toggle('border-slate-700', !isWarning);
        badge.classList.toggle('bg-slate-800/80', !isWarning);
        badge.classList.toggle('text-slate-200', !isWarning);
        badge.classList.toggle('border-amber-400/50', isWarning);
        badge.classList.toggle('bg-amber-950/70', isWarning);
        badge.classList.toggle('text-amber-200', isWarning);
    }

    renderCountdown();

    const countdownIntervalId = window.setInterval(() => {
        renderCountdown();
        if (getRemainingSeconds() <= 0) {
            window.clearInterval(countdownIntervalId);
        }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            renderCountdown();
        }
    });
}

function initConfirmGuards() {
    const forms = document.querySelectorAll('form[data-confirm]');

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

function initMockInboxPopover() {
    const container = document.querySelector('[data-mock-inbox-container]');
    const toggle = document.querySelector('[data-mock-inbox-toggle]');
    const popover = document.getElementById('mock-inbox-popover');

    if (!container || !toggle || !popover) {
        return;
    }

    function setExpanded(expanded) {
        popover.classList.toggle('hidden', !expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
    }

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        const isCurrentlyOpen = !popover.classList.contains('hidden');
        setExpanded(!isCurrentlyOpen);
    });

    document.addEventListener('click', (event) => {
        if (popover.classList.contains('hidden')) {
            return;
        }
        if (event.target instanceof Node && !container.contains(event.target)) {
            setExpanded(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !popover.classList.contains('hidden')) {
            setExpanded(false);
            toggle.focus();
        }
    });
}

function createSeverityBadge(severityRaw) {
    const key = String(severityRaw || 'info').toLowerCase();
    const badge = document.createElement('span');
    badge.className = SEVERITY_BADGE_MAP[key] || DEFAULT_BADGE_CLASS;
    badge.textContent = key.toUpperCase();
    return badge;
}

function initSecurityDashboardPolling() {
    const table = document.getElementById('security-logs-table');
    const tbody = document.getElementById('security-logs-body');

    if (!table || !tbody) {
        return;
    }

    const logsUrl = table.getAttribute('data-logs-url');
    if (!logsUrl) {
        return;
    }

    function buildQueryUrl() {
        const params = new URLSearchParams();
        const severity = document.getElementById('severity');
        const eventType = document.getElementById('event_type');
        const ipAddress = document.getElementById('ip_address');

        if (severity && severity.value) {
            params.set('severity', severity.value);
        }
        if (eventType && eventType.value) {
            params.set('event_type', eventType.value);
        }
        if (ipAddress && ipAddress.value.trim()) {
            params.set('ip_address', ipAddress.value.trim());
        }

        const query = params.toString();
        return query ? `${logsUrl}?${query}` : logsUrl;
    }

    function renderLogs(payload) {
        const accountCount = document.getElementById('active-account-lockout-count');
        const ipCount = document.getElementById('active-ip-lockout-count');
        const lastUpdated = document.getElementById('security-logs-last-updated');

        if (accountCount && typeof payload.active_account_lockouts === 'number') {
            accountCount.textContent = String(payload.active_account_lockouts);
        }
        if (ipCount && typeof payload.active_ip_lockouts === 'number') {
            ipCount.textContent = String(payload.active_ip_lockouts);
        }
        if (lastUpdated) {
            const now = new Date();
            lastUpdated.textContent = `Synced ${now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`;
        }

        if (!Array.isArray(payload.logs)) {
            return;
        }

        while (tbody.firstChild) {
            tbody.removeChild(tbody.firstChild);
        }

        if (payload.logs.length === 0) {
            const emptyRow = document.createElement('tr');
            const emptyCell = document.createElement('td');
            emptyCell.colSpan = 6;
            emptyCell.className = 'px-4 py-8 text-center text-sm text-slate-600';
            emptyCell.textContent = 'No security log entries match the selected filters.';
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        payload.logs.forEach((entry) => {
            const row = document.createElement('tr');
            row.className = 'hover:bg-slate-50/80 transition-colors';

            const timestampTd = document.createElement('td');
            timestampTd.className = 'whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 tabular-nums-data';
            timestampTd.textContent = entry.created_at || '-';
            row.appendChild(timestampTd);

            const severityTd = document.createElement('td');
            severityTd.className = 'whitespace-nowrap px-4 py-3';
            severityTd.appendChild(createSeverityBadge(entry.severity));
            row.appendChild(severityTd);

            const eventTd = document.createElement('td');
            eventTd.className = 'whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-800';
            eventTd.textContent = entry.event_type || '-';
            row.appendChild(eventTd);

            const userTd = document.createElement('td');
            userTd.className = 'whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700';
            userTd.textContent = entry.user_code || 'System / Guest';
            row.appendChild(userTd);

            const ipTd = document.createElement('td');
            ipTd.className = 'whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700 tabular-nums-data';
            ipTd.textContent = entry.ip_address || '-';
            row.appendChild(ipTd);

            const detailTd = document.createElement('td');
            detailTd.className = 'px-4 py-3 text-sm text-slate-700 break-words';
            detailTd.textContent = entry.detail || '';
            row.appendChild(detailTd);

            tbody.appendChild(row);
        });
    }

    let pollIntervalId = null;

    function pollLogs() {
        fetch(buildQueryUrl(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
            .then((response) => {
                if (response.status === 401) {
                    if (pollIntervalId !== null) {
                        window.clearInterval(pollIntervalId);
                        pollIntervalId = null;
                    }
                    window.location.assign('/login');
                    return null;
                }
                if (!response.ok) {
                    return null;
                }
                return response.json();
            })
            .then((data) => {
                if (data) {
                    renderLogs(data);
                }
            })
            .catch(() => {
                // Retain existing table contents on transient polling error
            });
    }

    pollIntervalId = window.setInterval(pollLogs, 10000);
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileNavigation();
    initPasswordToggles();
    initIdleCountdown();
    initConfirmGuards();
    initMockInboxPopover();
    initSecurityDashboardPolling();
});
