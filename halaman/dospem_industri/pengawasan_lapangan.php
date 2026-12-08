
<?php
$namaPembimbing = "Budi Santoso";
$namaPerusahaan = "PT Solusi Digital Nusantara";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$mahasiswa = [
    [
        "inisial"=>"NP", "nama"=>"Nadia Prameswari",
        "nim"=>"2307411021", "divisi"=>"Pengembangan Produk",
        "lokasi"=>"Pengembangan aplikasi · Lantai 3",
        "kepatuhan"=>96, "tanggal"=>"5 Nov 2026",
        "progres"=>82, "status"=>"Sesuai rencana",
        "jenis"=>"success", "kehadiran"=>96,
        "catatan"=>"Mahasiswa menunjukkan perkembangan yang baik dalam pengerjaan aplikasi."
    ],
    [
        "inisial"=>"RR", "nama"=>"Rizky Ramadhan",
        "nim"=>"2307411034", "divisi"=>"Infrastruktur TI",
        "lokasi"=>"Teknisi jaringan · Lantai 2",
        "kepatuhan"=>96, "tanggal"=>"6 Nov 2026",
        "progres"=>100, "status"=>"Selesai PKL",
        "jenis"=>"success", "kehadiran"=>96,
        "catatan"=>"Seluruh target pekerjaan telah diselesaikan dengan baik."
    ],
    [
        "inisial"=>"AP", "nama"=>"Alya Putri",
        "nim"=>"2307411008", "divisi"=>"Desain Produk",
        "lokasi"=>"Desain antarmuka · Lantai 3",
        "kepatuhan"=>100, "tanggal"=>"6 Nov 2026",
        "progres"=>100, "status"=>"Selesai PKL",
        "jenis"=>"success", "kehadiran"=>100,
        "catatan"=>"Hasil pekerjaan sesuai dengan target dan standar perusahaan."
    ],
    [
        "inisial"=>"DS", "nama"=>"Dimas Saputra",
        "nim"=>"2307411015", "divisi"=>"Pengembangan Produk",
        "lokasi"=>"Pengembangan aplikasi · Lantai 3",
        "kepatuhan"=>88, "tanggal"=>"5 Nov 2026",
        "progres"=>68, "status"=>"Ada kendala",
        "jenis"=>"warning", "kehadiran"=>80,
        "catatan"=>"Akses basis data uji belum tersedia. Diperlukan koordinasi dengan tim infrastruktur TI."
    ],
    [
        "inisial"=>"SZ", "nama"=>"Salsabila Zahra",
        "nim"=>"2307411042", "divisi"=>"Penjaminan Mutu",
        "lokasi"=>"Pengujian sistem · Lantai 2",
        "kepatuhan"=>97, "tanggal"=>"4 Nov 2026",
        "progres"=>90, "status"=>"Sesuai rencana",
        "jenis"=>"success", "kehadiran"=>97,
        "catatan"=>"Pekerjaan pengujian sistem berjalan sesuai jadwal."
    ],
    [
        "inisial"=>"FM", "nama"=>"Fajar Maulana",
        "nim"=>"2307411019", "divisi"=>"Analitik Data",
        "lokasi"=>"Pengolahan data · Lantai 3",
        "kepatuhan"=>94, "tanggal"=>"5 Nov 2026",
        "progres"=>76, "status"=>"Sesuai rencana",
        "jenis"=>"success", "kehadiran"=>94,
        "catatan"=>"Mahasiswa telah menyelesaikan sebagian besar target pengolahan data."
    ]
];

$selected = $_GET['detail'] ?? '';

$detailMahasiswa = null;

foreach ($mahasiswa as $m) {
    if ($m['nim'] === $selected) {
        $detailMahasiswa = $m;
        break;
    }
}

if (!$detailMahasiswa) {
    $detailMahasiswa = $mahasiswa[3];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengawasan Lapangan | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS DASHBOARD ASLI -->
    <link rel="stylesheet" href="industri.css">

    <!-- CSS PENGAWASAN -->
    <link rel="stylesheet" href="pengawasan.css">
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

            <a class="menu-link active" href="pengawasan_lapangan.php">
                <span class="menu-icon">◎</span>
                <span>Pengawasan Lapangan</span>
            </a>

        </nav>

        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="#">Buka panduan <span>→</span></a>
        </div>

        <a class="help-link" href="#">
            <span>◷</span>
            Pusat bantuan
            <span class="help-arrow">›</span>
        </a>

        <div class="sidebar-profile">
            <div class="avatar avatar-dark">BS</div>

            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>

            <button class="more-button" type="button">···</button>
        </div>

    </aside>


    <!-- MAIN AREA -->
    <main class="main-area">

        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Pengawasan Lapangan</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search"
                    placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">

                <button class="notification" type="button">
                    ♧ <i></i>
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
        <div class="content supervision-content">

            <div class="supervision-heading">

                <div>
                    <h1>Pengawasan Lapangan</h1>
                    <p>
                        Pantau perkembangan, kehadiran, dan permasalahan
                        mahasiswa selama PKL berlangsung.
                    </p>
                </div>

                <button class="export-button" id="exportReport" type="button">
                    ⇩ &nbsp; Unduh laporan
                </button>

            </div>


            <!-- STATISTIK -->
            <section class="stats-grid supervision-stats">

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Mahasiswa aktif</span>
                        <span class="stat-icon">♙</span>
                    </div>
                    <strong class="stat-number">4</strong>
                    <span class="stat-note">2 mahasiswa lainnya selesai PKL</span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Kepatuhan logbook</span>
                        <span class="stat-icon">▤</span>
                    </div>
                    <strong class="stat-number">95,5%</strong>
                    <span class="stat-note">Seluruh 6 mahasiswa binaan</span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Progres mahasiswa aktif</span>
                        <span class="stat-icon">⌁</span>
                    </div>
                    <strong class="stat-number">79%</strong>
                    <span class="stat-note">Rata-rata capaian rencana kerja</span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Kendala terbuka</span>
                        <span class="stat-icon warning-icon">ⓘ</span>
                    </div>
                    <strong class="stat-number">1</strong>
                    <span class="stat-note">Dimas · Akses basis data uji</span>
                </article>

            </section>


            <!-- TABEL PEMANTAUAN -->
            <section class="panel monitoring-panel">

                <div class="section-heading monitoring-heading">

                    <div>
                        <h2>Pemantauan mahasiswa</h2>
                        <p>
                            Lokasi kantor: Jakarta · Jl. Gatot Subroto,
                            Jakarta Selatan
                        </p>
                    </div>

                    <span class="monitoring-date">
                        Diperbarui 6 Nov 2026 · 16.45 WIB
                    </span>

                </div>


                <!-- FILTER -->
                <div class="monitoring-filters">

                    <label class="monitor-search">
                        <span>⌕</span>
                        <input id="searchMonitoring"
                            type="search"
                            placeholder="Cari nama atau NIM mahasiswa...">
                    </label>

                    <select id="filterDivision">
                        <option value="">Semua divisi</option>
                        <option value="Pengembangan Produk">Pengembangan Produk</option>
                        <option value="Infrastruktur TI">Infrastruktur TI</option>
                        <option value="Desain Produk">Desain Produk</option>
                        <option value="Penjaminan Mutu">Penjaminan Mutu</option>
                        <option value="Analitik Data">Analitik Data</option>
                    </select>

                    <select id="filterCondition">
                        <option value="">Semua kondisi</option>
                        <option value="success">Sesuai rencana</option>
                        <option value="warning">Ada kendala</option>
                    </select>

                </div>


                <!-- TABLE -->
                <div class="table-wrap">

                    <table class="monitoring-table">

                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Divisi / lokasi</th>
                                <th>Kehadiran</th>
                                <th>Progres kerja</th>
                                <th>Kondisi</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="monitoringRows">

                        <?php foreach ($mahasiswa as $m): ?>

                            <tr
                                data-name="<?= e(strtolower($m['nama'])) ?>"
                                data-nim="<?= e($m['nim']) ?>"
                                data-division="<?= e($m['divisi']) ?>"
                                data-condition="<?= e($m['jenis']) ?>"
                            >

                                <td>
                                    <div class="student-cell">

                                        <span class="avatar avatar-blue">
                                            <?= e($m['inisial']) ?>
                                        </span>

                                        <span>
                                            <strong><?= e($m['nama']) ?></strong>
                                            <small><?= e($m['nim']) ?></small>
                                        </span>

                                    </div>
                                </td>

                                <td>
                                    <strong class="placement">
                                        <?= e($m['divisi']) ?>
                                    </strong>

                                    <small class="sub-cell">
                                        <?= e($m['lokasi']) ?>
                                    </small>
                                </td>

                                <td>
                                    <strong class="attendance-value">
                                        <?= e($m['kehadiran']) ?>%
                                    </strong>
                                    <small class="sub-cell">
                                        s.d. <?= e($m['tanggal']) ?>
                                    </small>
                                </td>

                                <td>
                                    <div class="progress-label">
                                        <?= e($m['progres']) ?>% selesai
                                    </div>

                                    <div class="progress-track">
                                        <span style="width:<?= (int)$m['progres'] ?>%"></span>
                                    </div>
                                </td>

                                <td>
                                    <span class="status-pill <?= e($m['jenis']) ?>">
                                        <?= e($m['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="detail-link detail-button"
                                        data-nim="<?= e($m['nim']) ?>">
                                        <?= $m['jenis'] === 'warning' ? 'Ditinjau →' : 'Lihat detail' ?>
                                    </button>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <footer class="page-footer">
                © SIMPKL · Sistem Informasi Manajemen PKL
                <span>Politeknik Negeri Jakarta © 2026</span>
            </footer>

        </div>

    </main>

</div>


<!-- MODAL DETAIL PENGAWASAN -->
<div class="supervision-modal" id="supervisionModal">

    <div class="modal-backdrop" id="modalBackdrop"></div>

    <div class="modal-container">

        <!-- PANEL KIRI -->
        <section class="modal-card inspection-card">

            <div class="modal-heading">
                <div>
                    <h2>Tinjauan lapangan · <span id="detailStudentName">Dimas Saputra</span></h2>
                    <p id="detailDivision">
                        Pengembangan Produk · Pengawasan langsung
                    </p>
                </div>

                <button class="close-modal" type="button">×</button>
            </div>


            <div class="inspection-meta">
                <span class="issue-tag">Perlu tindak lanjut</span>
                <small id="detailPeriod">Minggu ke-4 · 2–6 Nov 2026</small>
            </div>


            <div class="inspection-item">

                <span class="inspection-icon blue">▤</span>

                <div>
                    <strong>Kegiatan saat ini</strong>
                    <p id="detailActivity">
                        Menyusun kebutuhan dan dokumentasi API
                        pengembangan aplikasi.
                    </p>
                </div>

            </div>


            <div class="inspection-alert">

                <span class="inspection-icon amber">ⓘ</span>

                <div>
                    <strong id="detailProblemTitle">
                        Akses basis data uji belum tersedia
                    </strong>

                    <p id="detailProblem">
                        Diperlukan koordinasi dengan tim infrastruktur TI
                        agar mahasiswa dapat melanjutkan pengujian aplikasi.
                    </p>

                    <small>Prioritas: sedang · Perlu koordinasi</small>
                </div>

            </div>


            <div class="inspection-item">

                <span class="inspection-icon gray">▧</span>

                <div>
                    <strong>Catatan kehadiran</strong>
                    <p>
                        Log kehadiran mahasiswa tercatat
                        <strong id="detailAttendance">80%</strong>.
                        Perlu pemantauan lebih lanjut agar capaian
                        tetap sesuai target.
                    </p>
                </div>

            </div>


            <div class="inspection-bottom">
                <span id="detailNim">Catatan tinjauan · 2307411015</span>

                <button type="button" class="text-action close-text">
                    Keluar →
                </button>
            </div>

        </section>


        <!-- PANEL KANAN -->
        <section class="modal-card followup-card">

            <div class="modal-heading">
                <div>
                    <h2>Rencana tindak lanjut</h2>
                    <p>Rekomendasi penyelesaian masalah dan tindak lanjut.</p>
                </div>
            </div>


            <form id="followupForm">

                <input type="hidden" id="followupNim" name="nim">

                <div class="form-group">
                    <label>Tindakan pembimbing *</label>

                    <textarea
                        id="actionDescription"
                        name="tindakan"
                        rows="4"
                        required>Koordinasikan pemberian akses basis data uji dengan tim infrastruktur TI. Jadwalkan pendampingan pengujian setelah akses aktif.</textarea>
                </div>


                <div class="followup-grid">

                    <div class="form-group">
                        <label>Penanggung jawab</label>

                        <select name="penanggung_jawab" id="responsible">
                            <option>Budi Santoso</option>
                            <option>Tim Infrastruktur TI</option>
                            <option>Mahasiswa</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tenggat</label>

                        <input
                            type="date"
                            id="deadline"
                            name="tenggat"
                            value="2026-11-06"
                        >
                    </div>

                </div>


                <div class="form-group">
                    <label>Status tindak lanjut</label>

                    <select name="status" id="followupStatus">
                        <option value="Dalam penanganan">Dalam penanganan</option>
                        <option value="Menunggu koordinasi">Menunggu koordinasi</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>


                <label class="send-note">
                    <input type="checkbox" id="sendNote" checked>
                    <span>
                        Kirim catatan tindak lanjut kepada mahasiswa.
                    </span>
                </label>


                <div class="followup-footer">

                    <button type="button" class="text-action" id="historyButton">
                        Riwayat catatan
                    </button>

                    <button type="submit" class="save-followup">
                        ▣ &nbsp; Simpan tindak lanjut
                    </button>

                </div>

            </form>

        </section>

    </div>

</div>


<!-- RIWAYAT -->
<div class="history-modal" id="historyModal">

    <div class="history-box">
        <button type="button" class="close-history">×</button>

        <h2>Riwayat catatan</h2>
        <p>Catatan pengawasan mahasiswa.</p>

        <div class="history-entry">
            <strong>6 November 2026</strong>
            <p>Pengawasan dilakukan. Akses basis data uji masih perlu dikoordinasikan.</p>
            <small>Budi Santoso · Pembimbing industri</small>
        </div>

        <div class="history-entry">
            <strong>4 November 2026</strong>
            <p>Mahasiswa melaporkan kendala akses lingkungan pengujian.</p>
            <small>Dimas Saputra · Mahasiswa</small>
        </div>
    </div>

</div>


<script src="pengawasan.js"></script>

</body>
</html>
