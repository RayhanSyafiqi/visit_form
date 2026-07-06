<?php
require_once 'config.php';

$hasil = mysqli_query($koneksi, "SELECT * FROM visit ORDER BY waktu_pembuatan DESC");

// Jika query gagal (misal tabel belum dibuat / nama database salah),
// tampilkan pesan yang jelas alih-alih warning PHP
$error_db = null;
if ($hasil === false) {
    $error_db = mysqli_error($koneksi);
    $hasil = null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Form Kunjungan Lokasi</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/v_sidebar/sidebar.php'; ?>
<div class="main-content">
<div class="container">
    <h1>📍 Form Kunjungan Lokasi</h1>
    <p class="subtitle">Isi data kunjungan di bawah ini. Waktu pembuatan tercatat otomatis oleh sistem.</p>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'sukses'): ?>
        <div class="alert alert-success">✅ Data kunjungan berhasil disimpan.</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'gagal'): ?>
        <div class="alert alert-error">
            ❌ Gagal menyimpan data<?php echo isset($_GET['pesan']) ? ': ' . htmlspecialchars($_GET['pesan']) : '.'; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form action="submit.php" method="POST" enctype="multipart/form-data">

            <div class="field">
                <label>Waktu Pembuatan</label>
                <input type="text" value="<?php echo date('d-m-Y H:i:s'); ?> (otomatis tersimpan oleh sistem)" disabled>
            </div>

            <div class="field">
                <label for="nama_lokasi">Nama Lokasi <span class="required">*</span></label>
                <input type="text" id="nama_lokasi" name="nama_lokasi" placeholder="Contoh: Toko Sumber Rejeki" required>
                <div class="hint" id="status_lokasi">Tekan tombol "Lokasi Saat Ini" di field Link Google Maps untuk mengisi otomatis, atau ketik manual.</div>
            </div>

            <div class="field">
                <label for="nama_pic">Nama PIC <span class="required">*</span></label>
                <input type="text" id="nama_pic" name="nama_pic" placeholder="Nama kontak di lokasi" required>
            </div>

            <div class="field">
                <label for="nomor_pic">Nomor PIC <span class="required">*</span></label>
                <input type="tel" id="nomor_pic" name="nomor_pic" placeholder="Contoh: 081234567890" required>
            </div>

            <div class="field">
                <label for="link_maps">Link Google Maps</label>
                <div class="input-with-button">
                    <input type="url" id="link_maps" name="link_maps" placeholder="https://maps.google.com/?q=-6.xxxx,109.xxxx">
                    <button type="button" id="btn_lokasi" class="btn-lokasi">
                        <span id="btn_lokasi_icon">📍</span> <span id="btn_lokasi_label">Lokasi Saat Ini</span>
                    </button>
                </div>
                <div class="hint">Terisi otomatis saat menekan "Lokasi Saat Ini", atau tempel link manual dari Google Maps.</div>
            </div>

            <div class="field">
                <label>Foto Kunjungan <span class="required">*</span></label>
                <div class="foto-group">
                    <div class="foto-option">
                        <span>Ambil foto langsung (kamera HP)</span>
                        <input type="file" name="foto" accept="image/*" capture="environment" id="foto_kamera">
                    </div>
                </div>
                <div class="hint">Bisa langsung memotret dari kamera HP atau memilih file gambar dari galeri. Format JPG/PNG, maks. 5MB.</div>
                <img id="preview_foto" class="preview-foto" alt="Pratinjau foto" style="display:none;">
            </div>

            <div class="field">
                <label for="catatan">Catatan</label>
                <textarea id="catatan" name="catatan" placeholder="Detail/hasil kunjungan..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit">Simpan Kunjungan</button>
            </div>
        </form>
    </div>
<script>
    // Tampilkan pratinjau foto langsung setelah dipilih/difoto dari HP
    var inputFoto = document.getElementById('foto_kamera');
    var previewFoto = document.getElementById('preview_foto');

    if (inputFoto) {
        inputFoto.addEventListener('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (!file) {
                previewFoto.style.display = 'none';
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                previewFoto.src = ev.target.result;
                previewFoto.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

    var btnLokasi     = document.getElementById('btn_lokasi');
    var btnLokasiIcon = document.getElementById('btn_lokasi_icon');
    var btnLokasiLabel= document.getElementById('btn_lokasi_label');
    var statusLokasi  = document.getElementById('status_lokasi');
    var inputNamaLokasi = document.getElementById('nama_lokasi');
    var inputLinkMaps   = document.getElementById('link_maps');

    function setStatus(pesan, jenis) {
        statusLokasi.textContent = pesan;
        statusLokasi.className = 'hint' + (jenis ? (' status-' + jenis) : '');
    }

    function setLoadingTombol(loading) {
        btnLokasi.disabled = loading;
        btnLokasiIcon.textContent = loading ? '⏳' : '📍';
        btnLokasiLabel.textContent = loading ? 'Mendeteksi...' : 'Lokasi Saat Ini';
    }

    if (btnLokasi) {
        btnLokasi.addEventListener('click', function () {
            if (!('geolocation' in navigator)) {
                setStatus('Perangkat/browser ini tidak mendukung deteksi lokasi. Isi manual ya.', 'error');
                return;
            }

            setLoadingTombol(true);
            setStatus('Mengambil koordinat GPS...', null);

            navigator.geolocation.getCurrentPosition(
                function (posisi) {
                    var lat = posisi.coords.latitude;
                    var lon = posisi.coords.longitude;

                    // Isi link Google Maps langsung dari koordinat
                    inputLinkMaps.value = 'https://www.google.com/maps?q=' + lat + ',' + lon;

                    setStatus('Koordinat didapat. Mencari nama lokasi...', null);

                    // Reverse geocoding via Nominatim (OpenStreetMap) — gratis, tanpa API key
                    var url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lon + '&zoom=18&addressdetails=1';

                    fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            setLoadingTombol(false);
                            if (data && data.display_name) {
                                // Hanya isi otomatis kalau field masih kosong, agar tidak menimpa isian manual
                                if (!inputNamaLokasi.value.trim()) {
                                    inputNamaLokasi.value = data.display_name;
                                }
                                setStatus('✅ Lokasi terdeteksi. Silakan sesuaikan nama lokasi jika perlu.', 'success');
                            } else {
                                setStatus('Koordinat berhasil diambil, namun nama lokasi tidak ditemukan. Isi nama lokasi manual.', 'warning');
                            }
                        })
                        .catch(function () {
                            setLoadingTombol(false);
                            setStatus('Koordinat berhasil diambil, tapi gagal mencari nama lokasi (cek koneksi internet). Link Maps tetap terisi.', 'warning');
                        });
                },
                function (err) {
                    setLoadingTombol(false);
                    var pesan = 'Gagal mengambil lokasi.';
                    if (err.code === err.PERMISSION_DENIED) {
                        pesan = 'Izin lokasi ditolak. Aktifkan izin lokasi di browser untuk pakai fitur ini, atau isi manual.';
                    } else if (err.code === err.POSITION_UNAVAILABLE) {
                        pesan = 'Lokasi tidak tersedia saat ini. Pastikan GPS aktif.';
                    } else if (err.code === err.TIMEOUT) {
                        pesan = 'Waktu deteksi lokasi habis. Coba lagi.';
                    }
                    setStatus(pesan, 'error');
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });
    }
</script>
</body>
</html>