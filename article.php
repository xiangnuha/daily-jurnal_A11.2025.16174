<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/upload_foto.php';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kembaliDenganStatus(string $status): void
{
    header('Location: article.php?status=' . rawurlencode($status));
    exit;
}

function hapusFileGambar(string $nama): void
{
    if ($nama === '') return;
    $namaAman = basename($nama);
    $path = __DIR__ . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . $namaAman;
    if (is_file($path)) unlink($path);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['hapus'])) {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) kembaliDenganStatus('gagal-hapus');

        $stmt = $conn->prepare('SELECT gambar FROM article WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $artikelLama = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$artikelLama) kembaliDenganStatus('gagal-hapus');

        $stmt = $conn->prepare('DELETE FROM article WHERE id = ?');
        $stmt->bind_param('i', $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        if ($berhasil) {
            hapusFileGambar((string)$artikelLama['gambar']);
            kembaliDenganStatus('hapus-sukses');
        }
        kembaliDenganStatus('gagal-hapus');
    }

    if (isset($_POST['simpan'])) {
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $username = (string)$_SESSION['username'];
        $tanggal = date('Y-m-d H:i:s');
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
        $gambarBaru = '';

        if ($judul === '' || $isi === '') kembaliDenganStatus('form-kosong');

        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $hasilUpload = upload_foto($_FILES['gambar']);
            if (!$hasilUpload['status']) {
                $_SESSION['pesan_artikel'] = $hasilUpload['message'];
                kembaliDenganStatus('upload-gagal');
            }
            $gambarBaru = $hasilUpload['message'];
        }

        if ($id) {
            $stmt = $conn->prepare('SELECT gambar FROM article WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $artikelLama = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$artikelLama) {
                hapusFileGambar($gambarBaru);
                kembaliDenganStatus('gagal-simpan');
            }

            $gambar = $gambarBaru !== '' ? $gambarBaru : (string)$artikelLama['gambar'];
            $stmt = $conn->prepare('UPDATE article SET judul = ?, isi = ?, gambar = ?, tanggal = ?, username = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $judul, $isi, $gambar, $tanggal, $username, $id);
            $berhasil = $stmt->execute();
            $stmt->close();
            if ($berhasil) {
                if ($gambarBaru !== '') hapusFileGambar((string)$artikelLama['gambar']);
                kembaliDenganStatus('edit-sukses');
            }
            hapusFileGambar($gambarBaru);
            kembaliDenganStatus('gagal-simpan');
        }

        $gambar = $gambarBaru;
        $stmt = $conn->prepare('INSERT INTO article (judul, isi, gambar, tanggal, username) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $judul, $isi, $gambar, $tanggal, $username);
        $berhasil = $stmt->execute();
        $stmt->close();
        if ($berhasil) kembaliDenganStatus('tambah-sukses');
        hapusFileGambar($gambarBaru);
        kembaliDenganStatus('gagal-simpan');
    }
}

$pesanStatus = [
    'tambah-sukses' => 'Artikel berhasil ditambahkan.',
    'edit-sukses' => 'Artikel berhasil diperbarui.',
    'hapus-sukses' => 'Artikel berhasil dihapus.',
    'gagal-hapus' => 'Artikel gagal dihapus.',
    'gagal-simpan' => 'Artikel gagal disimpan. Pastikan tabel article sudah dibuat.',
    'form-kosong' => 'Judul dan isi artikel wajib diisi.',
    'upload-gagal' => $_SESSION['pesan_artikel'] ?? 'Gambar gagal diunggah.'
];
$status = $_GET['status'] ?? '';
$pesan = $pesanStatus[$status] ?? '';
unset($_SESSION['pesan_artikel']);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Artikel — NuhaRoom</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">nuha<span class="text-success">room.</span></a>
    <div class="ms-auto d-flex gap-2 align-items-center">
      <a class="btn btn-outline-secondary btn-sm" href="index.php">Kembali ke Beranda</a>
      <a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
    </div>
  </div>
</nav>
<main class="container py-5">
  <div class="mb-3"><p class="text-success fw-bold text-uppercase small mb-1">Daily Journal</p><h1 class="h2 mb-0">Kelola Article</h1></div>
  <div class="row g-2 mb-3">
    <div class="col-md-6">
      <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg"></i> Tambah Article</button>
    </div>
    <div class="col-md-6">
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" id="search" class="form-control" placeholder="Ketik minimal 3 karakter untuk mencari..." autocomplete="off">
      </div>
    </div>
  </div>
  <?php if ($pesan !== ''): ?>
    <div class="alert <?= str_contains($status, 'gagal') || $status === 'form-kosong' ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
      <?= h($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>
  <div class="card border-0 shadow-sm"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle mb-0">
        <thead><tr><th>No.</th><th>Gambar</th><th>Judul</th><th>Isi</th><th>Tanggal</th><th>Username</th><th>Aksi</th></tr></thead>
        <tbody id="result">
        </tbody>
      </table>
    </div>
  </div></div>
</main>

<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalTambahLabel">Tambah Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="" enctype="multipart/form-data">
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="judulTambah">Judul</label><input id="judulTambah" type="text" class="form-control" name="judul" placeholder="Tuliskan Judul Artikel" required></div>
        <div class="mb-3"><label class="form-label" for="isiTambah">Isi</label><textarea id="isiTambah" class="form-control" name="isi" rows="5" placeholder="Tuliskan Isi Artikel" required></textarea></div>
        <div class="mb-3"><label class="form-label" for="gambarTambah">Gambar (opsional, maks. 500 KB)</label><input id="gambarTambah" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function () {
  // tampilkan semua data saat halaman pertama dibuka
  loadData();

  // kirim keyword ke article_search.php dengan method POST,
  // hasilnya ditampilkan di <tbody id="result">
  function loadData(keyword) {
    $.ajax({
      url: "article_search.php",
      method: "POST",
      data: { keyword: keyword },
      success: function (data) {
        $("#result").html(data);
      }
    });
  }

  // event saat user mengetik di search box
  $("#search").on("keyup", function () {
    var keyword = $(this).val();
    // request hanya jika keyword kosong atau minimal 3 karakter
    if (keyword.length >= 3 || keyword.length === 0) {
      loadData(keyword);
    }
  });
});
</script>
</body>
</html>