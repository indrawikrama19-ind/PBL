
<?php
session_start();

$namaPembimbing = "Budi Santoso";
$namaPerusahaan = "PT Solusi Digital Nusantara";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Data sementara
$mahasiswa = [
    [
        "inisial" => "NP",
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "tanggal" => "27 Nov 2026",
        "nomor" => "-",
        "status" => "Belum diterbitkan",
        "jenis" => "pending"
    ],
    [
        "inisial" => "RR",
        "nama" => "Rizky Ramadhan",
        "nim" => "2307411034",
        "tanggal" => "30 Okt 2026",
        "nomor" => "SDN/PKL/2026/034",
        "status" => "Terbit",
        "jenis" => "issued"
    ],
    [
        "inisial" => "AP",
        "nama" => "Alya Putri",
        "nim" => "2307411008",
        "tanggal" => "30 Okt 2026",
        "nomor" => "SDN/PKL/2026/008",
        "status" => "Terbit",
        "jenis" => "issued"
    ],
    [
        "inisial" => "DS",
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "tanggal" => "27 Nov 2026",
        "nomor" => "-",
        "status" => "Belum diterbitkan",
        "jenis" => "pending"
    ],
    [
        "inisial" => "SZ",
        "nama" => "Salsabila Zahra",
        "nim" => "2307411042",
        "tanggal" => "27 Nov 2026",
        "nomor" => "SDN/PKL/2026/042",
        "status" => "Draft",
        "jenis" => "draft"
    ],
    [
        "inisial" => "FM",
        "nama" => "Fajar Maulana",
        "nim" => "2307411019",
        "tanggal" => "27 Nov 2026",
        "nomor" => "-",
        "status" => "Belum diterbitkan",
        "jenis" => "pending"
    ]
];

$selectedNim = $_GET['nim'] ?? '2307411034';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sertifikat PKL | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS DASHBOARD ASLI -->
    <link rel="stylesheet" href="industri.css">

    <!-- CSS KHUSUS SERTIFIKAT -->
    <link rel="stylesheet" href="sertifikat.css">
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

            <a class="menu-link active" href="sertifikat_pkl.php">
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

        <!-- PROFIL -->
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

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Sertifikasi</strong>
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


        <!-- CONTENT SERTIFIKAT -->
        <div class="content certificate-content">

            <!-- JUDUL -->
            <div class="page-heading">

                <div>
                    <h1>Sertifikat PKL</h1>

                    <p>
                        Kelola penerima dan unggah sertifikat resmi
                        yang telah disahkan oleh industri.
                    </p>
                </div>

                <button type="button" class="btn-download" id="downloadList">
                    ⇩ &nbsp; Unduh daftar penerima
                </button>

            </div>


            <!-- RINGKASAN -->
            <section class="certificate-summary">

                <div class="summary-icon">♙</div>

                <div class="summary-text">
                    <strong>2 sertifikat telah diterbitkan</strong>

                    <p>
                        1 dari 3 belum diterbitkan. Pastikan identitas,
                        periode, serta pengesahan dokumen sudah sesuai.
                    </p>
                </div>

                <a href="#daftar">6 mahasiswa binaan →</a>

            </section>


            <!-- DAFTAR PENERIMA -->
            <section class="certificate-card" id="daftar">

                <div class="section-heading">

                    <div>
                        <h2>Daftar penerima sertifikat</h2>

                        <p>
                            Dokumen terbit dapat dipratinjau dan diunduh oleh mahasiswa.
                        </p>
                    </div>

                </div>


                <!-- FILTER -->
                <div class="filter-row">

                    <input
                        type="search"
                        id="searchStudent"
                        placeholder="⌕  Cari nama atau NIM..."
                    >

                    <select id="filterStatus">
                        <option value="">Semua status sertifikat</option>
                        <option value="issued">Terbit</option>
                        <option value="pending">Belum diterbitkan</option>
                        <option value="draft">Draft</option>
                    </select>

                </div>


                <!-- TABLE -->
                <div class="table-wrapper">

                    <table class="certificate-table">

                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Akhir PKL</th>
                                <th>Nomor sertifikat</th>
                                <th>Status</th>
                                <th>Dokumen / tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="studentRows">

                        <?php foreach ($mahasiswa as $m): ?>

                            <tr
                                data-name="<?= e(strtolower($m['nama'])) ?>"
                                data-nim="<?= e($m['nim']) ?>"
                                data-status="<?= e($m['jenis']) ?>"
                            >

                                <td>
                                    <div class="student-cell">

                                        <span class="student-avatar">
                                            <?= e($m['inisial']) ?>
                                        </span>

                                        <span>
                                            <strong><?= e($m['nama']) ?></strong>
                                            <small><?= e($m['nim']) ?></small>
                                        </span>

                                    </div>
                                </td>

                                <td><?= e($m['tanggal']) ?></td>

                                <td>
                                    <strong><?= e($m['nomor']) ?></strong>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= e($m['jenis']) ?>">
                                        <?= e($m['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <?php if ($m['jenis'] === 'issued'): ?>

                                            <button
                                                type="button"
                                                class="action-link"
                                                onclick="pilihMahasiswa('<?= e($m['nim']) ?>')">
                                                Pratinjau
                                            </button>

                                            <button
                                                type="button"
                                                class="action-link"
                                                onclick="pilihMahasiswa('<?= e($m['nim']) ?>')">
                                                Unduh
                                            </button>

                                        <?php elseif ($m['jenis'] === 'draft'): ?>

                                            <button
                                                type="button"
                                                class="action-link"
                                                onclick="pilihMahasiswa('<?= e($m['nim']) ?>')">
                                                Lanjutkan draf →
                                            </button>

                                        <?php else: ?>

                                            <button
                                                type="button"
                                                class="action-link"
                                                onclick="pilihMahasiswa('<?= e($m['nim']) ?>')">
                                                Siapkan sertifikat
                                            </button>

                                        <?php endif; ?>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <!-- FORM DAN PREVIEW -->
            <div class="certificate-bottom">

                <!-- FORM -->
                <section class="certificate-card form-card">

                    <div class="section-heading">
                        <div>
                            <h2>Perbarui sertifikat resmi</h2>

                            <p>
                                Dokumen baru akan menggantikan sertifikat
                                yang telah terbit.
                            </p>
                        </div>
                    </div>

                    <div class="form-message">
                        Pastikan data mahasiswa dan nomor sertifikat
                        sudah sesuai sebelum diterbitkan.
                    </div>

                    <form
                        id="certificateForm"
                        action="#"
                        method="post"
                        enctype="multipart/form-data"
                    >

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Penerima sertifikat *</label>

                                <select name="mahasiswa" id="studentSelect" required>

                                    <?php foreach ($mahasiswa as $m): ?>
                                        <option
                                            value="<?= e($m['nim']) ?>"
                                            data-nama="<?= e($m['nama']) ?>"
                                            data-nim="<?= e($m['nim']) ?>"
                                            <?= $selectedNim === $m['nim'] ? 'selected' : '' ?>
                                        >
                                            <?= e($m['nama']) ?> · <?= e($m['nim']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>


                            <div class="form-group">
                                <label>Nomor sertifikat *</label>

                                <input
                                    type="text"
                                    id="certificateNumber"
                                    name="nomor"
                                    value="SDN/PKL/2026/034"
                                    required
                                >
                            </div>


                            <div class="form-group">
                                <label>Tanggal terbit *</label>

                                <input
                                    type="date"
                                    id="issueDate"
                                    name="tanggal"
                                    value="2026-11-02"
                                    required
                                >
                            </div>


                            <div class="form-group">
                                <label>Pejabat penandatangan *</label>

                                <input
                                    type="text"
                                    id="signatory"
                                    name="penandatangan"
                                    value="Ratna Wulandari · Manajer SDM"
                                    required
                                >
                            </div>

                        </div>


                        <!-- UPLOAD -->
                        <div class="upload-area" id="uploadArea">

                            <div class="upload-icon">⇧</div>

                            <strong>Tarik dokumen atau pilih berkas</strong>

                            <p>
                                PDF resmi, maksimal 5 MB · Sudah ditandatangani / disahkan
                            </p>

                            <input
                                type="file"
                                id="certificateFile"
                                name="sertifikat"
                                accept=".pdf,application/pdf"
                                hidden
                            >

                            <button
                                type="button"
                                class="choose-file"
                                onclick="document.getElementById('certificateFile').click()">
                                Pilih berkas
                            </button>

                        </div>


                        <div class="selected-file" id="selectedFile" style="display:none;">

                            <span>▤</span>

                            <div>
                                <strong id="fileName"></strong>
                                <small id="fileSize"></small>
                            </div>

                            <button type="button" id="removeFile">×</button>

                        </div>


                        <label class="confirmation">
                            <input type="checkbox" id="confirmIdentity" required>

                            <span>
                                Dokumen resmi telah disahkan dan identitas
                                penerima sudah benar.
                            </span>
                        </label>


                        <div class="form-footer">

                            <button
                                type="reset"
                                class="cancel-button">
                                Batal
                            </button>

                            <button
                                type="button"
                                class="draft-button"
                                id="saveDraft">
                                Simpan draf
                            </button>

                            <button
                                type="submit"
                                class="publish-button">
                                ⇧ &nbsp; Unggah & terbitkan
                            </button>

                        </div>

                    </form>

                </section>


                <!-- PREVIEW -->
                <section class="certificate-card preview-card">

                    <div class="section-heading">
                        <div>
                            <h2>Pratinjau dokumen</h2>
                            <p id="previewFileName">Belum ada dokumen dipilih</p>
                        </div>
                    </div>


                    <div class="pdf-preview" id="pdfPreview">

                        <div class="certificate-paper">

                            <div class="paper-logo">♙</div>

                            <small>PT SOLUSI DIGITAL NUSANTARA</small>

                            <div class="paper-line"></div>

                            <h2>SERTIFIKAT PKL</h2>

                            <p>
                                Nomor:
                                <strong id="previewNumber">-</strong>
                            </p>

                            <p>Diberikan kepada</p>

                            <h3 id="previewName">Rizky Ramadhan</h3>

                            <p>
                                NIM <span id="previewNim">2307411034</span>
                            </p>

                            <p class="paper-description">
                                Telah menyelesaikan Praktik Kerja Lapangan
                                dengan baik dan memenuhi persyaratan
                                yang ditetapkan oleh perusahaan.
                            </p>

                            <p>
                                Jakarta, <span id="previewDate">2 November 2026</span>
                            </p>

                            <div class="signature">
                                <small>Ditandatangani secara elektronik</small>
                                <strong id="previewSignatory">Ratna Wulandari</strong>
                                <small>Manajer Sumber Daya Manusia</small>
                            </div>

                        </div>

                    </div>


                    <div class="preview-footer">
                        <span>Halaman 1 dari 1 · 100%</span>

                        <button type="button" id="downloadPreview" disabled>
                            ↓ Unduh
                        </button>
                    </div>

                    <p class="preview-note">
                        Pratinjau berkas terpilih. Perubahan tersedia
                        bagi mahasiswa setelah diterbitkan.
                    </p>

                </section>

            </div>


            <!-- FOOTER -->
            <footer class="certificate-footer">
                <span>© SIMPKL · Sistem Informasi Manajemen PKL</span>
                <span>Politeknik Negeri Jakarta © 2026</span>
            </footer>

        </div>

    </main>

</div>

<script src="sertifikat.js"></script>

</body>
</html>
