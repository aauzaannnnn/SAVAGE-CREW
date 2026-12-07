/* PAIS — skrip umum: dialog, toast, fetch JSON, scanner barcode */
(function () {
  'use strict';

  const PAIS = (window.PAIS = window.PAIS || {});

  // ---------- Dialog ----------
  PAIS.buka = function (id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('buka');
  };
  PAIS.tutup = function (id) {
    const el = typeof id === 'string' ? document.getElementById(id) : id;
    if (el) el.classList.remove('buka');
  };

  document.addEventListener('click', function (e) {
    const buka = e.target.closest('[data-buka]');
    if (buka) {
      e.preventDefault();
      PAIS.buka(buka.dataset.buka);
      return;
    }
    const tutup = e.target.closest('[data-tutup]');
    if (tutup) {
      e.preventDefault();
      PAIS.tutup(tutup.closest('.dialog-latar'));
      return;
    }
    if (e.target.classList.contains('dialog-latar') && !e.target.dataset.kunci) {
      PAIS.tutup(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.dialog-latar.buka:not([data-kunci])').forEach(PAIS.tutup);
    }
  });

  // Konfirmasi sederhana untuk form berbahaya: <form data-konfirmasi="dialog-id">
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.dataset.konfirmasi && !form.dataset.terkonfirmasi) {
      e.preventDefault();
      const dlg = document.getElementById(form.dataset.konfirmasi);
      PAIS.buka(form.dataset.konfirmasi);
      const ok = dlg.querySelector('[data-ya]');
      ok.onclick = function () {
        form.dataset.terkonfirmasi = '1';
        form.submit();
      };
    }
  });

  // ---------- Toast ----------
  document.querySelectorAll('[data-toast]').forEach(function (t) {
    setTimeout(function () {
      t.style.transition = 'opacity .4s';
      t.style.opacity = '0';
      setTimeout(function () { t.remove(); }, 400);
    }, 3500);
  });

  // ---------- Fetch JSON ----------
  PAIS.ambil = async function (url) {
    const res = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    let data = null;
    try { data = await res.json(); } catch (_) { /* abaikan */ }
    return { ok: res.ok, status: res.status, data: data || {} };
  };

  PAIS.tanggal = function (iso) {
    if (!iso) return '-';
    const b = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const [y, m, d] = iso.substring(0, 10).split('-');
    return parseInt(d, 10) + ' ' + b[parseInt(m, 10) - 1] + ' ' + y;
  };

  PAIS.tambahHari = function (iso, n) {
    const [y, m, d] = iso.split('-').map(Number);
    const t = new Date(Date.UTC(y, m - 1, d + n));
    return t.toISOString().substring(0, 10);
  };

  // ---------- Scanner ----------
  // PAIS.scanner({ kotak, input, tombol, onKode })
  PAIS.scanner = function (opsi) {
    const kotak = document.querySelector(opsi.kotak);
    const input = document.querySelector(opsi.input);
    const tombolCari = document.querySelector(opsi.tombol);
    const tombolKamera = kotak && kotak.querySelector('.tombol-kamera');
    let kamera = null;

    function kirim(kode) {
      kode = (kode || '').trim().toUpperCase();
      if (!kode) { input.focus(); return; }
      input.value = kode;
      opsi.onKode(kode);
    }

    tombolCari && tombolCari.addEventListener('click', function () { kirim(input.value); });
    // Scanner USB mengetik lalu menekan Enter
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); kirim(input.value); }
    });

    async function mulai() {
      if (typeof Html5Qrcode === 'undefined') {
        alert('Pustaka kamera belum dimuat. Gunakan input manual atau scanner USB.');
        return;
      }
      kotak.classList.add('aktif');
      tombolKamera.textContent = 'Matikan kamera';
      kamera = new Html5Qrcode('pembaca', {
        formatsToSupport: [Html5QrcodeSupportedFormats.CODE_128, Html5QrcodeSupportedFormats.QR_CODE],
        verbose: false,
      });
      try {
        await kamera.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 260, height: 110 } }, function (teks) {
          kirim(teks);
          berhenti();
        });
      } catch (err) {
        alert('Kamera tidak dapat dibuka: ' + err + '\nGunakan input manual atau scanner USB.');
        berhenti();
      }
    }

    async function berhenti() {
      if (kamera) {
        try { await kamera.stop(); kamera.clear(); } catch (_) { /* abaikan */ }
        kamera = null;
      }
      kotak.classList.remove('aktif');
      tombolKamera.textContent = 'Nyalakan kamera';
    }

    tombolKamera && tombolKamera.addEventListener('click', function () {
      kamera ? berhenti() : mulai();
    });

    return { kirim: kirim, berhenti: berhenti };
  };
})();

/* Tombol [data-salin]: salin teks ke clipboard (fallback untuk akses lewat IP non-HTTPS). */
document.addEventListener('click', function (e) {
  const b = e.target.closest('[data-salin]');
  if (!b) return;
  const teks = b.dataset.salin;
  const selesai = function () {
    const awal = b.dataset.labelAwal || b.textContent;
    b.dataset.labelAwal = awal;
    b.textContent = 'Tersalin ✓';
    setTimeout(function () { b.textContent = awal; }, 1800);
  };
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(teks).then(selesai);
  } else {
    const t = document.createElement('textarea');
    t.value = teks; t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select();
    try { document.execCommand('copy'); selesai(); } finally { t.remove(); }
  }
});

/* Kotak QR Telegram: cek berkala apakah staff sudah menekan Start di bot.
   Dipakai kotak Telegram staff di halaman Reminder dan Pengaturan. */
(function () {
  const PAIS = window.PAIS;
  let putaran = 0;
  PAIS.cekTelegram = function (kotak, onTerhubung) {
    const ini = ++putaran; // putaran baru membatalkan pengecekan sebelumnya
    let coba = 0;
    const cek = function () {
      if (ini !== putaran || ++coba > 200) return; // berhenti setelah ~10 menit
      fetch(kotak.dataset.status, { headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (ini !== putaran) return;
          if (d.terhubung) {
            kotak.classList.add('terhubung');
            kotak.querySelector('[data-status-teks]').innerHTML = '<b style="color:var(--hijau-tua)">✓ Terhubung! Notifikasi akan dikirim ke Telegram ini.</b>';
            if (onTerhubung) onTerhubung();
          } else {
            setTimeout(cek, 3000);
          }
        })
        .catch(function () { setTimeout(cek, 5000); });
    };
    setTimeout(cek, 3000);
  };
  PAIS.hentikanCekTelegram = function () { putaran++; };

  // Kotak QR Telegram staff: begitu terhubung, muat ulang halaman supaya statusnya tampil.
  document.querySelectorAll('[data-tg-otomatis]').forEach(function (k) {
    PAIS.cekTelegram(k, function () { setTimeout(function () { location.reload(); }, 1500); });
  });
})();

/* Link [data-print-langsung]: muat halamannya di iframe tersembunyi lalu langsung buka dialog print. */
document.addEventListener('click', function (e) {
  const a = e.target.closest('a[data-print-langsung]');
  if (!a || !a.href || a.getAttribute('href') === '#') return;
  e.preventDefault();
  let f = document.getElementById('bingkai-print');
  if (f) f.remove();
  f = document.createElement('iframe');
  f.id = 'bingkai-print';
  f.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden';
  f.onload = function () { f.contentWindow.focus(); f.contentWindow.print(); };
  f.src = a.href;
  document.body.appendChild(f);
});
