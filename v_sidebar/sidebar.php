<?php
// Deteksi halaman aktif untuk highlight menu
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<button id="sidebarToggle" class="sidebar-toggle" aria-label="Buka menu navigasi" aria-expanded="false">
    <span></span><span></span><span></span>
</button>

<div id="sidebarOverlay" class="sidebar-overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="sidebar-logo">📍</span>
        <div class="sidebar-brand-text">
            <div class="sidebar-title">Kunjungan</div>
            <div class="sidebar-subtitle">Lapangan</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="index.php" class="sidebar-link <?php echo $halaman_aktif === 'index.php' ? 'active' : ''; ?>">
            <span class="sidebar-icon">📝</span>
            <span>Form Kunjungan</span>
        </a>
        <a href="visit_history.php" class="sidebar-link <?php echo $halaman_aktif === 'visit_history.php' ? 'active' : ''; ?>">
            <span class="sidebar-icon">🕓</span>
            <span>Riwayat Hari Ini</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <?php echo date('d M Y'); ?>
    </div>
</aside>

<script>
    (function () {
        var toggle  = document.getElementById('sidebarToggle');
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');

        function bukaSidebar() {
            sidebar.classList.add('open');
            overlay.classList.add('show');
            toggle.classList.add('active');
            toggle.setAttribute('aria-expanded', 'true');
        }
        function tutupSidebar() {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
            toggle.classList.remove('active');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('open')) {
                tutupSidebar();
            } else {
                bukaSidebar();
            }
        });
        overlay.addEventListener('click', tutupSidebar);

        // Tutup sidebar otomatis saat memilih menu (khusus tampilan mobile)
        var semuaLink = sidebar.querySelectorAll('.sidebar-link');
        semuaLink.forEach(function (link) {
            link.addEventListener('click', tutupSidebar);
        });
    })();
</script>