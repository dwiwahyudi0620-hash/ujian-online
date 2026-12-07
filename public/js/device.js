/**
 * Registrasi perangkat dari browser (v5 §3.7).
 * Id perangkat dibuat sekali dan disimpan di localStorage + cookie,
 * lalu dikirim lewat header X-Device-Id setiap registrasi.
 * Gagal registrasi tidak menghalangi pemakaian aplikasi.
 */
(function () {
    'use strict';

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

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.getAttribute('content') : '';

    fetch('/perangkat/daftarkan', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Device-Id': getDeviceId(),
            'Accept': 'application/json',
        },
        body: JSON.stringify({}),
    }).then(function (resp) {
        return resp.ok ? resp.json() : null;
    }).then(function (data) {
        if (data && !data.bound && window.console) {
            console.info('[ujian-online] ' + (data.message || 'Perangkat belum terikat.'));
        }
    }).catch(function () {
        /* Abaikan — registrasi perangkat tidak menghalangi ujian. */
    });
})();
