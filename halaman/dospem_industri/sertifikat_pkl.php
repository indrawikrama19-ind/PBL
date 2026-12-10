<?php
session_start();
/** @var mysqli|false $conn */
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sistem_pkl";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "dospem_industri") {
    header("Location: ../login.php");
    exit;
}

$sessionUser    = $_SESSION["user"];
$perusahaanId   = (int)($sessionUser["perusahaan_id"] ?? 0);
$namaPembimbing = $sessionUser["nama"] ?? "Pembimbing Industri";
$namaPerusahaan = $sessionUser["nama_perusahaan"] ?? "Perusahaan Mitra";
$inisial        = $sessionUser["inisial"] ?? "PI";

$pesanSukses = "";
$pesanError  = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nim           = trim($_POST["mahasiswa"] ?? "");
    $nomorCert     = trim($_POST["nomor"] ?? "");
    $tanggalTerbit = trim($_POST["tanggal"] ?? "");
    $penandatangan = trim($_POST["penandatangan"] ?? "");
    $modeSimpan    = $_POST["mode_simpan"] ?? "issued";

    $qP = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE nim = '" . mysqli_real_escape_string($conn, $nim) . "' AND perusahaan_id = $perusahaanId LIMIT 1");
    $pRow = $qP ? mysqli_fetch_assoc($qP) : null;

    if (!$pRow) {
        $pesanError = "Mahasiswa tidak ditemukan pada perusahaan ini.";
    } else {
        $pengajuanId = (int)$pRow["pengajuan_id"];
        $statusCert  = ($modeSimpan === "draft") ? "draft" : "issued";
        $namaFile    = null;

        if (!empty($_FILES["sertifikat"]["name"]) && $_FILES["sertifikat"]["error"] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES["sertifikat"]["name"], PATHINFO_EXTENSION));
            if ($ext === "pdf") {
                $dirUpload = __DIR__ . "/../uploads/sertifikat/";
                if (!is_dir($dirUpload)) {
                    mkdir($dirUpload, 0777, true);
                }
                $namaFile = "sertifikat_" . $pengajuanId . "_" . time() . ".pdf";
                move_uploaded_file($_FILES["sertifikat"]["tmp_name"], $dirUpload . $namaFile);
            }
        }

        $cekCert = mysqli_query($conn, "SELECT sertifikat_id, file_sertifikat FROM sertifikat_pkl WHERE pengajuan_id = $pengajuanId LIMIT 1");
        if ($cekCert && ($cRow = mysqli_fetch_assoc($cekCert))) {
            $certId = (int)$cRow["sertifikat_id"];
            $fileSimpan = $namaFile ?: $cRow["file_sertifikat"];
            $stmt = mysqli_prepare($conn, "UPDATE sertifikat_pkl SET nomor_sertifikat = ?, tanggal_terbit = ?, penandatangan = ?, file_sertifikat = ?, status_sertifikat = ? WHERE sertifikat_id = ?");
            mysqli_stmt_bind_param($stmt, "sssssi", $nomorCert, $tanggalTerbit, $penandatangan, $fileSimpan, $statusCert, $certId);
            mysqli_stmt_execute($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO sertifikat_pkl (pengajuan_id, nomor_sertifikat, tanggal_terbit, penandatangan, file_sertifikat, status_sertifikat) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssss", $pengajuanId, $nomorCert, $tanggalTerbit, $penandatangan, $namaFile, $statusCert);
            mysqli_stmt_execute($stmt);
        }

        $pesanSukses = $statusCert === "draft" ? "Draf sertifikat berhasil disimpan." : "Sertifikat berhasil diterbitkan.";
    }
}

$mahasiswa = [];
if ($perusahaanId > 0) {
    $sql = "
        SELECT
            p.pengajuan_id,
            p.nama_lengkap,
            p.nim,
            s.nomor_sertifikat,
            s.tanggal_terbit,
            s.penandatangan,
            s.status_sertifikat
        FROM pengajuan_pkl p
        LEFT JOIN sertifikat_pkl s ON s.pengajuan_id = p.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY p.pengajuan_id ASC
    ";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $stDb = $row["status_sertifikat"] ?? "pending";
            if ($stDb === "issued") {
                $statusLabel = "Terbit";
                $jenis = "issued";
            } elseif ($stDb === "draft") {
                $statusLabel = "Draft";
                $jenis = "draft";
            } else {
                $statusLabel = "Belum diterbitkan";
                $jenis = "pending";
            }

            $parts = preg_split('/\s+/', trim($row["nama_lengkap"] ?? ""));
            $mIni  = strtoupper(substr($parts[0] ?? "M", 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ""));

            $mahasiswa[] = [
                "inisial" => $mIni,
                "nama"    => $row["nama_lengkap"],
                "nim"     => $row["nim"],
                "tanggal" => $row["tanggal_terbit"] ?: "-",
                "nomor"   => $row["nomor_sertifikat"] ?: "-",
                "status"  => $statusLabel,
                "jenis"   => $jenis
            ];
        }
    }
}

$totalMhs     = count($mahasiswa);
$totalTerbit  = count(array_filter($mahasiswa, fn($m) => $m["jenis"] === "issued"));
$totalBelum   = count(array_filter($mahasiswa, fn($m) => $m["jenis"] === "pending"));
$selectedNim  = $_GET["nim"] ?? ($mahasiswa[0]["nim"] ?? "");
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

    <link rel="stylesheet" href="industri.css">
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

            <a class="menu-link active" href="sertifikat_pkl.php">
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
            <a href="panduan_bimbingan.php">Buka panduan <span>→</span></a>
        </div>

        <a class="help-link" href="pusat_bantuan.phpS">
            <span>◷</span> Pusat bantuan <span class="help-arrow">›</span>
        </a>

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

    <!-- MAIN AREA -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Sertifikasi</strong>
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

        <div class="content certificate-content">

            <div class="page-heading">
                <div>
                    <h1>Sertifikat PKL</h1>
                    <p>Kelola penerima dan unggah sertifikat resmi yang telah disahkan oleh <?= e($namaPerusahaan) ?>.</p>
                </div>

                <button type="button" class="btn-download" id="downloadList">
                    ⇩ &nbsp; Unduh daftar penerima
                </button>
            </div>

            <?php if ($pesanSukses !== ""): ?>
                <div class="form-message" style="background:#e9f7ef;color:#2b6f4e;"><?= e($pesanSukses) ?></div>
            <?php endif; ?>

            <?php if ($pesanError !== ""): ?>
                <div class="form-message" style="background:#fff0ed;color:#9e473b;"><?= e($pesanError) ?></div>
            <?php endif; ?>

            <section class="certificate-summary">
                <div class="summary-icon">♙</div>
                <div class="summary-text">
                    <strong><?= $totalTerbit ?> sertifikat telah diterbitkan</strong>
                    <p><?= $totalBelum ?> dari <?= $totalMhs ?> belum diterbitkan. Pastikan identitas dan nomor sertifikat sesuai.</p>
                </div>
                <a href="#daftar"><?= $totalMhs ?> mahasiswa binaan →</a>
            </section>

            <section class="certificate-card" id="daftar">
                <div class="section-heading">
                    <div>
                        <h2>Daftar penerima sertifikat</h2>
                        <p>Dokumen terbit dapat dipratinjau dan diunduh oleh mahasiswa.</p>
                    </div>
                </div>

                <div class="filter-row">
                    <input type="search" id="searchStudent" placeholder="⌕  Cari nama atau NIM...">
                    <select id="filterStatus">
                        <option value="">Semua status sertifikat</option>
                        <option value="issued">Terbit</option>
                        <option value="pending">Belum diterbitkan</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>

                <div class="table-wrapper">
                    <table class="certificate-table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Tanggal terbit</th>
                                <th>Nomor sertifikat</th>
                                <th>Status</th>
                                <th>Dokumen / tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="studentRows">
                        <?php foreach ($mahasiswa as $m): ?>
                            <tr
                                data-name="<?= e(strtolower($m["nama"])) ?>"
                                data-nim="<?= e($m["nim"]) ?>"
                                data-status="<?= e($m["jenis"]) ?>"
                            >
                                <td>
                                    <div class="student-cell">
                                        <span class="student-avatar"><?= e($m["inisial"]) ?></span>
                                        <span>
                                            <strong><?= e($m["nama"]) ?></strong>
                                            <small><?= e($m["nim"]) ?></small>
                                        </span>
                                    </div>
                                </td>

                                <td><?= e($m["tanggal"]) ?></td>
                                <td><strong><?= e($m["nomor"]) ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?= e($m["jenis"]) ?>">
                                        <?= e($m["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="table-actions">
                                        <button
                                            type="button"
                                            class="action-link"
                                            onclick="pilihMahasiswa('<?= e($m["nim"]) ?>')">
                                            <?= $m["jenis"] === "issued" ? "Pratinjau" : ($m["jenis"] === "draft" ? "Lanjutkan draf →" : "Siapkan sertifikat") ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="certificate-bottom">

                <section class="certificate-card form-card">
                    <div class="section-heading">
                        <div>
                            <h2>Perbarui sertifikat resmi</h2>
                            <p>Simpan draf atau terbitkan sertifikat ke database.</p>
                        </div>
                    </div>

                    <form id="certificateForm" action="" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="mode_simpan" id="modeSimpan" value="issued">

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Penerima sertifikat *</label>
                                <select name="mahasiswa" id="studentSelect" required>
                                    <?php foreach ($mahasiswa as $m): ?>
                                        <option
                                            value="<?= e($m["nim"]) ?>"
                                            data-nama="<?= e($m["nama"]) ?>"
                                            data-nim="<?= e($m["nim"]) ?>"
                                            <?= $selectedNim === $m["nim"] ? "selected" : "" ?>
                                        >
                                            <?= e($m["nama"]) ?> · <?= e($m["nim"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Nomor sertifikat *</label>
                                <input type="text" id="certificateNumber" name="nomor" placeholder="Contoh: PKL/2026/001" required>
                            </div>

                            <div class="form-group">
                                <label>Tanggal terbit *</label>
                                <input type="date" id="issueDate" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Pejabat penandatangan *</label>
                                <input type="text" id="signatory" name="penandatangan" value="<?= e($namaPembimbing) ?>" required>
                            </div>
                        </div>

                        <div class="upload-area" id="uploadArea">
                            <div class="upload-icon">⇧</div>
                            <strong>Tarik dokumen atau pilih berkas</strong>
                            <p>PDF resmi, maksimal 5 MB</p>
                            <input type="file" id="certificateFile" name="sertifikat" accept=".pdf,application/pdf" hidden>
                            <button type="button" class="choose-file" onclick="document.getElementById('certificateFile').click()">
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
                            <span>Dokumen resmi telah disahkan dan identitas penerima sudah benar.</span>
                        </label>

                        <div class="form-footer">
                            <button type="reset" class="cancel-button">Batal</button>
                            <button type="submit" class="draft-button" id="saveDraft" onclick="document.getElementById('modeSimpan').value='draft'; document.getElementById('confirmIdentity').required=false;">
                                Simpan draf
                            </button>
                            <button type="submit" class="publish-button" onclick="document.getElementById('modeSimpan').value='issued'; document.getElementById('confirmIdentity').required=true;">
                                ⇧ &nbsp; Unggah & terbitkan
                            </button>
                        </div>
                    </form>
                </section>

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
                            <small><?= e(strtoupper($namaPerusahaan)) ?></small>
                            <div class="paper-line"></div>
                            <h2>SERTIFIKAT PKL</h2>
                            <p>Nomor: <strong id="previewNumber">-</strong></p>
                            <p>Diberikan kepada</p>
                            <h3 id="previewName">-</h3>
                            <p>NIM <span id="previewNim">-</span></p>
                            <p class="paper-description">
                                Telah menyelesaikan Praktik Kerja Lapangan dengan baik dan memenuhi persyaratan perusahaan.
                            </p>
                            <p>Tanggal: <span id="previewDate">-</span></p>
                            <div class="signature">
                                <small>Penandatangan</small>
                                <strong id="previewSignatory"><?= e($namaPembimbing) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="preview-footer">
                        <span>Pratinjau sertifikat</span>
                        <button type="button" id="downloadPreview" disabled>↓ Unduh</button>
                    </div>
                </section>

            </div>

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