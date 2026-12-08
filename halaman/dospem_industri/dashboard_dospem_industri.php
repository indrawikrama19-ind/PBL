<?php
// Dashboard Dosen Pembimbing Industri
// Data sementara menggunakan data dummy.

$namaPembimbing = "Budi Santoso";
$namaPerusahaan = "PT Solusi Digital Nusantara";

$statistik = [
    [
        "label" => "Mahasiswa aktif",
        "nilai" => "6",
        "catatan" => "4 aktif · 2 selesai PKL",
        "ikon" => "♙"
    ],
    [
        "label" => "Logbook menunggu",
        "nilai" => "12",
        "catatan" => "Dari 4 mahasiswa aktif",
        "ikon" => "▤"
    ],
    [
        "label" => "Bimbingan belum memenuhi",
        "nilai" => "3 / 6",
        "catatan" => "Kuota minimal 10 kali",
        "ikon" => "▢"
    ],
    [
        "label" => "Sertifikat diterbitkan",
        "nilai" => "2 / 6",
        "catatan" => "Untuk mahasiswa selesai PKL",
        "ikon" => "♧"
    ]
];

$prioritas = [
    [
        "ikon" => "▤",
        "judul" => "12 logbook perlu diperiksa",
        "deskripsi" => "Catatan 2–5 November belum diverifikasi.",
        "aksi" => "Periksa logbook",
        "url" => "verifikasi_logbook.php"
    ],
    [
        "ikon" => "▢",
        "judul" => "2 pertemuan Nadia menunggu",
        "deskripsi" => "Validasi agar rekap bimbingan diperbarui.",
        "aksi" => "Tinjau bimbingan",
        "url" => "validasi_bimbingan.php"
    ],
    [
        "ikon" => "ⓘ",
        "judul" => "Kendala akses layanan Dimas",
        "deskripsi" => "Akses basis data uji belum tersedia.",
        "aksi" => "Tindak lanjuti",
        "url" => "pengawasan_lapangan.php"
    ]
];

$mahasiswa = [
    [
        "inisial" => "NP",
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "penempatan" => "Pengembangan Produk",
        "lokasi" => "Kantor Jakarta · Lantai 3",
        "progres" => 82,
        "bimbingan" => "8 / 10 kali",
        "status_bimbingan" => "Belum memenuhi",
        "status" => "Sesuai rencana",
        "jenis_status" => "success"
    ],
    [
        "inisial" => "DS",
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "penempatan" => "Pengembangan Produk",
        "lokasi" => "Kantor Jakarta · Lantai 3",
        "progres" => 68,
        "bimbingan" => "6 / 10 kali",
        "status_bimbingan" => "Belum memenuhi",
        "status" => "Ada kendala",
        "jenis_status" => "warning"
    ],
    [
        "inisial" => "SZ",
        "nama" => "Salsabila Zahra",
        "nim" => "2307411042",
        "penempatan" => "Penjaminan Mutu",
        "lokasi" => "Kantor Jakarta · Lantai 3",
        "progres" => 90,
        "bimbingan" => "10 / 10 kali",
        "status_bimbingan" => "Memenuhi",
        "status" => "Sesuai rencana",
        "jenis_status" => "success"
    ],
    [
        "inisial" => "FM",
        "nama" => "Fajar Maulana",
        "nim" => "2307411019",
        "penempatan" => "Analitik Data",
        "lokasi" => "Kantor Jakarta · Lantai 3",
        "progres" => 76,
        "bimbingan" => "9 / 10 kali",
        "status_bimbingan" => "Belum memenuhi",
        "status" => "Sesuai rencana",
        "jenis_status" => "success"
    ]
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Industri | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

   <link rel="stylesheet" href="industri.css">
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

        <div class="side-eyebrow menu-heading">
            MENU INDUSTRI
        </div>

        <nav class="side-menu">

            <a class="menu-link active" href="dashboard_dospem_industri.php">
                <span class="menu-icon">▦</span>
                <span>Ringkasan</span>
            </a>

            <a class="menu-link" href="verifikasi_logbook.php">
                <span class="menu-icon">▤</span>
                <span>Verifikasi Logbook</span>
            </a>

            <a class="menu-link" href="penilaian_industri.php">
                <span class="menu-icon">▧</span>
                <span>Penilaian Industri</span>
            </a>

            <a class="menu-link" href="validasi_bimbingan.php">
                <span class="menu-icon">▢</span>
                <span>Validasi Bimbingan</span>
            </a>

            <a class="menu-link" href="sertifikat_pkl.php">
                <span class="menu-icon">♧</span>
                <span>Sertifikat PKL</span>
            </a>

            <a class="menu-link" href="pengawasan_lapangan.php">
                <span class="menu-icon">◎</span>
                <span>Pengawasan Lapangan</span>
            </a>

        </nav>

        <!-- PANDUAN -->
        <div class="guide-card">
            <div class="guide-icon">▣</div>

            <strong>Panduan pembimbing</strong>

            <p>
                Kelola pendampingan PKL dengan lebih mudah.
            </p>

            <a href="#">
                Buka panduan <span>→</span>
            </a>
        </div>

        <a class="help-link" href="#">
            <span>◷</span>
            Pusat bantuan
            <span class="help-arrow">›</span>
        </a>

        <!-- PROFILE SIDEBAR -->
        <div class="sidebar-profile">

            <div class="avatar avatar-dark">BS</div>

            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>

            <button class="more-button" type="button">
                ···
            </button>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-area">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Ringkasan</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>

                <input
                    type="search"
                    placeholder="Cari mahasiswa, mitra, atau kegiatan..."
                >

                <kbd>/</kbd>
            </label>

            <div class="top-actions">

                <button class="notification" type="button">
                    ♧
                    <i></i>
                </button>

                <button class="user-menu" type="button">

                    <span class="avatar avatar-dark">BS</span>

                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>

                    <span class="chevron">⌄</span>

                </button>

            </div>

        </header>


        <!-- CONTENT -->
        <div class="content">

            <!-- WELCOME BANNER -->
            <section class="welcome-banner">

                <div>
                    <h1>Selamat datang, Pak Budi!</h1>

                    <p>
                        Berikut ringkasan pendampingan PKL di
                        <?= e($namaPerusahaan) ?>.
                    </p>
                </div>

                <a class="button button-white" href="pengawasan_lapangan.php">
                    <span>↗</span>
                    Lihat pengawasan
                </a>

            </section>


            <!-- STATISTICS -->
            <section class="stats-grid">

                <?php foreach ($statistik as $item): ?>

                    <article class="stat-card">

                        <div class="stat-top">
                            <span><?= e($item["label"]) ?></span>

                            <span class="stat-icon">
                                <?= e($item["ikon"]) ?>
                            </span>
                        </div>

                        <strong class="stat-number">
                            <?= e($item["nilai"]) ?>
                        </strong>

                        <span class="stat-note">
                            <?= e($item["catatan"]) ?>
                        </span>

                    </article>

                <?php endforeach; ?>

            </section>


            <!-- PRIORITY ACTION -->
            <section class="panel priority-panel">

                <div class="section-heading">

                    <div>
                        <h2>Prioritas tindakan</h2>

                        <p>
                            Selesaikan pemeriksaan yang membutuhkan perhatian Anda.
                        </p>
                    </div>

                    <span class="priority-count">
                        3 prioritas
                    </span>

                </div>


                <div class="priority-grid">

                    <?php foreach ($prioritas as $item): ?>

                        <article class="priority-item">

                            <span class="priority-icon">
                                <?= e($item["ikon"]) ?>
                            </span>

                            <h3>
                                <?= e($item["judul"]) ?>
                            </h3>

                            <p>
                                <?= e($item["deskripsi"]) ?>
                            </p>

                            <a href="<?= e($item["url"]) ?>">
                                <?= e($item["aksi"]) ?>
                                <span>→</span>
                            </a>

                        </article>

                    <?php endforeach; ?>

                </div>

            </section>


            <!-- ACTIVE STUDENTS -->
            <section class="panel students-panel">

                <div class="section-heading students-heading">

                    <div>
                        <h2>Mahasiswa PKL aktif</h2>

                        <p>
                            Perkembangan terakhir mahasiswa yang sedang menjalani PKL.
                        </p>
                    </div>

                    <a class="text-link" href="mahasiswa_aktif.php">
                        Lihat semua mahasiswa <span>→</span>
                    </a>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Penempatan</th>
                                <th>Progres PKL</th>
                                <th>Bimbingan industri</th>
                                <th>Kondisi</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($mahasiswa as $m): ?>

                            <tr>

                                <td>
                                    <div class="student-cell">

                                        <span class="avatar avatar-blue">
                                            <?= e($m["inisial"]) ?>
                                        </span>

                                        <span>
                                            <strong><?= e($m["nama"]) ?></strong>
                                            <small><?= e($m["nim"]) ?></small>
                                        </span>

                                    </div>
                                </td>


                                <td>
                                    <strong class="placement">
                                        <?= e($m["penempatan"]) ?>
                                    </strong>

                                    <small class="sub-cell">
                                        <?= e($m["lokasi"]) ?>
                                    </small>
                                </td>


                                <td>

                                    <div class="progress-label">
                                        <?= e($m["progres"]) ?>% selesai
                                    </div>

                                    <div class="progress-track">
                                        <span style="width: <?= (int)$m["progres"] ?>%"></span>
                                    </div>

                                </td>


                                <td>

                                    <strong class="meeting-count">
                                        <?= e($m["bimbingan"]) ?>
                                    </strong>

                                    <small class="sub-cell <?= $m["status_bimbingan"] === "Memenuhi" ? "green-text" : "amber-text" ?>">
                                        <?= e($m["status_bimbingan"]) ?>
                                    </small>

                                </td>


                                <td>
                                    <span class="status-pill <?= e($m["jenis_status"]) ?>">
                                        <?= e($m["status"]) ?>
                                    </span>
                                </td>


                                <td>
                                    <a class="detail-link" href="detail_mahasiswa.php">
                                        Detail
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


                <!-- FOOTER NOTICE -->
                <div class="table-footer">

                    <span class="footer-check">✓</span>

                    <span>
                        Rizky Ramadhan dan Alya Putri telah menyelesaikan PKL.
                        Sertifikat sudah tersedia.
                    </span>

                    <a href="sertifikat_pkl.php">
                        Lihat sertifikat <b>→</b>
                    </a>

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
