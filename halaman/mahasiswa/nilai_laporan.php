<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Nilai & Laporan";

$user =$_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);
$notif = '';

// Proses simpan/unggah laporan dari halaman unggah_laporan.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_laporan'])) {
    $judul_laporan = trim($_POST['judul_laporan'] ?? '');
    $jenis_dokumen = ($_POST['jenis_dokumen'] ?? 'draft') === 'laporan_akhir' ? 'laporan_akhir' : 'draft';
    $catatan_mahasiswa = trim($_POST['catatan_mahasiswa'] ?? '');

    $file_laporan = 'laporan_' .$user['nim'] . '_' . time() . '.pdf';
    if (!empty($_FILES['file_laporan']['name'])) {
        $file_laporan = basename($_FILES['file_laporan']['name']);
    }

    $file_pengesahan = null;
    if (!empty($_FILES['file_pengesahan']['name'])) {
        $file_pengesahan = basename($_FILES['file_pengesahan']['name']);
    }

    if ($db_connected &&$judul_laporan !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO laporan_pkl (mahasiswa_id, periode_id, judul_laporan, jenis_dokumen, file_laporan, file_pengesahan, catatan_mahasiswa, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu_review')");
        mysqli_stmt_bind_param($stmt, "iisssss", $mhs_id, $periode_id,$judul_laporan, $jenis_dokumen,$file_laporan, $file_pengesahan,$catatan_mahasiswa);
        mysqli_stmt_execute($stmt);
        $notif = "Laporan PKL berhasil diunggah dan sedang menunggu review!";
    }
}

// Ambil data penempatan
$res_p = mysqli_query($conn, "SELECT * FROM penempatan WHERE mahasiswa_id = $mhs_id AND periode_id =$periode_id LIMIT 1");
$penempatan = $res_p ? mysqli_fetch_assoc($res_p) : null;
$nama_pt =$penempatan['nama_perusahaan'] ?? 'Belum ada penempatan';
$posisi =$penempatan['posisi'] ?? '-';
$tgl_mulai = !empty($penempatan['tanggal_mulai']) ? date('d M Y', strtotime($penempatan['tanggal_mulai'])) : '-';$tgl_selesai = !empty($penempatan['tanggal_selesai']) ? date('d M Y', strtotime($penempatan['tanggal_selesai'])) : '-';

// Hitung logbook & bimbingan
$res_lb = mysqli_query($conn, "SELECT COUNT(*) AS total FROM logbook WHERE mahasiswa_id = $mhs_id AND periode_id =$periode_id");
$total_lb = (int)(mysqli_fetch_assoc($res_lb)['total'] ?? 0);

$res_bim = mysqli_query($conn, "SELECT COUNT(*) AS total FROM bimbingan WHERE mahasiswa_id = $mhs_id AND periode_id =$periode_id");
$total_bim = (int)(mysqli_fetch_assoc($res_bim)['total'] ?? 0);

// Ambil laporan terbaru mahasiswa
$res_lap = mysqli_query($conn, "SELECT * FROM laporan_pkl WHERE mahasiswa_id = $mhs_id AND periode_id =$periode_id ORDER BY id DESC LIMIT 1");
$laporan = $res_lap ? mysqli_fetch_assoc($res_lap) : null;

$status_label = 'Belum Diunggah';$badge_class = 'badge-neutral';
if ($laporan) {
    if ($laporan['status'] === 'disetujui') {
        $status_label = 'Disetujui';$badge_class = 'badge-success';
    } elseif ($laporan['status'] === 'revisi') {
        $status_label = 'Revisi';$badge_class = 'badge-warning';
    } else {
        $status_label = 'Menunggu Review';$badge_class = 'badge-info';
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label"><?= e(strtoupper($user['nama_periode'] ?? '2026/2027 • GANJIL')) ?></div>
        <h1>Nilai & laporan</h1>
        <p>Siapkan laporan PKL dan pantau kelengkapan serta status penilaian Anda.</p>
    </div>
    <a href="unggah_laporan.php" class="btn btn-primary">⬆ Unggah laporan</a>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="stats-grid-4">
    <div class="stat-card">
        <div class="stat-label">STATUS LAPORAN</div>
        <div class="stat-value" style="font-size:22px;"><?= e($status_label) ?></div>
        <div class="stat-sub"><?= $laporan ? e(date('d M Y', strtotime($laporan['uploaded_at']))) : 'Belum ada unggahan' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">LOGBOOK TERCATAT</div>
        <div class="stat-value"><?= $total_lb ?></div>
        <div class="stat-sub">Aktivitas harian tercatat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">BIMBINGAN</div>
        <div class="stat-value"><?= $total_bim ?> sesi</div>
        <div class="stat-sub">Tercatat di sistem</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">NILAI AKHIR</div>
        <div class="stat-value" style="font-size:20px;">Belum tersedia</div>
        <div class="stat-sub">PKL berjalan</div>
    </div>
</div>

<div class="alert alert-info">
    <div><strong>Nilai belum tersedia karena PKL masih berlangsung.</strong> Pelaksanaan berjalan sejak <?= e($tgl_mulai) ?> dan berakhir <?= e($tgl_selesai) ?>. Laporan dapat diunggah bertahap mulai dari draft hingga laporan akhir.</div>
</div>

<div class="layout-2col">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Laporan PKL</div>
                <div class="card-subtitle"><?= e($nama_pt) ?> • <?= e($posisi) ?></div>
            </div>
            <span class="badge <?= $badge_class ?>">• <?= e($status_label) ?></span>
        </div>

        <?php if ($laporan): ?>
            <div style="margin-bottom:14px;">
                <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?= e($laporan['judul_laporan']) ?></div>
                <div class="card-subtitle">Jenis Dokumen: <strong><?= $laporan['jenis_dokumen'] === 'laporan_akhir' ? 'Laporan Akhir' : 'Draft Laporan' ?></strong></div>
            </div>

            <?php if (!empty($laporan['catatan_revisi'])): ?>
                <div class="alert alert-warning" style="margin-bottom:14px;">
                    <div><strong>Catatan Pembimbing:</strong> <?= e($laporan['catatan_revisi']) ?></div>
                </div>
            <?php endif; ?>

            <div style="padding:16px;border:1px solid #e2e8f0;border-radius:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <div style="font-weight:700;">📄 <?= e($laporan['file_laporan']) ?></div>
                    <div class="card-subtitle">Diunggah <?= e(date('d M Y H:i', strtotime($laporan['uploaded_at']))) ?></div>
                    <?php if (!empty($laporan['file_pengesahan'])): ?>
                        <div class="card-subtitle" style="color:#15803d;margin-top:4px;">✅ Lembar Pengesahan: <?= e($laporan['file_pengesahan']) ?></div>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:8px;">
                    <a href="unggah_laporan.php" class="btn btn-primary btn-sm">Perbarui laporan</a>
                    <button class="btn btn-outline btn-sm" onclick="alert('Template laporan PKL PNJ diunduh!')">Unduh template laporan →</button>
                </div>
            </div>
        <?php else: ?>
            <div style="padding:20px;border:1px dashed #cbd5e1;border-radius:12px;text-align:center;">
                <p class="card-subtitle" style="margin-bottom:12px;">Anda belum mengunggah draft maupun laporan akhir PKL.</p>
                <a href="unggah_laporan.php" class="btn btn-primary btn-sm">⬆ Unggah Laporan Sekarang</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:12px;">Kelengkapan laporan</div>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;font-size:13px;">
            <li style="color:<?= $penempatan ? '#15803d' : '#64748b' ?>;"><?= $penempatan ? '✅' : '○' ?> Penempatan aktif telah ditetapkan</li>
            <li style="color:<?= $total_bim > 0 ? '#15803d' : '#64748b' ?>;"><?= $total_bim > 0 ? '✅' : '○' ?> <?=$total_bim ?> sesi bimbingan tercatat</li>
            <li style="color:<?= $total_lb > 0 ? '#15803d' : '#b45309' ?>;"><?= $total_lb > 0 ? '✅' : '⏳' ?> <?=$total_lb ?> catatan logbook tersimpan</li>
            <li style="color:<?= $laporan ? '#15803d' : '#64748b' ?>;"><?= $laporan ? '✅' : '○' ?> Dokumen laporan PKL diunggah</li>
            <li style="color:<?= ($laporan && !empty($laporan['file_pengesahan'])) ? '#15803d' : '#64748b' ?>;"><?= ($laporan && !empty($laporan['file_pengesahan'])) ? '✅' : '○' ?> Sertakan lembar pengesahan</li>
        </ul>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>