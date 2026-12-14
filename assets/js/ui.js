document.addEventListener('DOMContentLoaded', function () {
  // Tutup / auto-hilang notifikasi
  document.querySelectorAll('.alert').forEach(function (a) {
    var x = a.querySelector('.x');
    if (x) x.addEventListener('click', function () { a.remove(); });
    if (a.classList.contains('alert-ok')) setTimeout(function () { a.style.opacity = 0; setTimeout(function () { a.remove(); }, 400); }, 6000);
  });
  // Tampilkan / sembunyikan kata sandi
  document.querySelectorAll('.pw-toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentNode.querySelector('input');
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.textContent = show ? 'Sembunyi' : 'Lihat';
    });
  });
  // Indikator kekuatan kata sandi
  document.querySelectorAll('input[data-meter]').forEach(function (i) {
    var bar = document.querySelector(i.getAttribute('data-meter') + ' span');
    i.addEventListener('input', function () {
      var v = i.value, s = 0;
      if (v.length >= 8) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
      if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
      bar.style.width = (v ? s * 25 : 0) + '%';
      bar.style.background = ['#ea4335', '#ea4335', '#fbbc04', '#34a853', '#188038'][s];
    });
  });
  // Konfirmasi sebelum submit
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  // Cegah kirim ganda
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var b = f.querySelector('button[type=submit],button:not([type])');
      if (b) setTimeout(function () { b.disabled = true; }, 0);
    });
  });
});
