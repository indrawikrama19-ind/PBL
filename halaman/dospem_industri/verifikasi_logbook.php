
<?php
$logbooks = [
    [
        "id" => 1,
        "inisial" => "NP",
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "tanggal" => "5 Nov 2026",
        "waktu" => "Dikirim 16.10 WIB",
        "kegiatan" => "Integrasi halaman dasbor",
        "deskripsi" => "Integrasi API dan uji tampilan responsif",
        "status" => "Menunggu",
        "status_class" => "waiting",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Integrasi sudah sesuai kebutuhan. Lengkapi dokumentasi dengan contoh kondisi data kosong agar mudah ditinjau tim."
    ],
    [
        "id" => 2,
        "inisial" => "DS",
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "tanggal" => "5 Nov 2026",
        "waktu" => "Dikirim 16.05 WIB",
        "kegiatan" => "Pengujian layanan autentikasi",
        "deskripsi" => "Penyusunan skenario uji dan dokumentasi",
        "status" => "Menunggu",
        "status_class" => "waiting",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Mohon lampirkan hasil pengujian autentikasi."
    ],
    [
        "id" => 3,
        "inisial" => "SZ",
        "nama" => "Salsabila Zahra",
        "nim" => "2307411042",
        "tanggal" => "4 Nov 2026",
        "waktu" => "Dikirim 15.00 WIB",
        "kegiatan" => "Uji regresi modul pengguna",
        "deskripsi" => "Pemeriksaan 24 skenario pengujian",
        "status" => "Disetujui",
        "status_class" => "approved",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Hasil pengujian sudah lengkap."
    ],
    [
        "id" => 4,
        "inisial" => "FM",
        "nama" => "Fajar Maulana",
        "nim" => "2307411019",
        "tanggal" => "4 Nov 2026",
        "waktu" => "Dikirim 16.45 WIB",
        "kegiatan" => "Pembersihan data transaksi",
        "deskripsi" => "Perbaikan duplikasi data dan transaksi",
        "status" => "Perlu revisi",
        "status_class" => "revision",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Mohon lengkapi bukti hasil pengolahan data."
    ],
    [
        "id" => 5,
        "inisial" => "NP",
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "tanggal" => "4 Nov 2026",
        "waktu" => "Dikirim 16.45 WIB",
        "kegiatan" => "Penyempurnaan komponen tabel",
        "deskripsi" => "Implementasi filter dan paginasi data",
        "status" => "Menunggu",
        "status_class" => "waiting",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Periksa hasil implementasi filter."
    ],
    [
        "id" => 6,
        "inisial" => "DS",
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "tanggal" => "3 Nov 2026",
        "waktu" => "Dikirim 15.30 WIB",
        "kegiatan" => "Dokumentasi layanan pengguna",
        "deskripsi" => "Pembaruan kontrak API dan contoh respons",
        "status" => "Disetujui",
        "status_class" => "approved",
        "program" => "D4 Teknik Informatika",
        "jam" => "08.00–17.00 WIB",
        "lokasi" => "Kantor Jakarta",
        "catatan" => "Dokumentasi sudah sesuai."
    ]
];

$total = count($logbooks);
$menunggu = count(array_filter($logbooks, fn($item) => $item["status"] === "Menunggu"));
$disetujui = count(array_filter($logbooks, fn($item) => $item["status"] === "Disetujui"));
$revisi = count(array_filter($logbooks, fn($item) => $item["status"] === "Perlu revisi"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Logbook | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="logbook.css">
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

            <a class="menu-link active" href="verifikasi_logbook.php">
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

        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="#">Buka panduan →</a>
        </div>

        <a class="help-link" href="#">
            <span>◷</span> Pusat bantuan <span class="help-arrow">›</span>
        </a>

        <div class="sidebar-profile">
            <div class="avatar avatar-dark">BS</div>
            <div class="profile-copy">
                <strong>Budi Santoso</strong>
                <span>Pembimbing industri</span>
                <small>PT Solusi Digital Nusantara</small>
            </div>
            <button class="more-button" type="button">···</button>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span><b>›</b>
                <strong>Verifikasi Logbook</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧<i></i></button>
                <button class="user-menu" type="button">
                    <span class="avatar avatar-dark">BS</span>
                    <span class="user-copy">
                        <strong>Budi Santoso</strong>
                        <small>Pembimbing industri</small>
                    </span>
                    <span class="chevron">⌄</span>
                </button>
            </div>
        </header>

        <div class="content logbook-content">

            <!-- PAGE TITLE -->
            <section class="logbook-title">
                <div>
                    <h1>Verifikasi Logbook</h1>
                    <p>Periksa aktivitas harian, berikan masukan, dan verifikasi catatan mahasiswa.</p>
                </div>

                <button class="export-button" type="button" onclick="window.print()">
                    <span>⇩</span> Ekspor rekap
                </button>
            </section>

            <!-- SUMMARY -->
            <section class="logbook-stats">
                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Seluruh catatan</span>
                        <span class="mini-icon blue">▤</span>
                    </div>
                    <strong><?= $total + 122 ?></strong>
                    <small>Periode Agustus–November 2026</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Menunggu verifikasi</span>
                        <span class="mini-icon orange">◷</span>
                    </div>
                    <strong><?= $menunggu + 9 ?></strong>
                    <small>Perlu pemeriksaan pembimbing</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Disetujui</span>
                        <span class="mini-icon blue">◎</span>
                    </div>
                    <strong><?= $disetujui + 110 ?></strong>
                    <small>87,5% dari seluruh catatan</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Perlu revisi</span>
                        <span class="mini-icon orange">▱</span>
                    </div>
                    <strong><?= $revisi + 3 ?></strong>
                    <small>Menunggu perbaikan mahasiswa</small>
                </article>
            </section>

            <!-- TABLE PANEL -->
            <section class="logbook-panel">

                <div class="logbook-panel-heading">
                    <div>
                        <h2>Catatan harian mahasiswa</h2>
                        <p>Formulir F4 · Logbook kegiatan PKL</p>
                    </div>
                </div>

                <!-- FILTER TABS -->
                <div class="log-tabs">
                    <button class="log-tab active" data-filter="Semua">
                        Semua (<?= $total + 122 ?>)
                    </button>
                    <button class="log-tab" data-filter="Menunggu">
                        Menunggu (<?= $menunggu + 9 ?>)
                    </button>
                    <button class="log-tab" data-filter="Disetujui">
                        Disetujui (<?= $disetujui + 110 ?>)
                    </button>
                    <button class="log-tab" data-filter="Perlu revisi">
                        Perlu revisi (<?= $revisi + 3 ?>)
                    </button>
                </div>

                <!-- FILTER INPUTS -->
                <div class="log-filters">
                    <label class="log-search">
                        <span>⌕</span>
                        <input type="search" id="searchLogbook" placeholder="Cari nama, NIM, atau kegiatan...">
                    </label>

                    <select id="studentFilter">
                        <option value="">Semua mahasiswa</option>
                        <option value="Nadia Prameswari">Nadia Prameswari</option>
                        <option value="Dimas Saputra">Dimas Saputra</option>
                        <option value="Salsabila Zahra">Salsabila Zahra</option>
                        <option value="Fajar Maulana">Fajar Maulana</option>
                    </select>

                    <input type="text" value="2–5 November 2026" readonly class="date-display">

                    <button class="apply-filter" type="button" id="resetFilter">↻ Terapkan</button>
                </div>

                <!-- TABLE -->
                <div class="log-table-wrap">
                    <table class="log-table" id="logbookTable">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Tanggal catatan</th>
                                <th>Aktivitas harian</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($logbooks as $item): ?>
                            <tr
                                data-status="<?= htmlspecialchars($item["status"]) ?>"
                                data-name="<?= htmlspecialchars($item["nama"]) ?>"
                            >
                                <td>
                                    <div class="log-student">
                                        <span class="avatar avatar-blue"><?= htmlspecialchars($item["inisial"]) ?></span>
                                        <span>
                                            <strong><?= htmlspecialchars($item["nama"]) ?></strong>
                                            <small><?= htmlspecialchars($item["nim"]) ?></small>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($item["tanggal"]) ?></strong>
                                    <small class="table-muted"><?= htmlspecialchars($item["waktu"]) ?></small>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($item["kegiatan"]) ?></strong>
                                    <small class="table-muted"><?= htmlspecialchars($item["deskripsi"]) ?></small>
                                </td>

                                <td>
                                    <span class="log-status <?= htmlspecialchars($item["status_class"]) ?>">
                                        <?= htmlspecialchars($item["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <a class="log-action" href="detail_logbook.php?id=<?= (int)$item["id"] ?>">
                                        <?= $item["status"] === "Menunggu" ? "Periksa" : "Lihat detail" ?>
                                        <span>→</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="empty-log" id="emptyLog" hidden>
                        Tidak ada catatan logbook yang sesuai dengan pencarian.
                    </div>
                </div>

                <div class="log-table-footer">
                    <span id="rowCount">Menampilkan <?= $total ?> catatan contoh</span>
                    <div class="pagination">
                        <button type="button" disabled>Sebelumnya</button>
                        <button type="button" class="page-number">1</button>
                        <button type="button">Berikutnya</button>
                    </div>
                </div>

            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
const tabs = document.querySelectorAll(".log-tab");
const rows = document.querySelectorAll("#logbookTable tbody tr");
const searchInput = document.getElementById("searchLogbook");
const studentFilter = document.getElementById("studentFilter");
const emptyLog = document.getElementById("emptyLog");
const rowCount = document.getElementById("rowCount");

let activeStatus = "Semua";

function filterLogbooks() {
    const keyword = searchInput.value.toLowerCase().trim();
    const selectedStudent = studentFilter.value;
    let visible = 0;

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const status = row.dataset.status;
        const name = row.dataset.name;

        const matchesKeyword = text.includes(keyword);
        const matchesStatus = activeStatus === "Semua" || status === activeStatus;
        const matchesStudent = selectedStudent === "" || name === selectedStudent;

        const show = matchesKeyword && matchesStatus && matchesStudent;
        row.hidden = !show;

        if (show) visible++;
    });

    emptyLog.hidden = visible !== 0;
    rowCount.textContent = "Menampilkan " + visible + " dari <?= $total ?> catatan contoh";
}

tabs.forEach(tab => {
    tab.addEventListener("click", () => {
        tabs.forEach(item => item.classList.remove("active"));
        tab.classList.add("active");
        activeStatus = tab.dataset.filter;
        filterLogbooks();
    });
});

searchInput.addEventListener("input", filterLogbooks);
studentFilter.addEventListener("change", filterLogbooks);

document.getElementById("resetFilter").addEventListener("click", () => {
    searchInput.value = "";
    studentFilter.value = "";
    activeStatus = "Semua";

    tabs.forEach(item => item.classList.remove("active"));
    tabs[0].classList.add("active");

    filterLogbooks();
});
</script>

</body>
</html>
