/* PANGANOVA — interaksi halaman (tanpa framework) */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const csrf = () => $('meta[name="csrf"]')?.content || '';
  const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function toast(msg, type = '') {
    let wrap = $('.toast-wrap');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = msg;
    wrap.appendChild(t);
    setTimeout(() => t.remove(), 4000);
  }

  // ---------- umum ----------
  $$('[data-toast]').forEach((t) => setTimeout(() => t.remove(), 4500));

  document.addEventListener('click', (e) => {
    const y = e.target.closest('[data-yakin]');
    if (y && !confirm(y.dataset.yakin)) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    if (e.target.closest('[data-kembali-js]')) { history.length > 1 ? history.back() : (location.href = '/'); }
    if (e.target.closest('[data-muat-ulang]')) location.reload();
    const lihat = e.target.closest('[data-lihat]');
    if (lihat) {
      const inp = document.getElementById(lihat.dataset.lihat);
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      lihat.textContent = show ? 'Sembunyikan' : 'Lihat';
    }
    const buka = e.target.closest('[data-buka]');
    if (buka) document.getElementById(buka.dataset.buka)?.showModal();
    const tutup = e.target.closest('[data-tutup]');
    if (tutup) tutup.closest('dialog')?.close();
    const bagi = e.target.closest('[data-bagikan]');
    if (bagi) {
      const data = { title: 'PANGANOVA', text: bagi.dataset.bagikan, url: location.href };
      if (navigator.share) navigator.share(data).catch(() => {});
      else navigator.clipboard?.writeText(data.text + ' ' + data.url).then(() => toast('Tautan disalin.', 'ok'), () => toast('Gagal menyalin tautan.', 'err'));
    }
  });
  // klik backdrop menutup lembar bawah
  $$('dialog.lembar').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

  // cegah kirim ganda
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.terkirim) { e.preventDefault(); return; }
    if (f.method.toLowerCase() === 'post' && !f.hasAttribute('data-otp-form') && !f.id.startsWith('nova')) {
      f.dataset.terkirim = '1';
      setTimeout(() => delete f.dataset.terkirim, 6000);
    }
  });

  // pindah peran di form masuk/daftar
  $$('[data-ganti]').forEach((r) => r.addEventListener('change', () => { location.href = r.dataset.ganti; }));

  // ---------- OTP ----------
  const otp = $('[data-otp]');
  if (otp) {
    const boxes = $$('input:not([type=hidden])', otp);
    const hidden = $('input[type=hidden]', otp);
    const sync = () => { hidden.value = boxes.map((b) => b.value).join(''); };
    boxes.forEach((b, i) => {
      b.addEventListener('input', () => {
        b.value = b.value.replace(/\D/g, '').slice(-1);
        if (b.value && boxes[i + 1]) boxes[i + 1].focus();
        sync();
        if (hidden.value.length === 6) otp.closest('form').requestSubmit();
      });
      b.addEventListener('keydown', (e) => { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); });
      b.addEventListener('paste', (e) => {
        const d = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
        if (!d) return;
        e.preventDefault();
        boxes.forEach((x, j) => { x.value = d[j] || ''; });
        sync();
        (boxes[d.length] || boxes[5]).focus();
        if (d.length === 6) otp.closest('form').requestSubmit();
      });
    });
    otp.closest('form').addEventListener('submit', (e) => { sync(); if (hidden.value.length !== 6) { e.preventDefault(); otp.classList.add('salah'); boxes[0].focus(); } });
    boxes[0].focus();
  }
  $$('[data-hitung-tombol]').forEach((btn) => {
    let n = +btn.dataset.hitungTombol;
    const label = 'Kirim ulang kode';
    if (n <= 0) return;
    const t = setInterval(() => {
      n--;
      if (n <= 0) { clearInterval(t); btn.disabled = false; btn.textContent = label; } else btn.textContent = `${label} (${n})`;
    }, 1000);
  });

  // ---------- sambutan Nova ----------
  const sapa = $('[data-sapa]');
  if (sapa) {
    const h = new Date().getHours();
    const waktu = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam';
    const kata = [`Halo, selamat ${waktu}!`, 'Aku Nova 👋', 'Yuk selamatkan pangan!', 'Belanja hemat, bumi senang', 'Colek aku lagi!'];
    let i = 0;
    const ganti = () => { sapa.textContent = kata[i % kata.length]; sapa.classList.remove('pop'); void sapa.offsetWidth; sapa.classList.add('pop'); i++; };
    ganti();
    let auto = setInterval(ganti, 3200);
    $('[data-colek]')?.addEventListener('click', () => { clearInterval(auto); ganti(); auto = setInterval(ganti, 3200); });
  }

  // ---------- beranda: hitung mundur sampai tengah malam ----------
  $$('[data-hitung-hari]').forEach((el) => {
    const tick = () => {
      const now = new Date();
      const end = new Date(now); end.setHours(24, 0, 0, 0);
      let s = Math.max(0, Math.floor((end - now) / 1000));
      const p = [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60].map((x) => String(x).padStart(2, '0'));
      el.innerHTML = p.map((x) => `<span style="background:var(--merah);border-radius:4px;padding:2px 4px">${x}</span>`).join('');
    };
    tick(); setInterval(tick, 1000);
  });

  // ---------- jumlah (halaman produk) ----------
  $$('[data-qty]').forEach((q) => {
    const maks = +q.dataset.maks || 99;
    const nilai = $('[data-nilai]', q);
    const inp = $('input', q);
    const set = (v) => { v = Math.max(1, Math.min(maks, v)); nilai.textContent = v; inp.value = v; };
    $('[data-kurang]', q).addEventListener('click', () => set(+inp.value - 1));
    $('[data-tambah]', q).addEventListener('click', () => { if (+inp.value >= maks) toast(`Stok tersisa ${maks}.`); set(+inp.value + 1); });
  });

  // ---------- keranjang ----------
  const checkout = $('#form-checkout');
  if (checkout) {
    const btn = $('button[data-label-qris]', checkout);
    $$('input[name=metode]', checkout).forEach((r) => r.addEventListener('change', () => { btn.textContent = r.value === 'toko' ? btn.dataset.labelToko : btn.dataset.labelQris; }));
  }
  const hapus = $('#form-hapus');
  if (hapus) {
    const btn = $('[data-butuh-cek]', hapus);
    const lab = $('[data-terpilih]', hapus);
    const upd = () => { const n = $$('input[type=checkbox]:checked', hapus).length; btn.disabled = !n; btn.classList.toggle('mati', !n); lab.textContent = n ? `${n} barang dipilih` : 'Pilih barang'; };
    hapus.addEventListener('change', upd); upd();
  }

  // ---------- semua dicentang dulu (serah pesanan) ----------
  const wajib = $$('[data-wajib-cek]');
  const tombolCek = $('[data-butuh-semua-cek]');
  if (wajib.length && tombolCek) {
    const upd = () => { const ok = wajib.every((c) => c.checked); tombolCek.disabled = !ok; tombolCek.classList.toggle('mati', !ok); };
    wajib.forEach((c) => c.addEventListener('change', upd)); upd();
  }

  // ---------- QR ----------
  $$('[data-qr]').forEach((el) => {
    if (typeof qrcode !== 'function') { el.textContent = el.dataset.qr; return; }
    const qr = qrcode(0, 'M');
    qr.addData(el.dataset.qr); qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
    const svg = $('svg', el); if (svg) { svg.style.width = '100%'; svg.style.height = '100%'; }
  });

  // ---------- pembayaran: hitung mundur & cek status ----------
  $$('[data-mundur]').forEach((el) => {
    let s = +el.dataset.mundur;
    const tick = () => {
      el.textContent = `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
      if (s <= 0) { location.href = el.dataset.habis; return; }
      s--; setTimeout(tick, 1000);
    };
    tick();
  });
  const poll = $('[data-poll]');
  if (poll) {
    const cek = () => fetch(poll.dataset.poll, { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((d) => {
      if (d.status !== 'menunggu') location.reload(); else setTimeout(cek, 5000);
    }).catch(() => setTimeout(cek, 8000));
    setTimeout(cek, 5000);
  }

  // ---------- keypad PIN (mitra) ----------
  const kp = $('[data-keypad-form]');
  if (kp) {
    const inp = $('input[name=pin]', kp);
    const kotak = $$('.kotak-pin', kp);
    const draw = () => kotak.forEach((k, i) => { k.textContent = inp.value[i] ? '•' : ''; k.style.borderColor = inp.value[i] ? 'var(--merah)' : '#E4E4E7'; });
    const tekan = (k) => {
      if (k === 'hapus') inp.value = inp.value.slice(0, -1);
      else if (/^\d$/.test(k) && inp.value.length < 4) inp.value += k;
      draw();
      if (inp.value.length === 4) setTimeout(() => kp.requestSubmit(), 150);
    };
    $$('[data-key]', kp).forEach((b) => b.addEventListener('click', () => tekan(b.dataset.key)));
    document.addEventListener('keydown', (e) => { if (/^\d$/.test(e.key)) tekan(e.key); else if (e.key === 'Backspace') tekan('hapus'); });
  }

  // ---------- scanner kamera (barcode / QR) ----------
  const sc = $('[data-scanner]');
  if (sc) {
    const status = $('[data-scan-status]');
    const form = $('[data-scan-form]');
    const video = $('video', sc);
    const say = (t) => { if (status) status.textContent = t; };
    const mode = sc.dataset.scanner;
    if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
      say('Browser ini belum mendukung pemindaian kamera. Ketik kodenya di bawah, ya.');
      sc.style.display = 'none';
    } else {
      const formats = mode === 'qr' ? ['qr_code'] : ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128'];
      let det;
      try { det = new BarcodeDetector({ formats }); } catch (e) { det = null; }
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then((stream) => {
        video.srcObject = stream; video.play();
        say(mode === 'qr' ? 'Arahkan ke kode QR di HP pembeli.' : 'Arahkan ke barcode kemasan.');
        const loop = async () => {
          if (!det) return;
          try {
            const r = await det.detect(video);
            if (r.length) {
              stream.getTracks().forEach((t) => t.stop());
              const val = r[0].rawValue;
              say('Terbaca: ' + val);
              const field = $(mode === 'qr' ? 'input[name=qr]' : 'input[name=barcode]', form);
              field.value = val;
              form.requestSubmit();
              return;
            }
          } catch (e) { /* frame belum siap */ }
          requestAnimationFrame(loop);
        };
        video.addEventListener('playing', loop, { once: true });
      }).catch(() => { say('Izin kamera ditolak atau kamera tidak tersedia. Ketik kodenya di bawah.'); sc.style.display = 'none'; });
    }
  }

  // ---------- form tambah stok: pilih produk ----------
  $('[data-ganti-produk]')?.addEventListener('change', (e) => {
    const v = e.target.value;
    if (v === '0') location.href = '/mitra/stok/tambah?baru=1';
    else if (v) location.href = '/mitra/stok/tambah?produk=' + encodeURIComponent(v);
  });

  // ---------- Nova AI ----------
  const novaForm = $('#nova-form');
  if (novaForm) {
    const log = $('#nova-log');
    const inp = $('#nova-input');
    const KEY = 'nova-log-v1';
    const simpan = () => { try { sessionStorage.setItem(KEY, log.innerHTML); } catch (e) {} };
    try { const s = sessionStorage.getItem(KEY); if (s) log.innerHTML = s; } catch (e) {}
    const bawah = () => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    const bubble = (html, cls = '') => { const d = document.createElement('div'); d.className = 'gelembung ' + cls; d.innerHTML = html; log.appendChild(d); bawah(); return d; };
    let sibuk = false;
    const kirim = async (teks) => {
      teks = teks.trim();
      if (!teks || sibuk) return;
      sibuk = true;
      bubble(esc(teks), 'aku');
      inp.value = '';
      const ngetik = bubble('<span class="mengetik"><i></i><i></i><i></i></span>');
      try {
        const body = new URLSearchParams({ pesan: teks, _csrf: csrf() });
        const r = await fetch('/nova', { method: 'POST', headers: { 'X-CSRF-Token': csrf(), Accept: 'application/json' }, body });
        const d = await r.json();
        ngetik.remove();
        let html = d.text;
        if (d.items && d.items.length) {
          html += '<div style="display:flex;flex-direction:column;gap:6px;margin-top:8px">' + d.items.map((it) =>
            `<a href="/produk/${it.id}" style="display:flex;gap:8px;align-items:center;background:#FAFAFA;border-radius:10px;padding:6px;text-decoration:none;color:inherit"><img src="${esc(it.img)}" alt="" width="40" height="40" style="object-fit:contain"><span style="flex:1;display:flex;flex-direction:column"><b style="font-size:12.5px">${esc(it.nama)}</b><small style="color:#6B6B6B">${esc(it.toko)} · ${esc(it.ed)}</small></span><b style="font-size:12.5px;color:var(--merah)">${esc(it.harga)}</b></a>`).join('') + '</div>';
        }
        const b = bubble(html, d.error ? 'err' : '');
        if (d.paket && d.paket.length) {
          const btn = document.createElement('button');
          btn.type = 'button'; btn.className = 'btn kecil'; btn.style.marginTop = '8px'; btn.textContent = 'Masukkan ke keranjang';
          btn.dataset.paket = JSON.stringify(d.paket);
          b.appendChild(btn);
        }
        if (d.error) {
          const ul = document.createElement('button');
          ul.type = 'button'; ul.className = 'btn kecil abu'; ul.style.marginTop = '8px'; ul.textContent = 'Coba lagi'; ul.dataset.ulang = teks;
          b.appendChild(ul);
        }
      } catch (e) {
        ngetik.remove();
        const b = bubble('Koneksi terputus, pesanmu belum terkirim ke Nova.', 'err');
        const ul = document.createElement('button');
        ul.type = 'button'; ul.className = 'btn kecil abu'; ul.style.marginTop = '8px'; ul.textContent = 'Coba lagi'; ul.dataset.ulang = teks;
        b.appendChild(ul);
      }
      sibuk = false;
      simpan();
    };
    novaForm.addEventListener('submit', (e) => { e.preventDefault(); kirim(inp.value); });
    document.addEventListener('click', (e) => {
      const t = e.target.closest('[data-tanya]'); if (t) kirim(t.dataset.tanya);
      const u = e.target.closest('[data-ulang]'); if (u) { u.closest('.gelembung').remove(); kirim(u.dataset.ulang); }
      const p = e.target.closest('[data-paket]');
      if (p) {
        if (!window.NOVA_LOGIN) { location.href = '/masuk'; return; }
        const f = $('#nova-paket'); f.paket.value = p.dataset.paket; f.submit();
      }
      if (e.target.closest('[data-nova-baru]')) { try { sessionStorage.removeItem(KEY); } catch (er) {} location.href = '/nova?baru=1'; }
    });
    bawah();
    if (window.NOVA_AUTOKIRIM && inp.value) kirim(inp.value);
  }


  // ---------- pratinjau foto profil / logo sebelum disimpan ----------
  $$('[data-pratinjau]').forEach((inp) => inp.addEventListener('change', () => {
    const f = inp.files && inp.files[0];
    const form = inp.closest('form');
    const wadah = $('[data-pratinjau-wadah]', form);
    const info = $('[data-pratinjau-info]', form);
    if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { toast('Format foto harus JPG, PNG, atau WEBP.', 'err'); inp.value = ''; return; }
    if (f.size > 3 * 1024 * 1024) { toast('Ukuran foto maksimal 3 MB.', 'err'); inp.value = ''; return; }
    const url = URL.createObjectURL(f);
    const old = wadah.firstElementChild;
    const w = old ? old.getBoundingClientRect().width : 96;
    const kotak = inp.dataset.bentuk === 'kotak';
    wadah.innerHTML = `<img src="${url}" alt="Pratinjau" style="width:${w}px;height:${w}px;object-fit:cover;border-radius:${kotak ? Math.round(w / 3.5) + 'px' : '50%'}">`;
    if (info) info.innerHTML = '<b style="color:var(--merah-tua)">Foto baru dipilih.</b> Tekan Simpan untuk memakainya.';
  }));

  // ---------- indikator kekuatan kata sandi ----------
  const kk = $('[data-kekuatan]');
  const bar = $('[data-kekuatan-bar]');
  if (kk && bar) {
    const upd = () => {
      const v = kk.value;
      let n = 0;
      if (v.length >= 8) n++;
      if (v.length >= 12) n++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++;
      if (/\d/.test(v)) n++;
      if (/[^A-Za-z0-9]/.test(v)) n++;
      const lvl = !v ? null : n <= 2 ? ['Lemah', '#D21F2C', 33] : n === 3 ? ['Cukup', '#D97706', 66] : ['Kuat', '#15803D', 100];
      bar.style.setProperty('--w', lvl ? lvl[2] + '%' : '0%');
      bar.style.setProperty('--c', lvl ? lvl[1] : '#EEE');
      $('small', bar).textContent = lvl ? lvl[0] : '';
    };
    kk.addEventListener('input', upd); upd();
  }

  // ---------- PWA ----------
  if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  const updOnline = () => document.body.classList.toggle('offline', !navigator.onLine);
  window.addEventListener('online', () => { updOnline(); toast('Kembali online.', 'ok'); });
  window.addEventListener('offline', updOnline);
  updOnline();

  let promptPasang = null;
  const btnPasang = $('[data-pasang]');
  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); promptPasang = e; if (btnPasang) btnPasang.hidden = false; });
  btnPasang?.addEventListener('click', async () => { if (!promptPasang) return; promptPasang.prompt(); await promptPasang.userChoice; promptPasang = null; btnPasang.hidden = true; });
  if (matchMedia('(display-mode: standalone)').matches) { const s = $('[data-sudah-pasang]'); if (s) s.hidden = false; }
})();
