<?php
/** Daftar notifikasi bersama untuk semua peran. Variabel dari pemanggil: $u. */
$q = db()->prepare('SELECT * FROM notifikasi WHERE id_user = ? ORDER BY created_at DESC, id_notifikasi DESC LIMIT 100');
$q->execute([$u['id']]);
$daftar = $q->fetchAll();
$belum = jumlah_notif_belum($u['id']);
$aksi = $belum > 0 ? '<form method="post" action="' . url('proses/notifikasi_baca.php') . '">' . csrf_field() . '<button class="btn">Tandai semua dibaca</button></form>' : '';
$sub = $belum . ' notifikasi belum dibaca';
include __DIR__ . '/header.php';
?>
<div class="card">
  <?php if (!$daftar): ?><div class="empty">Belum ada notifikasi.</div><?php endif; ?>
  <ul class="notif-list">
  <?php foreach ($daftar as $n): ?>
    <li class="<?= $n['sudah_dibaca'] ? '' : 'unread' ?>">
      <div><b><?= e($n['judul']) ?></b><p><?= e($n['pesan']) ?></p></div>
      <small><?= e(waktu($n['created_at'])) ?></small>
    </li>
  <?php endforeach; ?>
  </ul>
</div>
<?php include __DIR__ . '/footer.php'; ?>
