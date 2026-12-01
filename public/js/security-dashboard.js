(function () {
    'use strict';

    var table = document.getElementById('security-logs-table');
    var tbody = document.getElementById('security-logs-body');

    if (!table || !tbody) {
        return;
    }

    var logsUrl = table.getAttribute('data-logs-url');
    if (!logsUrl) {
        return;
    }

    function buildQueryUrl() {
        var params = new URLSearchParams();
        var severity = document.getElementById('severity');
        var eventType = document.getElementById('event_type');
        var ipAddress = document.getElementById('ip_address');

        if (severity && severity.value) {
            params.set('severity', severity.value);
        }
        if (eventType && eventType.value) {
            params.set('event_type', eventType.value);
        }
        if (ipAddress && ipAddress.value.trim()) {
            params.set('ip_address', ipAddress.value.trim());
        }

        var query = params.toString();
        return query ? logsUrl + '?' + query : logsUrl;
    }

    function renderLogs(payload) {
        var accountCount = document.getElementById('active-account-lockout-count');
        var ipCount = document.getElementById('active-ip-lockout-count');

        if (accountCount && typeof payload.active_account_lockouts === 'number') {
            accountCount.textContent = String(payload.active_account_lockouts);
        }
        if (ipCount && typeof payload.active_ip_lockouts === 'number') {
            ipCount.textContent = String(payload.active_ip_lockouts);
        }

        if (!Array.isArray(payload.logs)) {
            return;
        }

        while (tbody.firstChild) {
            tbody.removeChild(tbody.firstChild);
        }

        if (payload.logs.length === 0) {
            var emptyRow = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 6;
            emptyCell.textContent = 'No security log entries match the selected filters.';
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        payload.logs.forEach(function (entry) {
            var row = document.createElement('tr');
            var cells = [
                entry.created_at || '-',
                String(entry.severity || '').toUpperCase(),
                entry.event_type || '-',
                entry.user_code || 'System / Guest',
                entry.ip_address || '-',
                entry.detail || ''
            ];

            cells.forEach(function (value) {
                var td = document.createElement('td');
                td.textContent = value;
                row.appendChild(td);
            });

            tbody.appendChild(row);
        });
    }

    function pollLogs() {
        fetch(buildQueryUrl(), {
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) {
                    return null;
                }
                return response.json();
            })
            .then(function (data) {
                if (data) {
                    renderLogs(data);
                }
            })
            .catch(function () {
                // Keep existing table content if background polling fails
            });
    }

    window.setInterval(pollLogs, 10000);
})();
