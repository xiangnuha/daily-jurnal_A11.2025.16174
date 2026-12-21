<?php
// Logic pencarian artikel: menerima keyword dari AJAX Request (POST)
// lalu mengembalikan baris-baris tabel (isi <tbody id="result">).
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit;
}

require_once __DIR__ . '/koneksi.php';

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$keyword = trim($_POST['keyword'] ?? '');

if ($keyword === '') {
    // Tanpa keyword: tampilkan semua data
    $stmt = $conn->prepare('SELECT id, judul, isi, gambar, tanggal, username FROM article ORDER BY tanggal DESC, id DESC');
} else {
    // Dengan keyword: cari di judul, isi, tanggal, dan username
    $stmt = $conn->prepare('SELECT id, judul, isi, gambar, tanggal, username FROM article
        WHERE judul LIKE ? OR isi LIKE ? OR tanggal LIKE ? OR username LIKE ?
        ORDER BY tanggal DESC, id DESC');
    $cari = '%' . $keyword . '%';
    $stmt->bind_param('ssss', $cari, $cari, $cari, $cari);
}
$stmt->execute();
$artikel = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<?php if (!$artikel): ?>
  <tr><td colspan="7" class="text-center text-secondary py-4">
    <?= $keyword === '' ? 'Belum ada artikel. Klik “Tambah Article” untuk membuat artikel pertama.' : 'Tidak ada artikel yang cocok dengan “' . h($keyword) . '”.' ?>
  </td></tr>
<?php else: foreach ($artikel as $nomor => $row):
  $idArtikel = (int)$row['id'];
  $adaGambar = $row['gambar'] !== '' && is_file(__DIR__ . '/img/' . basename($row['gambar']));
?>
  <tr>
    <td><?= $nomor + 1 ?></td>
    <td><?php if ($adaGambar): ?><img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" alt="Gambar artikel" style="width:72px;height:54px;object-fit:cover" class="rounded"><?php else: ?><span class="text-secondary">—</span><?php endif; ?></td>
    <td class="fw-semibold"><?= h($row['judul']) ?></td>
    <td><?= h(mb_strimwidth($row['isi'], 0, 90, '…')) ?></td>
    <td><?= h($row['tanggal']) ?></td>
    <td><?= h($row['username']) ?></td>
    <td class="text-nowrap">
      <button type="button" class="badge rounded-pill text-bg-success border-0" title="Edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $idArtikel ?>"><i class="bi bi-pencil"></i></button>
      <button type="button" class="badge rounded-pill text-bg-danger border-0" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $idArtikel ?>"><i class="bi bi-x-circle"></i></button>

      <!-- Modal Edit -->
      <div class="modal fade text-wrap" id="modalEdit<?= $idArtikel ?>" tabindex="-1" aria-labelledby="modalEditLabel<?= $idArtikel ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
          <div class="modal-header"><h2 class="modal-title fs-5" id="modalEditLabel<?= $idArtikel ?>">Edit Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
          <form method="post" action="article.php" enctype="multipart/form-data">
            <div class="modal-body">
              <input type="hidden" name="id" value="<?= $idArtikel ?>">
              <div class="mb-3"><label class="form-label" for="judulEdit<?= $idArtikel ?>">Judul</label><input id="judulEdit<?= $idArtikel ?>" type="text" class="form-control" name="judul" value="<?= h($row['judul']) ?>" required></div>
              <div class="mb-3"><label class="form-label" for="isiEdit<?= $idArtikel ?>">Isi</label><textarea id="isiEdit<?= $idArtikel ?>" class="form-control" name="isi" rows="5" required><?= h($row['isi']) ?></textarea></div>
              <div class="mb-3"><label class="form-label" for="gambarEdit<?= $idArtikel ?>">Ganti gambar (opsional, maks. 500 KB)</label><input id="gambarEdit<?= $idArtikel ?>" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"></div>
              <?php if ($adaGambar): ?><div class="mb-2"><span class="form-label d-block">Gambar saat ini</span><img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" alt="Gambar saat ini" class="img-thumbnail" style="max-height:140px"></div><?php endif; ?>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan Perubahan</button></div>
          </form>
        </div></div>
      </div>

      <!-- Modal Hapus -->
      <div class="modal fade text-wrap" id="modalHapus<?= $idArtikel ?>" tabindex="-1" aria-labelledby="modalHapusLabel<?= $idArtikel ?>" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
          <div class="modal-header"><h2 class="modal-title fs-5" id="modalHapusLabel<?= $idArtikel ?>">Konfirmasi Hapus Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
          <form method="post" action="article.php">
            <div class="modal-body">Yakin akan menghapus artikel “<strong><?= h($row['judul']) ?></strong>”?</div>
            <div class="modal-footer"><input type="hidden" name="id" value="<?= $idArtikel ?>"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="hapus" value="1" class="btn btn-danger">Hapus</button></div>
          </form>
        </div></div>
      </div>
    </td>
  </tr>
<?php endforeach; endif; ?>
