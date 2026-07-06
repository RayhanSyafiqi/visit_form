<?php
require_once 'config.php';

function nama_hari_indonesia($angka_hari) {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
    return $hari[$angka_hari];
}
function nama_bulan_indonesia($angka_bulan) {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $bulan[$angka_bulan];
}
function format_tanggal_panjang($timestamp) {
    return nama_hari_indonesia((int)date('w', $timestamp)) . ', ' .
           date('d', $timestamp) . ' ' .
           nama_bulan_indonesia((int)date('n', $timestamp)) . ' ' .
           date('Y', $timestamp);
}

$tanggal_hari_ini = date('Y-m-d');
$error_db = null;
$data_kunjungan = [];

$sql = "SELECT * FROM visit WHERE DATE(waktu_pembuatan) = ? ORDER BY waktu_pembuatan DESC";
$stmt = mysqli_prepare($koneksi, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $tanggal_hari_ini);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);

    if ($hasil) {
        while ($row = mysqli_fetch_assoc($hasil)) {
            $data_kunjungan[] = $row;
        }
    } else {
        $error_db = mysqli_error($koneksi);
    }
    mysqli_stmt_close($stmt);
} else {
    $error_db = mysqli_error($koneksi);
}

$total_kunjungan = count($data_kunjungan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Riwayat Hari Ini - Form Kunjungan Lokasi</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/v_sidebar/sidebar.php'; ?>
<div class="main-content">
<div class="container">
    <h1>🕓 Riwayat Kunjungan Hari Ini</h1>
    <p class="subtitle"><?php echo format_tanggal_panjang(time()); ?></p>

    <div class="stat-card">
        <div class="stat-number"><?php echo $total_kunjungan; ?></div>
        <div class="stat-label">Kunjungan tercatat hari ini</div>
    </div>

    <?php if ($error_db !== null): ?>
        <div class="alert alert-error">
            ❌ Gagal mengambil data riwayat: <?php echo htmlspecialchars($error_db); ?><br>
            <small>Pastikan Anda sudah mengimpor <code>schema.sql</code> dan nama database di <code>config.php</code> sudah benar.</small>
        </div>
    <?php elseif ($total_kunjungan === 0): ?>
        <p class="empty">Belum ada kunjungan yang tercatat hari ini.</p>
    <?php else: ?>
        <?php foreach ($data_kunjungan as $row): ?>
            <div class="riwayat-item">
                <h3><?php echo htmlspecialchars($row['nama_lokasi']); ?></h3>
                <div class="waktu">🕓 <?php echo date('H:i', strtotime($row['waktu_pembuatan'])); ?> WIB</div>
                <p><strong>PIC:</strong> <?php echo htmlspecialchars($row['nama_pic']); ?> (<?php echo htmlspecialchars($row['nomor_pic']); ?>)</p>
                <?php if (!empty($row['link_maps'])): ?>
                    <p><a class="maps-link" href="<?php echo htmlspecialchars($row['link_maps']); ?>" target="_blank" rel="noopener">📍 Lihat di Google Maps</a></p>
                <?php endif; ?>
                <?php if (!empty($row['catatan'])): ?>
                    <p><strong>Catatan:</strong> <?php echo nl2br(htmlspecialchars($row['catatan'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($row['foto'])): ?>
                    <div class="foto-preview">
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($row['foto']); ?>" alt="Foto kunjungan">
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</div>
</body>
</html>