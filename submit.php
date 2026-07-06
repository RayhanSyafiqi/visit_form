<?php
require_once 'config.php';

function redirectGagal($pesan) {
    header('Location: index.php?status=gagal&pesan=' . urlencode($pesan));
    exit;
}

// Pastikan request menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectGagal('Metode tidak diizinkan.');
}

// ================================
// 1. AMBIL & VALIDASI INPUT TEKS
// ================================
$nama_lokasi = trim($_POST['nama_lokasi'] ?? '');
$nama_pic    = trim($_POST['nama_pic'] ?? '');
$nomor_pic   = trim($_POST['nomor_pic'] ?? '');
$link_maps   = trim($_POST['link_maps'] ?? '');
$catatan     = trim($_POST['catatan'] ?? '');

if ($nama_lokasi === '' || $nama_pic === '' || $nomor_pic === '') {
    redirectGagal('Nama Lokasi, Nama PIC, dan Nomor PIC wajib diisi.');
}

// Validasi sederhana nomor telepon (hanya angka, spasi, +, -, min 8 digit)
if (!preg_match('/^[0-9+\-\s]{8,20}$/', $nomor_pic)) {
    redirectGagal('Format Nomor PIC tidak valid.');
}

// Validasi URL Google Maps jika diisi
if ($link_maps !== '' && !filter_var($link_maps, FILTER_VALIDATE_URL)) {
    redirectGagal('Link Google Maps tidak valid.');
}

// ================================
// 2. PROSES UPLOAD FOTO
// ================================
$nama_file_final = null;

if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        redirectGagal('Terjadi kesalahan saat mengunggah foto.');
    }

    $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];
    $ukuranMaks = 5 * 1024 * 1024; // 5MB

    $namaAsli = $_FILES['foto']['name'];
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    $tmpPath  = $_FILES['foto']['tmp_name'];
    $ukuran   = $_FILES['foto']['size'];

    if (!in_array($ekstensi, $ekstensiDiizinkan)) {
        redirectGagal('Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.');
    }

    if ($ukuran > $ukuranMaks) {
        redirectGagal('Ukuran foto melebihi batas maksimal 5MB.');
    }

    // Pastikan file yang diunggah benar-benar gambar
    $infoGambar = @getimagesize($tmpPath);
    if ($infoGambar === false) {
        redirectGagal('File yang diunggah bukan gambar yang valid.');
    }

    // Buat folder uploads jika belum ada
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Buat nama file unik agar tidak bentrok
    $nama_file_final = 'visit_' . date('Ymd_His') . '_' . uniqid() . '.' . $ekstensi;
    $tujuan = UPLOAD_DIR . $nama_file_final;

    if (!move_uploaded_file($tmpPath, $tujuan)) {
        redirectGagal('Gagal menyimpan file foto ke server.');
    }
} else {
    // Foto wajib diisi (sesuai kebutuhan form)
    redirectGagal('Foto kunjungan wajib diunggah.');
}

// ================================
// 3. SIMPAN KE DATABASE (Prepared Statement)
// ================================
$sql = "INSERT INTO visit (nama_lokasi, nama_pic, nomor_pic, link_maps, foto, catatan)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    redirectGagal('Gagal menyiapkan query: ' . mysqli_error($koneksi));
}

mysqli_stmt_bind_param(
    $stmt,
    'ssssss',
    $nama_lokasi,
    $nama_pic,
    $nomor_pic,
    $link_maps,
    $nama_file_final,
    $catatan
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: index.php?status=sukses');
    exit;
} else {
    $errorMsg = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    redirectGagal('Gagal menyimpan ke database: ' . $errorMsg);
}