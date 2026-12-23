(function () {
  var f = document.getElementById('form-reservasi'); if (!f) return;
  var buka = +f.dataset.buka, tutup = +f.dataset.tutup, cek = f.dataset.cek, jamAwal = +f.dataset.jamAwal || 0;
  var lap = document.getElementById('id_lapangan'), tgl = document.getElementById('tanggal'), jam = document.getElementById('jam_mulai'),
      dur = document.getElementById('durasi'), metode = document.getElementById('metode'), boxBukti = document.getElementById('box-bukti'),
      bukti = document.getElementById('bukti'), info = document.getElementById('info-slot'), btn = document.getElementById('btn-kirim');
  var data = { terisi: [], lewat: [] }, pertama = true;
  var BLN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var p2 = function (n) { return (n < 10 ? '0' : '') + n; };

  function validMulai(h, d) {
    if (h + d > tutup) return false;
    for (var x = h; x < h + d; x++) if (data.terisi.indexOf(x) > -1 || data.lewat.indexOf(x) > -1) return false;
    return true;
  }
  function bangunJam() {
    var d = +dur.value, pilih = pertama && jamAwal ? jamAwal : (parseInt(jam.value, 10) || 0), ada = 0, pertamaValid = null;
    jam.innerHTML = '';
    for (var h = buka; h < tutup; h++) {
      var ok = validMulai(h, d), o = document.createElement('option');
      o.value = p2(h) + ':00'; o.textContent = p2(h) + ':00 WIB' + (ok ? '' : ' (tidak tersedia)'); o.disabled = !ok;
      jam.appendChild(o);
      if (ok) { ada++; if (pertamaValid === null) pertamaValid = h; }
    }
    var tujuan = (pilih >= buka && validMulai(pilih, d)) ? pilih : pertamaValid;
    if (tujuan !== null) jam.value = p2(tujuan) + ':00';
    pertama = false;
    info.textContent = ada ? ada + ' jam mulai tersedia pada tanggal ini.' : 'Tidak ada slot tersedia untuk durasi ini pada tanggal tersebut.';
    btn.disabled = !ada;
    ringkas();
  }
  function ringkas() {
    var o = lap.options[lap.selectedIndex], t = parseFloat(o.dataset.tarif), d = +dur.value, tg = new Date(tgl.value + 'T00:00:00');
    document.getElementById('s-lap').textContent = o.dataset.nama;
    document.getElementById('s-tarif').textContent = rp(t) + ' / jam';
    document.getElementById('s-tgl').textContent = isNaN(tg) ? '-' : tg.getDate() + ' ' + BLN[tg.getMonth()] + ' ' + tg.getFullYear();
    var h = parseInt(jam.value, 10);
    document.getElementById('s-waktu').textContent = isNaN(h) ? '-' : p2(h) + ':00 – ' + p2(h + d) + ':00 · ' + d + ' jam';
    document.getElementById('s-total').textContent = rp(t * d);
  }
  function muat() {
    info.textContent = 'Memeriksa ketersediaan…';
    fetch(cek + '?id_lapangan=' + encodeURIComponent(lap.value) + '&tanggal=' + encodeURIComponent(tgl.value), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { data = j.error ? { terisi: [], lewat: [] } : j; bangunJam(); })
      .catch(function () { data = { terisi: [], lewat: [] }; bangunJam(); info.textContent = 'Gagal memeriksa ketersediaan; server akan memeriksa ulang saat pengajuan.'; });
  }
  function atur() {
    var tunai = metode.value === 'Tunai';
    boxBukti.style.display = tunai ? 'none' : ''; bukti.required = !tunai;
  }
  lap.addEventListener('change', muat); tgl.addEventListener('change', muat);
  dur.addEventListener('change', bangunJam); jam.addEventListener('change', ringkas);
  metode.addEventListener('change', atur);
  bukti.addEventListener('change', function () {
    if (bukti.files[0] && bukti.files[0].size > 2 * 1024 * 1024) { alert('Ukuran file maksimum 2 MB.'); bukti.value = ''; }
  });
  atur(); muat();
})();
