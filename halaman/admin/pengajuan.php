
<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */

cek_login('admin');

$page_title = "Pengajuan PKL";

$user = $_SESSION['user'] ?? [];
$prodi_admin = trim($user['admin_jurusan'] ?? $user['prodi'] ?? '');

$notif = '';
$error = '';

/* Escape output */
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/* =========================
   PROSES VERIFIKASI ADMIN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_pengajuan'])) {
    $pengajuan_id = (int)($_POST['pengajuan_id'] ?? 0);
    $aksi = $_POST['aksi_pengajuan'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');

    if (!$conn || !$db_connected) {
        $error = "Koneksi database tidak tersedia.";
    } elseif ($pengajuan_id <= 0) {
        $error = "Data pengajuan tidak valid.";
    } elseif (!in_array($aksi, ['teruskan', 'tolak'], true)) {
        $error = "Aksi tidak dikenali.";
    } elseif ($aksi === 'tolak' && $catatan === '') {
        $error = "Catatan atau alasan penolakan wajib diisi.";
    } else {
        $status_baru = ($aksi === 'teruskan')
            ? 'Diteruskan ke KPS'
            : 'Ditolak';

        /*
         * Admin hanya boleh memproses pengajuan
         * yang masih menunggu verifikasi.
         */
        $stmt = mysqli_prepare($conn, "
            UPDATE pengajuan_pkl
            SET status_pengajuan = ?,
                catatan_admin = ?
            WHERE pengajuan_id = ?
              AND status_pengajuan = 'Menunggu Verifikasi'
        ");

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $status_baru,
                $catatan,
                $pengajuan_id
            );

            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $notif = ($aksi === 'teruskan')
                        ? "Pengajuan berhasil diverifikasi dan diteruskan ke KPS."
                        : "Pengajuan berhasil ditolak.";
                } else {
                    $error = "Pengajuan tidak ditemukan atau sudah pernah diproses.";
                }
            } else {
                $error = "Gagal memperbarui status pengajuan.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal menyiapkan proses verifikasi.";
        }
    }
}

/* =========================
   FILTER DATA PENGAJUAN
========================= */
$cari = trim($_GET['cari'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_periode = trim($_GET['periode'] ?? '');

$daftar_pengajuan = [];
$detail_pengajuan = null;

if (!$conn || !$db_connected) {
    $error = "Koneksi database tidak tersedia.";
} else {
    /*
     * Ambil data pengajuan beserta mahasiswa
     * dan informasi perusahaan.
     */
    $sql = "
        SELECT
            p.pengajuan_id,
            p.user_id,
            p.nim,
            p.nama_lengkap,
            p.prodi,
            p.angkatan,
            p.no_hp,
            p.alamat,
            p.divisi_penempatan,
            p.lokasi_penempatan,
            p.status_pengajuan,
            p.tanggal_pengajuan,
            p.catatan_admin,

            m.periode,

            pr.nama_perusahaan,
            pr.alamat_perusahaan,
            pr.kontak_person,
            pr.no_hp_kontak,
            pr.email_kontak

        FROM pengajuan_pkl p

        LEFT JOIN mahasiswa m
            ON m.user_id = p.user_id

        LEFT JOIN perusahaan pr
            ON pr.perusahaan_id = p.perusahaan_id

        ORDER BY p.tanggal_pengajuan DESC, p.pengajuan_id DESC
    ";

    $result = mysqli_query($conn, $sql);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {

            /* Filter program studi Admin */
            if ($prodi_admin !== '') {
                $prodi_data = strtolower($row['prodi'] ?? '');
                $prodi_admin_lower = strtolower($prodi_admin);

                $cocok_prodi = true;

                if ($prodi_admin_lower === 'ti') {
                    $cocok_prodi = (
                        strpos($prodi_data, 'teknik informatika') !== false ||
                        $prodi_data === 'ti'
                    );
                } elseif (strlen($prodi_admin) > 3) {
                    $cocok_prodi = strpos(
                        $prodi_data,
                        $prodi_admin_lower
                    ) !== false;
                }

                if (!$cocok_prodi) {
                    continue;
                }
            }

            /* Filter pencarian */
            if ($cari !== '') {
                $teks_cari = strtolower(
                    ($row['nama_lengkap'] ?? '') . ' ' .
                    ($row['nim'] ?? '') . ' ' .
                    ($row['nama_perusahaan'] ?? '')
                );

                if (strpos($teks_cari, strtolower($cari)) === false) {
                    continue;
                }
            }

            /* Filter status */
            if (
                $filter_status !== '' &&
                ($row['status_pengajuan'] ?? '') !== $filter_status
            ) {
                continue;
            }

            /* Filter periode */
            if (
                $filter_periode !== '' &&
                ($row['periode'] ?? '') !== $filter_periode
            ) {
                continue;
            }

            $daftar_pengajuan[] = $row;
        }

        mysqli_free_result($result);
    } else {
        $error = "Gagal mengambil data pengajuan: " . mysqli_error($conn);
    }
}

/* =========================
   DATA DETAIL PENGAJUAN
========================= */
$detail_id = (int)($_GET['detail'] ?? 0);

if ($detail_id > 0) {
    foreach ($daftar_pengajuan as $item) {
        if ((int)$item['pengajuan_id'] === $detail_id) {
            $detail_pengajuan = $item;
            break;
        }
    }
}

/* =========================
   HITUNG RINGKASAN
========================= */
$total_pengajuan = count($daftar_pengajuan);
$total_menunggu = 0;
$total_diteruskan = 0;
$total_ditolak = 0;

foreach ($daftar_pengajuan as $item) {
    if ($item['status_pengajuan'] === 'Menunggu Verifikasi') {
        $total_menunggu++;
    } elseif ($item['status_pengajuan'] === 'Diteruskan ke KPS') {
        $total_diteruskan++;
    } elseif ($item['status_pengajuan'] === 'Ditolak') {
        $total_ditolak++;
    }
}

/* Ambil daftar periode untuk filter */
$daftar_periode = [];

if ($conn && $db_connected) {
    $q_periode = mysqli_query($conn, "
        SELECT DISTINCT m.periode
        FROM pengajuan_pkl p
        LEFT JOIN mahasiswa m ON m.user_id = p.user_id
        WHERE m.periode IS NOT NULL AND m.periode <> ''
        ORDER BY m.periode DESC
    ");

    if ($q_periode) {
        while ($periode = mysqli_fetch_assoc($q_periode)) {
            $daftar_periode[] = $periode['periode'];
        }
    }
}

include '../includes/layout_top.php';
?>

<link rel="stylesheet" href="admin_pengajuan.css">

<div class="pengajuan-page">

    <div class="pengajuan-heading">
        <div>
            <div class="pengajuan-eyebrow">
                ADMIN <?= $prodi_admin !== '' ? '• ' . e(strtoupper($prodi_admin)) : '' ?>
            </div>
            <h1>Daftar Pengajuan PKL</h1>
            <p>Kelola dan verifikasi pengajuan Praktik Kerja Lapangan mahasiswa.</p>
        </div>
    </div>

    <?php if ($notif): ?>
        <div class="pengajuan-alert success">
            ✓ <?= e($notif) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="pengajuan-alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN -->
    <div class="pengajuan-stats">
        <div class="pengajuan-stat">
            <div class="stat-icon blue">▤</div>
            <div>
                <span>Total Pengajuan</span>
                <strong><?= $total_pengajuan ?></strong>
            </div>
        </div>

        <div class="pengajuan-stat">
            <div class="stat-icon yellow">◷</div>
            <div>
                <span>Menunggu Verifikasi</span>
                <strong><?= $total_menunggu ?></strong>
            </div>
        </div>

        <div class="pengajuan-stat">
            <div class="stat-icon green">➜</div>
            <div>
                <span>Diteruskan ke KPS</span>
                <strong><?= $total_diteruskan ?></strong>
            </div>
        </div>

        <div class="pengajuan-stat">
            <div class="stat-icon red">×</div>
            <div>
                <span>Ditolak</span>
                <strong><?= $total_ditolak ?></strong>
            </div>
        </div>
    </div>

    <!-- DETAIL PENGAJUAN -->
    <?php if ($detail_pengajuan): ?>
        <section class="pengajuan-card detail-card" id="detailPengajuan">
            <div class="card-heading">
                <div>
                    <h2>Detail Pengajuan PKL</h2>
                    <p>Informasi lengkap pengajuan mahasiswa.</p>
                </div>
                <a href="pengajuan.php" class="btn-secondary">← Kembali</a>
            </div>

            <div class="detail-grid">
                <div class="detail-section">
                    <h3>Data Mahasiswa</h3>

                    <div class="detail-item">
                        <span>Nama Lengkap</span>
                        <strong><?= e($detail_pengajuan['nama_lengkap']) ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>NIM</span>
                        <strong><?= e($detail_pengajuan['nim']) ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Program Studi</span>
                        <strong><?= e($detail_pengajuan['prodi'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Angkatan</span>
                        <strong><?= e($detail_pengajuan['angkatan'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Periode PKL</span>
                        <strong><?= e($detail_pengajuan['periode'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Nomor HP</span>
                        <strong><?= e($detail_pengajuan['no_hp'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Alamat Mahasiswa</span>
                        <strong><?= e($detail_pengajuan['alamat'] ?: '-') ?></strong>
                    </div>
                </div>

                <div class="detail-section">
                    <h3>Data Perusahaan</h3>

                    <div class="detail-item">
                        <span>Nama Perusahaan</span>
                        <strong><?= e($detail_pengajuan['nama_perusahaan'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Alamat Perusahaan</span>
                        <strong><?= e($detail_pengajuan['alamat_perusahaan'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Divisi Penempatan</span>
                        <strong><?= e($detail_pengajuan['divisi_penempatan'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Lokasi Penempatan</span>
                        <strong><?= e($detail_pengajuan['lokasi_penempatan'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Kontak Pembimbing Industri</span>
                        <strong><?= e($detail_pengajuan['kontak_person'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Email Kontak</span>
                        <strong><?= e($detail_pengajuan['email_kontak'] ?: '-') ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Nomor Kontak</span>
                        <strong><?= e($detail_pengajuan['no_hp_kontak'] ?: '-') ?></strong>
                    </div>
                </div>
            </div>

            <div class="detail-status">
                <span>Status Pengajuan</span>
                <span class="status-badge <?= 
                    $detail_pengajuan['status_pengajuan'] === 'Diteruskan ke KPS'
                    ? 'status-blue'
                    : ($detail_pengajuan['status_pengajuan'] === 'Ditolak'
                        ? 'status-red'
                        : 'status-yellow')
                ?>">
                    <?= e($detail_pengajuan['status_pengajuan']) ?>
                </span>
            </div>

            <?php if (!empty($detail_pengajuan['catatan_admin'])): ?>
                <div class="admin-note">
                    <strong>Catatan Admin</strong>
                    <p><?= nl2br(e($detail_pengajuan['catatan_admin'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($detail_pengajuan['status_pengajuan'] === 'Menunggu Verifikasi'): ?>
                <form method="POST" class="verification-form"
                      onsubmit="return konfirmasiAksi(event);">
                    <input type="hidden" name="pengajuan_id"
                           value="<?= (int)$detail_pengajuan['pengajuan_id'] ?>">

                    <label for="catatan_admin">Catatan Admin</label>
                    <textarea name="catatan_admin" id="catatan_admin"
                              rows="3"
                              placeholder="Isi catatan pemeriksaan atau alasan penolakan..."></textarea>

                    <div class="verification-actions">
                        <button type="submit" name="aksi_pengajuan"
                                value="tolak" class="btn-danger">
                            Tolak Pengajuan
                        </button>

                        <button type="submit" name="aksi_pengajuan"
                                value="teruskan" class="btn-primary">
                            ✓ Teruskan ke KPS
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- DAFTAR PENGAJUAN -->
    <section class="pengajuan-card">
        <div class="card-heading">
            <div>
                <h2>Pengajuan Mahasiswa</h2>
                <p>Daftar pengajuan PKL yang masuk ke sistem.</p>
            </div>
            <span class="total-label">
                <?= $total_pengajuan ?> Pengajuan
            </span>
        </div>

        <form method="GET" class="filter-form">
            <div class="filter-search">
                <input type="text" name="cari"
                       value="<?= e($cari) ?>"
                       placeholder="Cari nama mahasiswa, NIM, atau perusahaan...">
            </div>

            <select name="status">
                <option value="">Semua Status</option>
                <option value="Menunggu Verifikasi"
                    <?= $filter_status === 'Menunggu Verifikasi' ? 'selected' : '' ?>>
                    Menunggu Verifikasi
                </option>
                <option value="Diteruskan ke KPS"
                    <?= $filter_status === 'Diteruskan ke KPS' ? 'selected' : '' ?>>
                    Diteruskan ke KPS
                </option>
                <option value="Ditolak"
                    <?= $filter_status === 'Ditolak' ? 'selected' : '' ?>>
                    Ditolak
                </option>
            </select>

            <select name="periode">
                <option value="">Semua Periode</option>
                <?php foreach ($daftar_periode as $periode): ?>
                    <option value="<?= e($periode) ?>"
                        <?= $filter_periode === $periode ? 'selected' : '' ?>>
                        <?= e($periode) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-primary">Filter</button>
            <a href="pengajuan.php" class="btn-secondary">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="pengajuan-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Mahasiswa</th>
                        <th>Perusahaan</th>
                        <th>Periode PKL</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($daftar_pengajuan)): ?>
                        <?php foreach ($daftar_pengajuan as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <div class="student-name">
                                        <?= e($item['nama_lengkap']) ?>
                                    </div>
                                    <div class="student-meta">
                                        <?= e($item['nim']) ?>
                                    </div>
                                    <div class="student-meta">
                                        <?= e($item['prodi'] ?: '-') ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="student-name">
                                        <?= e($item['nama_perusahaan'] ?: 'Belum ada perusahaan') ?>
                                    </div>
                                    <div class="student-meta">
                                        <?= e($item['divisi_penempatan'] ?: '-') ?>
                                    </div>
                                </td>

                                <td><?= e($item['periode'] ?: '-') ?></td>

                                <td>
                                    <?= !empty($item['tanggal_pengajuan'])
                                        ? date('d M Y', strtotime($item['tanggal_pengajuan']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?php
                                    $status_class = 'status-yellow';

                                    if ($item['status_pengajuan'] === 'Diteruskan ke KPS') {
                                        $status_class = 'status-blue';
                                    } elseif ($item['status_pengajuan'] === 'Ditolak') {
                                        $status_class = 'status-red';
                                    }
                                    ?>
                                    <span class="status-badge <?= $status_class ?>">
                                        <?= e($item['status_pengajuan']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a class="btn-view"
                                       href="pengajuan.php?detail=<?= (int)$item['pengajuan_id'] ?>">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-state">
                                <div class="empty-icon">▤</div>
                                <strong>Belum ada pengajuan PKL</strong>
                                <p>Data pengajuan mahasiswa akan muncul di halaman ini.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
function konfirmasiAksi(event) {
    const tombol = event.submitter;
    if (!tombol) return true;

    if (tombol.value === 'tolak') {
        const catatan = document.getElementById('catatan_admin').value.trim();

        if (catatan === '') {
            alert('Isi alasan penolakan terlebih dahulu.');
            event.preventDefault();
            return false;
        }

        return confirm('Yakin ingin menolak pengajuan PKL ini?');
    }

    return confirm('Yakin ingin meneruskan pengajuan ini ke KPS?');
}
</script>

<?php include '../includes/layout_bottom.php'; ?>
