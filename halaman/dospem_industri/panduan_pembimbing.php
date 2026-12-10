
<?php
session_start();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Autentikasi pembimbing industri
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "dospem_industri") {
    header("Location: ../login.php");
    exit;
}

// Data session
$sessionUser    = $_SESSION["user"];
$namaPembimbing = $sessionUser["nama"] ?? "Pembimbing Industri";
$namaPerusahaan = $sessionUser["nama_perusahaan"] ?? "Perusahaan Mitra";
$inisial        = $sessionUser["inisial"] ?? "PI";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Pembimbing | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS utama yang sama dengan halaman Verifikasi Logbook -->
    <link rel="stylesheet" href="industri.css">

    <!-- CSS khusus halaman panduan -->
    <link rel="stylesheet" href="panduan_pembimbing.css">
</head>

<body>
<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a class="brand" href="dashboard_dospem_industri.php">
            <span class="brand-name">simpkl<span>.</span></span>
            <span class="brand-caption">POLITEKNIK NEGERI JAKARTA</span>
        </a>

        <div class="period">
            <span class="side-eyebrow">PERIODE AKTIF</span>
            <strong>2026 / 2027 - Ganjil</strong>
        </div>

        <div class="side-eyebrow menu-heading">MENU INDUSTRI</div>

        <nav class="side-menu">
            <a class="menu-link" href="dashboard_dospem_industri.php">
                <span class="menu-icon">📊</span>
                <span>Ringkasan</span>
            </a>

            <a class="menu-link" href="verifikasi_logbook.php">
                <span class="menu-icon">✅</span>
                <span>Verifikasi Logbook</span>
            </a>

            <a class="menu-link" href="penilaian_industri.php">
                <span class="menu-icon">📈</span>
                <span>Penilaian Industri</span>
            </a>

            <a class="menu-link" href="validasi_bimbingan.php">
                <span class="menu-icon">💬</span>
                <span>Validasi Bimbingan</span>
            </a>

            <a class="menu-link" href="sertifikat_pkl.php">
                <span class="menu-icon">📓</span>
                <span>Sertifikat PKL</span>
            </a>

            <a class="menu-link" href="pengawasan_lapangan.php">
                <span class="menu-icon">📋</span>
                <span>Pengawasan Lapangan</span>
            </a>
        </nav>
        <!-- KARTU PANDUAN -->
        <div class="guide-card guide-card-active">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="panduan_pembimbing.php">Buka panduan →</a>
        </div>

        <a class="help-link" href="pusat_bantuan.php">
            <span>◷</span>
            Pusat bantuan
            <span class="help-arrow">›</span>
        </a>

        <!-- PROFIL SIDEBAR -->
        <div class="sidebar-profile">
            <div class="avatar avatar-dark"><?= e($inisial) ?></div>

            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>
            
            <a href="../logout.php" class=".logout-button" title="Logout">
            <span>Logout</span>
        </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <!-- HEADER ATAS -->
        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Panduan Pembimbing</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧<i></i></button>

                <div class="user-menu">
                    <span class="avatar avatar-dark"><?= e($inisial) ?></span>

                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>
                </div>
            </div>

        </header>

        <!-- ISI HALAMAN PANDUAN -->
        <div class="content guide-content">

            <section class="guide-page-heading">
                <div>
                    <div class="guide-eyebrow">PUSAT INFORMASI</div>
                    <h1>Panduan Pembimbing Industri</h1>
                    <p>
                        Panduan penggunaan SIMPKL untuk membantu pembimbing
                        industri dalam memantau, memverifikasi, dan mengevaluasi
                        kegiatan Praktik Kerja Lapangan mahasiswa di
                        <?= e($namaPerusahaan) ?>.
                    </p>
                </div>

                <div class="guide-heading-icon">▣</div>
            </section>

            <!-- PENGANTAR -->
            <section class="guide-intro">
                <div class="guide-info-icon">ⓘ</div>
                <div>
                    <strong>Selamat datang di Panduan Pembimbing Industri</strong>
                    <p>
                        Halaman ini berisi petunjuk penggunaan setiap fitur
                        yang tersedia pada dashboard pembimbing industri.
                        Ikuti tahapan berikut untuk membantu proses
                        pendampingan mahasiswa selama PKL.
                    </p>
                </div>
            </section>

            <!-- ALUR PENDAMPINGAN -->
            <section class="guide-panel">

                <div class="guide-panel-heading">
                    <div>
                        <h2>Alur Pendampingan PKL</h2>
                        <p>
                            Berikut tahapan yang dapat dilakukan oleh
                            pembimbing industri melalui sistem SIMPKL.
                        </p>
                    </div>
                    <span class="guide-total">5 Tahapan</span>
                </div>

                <!-- TAHAP 1 -->
                <article class="guide-step">
                    <div class="step-number">01</div>

                    <div class="step-content">
                        <span class="step-label">TAHAP 1</span>
                        <h3>Verifikasi Logbook</h3>

                        <p>
                            Pembimbing industri melakukan pemeriksaan
                            terhadap catatan kegiatan harian yang telah
                            diisi oleh mahasiswa selama menjalani PKL.
                        </p>

                        <ul>
                            <li>Buka menu Verifikasi Logbook.</li>
                            <li>Periksa aktivitas harian dan tanggal catatan mahasiswa.</li>
                            <li>Periksa isi kegiatan serta catatan yang diberikan.</li>
                            <li>Berikan persetujuan atau minta mahasiswa melakukan revisi sesuai hasil pemeriksaan.</li>
                        </ul>

                        <a href="verifikasi_logbook.php" class="guide-action">
                            Buka Verifikasi Logbook <span>→</span>
                        </a>
                    </div>
                </article>

                <!-- TAHAP 2 -->
                <article class="guide-step">
                    <div class="step-number">02</div>

                    <div class="step-content">
                        <span class="step-label">TAHAP 2</span>
                        <h3>Penilaian Industri</h3>

                        <p>
                            Pembimbing industri melakukan evaluasi terhadap
                            kinerja mahasiswa berdasarkan pelaksanaan
                            kegiatan PKL di perusahaan.
                        </p>

                        <ul>
                            <li>Buka menu Penilaian Industri.</li>
                            <li>Pilih mahasiswa yang akan dinilai.</li>
                            <li>Isi komponen penilaian berdasarkan hasil pengamatan.</li>
                            <li>Periksa kembali hasil penilaian sebelum menyimpannya.</li>
                        </ul>

                        <a href="penilaian_industri.php" class="guide-action">
                            Buka Penilaian Industri <span>→</span>
                        </a>
                    </div>
                </article>

                <!-- TAHAP 3 -->
                <article class="guide-step">
                    <div class="step-number">03</div>

                    <div class="step-content">
                        <span class="step-label">TAHAP 3</span>
                        <h3>Validasi Bimbingan</h3>

                        <p>
                            Pembimbing industri memeriksa riwayat pertemuan
                            bimbingan yang telah dicatat oleh mahasiswa
                            untuk memastikan kegiatan bimbingan benar-benar
                            dilaksanakan.
                        </p>

                        <ul>
                            <li>Buka menu Validasi Bimbingan.</li>
                            <li>Periksa daftar riwayat pertemuan mahasiswa.</li>
                            <li>Pilih pertemuan yang masih menunggu validasi.</li>
                            <li>Periksa tanggal, topik, metode, dan catatan pertemuan.</li>
                            <li>Isi catatan validasi pembimbing.</li>
                            <li>Pilih Validasi Pertemuan atau Tolak Pertemuan sesuai hasil pemeriksaan.</li>
                        </ul>

                        <div class="guide-note">
                            <strong>Catatan:</strong>
                            Validasi pertemuan digunakan untuk memastikan
                            kegiatan bimbingan industri benar-benar
                            terlaksana dan dapat dihitung dalam rekap
                            mahasiswa.
                        </div>

                        <a href="validasi_bimbingan.php" class="guide-action">
                            Buka Validasi Bimbingan <span>→</span>
                        </a>
                    </div>
                </article>

                <!-- TAHAP 4 -->
                <article class="guide-step">
                    <div class="step-number">04</div>

                    <div class="step-content">
                        <span class="step-label">TAHAP 4</span>
                        <h3>Sertifikat PKL</h3>

                        <p>
                            Menu Sertifikat PKL digunakan untuk mengakses
                            proses pengelolaan sertifikat mahasiswa
                            berdasarkan fasilitas yang tersedia pada sistem.
                        </p>

                        <a href="sertifikat_pkl.php" class="guide-action">
                            Buka Sertifikat PKL <span>→</span>
                        </a>
                    </div>
                </article>

                <!-- TAHAP 5 -->
                <article class="guide-step">
                    <div class="step-number">05</div>

                    <div class="step-content">
                        <span class="step-label">TAHAP 5</span>
                        <h3>Pengawasan Lapangan</h3>

                        <p>
                            Menu Pengawasan Lapangan digunakan untuk
                            membantu pembimbing industri memantau
                            perkembangan dan pelaksanaan kegiatan PKL
                            mahasiswa di perusahaan.
                        </p>

                        <a href="pengawasan_lapangan.php" class="guide-action">
                            Buka Pengawasan Lapangan <span>→</span>
                        </a>
                    </div>
                </article>

            </section>

            <!-- INFORMASI TAMBAHAN -->
            <section class="guide-reminder">
                <div class="reminder-icon">ⓘ</div>

                <div>
                    <strong>Informasi untuk Pembimbing Industri</strong>
                    <p>
                        Pastikan setiap pemeriksaan, persetujuan,
                        penolakan, dan penilaian dilakukan berdasarkan
                        aktivitas mahasiswa yang sebenarnya. Periksa
                        kembali informasi sebelum menyimpan perubahan
                        pada sistem.
                    </p>
                </div>
            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

</body>
</html>
