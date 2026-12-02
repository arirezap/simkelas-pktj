(function () {
  'use strict';

  /* Navigasi seluler */
  var toggle = document.getElementById('navToggle');
  var scrim = document.getElementById('scrim');
  function setNav(open) {
    document.body.classList.toggle('nav-open', open);
    if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (toggle) toggle.addEventListener('click', function () {
    setNav(!document.body.classList.contains('nav-open'));
  });
  if (scrim) scrim.addEventListener('click', function () { setNav(false); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') setNav(false); });

  /* Toggle tampilkan / sembunyikan kata sandi di halaman login */
  var pwToggle = document.getElementById('pwToggle');
  var pwInput = document.getElementById('password');
  if (pwToggle && pwInput) {
    pwToggle.addEventListener('click', function () {
      var show = pwInput.type === 'password';
      pwInput.type = show ? 'text' : 'password';
      pwToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
  }

  /* Dialog: <button data-dialog="id"> membuka <dialog id="id"> */
  document.querySelectorAll('[data-dialog]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = document.getElementById(btn.getAttribute('data-dialog'));
      if (d && typeof d.showModal === 'function') {
        var tgt = btn.getAttribute('data-booking');
        if (tgt) {
          var inp = d.querySelector('input[name="booking_id"]');
          if (inp) inp.value = tgt;
          var lbl = d.querySelector('[data-fill="label"]');
          if (lbl) lbl.textContent = btn.getAttribute('data-label') || '';
        }
        d.showModal();
      }
    });
  });
  document.querySelectorAll('dialog [data-close]').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('dialog').close(); });
  });

  /* Pratinjau lampiran (PDF / JPG / PNG) di modal dashboard */
  var previewDialog = document.getElementById('attachmentPreviewDialog');
  if (previewDialog) {
    var previewTitle = document.getElementById('previewDialogTitle');
    var previewOpen = document.getElementById('previewDialogOpen');
    var previewBody = document.getElementById('previewDialogBody');
    document.querySelectorAll('[data-preview-url]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var url = btn.getAttribute('data-preview-url') || '';
        var title = btn.getAttribute('data-preview-title') || 'Pratinjau Lampiran';
        var ext = (btn.getAttribute('data-preview-ext') || '').toLowerCase();
        if (previewTitle) previewTitle.textContent = title;
        if (previewOpen) previewOpen.href = url;
        if (previewBody) {
          previewBody.innerHTML = '';
          if (ext === 'jpg' || ext === 'jpeg' || ext === 'png') {
            var img = document.createElement('img');
            img.src = url;
            img.alt = title;
            previewBody.appendChild(img);
          } else {
            var frame = document.createElement('iframe');
            frame.src = url;
            frame.title = title;
            previewBody.appendChild(frame);
          }
        }
        if (typeof previewDialog.showModal === 'function') previewDialog.showModal();
      });
    });
    previewDialog.addEventListener('close', function () {
      if (previewBody) previewBody.innerHTML = '';
    });
  }

  /* Konfirmasi sederhana: <form data-confirm="Pesan"> */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  /* Validasi alasan wajib saat menolak di halaman detail verifikasi */
  var verifyForm = document.getElementById('verifyDecisionForm');
  if (verifyForm) {
    var rejectBtn = verifyForm.querySelector('button[name="action"][value="reject"]');
    var noteBox = verifyForm.querySelector('#catatan');
    var noteErr = document.getElementById('rejectNoteErr');
    if (rejectBtn && noteBox) {
      rejectBtn.addEventListener('click', function (ev) {
        if (noteBox.value.trim() === '') {
          ev.preventDefault();
          if (noteErr) noteErr.classList.remove('hidden');
          noteBox.focus();
        } else if (noteErr) {
          noteErr.classList.add('hidden');
        }
      });
      noteBox.addEventListener('input', function () {
        if (noteErr && noteBox.value.trim() !== '') noteErr.classList.add('hidden');
      });
    }
  }

  /* Hindari kirim ganda */
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) return;
      var b = f.querySelector('button[type=submit]:not([data-allow-multi])');
      if (b) setTimeout(function () { b.disabled = true; }, 0);
    });
  });

  /* Formulir pemesanan: validasi H-1, durasi otomatis, pratinjau lampiran, dan ketersediaan ruang */
  var form = document.getElementById('bookingForm');
  if (form) {
    var box = document.getElementById('roomCards');
    var info = document.getElementById('roomInfo');
    var groupAlert = document.getElementById('groupConflictAlert');
    var h1Alert = document.getElementById('h1Alert');
    var hariEl = document.getElementById('hari_display');
    var durasiEl = document.getElementById('durasi');
    var jamSelesaiMode = document.getElementById('jamSelesaiMode');
    var timeSummaryHint = document.getElementById('timeSummaryHint');
    var demoH0El = document.getElementById('demo_h0');
    var fileEl = document.getElementById('lampiran');
    var jenisEl = document.getElementById('jenis_lampiran');
    var simEl = document.getElementById('simulasi_lampiran');
    var previewEl = document.getElementById('filePreview');
    var submitBtn = document.getElementById('submitBookingBtn');

    var todayStr = form.getAttribute('data-today') || '';
    var tomorrowStr = form.getAttribute('data-tomorrow') || '';
    var jamBuka = form.getAttribute('data-open') || '07:00';
    var jamTutup = form.getAttribute('data-close') || '17:00';
    var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    var f = {
      campusRadios: form.querySelectorAll('input[name="campus_id"]'),
      group: form.elements['group_id'],
      date: form.elements['tanggal'],
      start: form.elements['jam_mulai'],
      end: form.elements['jam_selesai']
    };
    var selected = box.getAttribute('data-selected') || '';
    var timer = null;
    var seq = 0;

    function getCampusId() {
      var checked = form.querySelector('input[name="campus_id"]:checked');
      return checked ? checked.value : '';
    }

    function esc(s) {
      return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }

    function toMin(t) {
      if (!t || t.indexOf(':') === -1) return NaN;
      var p = t.split(':');
      return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
    }

    function minToTime(m) {
      if (m < 0) m = 0;
      if (m > 23 * 60 + 59) m = 23 * 60 + 59;
      var h = Math.floor(m / 60);
      var mn = m % 60;
      return ('0' + h).slice(-2) + ':' + ('0' + mn).slice(-2);
    }

    function updateHari() {
      if (!hariEl) return;
      if (!f.date.value) {
        hariEl.value = '-';
        return;
      }
      var p = f.date.value.split('-');
      if (p.length !== 3) {
        hariEl.value = '-';
        return;
      }
      var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
      hariEl.value = isNaN(d.getTime()) ? '-' : HARI[d.getDay()];
    }

    function updateDuration() {
      if (!durasiEl) return;
      var dur = durasiEl.value;
      if (dur !== 'custom') {
        var mStart = toMin(f.start.value);
        var mins = parseInt(dur, 10);
        f.end.readOnly = true;
        if (jamSelesaiMode) jamSelesaiMode.textContent = '(otomatis)';
        if (!isNaN(mStart) && !isNaN(mins)) {
          var calc = minToTime(mStart + mins);
          f.end.value = calc;
          if (timeSummaryHint) {
            if (calc > jamTutup) {
              timeSummaryHint.innerHTML = '<span class="txt-danger">Jam selesai (' + esc(calc) + ') melewati jam tutup operasional (' + esc(jamTutup) + ').</span>';
            } else {
              timeSummaryHint.textContent = 'Slot waktu: ' + f.start.value + '–' + calc + ' WIB (' + mins + ' menit).';
            }
          }
        }
      } else {
        f.end.readOnly = false;
        if (jamSelesaiMode) jamSelesaiMode.textContent = '(kustom)';
        var mS = toMin(f.start.value);
        var mE = toMin(f.end.value);
        if (timeSummaryHint) {
          if (!isNaN(mS) && !isNaN(mE) && mE > mS) {
            timeSummaryHint.textContent = 'Slot kustom: ' + f.start.value + '–' + f.end.value + ' WIB (' + (mE - mS) + ' menit).';
          } else {
            timeSummaryHint.textContent = 'Isi jam selesai setelah jam mulai.';
          }
        }
      }
    }

    function checkH1() {
      if (!h1Alert) return true;
      var d = f.date.value;
      var isDemo = demoH0El && demoH0El.checked;
      h1Alert.className = 'alert hidden mt';
      h1Alert.innerHTML = '';

      if (!d) return true;
      if (d < todayStr) {
        h1Alert.className = 'alert alert-error mt';
        h1Alert.innerHTML = '<strong>Melewati batas waktu (tanggal lampau):</strong> Tanggal yang dipilih sudah lewat dan tidak dapat dipesan.';
        return false;
      }
      if (d === todayStr) {
        if (isDemo) {
          h1Alert.className = 'alert alert-info mt';
          h1Alert.innerHTML = '<strong>Mode Demo / Uji Coba Aktif:</strong> Pemesanan hari ini (H-0) diizinkan untuk keperluan pengujian alur kelas berlangsung &amp; rilis lebih awal.';
          return true;
        }
        h1Alert.className = 'alert alert-error mt';
        h1Alert.innerHTML = '<strong>Peringatan Batas H-1:</strong> Pemesanan hanya dapat diajukan maksimal H-1 (1 hari sebelum tanggal pembelajaran). '
          + 'Tanggal hari ini (H-0) tidak dapat diajukan' + (demoH0El ? ' — aktifkan <em>Mode Demo / Uji Coba</em> di bawah jika sedang menguji.' : '.');
        return false;
      }
      return true;
    }

    function updateFilePreview() {
      if (!previewEl) return;
      var hasFile = fileEl && fileEl.files && fileEl.files.length > 0;
      var useSim = simEl && simEl.checked && !hasFile;

      if (hasFile) {
        var file = fileEl.files[0];
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        var allowed = ['pdf', 'jpg', 'jpeg', 'png'].indexOf(ext) !== -1;
        var tooBig = file.size > 2 * 1024 * 1024;
        var kb = Math.max(1, Math.round(file.size / 1024));
        var warn = !allowed ? 'Format tidak didukung (gunakan PDF/JPG/PNG).'
                 : (tooBig ? 'Ukuran berkas melebihi 2 MB.' : '');

        previewEl.className = 'file-preview' + (warn ? ' invalid' : '');
        var thumbHtml = '';
        if (allowed && ['jpg', 'jpeg', 'png'].indexOf(ext) !== -1 && window.URL && URL.createObjectURL) {
          thumbHtml = '<img class="file-thumb" src="' + URL.createObjectURL(file) + '" alt="Pratinjau lampiran">';
        } else {
          thumbHtml = '<span class="file-badge">' + esc(ext.toUpperCase() || 'FILE') + '</span>';
        }
        previewEl.innerHTML = thumbHtml +
          '<div class="file-meta"><strong>' + esc(file.name) + '</strong>' +
          '<small>' + kb + ' KB · ' + esc(jenisEl ? jenisEl.value : '') + '</small>' +
          (warn ? '<div class="txt-danger small">' + esc(warn) + '</div>' : '') +
          '</div>';
        return;
      }

      if (useSim) {
        var jenis = jenisEl ? jenisEl.value : 'Jadwal Pembelajaran';
        var simName = jenis.indexOf('Surat') !== -1
          ? 'Surat_Persetujuan_Kaprodi_Simulasi.pdf'
          : 'Jadwal_Pembelajaran_Simulasi.pdf';
        previewEl.className = 'file-preview sim';
        previewEl.innerHTML = '<span class="file-badge">PDF</span>' +
          '<div class="file-meta"><strong>' + esc(simName) + ' <span class="badge badge-menunggu">Simulasi</span></strong>' +
          '<small>Dokumen PDF simulasi otomatis · ' + esc(jenis) + '</small></div>';
        return;
      }

      previewEl.className = 'file-preview hidden';
      previewEl.innerHTML = '';
    }

    function render(data) {
      if (groupAlert) {
        if (data.group_conflict) {
          groupAlert.textContent = 'Peringatan bentrok kelompok: ' + data.group_conflict;
          groupAlert.classList.remove('hidden');
        } else {
          groupAlert.classList.add('hidden');
          groupAlert.textContent = '';
        }
      }

      if (!data.rooms || !data.rooms.length) {
        box.innerHTML = '<p class="muted">Tidak ada ruang aktif di kampus ini.</p>';
        return;
      }
      var free = 0;
      box.innerHTML = data.rooms.map(function (r) {
        var tag, off = !r.tersedia;
        if (r.tersedia) {
          tag = '<span class="tag ok">Tersedia / Kosong</span>';
          free++;
        } else if (r.terpakai) {
          var lbl = r.status_ruang === 'menunggu' ? 'Menunggu verifikasi' : 'Terpakai';
          tag = '<span class="tag no">' + lbl + ' · ' + esc(r.dipakai_oleh) + '</span>';
        } else {
          tag = '<span class="tag cap">Kapasitas kurang</span>';
        }
        var checked = (String(r.id) === String(selected) && !off) ? ' checked' : '';
        return '<label class="room-card' + (off ? ' off' : '') + '">' +
          '<input type="radio" name="room_id" value="' + r.id + '"' + (off ? ' disabled' : '') + checked + ' required>' +
          '<span class="box">' +
            '<strong>' + esc(r.kode) + ' · ' + esc(r.nama) + '</strong>' +
            '<small class="room-gedung">' + esc(r.gedung || '-') + '</small>' +
            '<small>Kapasitas ' + r.kapasitas + ' orang</small>' +
            '<small>' + esc(r.fasilitas || 'Fasilitas standar') + '</small>' +
            tag +
          '</span></label>';
      }).join('');
      info.textContent = free + ' dari ' + data.rooms.length + ' ruang tersedia pada waktu tersebut.';
      box.querySelectorAll('input[name=room_id]').forEach(function (i) {
        i.addEventListener('change', function () { selected = i.value; });
      });
    }

    function refresh() {
      var campusId = getCampusId();
      if (!campusId || !f.date.value || !f.start.value || !f.end.value) {
        box.innerHTML = '<p class="muted">Lengkapi kampus, tanggal, dan jam untuk melihat ruang yang tersedia.</p>';
        info.textContent = '';
        return;
      }
      if (f.start.value >= f.end.value) {
        box.innerHTML = '<p class="muted">Jam selesai harus setelah jam mulai.</p>';
        info.textContent = '';
        return;
      }
      if (f.start.value < jamBuka || f.end.value > jamTutup) {
        box.innerHTML = '<p class="muted">Waktu pemesanan harus berada di dalam jam operasional (' + esc(jamBuka) + '–' + esc(jamTutup) + ').</p>';
        info.textContent = '';
        return;
      }
      var mine = ++seq;
      var qs = new URLSearchParams({
        campus_id: campusId, tanggal: f.date.value,
        mulai: f.start.value, selesai: f.end.value, group_id: f.group.value || ''
      });
      info.textContent = 'Memeriksa ketersediaan…';
      fetch('api_rooms.php?' + qs.toString(), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (mine === seq) render(d); })
        .catch(function () { if (mine === seq) info.textContent = 'Gagal memeriksa ketersediaan. Muat ulang halaman.'; });
    }

    function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 200); }

    f.campusRadios.forEach(function (r) {
      r.addEventListener('change', function () {
        selected = '';
        schedule();
      });
    });
    f.group.addEventListener('change', schedule);
    f.date.addEventListener('change', function () {
      updateHari();
      checkH1();
      schedule();
    });
    f.start.addEventListener('change', function () {
      updateDuration();
      schedule();
    });
    f.start.addEventListener('input', function () {
      updateDuration();
      schedule();
    });
    if (durasiEl) {
      durasiEl.addEventListener('change', function () {
        updateDuration();
        schedule();
      });
    }
    f.end.addEventListener('change', function () {
      updateDuration();
      schedule();
    });
    if (demoH0El) {
      demoH0El.addEventListener('change', checkH1);
    }
    if (fileEl) {
      fileEl.addEventListener('change', function () {
        if (fileEl.files && fileEl.files.length > 0 && simEl) simEl.checked = false;
        updateFilePreview();
      });
    }
    if (simEl) {
      simEl.addEventListener('change', function () {
        if (simEl.checked && fileEl) fileEl.value = '';
        updateFilePreview();
      });
    }
    if (jenisEl) {
      jenisEl.addEventListener('change', updateFilePreview);
    }

    form.addEventListener('submit', function (ev) {
      if (!checkH1()) {
        ev.preventDefault();
        h1Alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (submitBtn) submitBtn.disabled = false;
      }
    });

    updateHari();
    updateDuration();
    checkH1();
    updateFilePreview();
    refresh();
  }
})();
