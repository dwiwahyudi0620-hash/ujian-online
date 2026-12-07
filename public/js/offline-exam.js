/**
 * Ujian offline (v5 §3.6): paket soal terenkripsi (AES-256-CBC) yang
 * diunduh sebelum ujian, dibuka di browser, dikerjakan tanpa jaringan,
 * jawaban disimpan terenkripsi di localStorage, lalu dikirim saat
 * online. Kunci = SHA-256(token + '|' + sidik perangkat); paket TIDAK
 * berisi kunci jawaban. Server memverifikasi hash paket saat sinkron.
 */
(function () {
    'use strict';

    var cfg = window.OFFLINE || {};
    if (!cfg.downloadUrl) return;

    var packageKey = 'ujian-package-' + cfg.examId;
    var answersKey = 'ujian-offline-answers-' + cfg.examId;
    var metaKey = 'ujian-offline-meta-' + cfg.examId;

    var statusEl = document.getElementById('offline-status');
    var examEl = document.getElementById('offline-exam');
    var questionsEl = document.getElementById('offline-questions');
    var timerEl = document.getElementById('offline-timer');
    var saveStatusEl = document.getElementById('offline-save-status');
    var btnDownload = document.getElementById('btn-download');
    var btnOpen = document.getElementById('btn-open');
    var btnSync = document.getElementById('btn-sync');
    var btnSubmit = document.getElementById('btn-submit-offline');

    var pkg = null;          // {token, package_data, package_hash, fingerprint}
    var content = null;      // isi paket terdekripsi
    var cryptoKey = null;    // CryptoKey AES-CBC
    var answers = {};        // {qid: {answer, saved_at}}
    var startedAt = null;    // ISO string
    var timerHandle = null;

    function setStatus(text) {
        if (statusEl) statusEl.textContent = text;
    }

    function getDeviceId() {
        var id = null;
        try { id = localStorage.getItem('ujian-device-id'); } catch (e) {}
        if (!id) {
            if (window.crypto && crypto.randomUUID) {
                id = crypto.randomUUID();
            } else {
                id = 'web-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
            }
            try { localStorage.setItem('ujian-device-id', id); } catch (e) {}
        }
        document.cookie = 'ujian_device_id=' + encodeURIComponent(id) + '; path=/; max-age=31536000; SameSite=Lax';
        return id;
    }

    function b64ToBytes(b64) {
        var bin = atob(b64);
        var bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return bytes;
    }

    function bytesToB64(bytes) {
        var bin = '';
        bytes.forEach(function (b) { bin += String.fromCharCode(b); });
        return btoa(bin);
    }

    function loadStored() {
        try {
            var raw = localStorage.getItem(packageKey);
            pkg = raw ? JSON.parse(raw) : null;
        } catch (e) { pkg = null; }
        try {
            var meta = localStorage.getItem(metaKey);
            startedAt = meta ? JSON.parse(meta).started_at : null;
        } catch (e) { startedAt = null; }
        try {
            var ans = localStorage.getItem(answersKey);
            answers = ans ? JSON.parse(ans).answers || {} : {};
        } catch (e) { answers = {}; }
    }

    function saveStoredAnswers() {
        try {
            localStorage.setItem(answersKey, JSON.stringify({ answers: answers }));
        } catch (e) {}
    }

    async function deriveKey(token, fingerprint) {
        var enc = new TextEncoder();
        var hash = await crypto.subtle.digest('SHA-256', enc.encode(token + '|' + fingerprint));
        return crypto.subtle.importKey('raw', hash, { name: 'AES-CBC' }, false, ['encrypt', 'decrypt']);
    }

    async function decryptPackage() {
        if (!pkg) throw new Error('Belum ada paket.');
        var key = await deriveKey(pkg.token, pkg.fingerprint);
        cryptoKey = key;
        var parts = pkg.package_data.split('.');
        if (parts.length !== 2) throw new Error('Format paket tidak dikenal.');
        var iv = b64ToBytes(parts[0]);
        var data = b64ToBytes(parts[1]);
        var plain = await crypto.subtle.decrypt({ name: 'AES-CBC', iv: iv }, key, data);
        return JSON.parse(new TextDecoder().decode(plain));
    }

    async function encryptText(text) {
        var iv = crypto.getRandomValues(new Uint8Array(16));
        var data = await crypto.subtle.encrypt(
            { name: 'AES-CBC', iv: iv },
            cryptoKey,
            new TextEncoder().encode(text)
        );
        return { iv: bytesToB64(iv), data: bytesToB64(new Uint8Array(data)) };
    }

    async function decryptText(blob) {
        var iv = b64ToBytes(blob.iv);
        var data = b64ToBytes(blob.data);
        var plain = await crypto.subtle.decrypt({ name: 'AES-CBC', iv: iv }, cryptoKey, data);
        return new TextDecoder().decode(plain);
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderQuestion(q, idx) {
        var html = '<div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6" data-qid="' + q.id + '">';
        html += '<p class="text-sm font-bold text-gray-900 dark:text-gray-100">Soal ' + (idx + 1) + ' <span class="font-normal text-gray-500">· Bobot ' + q.weight + '</span></p>';
        html += '<p class="mt-1 text-base font-medium text-gray-900 dark:text-gray-100 whitespace-pre-line">' + esc(q.content) + '</p>';
        html += '<div class="mt-4">';

        var d = q.display || {};
        if (q.type === 'pilihan_ganda' || q.type === 'pg_kompleks') {
            var inputType = q.type === 'pg_kompleks' ? 'checkbox' : 'radio';
            (d.options || []).forEach(function (opt) {
                html += '<label class="flex items-start gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer">';
                html += '<input type="' + inputType + '" data-qid="' + q.id + '" value="' + opt.id + '" class="mt-1 off-answer">';
                html += '<span class="text-gray-900 dark:text-gray-100">' + esc(opt.content) + '</span></label>';
            });
        } else if (q.type === 'menjodohkan') {
            (d.left || []).forEach(function (left, i) {
                html += '<div class="flex flex-wrap items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">';
                html += '<span class="flex-1 text-gray-900 dark:text-gray-100">' + (i + 1) + '. ' + esc(left) + '</span>';
                html += '<select data-qid="' + q.id + '" data-sub="' + i + '" class="off-answer border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm"><option value="">— pilih pasangan —</option>';
                (d.right || []).forEach(function (r) {
                    html += '<option value="' + esc(r) + '">' + esc(r) + '</option>';
                });
                html += '</select></div>';
            });
        } else if (q.type === 'benar_salah') {
            html += '<label class="inline-flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer mr-2"><input type="radio" data-qid="' + q.id + '" value="true" class="off-answer"> Benar</label>';
            html += '<label class="inline-flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer"><input type="radio" data-qid="' + q.id + '" value="false" class="off-answer"> Salah</label>';
        } else if (q.type === 'isian_singkat') {
            html += '<input type="text" data-qid="' + q.id + '" placeholder="Tulis jawaban di sini..." class="off-answer w-full max-w-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">';
        } else if (q.type === 'esai') {
            html += '<textarea rows="5" data-qid="' + q.id + '" placeholder="Tulis jawaban esai di sini..." class="off-answer w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm"></textarea>';
        } else if (q.type === 'numerik') {
            html += '<input type="number" step="any" data-qid="' + q.id + '" placeholder="Masukkan angka..." class="off-answer w-full max-w-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">';
            if (d.unit) html += '<span class="ml-2 text-sm text-gray-600">' + esc(d.unit) + '</span>';
        } else if (q.type === 'kategorisasi') {
            html += '<p class="text-sm text-gray-600 dark:text-gray-300 mb-2">Kategori: <strong>' + esc((d.categories || []).join(', ')) + '</strong></p>';
            (d.items || []).forEach(function (item) {
                html += '<div class="flex flex-wrap items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">';
                html += '<span class="flex-1 text-gray-900 dark:text-gray-100">' + esc(item.text) + '</span>';
                html += '<select data-qid="' + q.id + '" data-sub="' + item.index + '" class="off-answer border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm"><option value="">— pilih kategori —</option>';
                (d.categories || []).forEach(function (c) {
                    html += '<option value="' + esc(c) + '">' + esc(c) + '</option>';
                });
                html += '</select></div>';
            });
        } else if (q.type === 'mengurutkan') {
            html += '<p class="text-sm text-gray-600 dark:text-gray-300 mb-2">Beri peringkat 1 sampai ' + (d.items || []).length + ' (1 = langkah pertama).</p>';
            (d.items || []).forEach(function (item) {
                html += '<div class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">';
                html += '<input type="number" min="1" max="' + (d.items || []).length + '" data-qid="' + q.id + '" data-sub="' + item.index + '" placeholder="1–' + (d.items || []).length + '" class="off-answer w-20 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm text-center">';
                html += '<span class="text-gray-900 dark:text-gray-100">' + esc(item.text) + '</span></div>';
            });
        } else {
            html += '<p class="text-sm text-gray-500">Jenis soal ini belum didukung offline.</p>';
        }

        html += '</div></div>';
        return html;
    }

    function restoreAnswers() {
        Object.keys(answers).forEach(function (qid) {
            var entry = answers[qid];
            if (!entry || entry.answer === undefined || entry.answer === null) return;
            var ans = entry.answer;
            questionsEl.querySelectorAll('[data-qid="' + qid + '"]').forEach(function (el) {
                if (el.type === 'radio' || el.type === 'checkbox') {
                    if (Array.isArray(ans)) {
                        el.checked = ans.map(String).indexOf(String(el.value)) !== -1;
                    } else {
                        el.checked = String(ans) === String(el.value);
                    }
                } else if (el.tagName === 'SELECT' || el.tagName === 'TEXTAREA' || el.tagName === 'INPUT') {
                    var sub = el.getAttribute('data-sub');
                    if (sub !== null && sub !== undefined && typeof ans === 'object' && ans !== null) {
                        el.value = ans[sub] !== undefined ? ans[sub] : '';
                    } else if (sub === null) {
                        el.value = typeof ans === 'string' ? ans : (ans === null ? '' : ans);
                    }
                }
            });
        });
    }

    function collectFromDom() {
        var collected = {};
        questionsEl.querySelectorAll('.off-answer').forEach(function (el) {
            var qid = el.getAttribute('data-qid');
            var sub = el.getAttribute('data-sub');
            var value;
            if (el.type === 'checkbox') {
                if (!el.checked) return;
                if (!Array.isArray(collected[qid])) collected[qid] = [];
                collected[qid].push(el.value);
                return;
            }
            if (el.type === 'radio') {
                if (!el.checked) return;
                value = el.value;
            } else {
                value = el.value;
            }
            if (sub !== null && sub !== undefined) {
                if (typeof collected[qid] !== 'object' || collected[qid] === null || Array.isArray(collected[qid])) {
                    collected[qid] = {};
                }
                collected[qid][sub] = value;
            } else {
                collected[qid] = value;
            }
        });
        return collected;
    }

    var saveTimer = null;
    function onAnswerChange() {
        var now = new Date().toISOString();
        var collected = collectFromDom();
        Object.keys(collected).forEach(function (qid) {
            answers[qid] = { answer: collected[qid], saved_at: now };
        });
        // Jawaban yang dikosongkan tetap tercatat (null) agar server tahu.
        clearTimeout(saveTimer);
        saveTimer = setTimeout(persistAnswers, 800);
    }

    async function persistAnswers() {
        if (!cryptoKey) return;
        try {
            var blob = await encryptText(JSON.stringify({ answers: answers }));
            try { localStorage.setItem(answersKey, JSON.stringify(blob)); } catch (e) {}
            if (saveStatusEl) saveStatusEl.textContent = 'Jawaban tersimpan di perangkat (terenkripsi).';
        } catch (e) {
            if (saveStatusEl) saveStatusEl.textContent = 'Gagal menyimpan jawaban di perangkat.';
        }
    }

    async function loadStoredAnswersDecrypted() {
        try {
            var raw = localStorage.getItem(answersKey);
            if (!raw) { answers = {}; return; }
            var parsed = JSON.parse(raw);
            if (parsed.answers) { answers = parsed.answers; return; } // format lama (belum terenkripsi)
            var text = await decryptText(parsed);
            answers = JSON.parse(text).answers || {};
        } catch (e) {
            answers = {};
        }
    }

    function fmt(totalSeconds) {
        totalSeconds = Math.max(0, totalSeconds);
        var h = Math.floor(totalSeconds / 3600);
        var m = Math.floor((totalSeconds % 3600) / 60);
        var s = totalSeconds % 60;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function startTimer() {
        if (!content || !startedAt) return;
        var durationSec = (content.duration_minutes || 0) * 60;
        var startMs = new Date(startedAt).getTime();
        function tick() {
            var remaining = Math.max(0, Math.round(durationSec - (Date.now() - startMs) / 1000));
            if (timerEl) timerEl.textContent = fmt(remaining);
            if (remaining <= 0) {
                clearInterval(timerHandle);
                setStatus('Waktu habis — jawaban dikirim otomatis.');
                syncAnswers(true);
                return;
            }
        }
        tick();
        timerHandle = setInterval(tick, 1000);
    }

    async function openPackage() {
        loadStored();
        if (!pkg) {
            setStatus('Belum ada paket. Unduh paket soal dulu saat masih online.');
            return;
        }
        try {
            content = await decryptPackage();
        } catch (e) {
            setStatus('Gagal membuka paket: ' + e.message + '. Unduh ulang paketnya.');
            return;
        }
        await loadStoredAnswersDecrypted();
        if (!startedAt) {
            startedAt = new Date().toISOString();
            try { localStorage.setItem(metaKey, JSON.stringify({ started_at: startedAt })); } catch (e) {}
        }
        questionsEl.innerHTML = content.questions.map(function (q, i) { return renderQuestion(q, i); }).join('');
        restoreAnswers();
        examEl.classList.remove('hidden');
        setStatus('Paket dibuka: ' + content.questions.length + ' soal. Jawaban tersimpan terenkripsi di perangkat ini.');
        startTimer();
    }

    async function downloadPackage() {
        setStatus('Mengunduh paket soal...');
        try {
            var resp = await fetch(cfg.downloadUrl, {
                headers: { 'X-Device-Id': getDeviceId(), 'Accept': 'application/json' },
            });
            var data = await resp.json();
            if (!resp.ok) {
                setStatus('Gagal mengunduh paket: ' + (data.error || ('HTTP ' + resp.status)));
                return;
            }
            pkg = {
                token: data.token,
                package_data: data.package_data,
                package_hash: data.package_hash,
                fingerprint: data.fingerprint,
            };
            try { localStorage.setItem(packageKey, JSON.stringify(pkg)); } catch (e) {}
            try { localStorage.removeItem(answersKey); localStorage.removeItem(metaKey); } catch (e) {}
            answers = {};
            startedAt = null;
            setStatus('Paket soal berhasil diunduh (' + (data.downloaded_at || '') + '). Buka paket untuk mulai mengerjakan offline.');
        } catch (e) {
            setStatus('Gagal mengunduh paket (tidak ada koneksi?). Coba lagi saat online.');
        }
    }

    async function syncAnswers(submit) {
        loadStored();
        if (!pkg) {
            setStatus('Tidak ada paket untuk disinkronkan.');
            return;
        }
        // Pastikan kunci tersedia (dekripsi paket dulu bila perlu).
        try {
            if (!cryptoKey) await decryptPackage();
        } catch (e) {
            setStatus('Gagal membuka paket untuk sinkronisasi: ' + e.message);
            return;
        }
        await loadStoredAnswersDecrypted();

        var list = Object.keys(answers).map(function (qid) {
            return {
                question_id: parseInt(qid, 10),
                answer: answers[qid].answer,
                client_saved_at: answers[qid].saved_at,
            };
        });

        setStatus('Mengirim ' + list.length + ' jawaban ke server...');
        try {
            var resp = await fetch(cfg.syncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': cfg.csrf,
                    'X-Device-Id': getDeviceId(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    token: pkg.token,
                    answers: list,
                    started_at: startedAt,
                    submit: !!submit,
                }),
            });
            var data = await resp.json();
            if (!resp.ok || !data.ok) {
                setStatus('Sinkronisasi gagal: ' + (data.error || ('HTTP ' + resp.status)));
                return;
            }
            var msg = 'Sinkronisasi berhasil: ' + data.applied + ' jawaban diterapkan, ' + data.rejected + ' ditolak.';
            if (data.received_late) msg += ' (Diterima setelah jadwal berakhir — ditandai untuk proktor.)';
            if (data.submitted) msg += ' Ujian sudah dikumpulkan.';
            setStatus(msg);
            if (data.submitted) {
                try { localStorage.removeItem(packageKey); localStorage.removeItem(answersKey); localStorage.removeItem(metaKey); } catch (e) {}
                if (data.attempt_id) {
                    window.location.href = '/kerjakan/attempt/' + data.attempt_id + '/hasil';
                }
            }
        } catch (e) {
            setStatus('Sinkronisasi gagal (tidak ada koneksi?). Jawaban tetap tersimpan di perangkat — coba lagi saat online.');
        }
    }

    if (btnDownload) btnDownload.addEventListener('click', downloadPackage);
    if (btnOpen) btnOpen.addEventListener('click', openPackage);
    if (btnSync) btnSync.addEventListener('click', function () { syncAnswers(false); });
    if (btnSubmit) btnSubmit.addEventListener('click', function () {
        if (confirm('Kumpulkan ujian ini? Jawaban dikirim ke server dan tidak bisa diubah.')) syncAnswers(true);
    });
    if (questionsEl) {
        questionsEl.addEventListener('change', onAnswerChange);
        questionsEl.addEventListener('input', onAnswerChange);
    }
    window.addEventListener('online', function () { syncAnswers(false); });

    loadStored();
    if (pkg) {
        setStatus('Paket sudah diunduh. Klik "Buka Paket & Mulai Offline" untuk mengerjakan.');
    }
})();
