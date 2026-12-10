<?php
$mahasiswa = [
    [
        "nama" => "Nadia Prameswari",
        "inisial" => "NP",
        "nim" => "2307411021",
        "tanggal" => "5 Nov 2026",
        "kegiatan" => "Integrasi halaman dasbor",
        "deskripsi" => "Integrasi API dan uji tampilan responsif",
        "status" => "Menunggu",
        "nilai" => "-"
    ],
    [
        "nama" => "Dimas Saputra",
        "inisial" => "DS",
        "nim" => "2307411015",
        "tanggal" => "5 Nov 2026",
        "kegiatan" => "Pengujian layanan autentikasi",
        "deskripsi" => "Penyusunan skenario uji dan dokumentasi",
        "status" => "Menunggu",
        "nilai" => "-"
    ],
    [
        "nama" => "Salsabila Zahra",
        "inisial" => "SZ",
        "nim" => "2307411042",
        "tanggal" => "4 Nov 2026",
        "kegiatan" => "Uji regresi modul pengguna",
        "deskripsi" => "Pemeriksaan 24 skenario pengujian",
        "status" => "Disetujui",
        "nilai" => "90"
    ],
    [
        "nama" => "Fajar Maulana",
        "inisial" => "FM",
        "nim" => "2307411019",
        "tanggal" => "4 Nov 2026",
        "kegiatan" => "Pembersihan data transaksi",
        "deskripsi" => "Perlu melengkapi bukti hasil pengolahan",
        "status" => "Perlu revisi",
        "nilai" => "-"
    ],
    [
        "nama" => "Nadia Prameswari",
        "inisial" => "NP",
        "nim" => "2307411021",
        "tanggal" => "4 Nov 2026",
        "kegiatan" => "Penyempurnaan komponen tabel",
        "deskripsi" => "Implementasi filter dan paginasi data",
        "status" => "Menunggu",
        "nilai" => "-"
    ],
    [
        "nama" => "Dimas Saputra",
        "inisial" => "DS",
        "nim" => "2307411015",
        "tanggal" => "3 Nov 2026",
        "kegiatan" => "Dokumentasi layanan pengguna",
        "deskripsi" => "Pembaruan kontrak API dan contoh respons",
        "status" => "Disetujui",
        "nilai" => "85"
    ]
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$totalCatatan = count($mahasiswa);
$totalMenunggu = count(array_filter($mahasiswa, fn($m) => $m["status"] === "Menunggu"));
$totalDisetujui = count(array_filter($mahasiswa, fn($m) => $m["status"] === "Disetujui"));
$totalRevisi = count(array_filter($mahasiswa, fn($m) => $m["status"] === "Perlu revisi"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Industri | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="penilaian.css">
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

            <a class="menu-link active" href="penilaian_industri.php">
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

        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="#">Buka panduan →</a>
        </div>

        <a class="help-link" href="pusat_bantuan.phpS">
            <span>◷</span> Pusat bantuan <span class="help-arrow">›</span>
        </a>

        <div class="sidebar-profile">
            <div class="avatar avatar-dark">RH</div>
            <div class="profile-copy">
                <strong>Rudi Hartono</strong>
                <span>Pembimbing industri</span>
                <small>PT Solusi Digital Nusantara</small>
            </div>
        
        <a href="../logout.php" class=".logout-button" title="Logout">
        <span>Logout</span>
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Penilaian Industri</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧<i></i></button>
                <button class="user-menu" type="button">
                    <span class="avatar avatar-dark">RH</span>
                    <span class="user-copy">
                        <strong>Rudi Hartono</strong>
                        <small>Pembimbing industri</small>
                    </span>
                    <span class="chevron">⌄</span>
                </button>
            </div>
        </header>

        <div class="content assessment-content">

            <!-- PAGE HEADING -->
            <section class="assessment-heading">
                <div>
                    <h1>Penilaian Industri</h1>
                    <p>Formulir penilaian dan rekap nilai performa mahasiswa selama pelaksanaan PKL.</p>
                </div>

                <span class="assessment-badge">Draft penilaian</span>
            </section>

            <!-- FINAL SCORE RECAP -->
            <section class="assessment-card final-score-card">
                <div class="card-title-row">
                    <div>
                        <h2>Rekap nilai akhir</h2>
                        <p>Indikator nilai</p>
                    </div>
                    <strong class="score-progress">5 dari 5</strong>
                </div>

                <div class="score-progress-track">
                    <span></span>
                </div>

                <div class="score-actions">
                    <button type="button" class="input-score-button" id="inputScoreButton">
                        <span>✎</span> Input Nilai
                    </button>

                    <button type="button" class="save-draft-button" id="saveDraftButton">
                        <span>▣</span> Simpan draf
                    </button>
                </div>

                <p class="score-caption">
                    Draf terakhir disimpan pada 5 November 2026, 15.30 WIB.
                    Penilaian final belum dikirimkan.
                </p>
            </section>

            <!-- ASSESSOR INFORMATION -->
            <section class="assessment-card assessor-card">
                <h2>Penilai industri</h2>

                <div class="assessor-information">
                    <strong>Rudi Hartono</strong>
                    <p>Kepala Tim Pengembangan Produk</p>
                    <p>PT Solusi Digital Nusantara</p>
                    <small>Tanggal penilaian: 5 Nov 2026</small>
                </div>
            </section>

            <!-- STUDENT ASSESSMENT TABLE -->
            <section class="assessment-card student-assessment-card">

                <div class="table-heading">
                    <div>
                        <h2>Catatan nilai mahasiswa</h2>
                    </div>
                </div>

                <!-- FILTER -->
                <div class="assessment-filters">
                    <label class="assessment-search">
                        <span>⌕</span>
                        <input
                            type="search"
                            id="studentSearch"
                            placeholder="Cari nama, NIM, atau kegiatan..."
                        >
                    </label>

                    <select id="statusFilter">
                        <option value="Semua">Semua mahasiswa</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Perlu revisi">Perlu revisi</option>
                    </select>

                    <input
                        type="text"
                        class="assessment-date"
                        value="2–5 November 2026"
                        readonly
                    >

                    <button type="button" class="apply-assessment-filter" id="resetFilter">
                        ☷ Terapkan
                    </button>
                </div>

                <!-- TABLE -->
                <div class="assessment-table-wrap">
                    <table class="assessment-table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Tanggal catatan</th>
                                <th>Aktivitas harian</th>
                                <th>Status</th>
                                <th>Nilai</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="assessmentTableBody">
                            <?php foreach ($mahasiswa as $index => $m): ?>
                                <tr
                                    class="assessment-row"
                                    data-status="<?= e($m["status"]) ?>"
                                >
                                    <td>
                                        <div class="assessment-student">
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
                                        <strong class="table-date">
                                            <?= e($m["tanggal"]) ?>
                                        </strong>
                                        <small class="table-subtext">Dikirim 16.10 WIB</small>
                                    </td>

                                    <td>
                                        <strong class="activity-name">
                                            <?= e($m["kegiatan"]) ?>
                                        </strong>
                                        <small class="table-subtext">
                                            <?= e($m["deskripsi"]) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="assessment-status <?= $m["status"] === "Disetujui" ? "status-approved" : ($m["status"] === "Perlu revisi" ? "status-revision" : "status-waiting") ?>">
                                            <?= e($m["status"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong class="table-score">
                                            <?= e($m["nilai"]) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="assessment-action"
                                            data-student="<?= e($m["nama"]) ?>"
                                        >
                                            <?= $m["status"] === "Disetujui" ? "Lihat detail" : "Periksa" ?>
                                            <span>→</span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div id="emptyAssessment" class="empty-assessment" hidden>
                        Tidak ada catatan mahasiswa yang sesuai dengan pencarian.
                    </div>
                </div>

                <div class="assessment-table-footer">
                    <span id="tableCount">
                        Menampilkan <?= $totalCatatan ?> dari 24 catatan · 2–5 November 2026
                    </span>

                    <div class="assessment-pagination">
                        <button type="button" disabled>Sebelumnya</button>
                        <button type="button" class="current-page">1</button>
                        <button type="button">Berikutnya</button>
                    </div>
                </div>
            </section>

            <footer class="assessment-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
// Pencarian dan filter tabel
const searchInput = document.getElementById("studentSearch");
const statusFilter = document.getElementById("statusFilter");
const rows = document.querySelectorAll(".assessment-row");
const emptyMessage = document.getElementById("emptyAssessment");
const tableCount = document.getElementById("tableCount");

function filterAssessment() {
    const keyword = searchInput.value.toLowerCase().trim();
    const selectedStatus = statusFilter.value;
    let visibleCount = 0;

    rows.forEach(row => {
        const rowText = row.innerText.toLowerCase();
        const rowStatus = row.dataset.status;

        const matchesKeyword = rowText.includes(keyword);
        const matchesStatus =
            selectedStatus === "Semua" || rowStatus === selectedStatus;

        const visible = matchesKeyword && matchesStatus;

        row.hidden = !visible;

        if (visible) {
            visibleCount++;
        }
    });

    emptyMessage.hidden = visibleCount !== 0;
    tableCount.textContent =
        `Menampilkan ${visibleCount} catatan dari data contoh · 2–5 November 2026`;
}

searchInput.addEventListener("input", filterAssessment);
statusFilter.addEventListener("change", filterAssessment);

document.getElementById("resetFilter").addEventListener("click", function () {
    filterAssessment();
});

// Tombol Input Nilai terhubung ke Visual Studio 2022 (PBL.sln)
document.getElementById("inputScoreButton").addEventListener("click", function () {
    const btn = this;
    const teksAsli = btn.innerHTML;

    btn.innerHTML = '<span>⏳</span> Membuka VS 2022...';
    btn.disabled = true;

    // Pastikan path 'buka_vs.php' sesuai posisi file ini (misal '../buka_vs.php' jika di dalam subfolder)
    fetch("../../buka_vs.php")
        .then(response => response.text())
        .then(data => {
            console.log(data);
            setTimeout(() => {
                btn.innerHTML = teksAsli;
                btn.disabled = false;
            }, 3000);
        })
        .catch(error => {
            alert("Gagal menjalankan perintah buka VS 2022.");
            btn.innerHTML = teksAsli;
            btn.disabled = false;
        });
});

// Tombol simpan draf masih berupa placeholder.
document.getElementById("saveDraftButton").addEventListener("click", function () {
    alert("Fitur Simpan Draf belum dihubungkan ke database.");
});

// Tombol tindakan pada tabel belum membuka halaman lain.
document.querySelectorAll(".assessment-action").forEach(button => {
    button.addEventListener("click", function () {
        alert("Detail penilaian untuk " + this.dataset.student + " belum dihubungkan.");
    });
});
</script>

</body>
</html>
