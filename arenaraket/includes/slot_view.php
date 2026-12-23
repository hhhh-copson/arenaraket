<?php
/** Render deret slot jam. Variabel: $l (lapangan), $tanggal. */
$set = jam_terisi_set(jadwal_terisi((int) $l['id_lapangan'], $tanggal));
echo '<div class="slots">';
for ($h = JAM_BUKA; $h < JAM_TUTUP; $h++) {
    $lbl = sprintf('%02d:00', $h);
    if ($l['status_lapangan'] !== 'Aktif' || slot_lewat($tanggal, $h)) echo '<span class="slot off">' . $lbl . '</span>';
    elseif (isset($set[$h])) echo '<span class="slot booked" title="Sudah dipesan">' . $lbl . '</span>';
    else echo '<a class="slot" href="' . url('pelanggan/reservasi_form.php?lapangan=' . $l['id_lapangan'] . '&tanggal=' . $tanggal . '&jam=' . $h) . '">' . $lbl . '</a>';
}
echo '</div>';
