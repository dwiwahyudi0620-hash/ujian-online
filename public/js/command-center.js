/**
 * Pusat Kendali Ujian (v5 §6.7.1): polling data tiap 20 detik,
 * perbarui angka panel + daftar peringatan tanpa muat ulang halaman.
 */
(function () {
    'use strict';

    var cfg = window.COMMAND_CENTER || {};
    if (!cfg.dataUrl) return;

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el && value !== undefined && value !== null) el.textContent = value;
    }

    function fmtPct(v) {
        return v === null || v === undefined ? 'tidak tersedia' : Number(v).toFixed(1) + '%';
    }

    function levelClass(level) {
        if (level === 'kritis') return 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200';
        if (level === 'waspada') return 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200';
        return 'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200';
    }

    function renderAlerts(alerts) {
        var list = document.getElementById('alerts-list');
        if (!list) return;
        if (!alerts || alerts.length === 0) {
            list.innerHTML = '<p class="text-sm text-gray-500">Tidak ada peringatan aktif.</p>';
            return;
        }
        list.innerHTML = alerts.map(function (a) {
            var link = '';
            if (a.related_type === 'attempt' && a.related_id) {
                link = '<a href="/pusat-kendali/siswa/' + a.related_id + '" class="underline text-xs font-semibold">Lihat siswa</a>';
            }
            return '<div class="flex flex-wrap items-start gap-3 px-3 py-2 rounded-md border text-sm ' + levelClass(a.level) + '">' +
                '<span class="font-bold uppercase text-xs mt-0.5">' + a.level + '</span>' +
                '<span class="px-2 py-0.5 text-xs bg-gray-200 dark:bg-gray-700 rounded">' + a.type + '</span>' +
                '<div class="flex-1 min-w-[200px]"><p class="font-semibold">' + a.title + '</p>' +
                (a.detail ? '<p class="text-xs opacity-80">' + a.detail + '</p>' : '') +
                '<p class="text-xs opacity-60 mt-1">' + a.created_at + '</p></div>' + link + '</div>';
        }).join('');
    }

    function refresh() {
        fetch(cfg.dataUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (resp) { return resp.ok ? resp.json() : null; })
            .then(function (data) {
                if (!data) return;
                setText('cc-generated-at', data.generated_at);
                renderAlerts(data.alerts);

                if (data.exam) {
                    setText('exam-sessions', data.exam.sessions_active);
                    setText('offline-packages', data.exam.offline.downloaded);
                    setText('offline-pending', data.exam.offline.pending_answers);
                    (data.exam.rooms || []).forEach(function (room) {
                        setText('room-' + room.session_id + '-participants', room.participants);
                        setText('room-' + room.session_id + '-present', room.present);
                        setText('room-' + room.session_id + '-started', room.started);
                        setText('room-' + room.session_id + '-submitted', room.submitted);
                        setText('room-' + room.session_id + '-locked', room.locked);
                        setText('room-' + room.session_id + '-notstarted', room.not_started);
                    });
                }

                if (data.server) {
                    var s = data.server;
                    setText('srv-recorded', s.recorded_at);
                    setText('srv-monitor', s.monitor_available ? 'tersedia' : 'TIDAK tersedia — metrik dasar tidak dapat dibaca');
                    setText('srv-cpu', fmtPct(s.cpu_total));
                    setText('srv-mem', fmtPct(s.mem_percent));
                    setText('srv-disk', s.disk_free_percent === null || s.disk_free_percent === undefined ? 'tidak tersedia' : Number(s.disk_free_percent).toFixed(1) + '%');
                    setText('srv-load', s.load_1 === null || s.load_1 === undefined ? 'tidak tersedia' : Number(s.load_1).toFixed(2));
                    setText('srv-req', s.request_rate === null || s.request_rate === undefined ? 'tidak tersedia' : Number(s.request_rate).toFixed(2) + '/dtk');
                    setText('srv-err', s.error_5xx_rate === null || s.error_5xx_rate === undefined ? 'tidak tersedia' : Number(s.error_5xx_rate).toFixed(2) + '%');
                    setText('srv-p95', s.p95_ms === null || s.p95_ms === undefined ? 'tidak tersedia' : s.p95_ms + ' ms');
                    setText('srv-redis', s.redis_connected === null || s.redis_connected === undefined ? 'tidak tersedia' : (s.redis_connected ? 'Terhubung' : 'PUTUS'));
                }

                if (data.devices) {
                    setText('dev-total', data.devices.total);
                    setText('dev-online', data.devices.online);
                    setText('dev-offline', data.devices.offline_long);
                    setText('dev-battery', data.devices.low_battery);
                    setText('dev-rooted', data.devices.rooted);
                }

                if (data.summary) {
                    setText('sum-sessions', data.summary.sessions_active);
                    setText('sum-present', data.summary.present + ' / ' + data.summary.participants);
                    setText('sum-submitted', data.summary.submitted + ' / ' + data.summary.attempts);
                    setText('sum-alerts', data.summary.alerts_active + ' (' + data.summary.alerts_critical + ' kritis)');
                }
            })
            .catch(function () { /* Abaikan — polling berikutnya mencoba lagi. */ });
    }

    var refreshBtn = document.getElementById('cc-refresh');
    if (refreshBtn) refreshBtn.addEventListener('click', refresh);
    setInterval(refresh, 20000);
})();
