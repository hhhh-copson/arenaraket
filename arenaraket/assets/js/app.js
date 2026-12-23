// Menutup sidebar mobile saat konten diklik
document.addEventListener('click', function (e) {
  var sb = document.getElementById('sidebar');
  if (sb && sb.classList.contains('open') && !sb.contains(e.target) && !e.target.classList.contains('burger')) sb.classList.remove('open');
});
// Alert hilang otomatis
setTimeout(function () { document.querySelectorAll('.alert.ok').forEach(function (a) { a.style.display = 'none'; }); }, 6000);
