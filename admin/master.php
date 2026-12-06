<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/template-helper.php';
wajib_peran('admin');

$pdo = db();
pastikan_file_template($pdo);
if (!$pdo->query("SHOW COLUMNS FROM master_aturan LIKE 'terkunci'")->fetch()) {
    $pdo->exec('ALTER TABLE master_aturan ADD COLUMN terkunci TINYINT(1) NOT NULL DEFAULT 0');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'ruang') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        if ($nama !== '') {
            $pdo->prepare('INSERT INTO master_ruang (nama) VALUES (?)')->execute([$nama]);
            audit_log(pengguna_login()['id'], 'TAMBAH_MASTER_RUANG', 'Menambah ruang ' . $nama);
            flash('sukses', 'Ruang berhasil ditambahkan.');
        }
    } elseif ($aksi === 'periode') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $mulai = (string) ($_POST['tgl_mulai'] ?? '');
        $selesai = (string) ($_POST['tgl_selesai'] ?? '');
        if ($nama !== '' && $mulai !== '' && $selesai !== '' && $selesai >= $mulai) {
            $pdo->prepare('INSERT INTO master_periode (nama, tgl_mulai, tgl_selesai) VALUES (?, ?, ?)')->execute([$nama, $mulai, $selesai]);
            audit_log(pengguna_login()['id'], 'TAMBAH_MASTER_PERIODE', 'Menambah periode ' . $nama);
            flash('sukses', 'Periode berhasil ditambahkan.');
        } else {
            flash('galat', 'Tanggal periode tidak valid.');
        }
    } elseif ($aksi === 'aturan') {
        $kunci = trim((string) ($_POST['kunci'] ?? ''));
        $nilai = trim((string) ($_POST['nilai'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));
        if ($kunci !== '' && $nilai !== '') {
            $stCek = $pdo->prepare('SELECT terkunci FROM master_aturan WHERE kunci = ? LIMIT 1');
            $stCek->execute([$kunci]);
            $terkunci = $stCek->fetchColumn();
            if ($terkunci !== false && (int) $terkunci === 1) {
                flash('galat', 'Aturan "' . $kunci . '" sedang terkunci. Buka kunci terlebih dahulu untuk mengubahnya.');
                redirect('admin/master.php');
            }
            $pdo->prepare('INSERT INTO master_aturan (kunci, nilai, keterangan)
                           VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), keterangan = VALUES(keterangan)')
                ->execute([$kunci, $nilai, $keterangan]);
            audit_log(pengguna_login()['id'], 'UBAH_MASTER_ATURAN', 'Mengubah aturan ' . $kunci);
            flash('sukses', 'Aturan berhasil disimpan.');
        }
    } elseif ($aksi === 'edit_aturan') {
        $kunciLama  = trim((string) ($_POST['kunci_lama'] ?? ''));
        $kunciBaru  = trim((string) ($_POST['kunci'] ?? ''));
        $nilai      = trim((string) ($_POST['nilai'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        $stCek = $pdo->prepare('SELECT * FROM master_aturan WHERE kunci = ? LIMIT 1');
        $stCek->execute([$kunciLama]);
        $rowAturan = $stCek->fetch();
        if (!$rowAturan) {
            flash('galat', 'Aturan tidak ditemukan.');
            redirect('admin/master.php');
        }
        if ((int) ($rowAturan['terkunci'] ?? 0) === 1) {
            flash('galat', 'Aturan "' . $kunciLama . '" sedang terkunci. Buka kunci terlebih dahulu.');
            redirect('admin/master.php');
        }
        if ($kunciBaru === '' || $nilai === '') {
            flash('galat', 'Kunci dan nilai aturan wajib diisi.');
            redirect('admin/master.php');
        }
        if ($kunciBaru !== $kunciLama) {
            $stDup = $pdo->prepare('SELECT COUNT(*) FROM master_aturan WHERE kunci = ?');
            $stDup->execute([$kunciBaru]);
            if ((int) $stDup->fetchColumn() > 0) {
                flash('galat', 'Kunci aturan "' . $kunciBaru . '" sudah digunakan.');
                redirect('admin/master.php');
            }
        }
        $pdo->prepare('UPDATE master_aturan SET kunci = ?, nilai = ?, keterangan = ? WHERE kunci = ?')
            ->execute([$kunciBaru, $nilai, $keterangan !== '' ? $keterangan : null, $kunciLama]);
        audit_log(pengguna_login()['id'], 'UBAH_MASTER_ATURAN', 'Memperbarui aturan ' . $kunciLama . ' -> ' . $kunciBaru . ' = ' . $nilai);
        flash('sukses', 'Aturan "' . $kunciBaru . '" berhasil diperbarui.');
    } elseif ($aksi === 'kunci_aturan') {
        $kunci = trim((string) ($_POST['kunci'] ?? ''));
        $stCek = $pdo->prepare('SELECT terkunci FROM master_aturan WHERE kunci = ? LIMIT 1');
        $stCek->execute([$kunci]);
        $cur = $stCek->fetchColumn();
        if ($cur === false) {
            flash('galat', 'Aturan tidak ditemukan.');
            redirect('admin/master.php');
        }
        $baru = (int) $cur === 1 ? 0 : 1;
        $pdo->prepare('UPDATE master_aturan SET terkunci = ? WHERE kunci = ?')->execute([$baru, $kunci]);
        audit_log(pengguna_login()['id'], $baru ? 'KUNCI_MASTER_ATURAN' : 'BUKA_KUNCI_MASTER_ATURAN', ($baru ? 'Mengunci' : 'Membuka kunci') . ' aturan ' . $kunci);
        flash('sukses', $baru ? 'Aturan "' . $kunci . '" berhasil dikunci.' : 'Kunci aturan "' . $kunci . '" berhasil dibuka.');
    } elseif ($aksi === 'template') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        if ($nama === '') {
            flash('galat', 'Nama template wajib diisi.');
            redirect('admin/master.php');
        }

        $relPath = null;
        $file = $_FILES['file_template'] ?? null;
        if ($file && !empty($file['name'])) {
            $err = null;
            $relPath = simpan_upload_template($file, $nama, $err);
            if ($relPath === null) {
                flash('galat', $err ?: 'Berkas template gagal diunggah.');
                redirect('admin/master.php');
            }
        } else {
            $relPath = buat_relpath_template($nama);
            if (!buat_pdf_template($nama, __DIR__ . '/../' . $relPath)) {
                flash('galat', 'Templat PDF otomatis gagal dibuat.');
                redirect('admin/master.php');
            }
        }

        $pdo->prepare('INSERT INTO master_template (nama, file_path) VALUES (?, ?)')->execute([$nama, $relPath]);
        audit_log(pengguna_login()['id'], 'TAMBAH_MASTER_TEMPLATE', 'Menambah template ' . $nama);
        flash('sukses', 'Template berhasil ditambahkan dan siap dibuka/diunduh.');
    } elseif ($aksi === 'edit_template') {
        $tplId = (int) ($_POST['template_id'] ?? 0);
        $nama  = trim((string) ($_POST['nama'] ?? ''));
        $regen = isset($_POST['regen_pdf']);

        $st = $pdo->prepare('SELECT id, nama, file_path FROM master_template WHERE id = ? LIMIT 1');
        $st->execute([$tplId]);
        $tpl = $st->fetch();

        if (!$tpl || $nama === '') {
            flash('galat', 'Template tidak ditemukan atau nama wajib diisi.');
            redirect('admin/master.php');
        }

        $relPath = $tpl['file_path'];
        $file = $_FILES['file_template'] ?? null;
        if ($file && !empty($file['name'])) {
            $err = null;
            $relBaru = simpan_upload_template($file, $nama, $err);
            if ($relBaru === null) {
                flash('galat', $err ?: 'Berkas template gagal diunggah.');
                redirect('admin/master.php');
            }
            hapus_file_template($relPath);
            $relPath = $relBaru;
        } elseif ($regen || empty($relPath)) {
            $relBaru = buat_relpath_template($nama);
            if (buat_pdf_template($nama, __DIR__ . '/../' . $relBaru)) {
                hapus_file_template($relPath);
                $relPath = $relBaru;
            }
        }

        $pdo->prepare('UPDATE master_template SET nama = ?, file_path = ? WHERE id = ?')->execute([$nama, $relPath, $tplId]);
        $pdo->prepare('UPDATE surat SET jenis = ? WHERE template_id = ?')->execute([$nama, $tplId]);
        audit_log(pengguna_login()['id'], 'UBAH_MASTER_TEMPLATE', 'Mengubah template ID ' . $tplId . ' menjadi ' . $nama);
        flash('sukses', 'Template berhasil diperbarui.');
    } elseif ($aksi === 'hapus_template') {
        $tplId = (int) ($_POST['template_id'] ?? 0);
        $st = $pdo->prepare('SELECT nama, file_path FROM master_template WHERE id = ? LIMIT 1');
        $st->execute([$tplId]);
        $tpl = $st->fetch();
        if ($tpl) {
            $pdo->prepare('DELETE FROM master_template WHERE id = ?')->execute([$tplId]);
            hapus_file_template($tpl['file_path'] ?? null);
            audit_log(pengguna_login()['id'], 'HAPUS_MASTER_TEMPLATE', 'Menghapus template ' . $tpl['nama']);
            flash('sukses', 'Template berhasil dihapus.');
        }
    }
    redirect('admin/master.php');
}

$ruang = $pdo->query('SELECT * FROM master_ruang ORDER BY nama')->fetchAll();
$periode = $pdo->query('SELECT * FROM master_periode ORDER BY tgl_mulai DESC')->fetchAll();
$aturan = $pdo->query('SELECT * FROM master_aturan ORDER BY kunci')->fetchAll();
$template = $pdo->query('SELECT * FROM master_template ORDER BY nama')->fetchAll();

$judulHalaman = 'Data Master';
$subjudulHalaman = 'Kelola ruang sidang, periode akademik, aturan bisnis sistem, dan daftar template dokumen.';
require __DIR__ . '/../includes/header.php';
?>

<section class="dua-kolom" style="align-items:stretch;">
  <section class="kartu" style="display:flex; flex-direction:column; gap:14px;">
    <h2 class="judul-kartu">Ruang sidang</h2>
    <form method="post" class="aksi-baris" style="flex-wrap:nowrap; margin-bottom:2px;"><?= csrf_field() ?><input type="hidden" name="aksi" value="ruang"><input type="text" name="nama" required placeholder="Nama ruang"><button class="btn btn-utama btn-sm">Tambah</button></form>
    <div class="tabel-bungkus"><table class="tabel"><tbody><?php foreach ($ruang as $r): ?><tr><td><strong><?= e($r['nama']) ?></strong></td><td style="text-align:right;"><?= lencana($r['aktif'] ? 'Aktif' : 'Nonaktif', $r['aktif'] ? 'hijau' : 'abu') ?></td></tr><?php endforeach; ?></tbody></table></div>
  </section>

  <section class="kartu" style="display:flex; flex-direction:column; gap:14px;">
    <h2 class="judul-kartu">Periode sidang</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="periode"><label style="margin-top:0;">Nama periode</label><input type="text" name="nama" required placeholder="Contoh: Sidang Proposal Genap 2026/2027"><label>Tanggal mulai</label><input type="date" name="tgl_mulai" required><label>Tanggal selesai</label><input type="date" name="tgl_selesai" required><button class="btn btn-utama btn-penuh">Tambah periode</button></form>
    <?php if ($periode): ?>
      <div class="tabel-bungkus"><table class="tabel"><tbody><?php foreach ($periode as $pr): ?><tr><td><strong><?= e($pr['nama']) ?></strong><br><small class="redup tabular-nums"><?= e(tanggal_id($pr['tgl_mulai'])) ?> – <?= e(tanggal_id($pr['tgl_selesai'])) ?></small></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="kartu" style="display:flex; flex-direction:column; gap:14px;">
    <h2 class="judul-kartu">Aturan bisnis</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="aturan"><label style="margin-top:0;">Kunci</label><input type="text" name="kunci" required placeholder="contoh: ambang_kemiripan"><label>Nilai</label><input type="text" name="nilai" required><label>Keterangan</label><input type="text" name="keterangan"><button class="btn btn-utama btn-penuh">Simpan aturan</button></form>
    <?php if ($aturan): ?>
      <div class="tabel-bungkus"><table class="tabel"><tbody><?php foreach ($aturan as $at):
          $dikunci = (int) ($at['terkunci'] ?? 0) === 1;
      ?><tr>
        <td>
          <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
            <strong class="mono"><?= e($at['kunci']) ?></strong>
            <?php if ($dikunci): ?>
              <span class="lencana lencana-kuning">Terkunci</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($at['keterangan'])): ?><small class="redup"><?= e($at['keterangan']) ?></small><?php endif; ?>
        </td>
        <td style="text-align:right; white-space:nowrap;">
          <div class="aksi-baris" style="justify-content:flex-end; align-items:center; gap:6px; flex-wrap:nowrap;">
            <span class="lencana lencana-abu mono tabular-nums"><?= e($at['nilai']) ?></span>
            <button type="button"
                    class="icon-btn-circle"
                    style="width:34px; height:34px;<?= $dikunci ? ' opacity:0.45; cursor:not-allowed;' : '' ?>"
                    <?= $dikunci ? 'disabled title="Aturan terkunci. Buka kunci terlebih dahulu untuk mengedit."' : 'data-edit-aturan data-kunci="' . e($at['kunci']) . '" data-nilai="' . e($at['nilai']) . '" data-keterangan="' . e($at['keterangan'] ?? '') . '" title="Edit aturan"' ?>
                    aria-label="Edit aturan <?= e($at['kunci']) ?>">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">edit</span>
            </button>
            <form method="post" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="kunci_aturan">
              <input type="hidden" name="kunci" value="<?= e($at['kunci']) ?>">
              <button type="submit"
                      class="icon-btn-circle"
                      style="width:34px; height:34px;<?= $dikunci ? ' color:var(--primary); border-color:var(--primary);' : '' ?>"
                      title="<?= $dikunci ? 'Terkunci (klik untuk membuka kunci)' : 'Terbuka (klik untuk mengunci aturan)' ?>"
                      aria-label="<?= $dikunci ? 'Buka kunci' : 'Kunci' ?> <?= e($at['kunci']) ?>">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;"><?= $dikunci ? 'lock' : 'lock_open' ?></span>
              </button>
            </form>
          </div>
        </td>
      </tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="kartu">
    <h2 class="judul-kartu">Template</h2>
    <form method="post" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="template">
      <div class="aksi-baris" style="flex-wrap:nowrap;">
        <input type="text" name="nama" required placeholder="Nama template (mis. Template Berita Acara)">
        <button class="btn btn-utama btn-sm">Tambah</button>
      </div>
      <div>
        <input type="file" name="file_template" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" aria-label="Unggah berkas template (opsional)">
        <small class="redup" style="display:block; margin-top:4px; font-size:12px;">Opsional: unggah PDF/DOC/DOCX, atau kosongkan untuk membuat templat PDF otomatis.</small>
      </div>
    </form>
    <div class="tabel-bungkus"><table class="tabel"><tbody><?php foreach ($template as $t):
        $ext = strtoupper(pathinfo((string) ($t['file_path'] ?? 'pdf'), PATHINFO_EXTENSION) ?: 'PDF');
    ?><tr>
      <td><strong><?= e($t['nama']) ?></strong><br><small class="mono redup"><?= e($ext) ?></small></td>
      <td style="text-align:right; white-space:nowrap;">
        <div class="aksi-baris" style="justify-content:flex-end; align-items:center; gap:6px; flex-wrap:nowrap;">
          <?php if (!empty($t['file_path'])): ?>
            <a class="icon-btn-circle" style="width:34px; height:34px;" href="<?= e(url_berkas($t['file_path'])) ?>" target="_blank" rel="noopener" title="Lihat Template" aria-label="Lihat Template">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">visibility</span>
            </a>
            <a class="icon-btn-circle" style="width:34px; height:34px;" href="<?= e(url_berkas($t['file_path']) . '&download=1') ?>" title="Unduh Template" aria-label="Unduh Template">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">download</span>
            </a>
          <?php endif; ?>
          <button type="button" class="icon-btn-circle" style="width:34px; height:34px;" data-edit-template data-id="<?= (int) $t['id'] ?>" data-nama="<?= e($t['nama']) ?>" title="Edit Nama &amp; PDF" aria-label="Edit Nama &amp; PDF">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">edit</span>
          </button>
          <form method="post" style="display:inline;" onsubmit="return confirm('Hapus template ini?');">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus_template">
            <input type="hidden" name="template_id" value="<?= (int) $t['id'] ?>">
            <button type="submit" class="icon-btn-circle" style="width:34px; height:34px; color:var(--error);" title="Hapus Template" aria-label="Hapus Template">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">delete</span>
            </button>
          </form>
        </div>
      </td>
    </tr><?php endforeach; ?></tbody></table></div>
  </section>
</section>

<dialog id="dialogEditTemplate" style="max-width:460px;">
  <form method="post" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="edit_template">
    <input type="hidden" name="template_id" id="editTemplateId" value="">
    <h3 style="margin:0;">Edit Template Dokumen</h3>
    <div>
      <label for="editTemplateNama" style="margin-top:0;">Nama template</label>
      <input type="text" id="editTemplateNama" name="nama" required maxlength="100">
    </div>
    <div>
      <label for="editTemplateFile" style="margin-top:0;">Ganti file PDF / DOC / DOCX (opsional)</label>
      <input type="file" id="editTemplateFile" name="file_template" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
    </div>
    <label class="checklist-item" style="display:flex; align-items:center; gap:8px; margin:0; font-size:12.5px; cursor:pointer;">
      <input type="checkbox" name="regen_pdf" value="1" style="width:15px; height:15px; accent-color:var(--primary);">
      <span>Buat ulang templat PDF otomatis sesuai nama baru (jika tidak unggah file)</span>
    </label>
    <div class="dialog-aksi" style="margin-top:8px;">
      <button type="button" class="btn btn-garis btn-sm" id="btnBatalEditTemplate">Batal</button>
      <button type="submit" class="btn btn-utama btn-sm">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">save</span>
        <span>Simpan Perubahan</span>
      </button>
    </div>
  </form>
</dialog>

<dialog id="dialogEditAturan" style="max-width:460px;">
  <form method="post" style="display:flex; flex-direction:column; gap:12px;">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="edit_aturan">
    <input type="hidden" name="kunci_lama" id="editAturanKunciLama" value="">
    <h3 style="margin:0;">Edit Aturan Bisnis</h3>
    <div>
      <label for="editAturanKunci" style="margin-top:0;">Kunci</label>
      <input type="text" id="editAturanKunci" name="kunci" required maxlength="50">
    </div>
    <div>
      <label for="editAturanNilai" style="margin-top:0;">Nilai</label>
      <input type="text" id="editAturanNilai" name="nilai" required maxlength="100">
    </div>
    <div>
      <label for="editAturanKet" style="margin-top:0;">Keterangan</label>
      <input type="text" id="editAturanKet" name="keterangan" maxlength="200">
    </div>
    <div class="dialog-aksi" style="margin-top:8px;">
      <button type="button" class="btn btn-garis btn-sm" id="btnBatalEditAturan">Batal</button>
      <button type="submit" class="btn btn-utama btn-sm">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">save</span>
        <span>Simpan Aturan</span>
      </button>
    </div>
  </form>
</dialog>

<script>
  (function () {
    var dlg = document.getElementById('dialogEditTemplate');
    var idInp = document.getElementById('editTemplateId');
    var namaInp = document.getElementById('editTemplateNama');
    var fileInp = document.getElementById('editTemplateFile');
    var btnBatal = document.getElementById('btnBatalEditTemplate');
    if (dlg) {
      document.querySelectorAll('[data-edit-template]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          idInp.value = btn.getAttribute('data-id') || '';
          namaInp.value = btn.getAttribute('data-nama') || '';
          if (fileInp) fileInp.value = '';
          dlg.showModal();
        });
      });
      if (btnBatal) {
        btnBatal.addEventListener('click', function () { dlg.close(); });
      }
    }

    var dlgAt = document.getElementById('dialogEditAturan');
    var atLama = document.getElementById('editAturanKunciLama');
    var atKunci = document.getElementById('editAturanKunci');
    var atNilai = document.getElementById('editAturanNilai');
    var atKet = document.getElementById('editAturanKet');
    var btnBatalAt = document.getElementById('btnBatalEditAturan');
    if (dlgAt) {
      document.querySelectorAll('[data-edit-aturan]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var k = btn.getAttribute('data-kunci') || '';
          atLama.value = k;
          atKunci.value = k;
          atNilai.value = btn.getAttribute('data-nilai') || '';
          atKet.value = btn.getAttribute('data-keterangan') || '';
          dlgAt.showModal();
        });
      });
      if (btnBatalAt) {
        btnBatalAt.addEventListener('click', function () { dlgAt.close(); });
      }
    }
  })();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
