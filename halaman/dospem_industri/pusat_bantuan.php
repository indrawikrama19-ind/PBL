
<?php
session_start();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "dospem_industri") {
    header("Location: ../login.php");
    exit;
}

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
    <title>Pusat Bantuan | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="pusat_bantuan.css">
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
        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="panduan_pembimbing.php">Buka panduan →</a>
        </div>

        <!-- PUSAT BANTUAN -->
        <a class="help-link help-link-active" href="pusat_bantuan.php">
            <span>◷</span>
            Pusat bantuan
            <span class="help-arrow">›</span>
        </a>

        <!-- PROFIL -->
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

    <!-- MAIN -->
    <main class="main-area">

        <!-- HEADER -->
        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Pusat Bantuan</strong>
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

        <!-- KONTEN -->
        <div class="content help-content">

            <!-- JUDUL -->
            <section class="help-hero">
                <div class="help-hero-text">
                    <span class="help-eyebrow">SIMPKL SUPPORT CENTER</span>
                    <h1>Pusat Bantuan</h1>
                    <p>
                        Temukan informasi dan solusi untuk membantu Anda
                        menggunakan sistem SIMPKL sebagai pembimbing industri.
                    </p>
                </div>

                <div class="help-hero-icon">?</div>
            </section>

            <!-- PENGANTAR -->
            <section class="help-welcome">
                <div class="welcome-icon">ⓘ</div>
                <div>
                    <strong>Ada yang bisa kami bantu?</strong>
                    <p>
                        Pilih topik bantuan di bawah ini untuk mengetahui
                        langkah penggunaan fitur dan solusi atas kendala
                        yang mungkin Anda temui.
                    </p>
                </div>
            </section>

            <!-- KATEGORI BANTUAN -->
            <section class="help-section">

                <div class="help-section-heading">
                    <h2>Bantuan berdasarkan fitur</h2>
                    <p>Pilih fitur yang ingin Anda pelajari.</p>
                </div>

                <div class="help-category-grid">

                    <a href="verifikasi_logbook.php" class="help-category">
                        <span class="category-icon">▤</span>
                        <strong>Verifikasi Logbook</strong>
                        <p>Bantuan memeriksa dan memberikan persetujuan catatan harian mahasiswa.</p>
                        <span class="category-link">Buka fitur →</span>
                    </a>

                    <a href="penilaian_industri.php" class="help-category">
                        <span class="category-icon">▧</span>
                        <strong>Penilaian Industri</strong>
                        <p>Informasi mengenai proses evaluasi dan penilaian mahasiswa PKL.</p>
                        <span class="category-link">Buka fitur →</span>
                    </a>

                    <a href="validasi_bimbingan.php" class="help-category">
                        <span class="category-icon">▢</span>
                        <strong>Validasi Bimbingan</strong>
                        <p>Bantuan memeriksa, memvalidasi, atau menolak catatan pertemuan.</p>
                        <span class="category-link">Buka fitur →</span>
                    </a>

                    <a href="sertifikat_pkl.php" class="help-category">
                        <span class="category-icon">♧</span>
                        <strong>Sertifikat PKL</strong>
                        <p>Informasi akses fitur pengelolaan sertifikat mahasiswa.</p>
                        <span class="category-link">Buka fitur →</span>
                    </a>

                    <a href="pengawasan_lapangan.php" class="help-category">
                        <span class="category-icon">◎</span>
                        <strong>Pengawasan Lapangan</strong>
                        <p>Bantuan mengakses fitur pemantauan kegiatan PKL mahasiswa.</p>
                        <span class="category-link">Buka fitur →</span>
                    </a>

                    <a href="panduan_pembimbing.php" class="help-category">
                        <span class="category-icon">▣</span>
                        <strong>Panduan Pembimbing</strong>
                        <p>Lihat alur pendampingan PKL dan petunjuk penggunaan sistem.</p>
                        <span class="category-link">Buka panduan →</span>
                    </a>

                </div>
            </section>

            <!-- FAQ -->
            <section class="faq-panel">

                <div class="help-section-heading">
                    <h2>Pertanyaan yang sering diajukan</h2>
                    <p>Beberapa pertanyaan umum seputar penggunaan SIMPKL.</p>
                </div>

                <div class="faq-list">

                    <details class="faq-item">
                        <summary>
                            Bagaimana cara memeriksa logbook mahasiswa?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                Buka menu Verifikasi Logbook, kemudian periksa
                                daftar catatan harian mahasiswa. Pilih catatan
                                yang ingin diperiksa untuk melihat detail
                                aktivitas dan memberikan tindak lanjut sesuai
                                hasil pemeriksaan.
                            </p>
                        </div>
                    </details>

                    <details class="faq-item">
                        <summary>
                            Apa arti status Menunggu, Disetujui, dan Perlu Revisi?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                <strong>Menunggu</strong> berarti catatan
                                belum selesai diperiksa.
                            </p>
                            <p>
                                <strong>Disetujui</strong> berarti catatan
                                telah mendapatkan persetujuan pembimbing.
                            </p>
                            <p>
                                <strong>Perlu Revisi</strong> berarti
                                mahasiswa perlu memperbaiki catatannya.
                            </p>
                        </div>
                    </details>

                    <details class="faq-item">
                        <summary>
                            Bagaimana cara memvalidasi pertemuan bimbingan?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                Masuk ke menu Validasi Bimbingan, pilih
                                pertemuan yang masih menunggu, lalu periksa
                                tanggal, topik, metode, dan catatan mahasiswa.
                                Isi catatan validasi pembimbing dan pilih
                                Validasi Pertemuan jika sesuai atau Tolak
                                Pertemuan jika tidak sesuai.
                            </p>
                        </div>
                    </details>

                    <details class="faq-item">
                        <summary>
                            Mengapa pertemuan bimbingan belum terhitung?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                Periksa status validasi pertemuan tersebut.
                                Pertemuan yang masih menunggu pemeriksaan
                                belum termasuk dalam jumlah pertemuan yang
                                tervalidasi.
                            </p>
                        </div>
                    </details>

                    <details class="faq-item">
                        <summary>
                            Apa yang harus dilakukan jika data mahasiswa tidak muncul?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                Periksa kembali halaman dan daftar mahasiswa
                                yang tersedia. Jika data tetap tidak muncul,
                                hubungi administrator atau pengelola SIMPKL
                                untuk pemeriksaan lebih lanjut.
                            </p>
                        </div>
                    </details>

                    <details class="faq-item">
                        <summary>
                            Apa yang harus dilakukan jika halaman mengalami kendala?
                            <span class="faq-arrow">⌄</span>
                        </summary>
                        <div class="faq-answer">
                            <p>
                                Coba muat ulang halaman. Jika kendala masih
                                terjadi, catat nama halaman, pesan kesalahan,
                                dan tindakan yang dilakukan sebelum kendala
                                muncul. Informasi tersebut dapat membantu
                                administrator melakukan pemeriksaan.
                            </p>
                        </div>
                    </details>

                </div>
            </section>

            <!-- BANTUAN LANJUTAN -->
            <section class="help-contact">
                <div class="contact-icon">✉</div>

                <div class="contact-text">
                    <strong>Masih mengalami kendala?</strong>
                    <p>
                        Jika informasi di halaman ini belum menyelesaikan
                        masalah, hubungi administrator atau pengelola
                        SIMPKL dengan menyertakan detail kendala yang dialami.
                    </p>
                </div>

                <span class="contact-label">Bantuan administrator</span>
            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

</body>
</html>
