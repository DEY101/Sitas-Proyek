<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('admin');

$pdo = db();
$aksiFilter = trim((string) ($_GET['aksi'] ?? ''));

$sql = 'SELECT a.*, u.nama
        FROM audit_log a LEFT JOIN users u ON u.id = a.user_id';
$params = [];
if ($aksiFilter !== '') {
    $sql .= ' WHERE a.aksi LIKE ?';
    $params[] = '%' . $aksiFilter . '%';
}
$sql .= ' ORDER BY a.id DESC LIMIT 300';
$st = $pdo->prepare($sql);
$st->execute($params);
$log = $st->fetchAll();

$judulHalaman = 'Audit Log';
$subjudulHalaman = 'Catatan jejak aktivitas sistem (NFR-06 & FR-30) hingga 300 entri terbaru.';
require __DIR__ . '/../includes/header.php';
?>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Riwayat aktivitas</h2>
      <span class="lencana lencana-biru tabular-nums"><?= count($log) ?> Entri</span>
    </div>
    <form method="get" class="filter-inline">
      <div class="table-search">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input id="aksi" type="search" name="aksi" value="<?= e($aksiFilter) ?>" placeholder="Filter kode aksi...">
      </div>
      <button class="btn btn-garis btn-sm">Cari</button>
    </form>
  </div>
  <?php if ($log): ?>
    <div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Keterangan</th></tr></thead><tbody>
      <?php foreach ($log as $a): ?><tr><td class="mono tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($a['waktu'], true)) ?></td><td><strong><?= e($a['nama'] ?: 'Sistem') ?></strong></td><td><?= lencana($a['aksi'], 'biru') ?></td><td class="redup"><?= e($a['keterangan'] ?: '-') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="redup">Belum ada audit log yang cocok.</p><?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
