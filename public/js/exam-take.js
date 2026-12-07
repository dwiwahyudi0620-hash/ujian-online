/**
 * Halaman ujian (online): hitung mundur dari server, autosave tiap
 * ±25 detik + saat jawaban berubah, antrean offline bila koneksi
 * putus (jawaban disimpan di localStorage lalu dikirim saat online).
 */
(function () {
    'use strict';

    var cfg = window.UJIAN || {};
    if (!cfg.saveUrl) return;

    var form = document.getElementById('exam-form');
    var timerEl = document.getElementById('timer');
    var saveStatusEl = document.getElementById('save-status');
    var offlineBanner = document.getElementById('offline-banner');
    var syncNowBtn = document.getElementById('sync-now');
    var saveNowBtn = document.getElementById('save-now-btn');
    var submitBtn = document.getElementById('submit-btn');
    var queueKey = 'ujian-offline-queue-' + cfg.attemptId;
    var submitted = false;

    var deadline = Date.now() + Math.max(0, (cfg.remainingSeconds || 0) * 1000);

    function fmt(totalSeconds) {
        totalSeconds = Math.max(0, totalSeconds);
        var h = Math.floor(totalSeconds / 3600);
        var m = Math.floor((totalSeconds % 3600) / 60);
        var s = totalSeconds % 60;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function tick() {
        var remaining = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        if (timerEl) timerEl.textContent = fmt(remaining);
        if (remaining <= 0 && !submitted) {
            submitted = true;
            if (saveStatusEl) saveStatusEl.textContent = 'Waktu habis — mengumpulkan jawaban...';
            saveAnswers(true).finally(function () {
                form.submit();
            });
            return;
        }
        setTimeout(tick, 1000);
    }

    /**
     * Ubah FormData menjadi objek jawaban bersarang:
     * answers[5] / answers[6][] / answers[7][0].
     */
    function formDataToAnswers(formEl) {
        var fd = new FormData(formEl);
        var answers = {};
        fd.forEach(function (value, key) {
            if (key.indexOf('answers[') !== 0) return;
            var m = key.match(/^answers\[(\d+)\](?:\[(\d*)\])?$/);
            if (!m) return;
            var qid = m[1];
            var sub = m[2];
            if (sub === undefined) {
                answers[qid] = value;
            } else if (sub === '') {
                if (!Array.isArray(answers[qid])) answers[qid] = [];
                answers[qid].push(value);
            } else {
                if (typeof answers[qid] !== 'object' || answers[qid] === null || Array.isArray(answers[qid])) {
                    answers[qid] = {};
                }
                answers[qid][sub] = value;
            }
        });
        return answers;
    }

    function collectAnswers() {
        return formDataToAnswers(form);
    }

    function postAnswers(answers) {
        return fetch(cfg.saveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ answers: answers }),
        }).then(function (resp) {
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            return resp.json();
        });
    }

    function updateMarkers() {
        var answers = collectAnswers();
        document.querySelectorAll('.nav-num').forEach(function (el) {
            var qid = el.getAttribute('data-question-id');
            var ans = answers[qid];
            var filled = false;
            if (ans !== undefined && ans !== null && ans !== '') {
                if (Array.isArray(ans)) {
                    filled = ans.some(function (v) { return v !== '' && v !== null; });
                } else if (typeof ans === 'object') {
                    filled = Object.values(ans).some(function (v) { return v !== '' && v !== null; });
                } else {
                    filled = true;
                }
            }
            el.classList.toggle('bg-green-100', filled);
            el.classList.toggle('dark:bg-green-900', filled);
            el.classList.toggle('border-green-300', filled);
            el.classList.toggle('dark:border-green-700', filled);
            el.classList.toggle('text-green-800', filled);
            el.classList.toggle('dark:text-green-200', filled);
        });
    }

    var saveInFlight = false;
    var savePending = false;

    function saveAnswers(isFinal) {
        if (saveInFlight) {
            savePending = true;
            return Promise.resolve(false);
        }
        saveInFlight = true;
        var answers = collectAnswers();
        return postAnswers(answers)
            .then(function (data) {
                saveInFlight = false;
                try { localStorage.removeItem(queueKey); } catch (e) {}
                if (offlineBanner) offlineBanner.classList.add('hidden');
                if (saveStatusEl) {
                    var now = new Date();
                    saveStatusEl.textContent = 'Jawaban tersimpan ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0') + '.';
                }
                updateMarkers();
                if (data && data.expired) {
                    submitted = true;
                    form.submit();
                    return true;
                }
                if (savePending) {
                    savePending = false;
                    return saveAnswers(false);
                }
                return true;
            })
            .catch(function () {
                saveInFlight = false;
                // Koneksi putus: antrekan jawaban di perangkat.
                try { localStorage.setItem(queueKey, JSON.stringify(answers)); } catch (e) {}
                if (offlineBanner) offlineBanner.classList.remove('hidden');
                if (saveStatusEl) saveStatusEl.textContent = 'Tidak ada koneksi — jawaban disimpan di perangkat.';
                return false;
            });
    }

    function flushQueue() {
        var raw = null;
        try { raw = localStorage.getItem(queueKey); } catch (e) {}
        if (!raw) return Promise.resolve(false);
        var answers;
        try { answers = JSON.parse(raw); } catch (e) { return Promise.resolve(false); }
        return postAnswers(answers).then(function () {
            try { localStorage.removeItem(queueKey); } catch (e) {}
            if (offlineBanner) offlineBanner.classList.add('hidden');
            if (saveStatusEl) saveStatusEl.textContent = 'Jawaban offline berhasil dikirim.';
            updateMarkers();
            return true;
        }).catch(function () {
            return false;
        });
    }

    // Autosave berkala + saat jawaban berubah (debounce).
    var changeTimer = null;
    form.addEventListener('change', function () {
        updateMarkers();
        clearTimeout(changeTimer);
        changeTimer = setTimeout(function () { saveAnswers(false); }, 1500);
    });
    form.addEventListener('input', function () {
        clearTimeout(changeTimer);
        changeTimer = setTimeout(function () { saveAnswers(false); }, 2500);
    });
    setInterval(function () { saveAnswers(false); }, 25000);

    if (saveNowBtn) {
        saveNowBtn.addEventListener('click', function () { saveAnswers(false); });
    }
    if (syncNowBtn) {
        syncNowBtn.addEventListener('click', function () { flushQueue(); });
    }
    window.addEventListener('online', function () { flushQueue(); });

    form.addEventListener('submit', function () {
        if (submitted) return;
        submitted = true;
        if (submitBtn) submitBtn.disabled = true;
    });

    // Kirim antrean lama (bila ada) saat halaman dimuat.
    flushQueue();
    updateMarkers();
    tick();

    // --- Monitoring perangkat & pesan proktor (v5 §6.7.2 & §6.7.4) ---
    // Pindah aplikasi / aplikasi ke latar dicatat sebagai peristiwa
    // (dipakai deteksi anomali — indikasi untuk proktor, bukan vonis).
    var lastSwitchSent = 0;
    function postDeviceEvent(type) {
        if (!cfg.eventUrl) return;
        var now = Date.now();
        if (now - lastSwitchSent < 5000) return; // debounce 5 detik
        lastSwitchSent = now;
        fetch(cfg.eventUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ type: type }),
        }).catch(function () {});
    }
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) postDeviceEvent('app_background');
        else postDeviceEvent('app_foreground');
    });
    window.addEventListener('blur', function () { postDeviceEvent('app_switch'); });

    // Heartbeat perangkat tiap 60 detik (baterai, jaringan, status aplikasi).
    function sendHeartbeat() {
        if (!cfg.heartbeatUrl) return;
        var payload = { app_state: document.hidden ? 'background' : 'foreground' };
        if (navigator.connection && navigator.connection.effectiveType) {
            payload.network_type = navigator.connection.effectiveType;
        }
        function post() {
            fetch(cfg.heartbeatUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            }).catch(function () {});
        }
        if (navigator.getBattery) {
            navigator.getBattery().then(function (b) {
                payload.battery_level = Math.round(b.level * 100);
                post();
            }).catch(post);
        } else {
            post();
        }
    }
    sendHeartbeat();
    setInterval(sendHeartbeat, 60000);

    // Poll pesan proktor tiap 30 detik; tampilkan sebagai banner.
    var proctorBanner = document.getElementById('proctor-banner');
    var proctorText = document.getElementById('proctor-text');
    function pollMessages() {
        if (!cfg.messagesUrl || !proctorBanner) return;
        fetch(cfg.messagesUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (resp) { return resp.ok ? resp.json() : null; })
            .then(function (data) {
                if (data && data.messages && data.messages.length > 0) {
                    var last = data.messages[data.messages.length - 1];
                    proctorText.textContent = last.from + ': ' + last.message;
                    proctorBanner.classList.remove('hidden');
                }
            })
            .catch(function () {});
    }
    setInterval(pollMessages, 30000);
})();
