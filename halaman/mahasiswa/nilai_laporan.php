<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Nilai & Laporan";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$notif = '';

$res_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE user_id = $uid LIMIT 1");
$mhs = $res_mhs ? mysqli_fetch_assoc($res_mhs) : null;
$periode_str = $mhs['periode'] ?? ($user['periode'] ?? '2026/2027 Ganjil');

$res_p = mysqli_query($conn, "SELECT * FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC LIMIT 1");
$penempatan = $res_p ? mysqli_fetch_assoc($res_p) : null;
$pengajuan_id = (int)($penempatan['pengajuan_id'] ?? 0);

// Proses simpan/unggah laporan dari halaman unggah_laporan.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_laporan'])) {
    $file_laporan = 'laporan/laporan_' . ($user['nim'] ?? $uid) . '_' . time() . '.pdf';
    if (!empty($_FILES['file_laporan']['name'])) {
        $file_laporan = 'laporan/' . basename($_FILES['file_laporan']['name']);
    }
    $tanggal_upload = date('Y-m-d');

    if ($db_connected && $pengajuan_id > 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO laporan_akhir (pengajuan_id, laporan_url, tanggal_upload, status_verifikasi) VALUES (?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "iss", $pengajuan_id, $file_laporan, $tanggal_upload);
        mysqli_stmt_execute($stmt);
        $notif = "Laporan PKL berhasil diunggah dan sedang menunggu review!";
    }
}

$res_pt = mysqli_query($conn, "SELECT nama_perusahaan FROM perusahaan ORDER BY perusahaan_id ASC LIMIT 1");
$pt = $res_pt ? mysqli_fetch_assoc($res_pt) : null;
$nama_pt = $pt['nama_perusahaan'] ?? 'Belum ada penempatan';
$posisi = $penempatan['prodi'] ?? '-';
$tgl_mulai = '05 Jan 2026';
$tgl_selesai = '30 Jun 2026';

// Hitung logbook & bimbingan
$total_lb = 0;
$total_bim = 0;
$laporan = null;
$nilai = null;

if ($pengajuan_id > 0) {
    $res_lb = mysqli_query($conn, "SELECT COUNT(*) AS total FROM logbook_harian WHERE pengajuan_id = $pengajuan_id");
    $total_lb = (int)(mysqli_fetch_assoc($res_lb)['total'] ?? 0);

    $res_bim = mysqli_query($conn, "SELECT COUNT(*) AS total FROM logbook_bimbingan WHERE pengajuan_id = $pengajuan_id");
    $total_bim = (int)(mysqli_fetch_assoc($res_bim)['total'] ?? 0);

    $res_lap = mysqli_query($conn, "SELECT * FROM laporan_akhir WHERE pengajuan_id = $pengajuan_id ORDER BY laporan_id DESC LIMIT 1");
    $laporan = $res_lap ? mysqli_fetch_assoc($res_lap) : null;

    $res_nil = mysqli_query($conn, "SELECT * FROM penilaian_pkl WHERE pengajuan_id = $pengajuan_id LIMIT 1");
    $nilai = $res_nil ? mysqli_fetch_assoc($res_nil) : null;
}

$status_label = 'Belum Diunggah';
$badge_class = 'badge-neutral';
if ($laporan) {
    if ($laporan['status_verifikasi'] === 'disetujui') {
        $status_label = 'Disetujui';
        $badge_class = 'badge-success';
    } elseif ($laporan['status_verifikasi'] === 'revisi') {
        $status_label = 'Revisi';
        $badge_class = 'badge-warning';
    } else {
        $status_label = 'Menunggu Review';
        $badge_class = 'badge-info';
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label"><?= e(strtoupper($periode_str)) ?></div>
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
        <div class="stat-sub"><?= ($laporan && !empty($laporan['tanggal_upload'])) ? e(date('d M Y', strtotime($laporan['tanggal_upload']))) : 'Belum ada unggahan' ?></div>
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
        <?php if ($nilai && $nilai['nilai_akhir'] !== null): ?>
            <div class="stat-value" style="font-size:22px;"><?= number_format((float)$nilai['nilai_akhir'], 2) ?> (<?= e($nilai['grade']) ?>)</div>
            <div class="stat-sub">Instansi: <?= number_format((float)$nilai['nilai_instansi'], 1) ?> • Dospem: <?= number_format((float)$nilai['nilai_dospem'], 1) ?></div>
        <?php else: ?>
            <div class="stat-value" style="font-size:20px;">Belum tersedia</div>
            <div class="stat-sub">PKL berjalan</div>
        <?php endif; ?>
    </div>
</div>

<div class="alert alert-info">
    <div><strong>Informasi pelaksanaan PKL.</strong> Pelaksanaan berjalan sejak <?= e($tgl_mulai) ?> dan berakhir <?= e($tgl_selesai) ?>. Laporan dapat diunggah bertahap mulai dari draft hingga laporan akhir.</div>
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
                <div style="font-weight:700;font-size:15px;margin-bottom:4px;">Laporan Akhir PKL</div>
                <div class="card-subtitle">Berkas: <strong><?= e($laporan['laporan_url']) ?></strong></div>
            </div>

            <?php if (!empty($laporan['catatan_dospem'])): ?>
                <div class="alert alert-warning" style="margin-bottom:14px;">
                    <div><strong>Catatan Pembimbing:</strong> <?= e($laporan['catatan_dospem']) ?></div>
                </div>
            <?php endif; ?>

            <div style="padding:16px;border:1px solid #e2e8f0;border-radius:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <div style="font-weight:700;">📄 <?= e($laporan['laporan_url']) ?></div>
                    <div class="card-subtitle">Diunggah <?= !empty($laporan['tanggal_upload']) ? e(date('d M Y', strtotime($laporan['tanggal_upload']))) : '-' ?></div>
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
            <li style="color:<?= $total_bim > 0 ? '#15803d' : '#64748b' ?>;"><?= $total_bim > 0 ? '✅' : '○' ?> <?= $total_bim ?> sesi bimbingan tercatat</li>
            <li style="color:<?= $total_lb > 0 ? '#15803d' : '#b45309' ?>;"><?= $total_lb > 0 ? '✅' : '⏳' ?> <?= $total_lb ?> catatan logbook tersimpan</li>
            <li style="color:<?= $laporan ? '#15803d' : '#64748b' ?>;"><?= $laporan ? '✅' : '○' ?> Dokumen laporan PKL diunggah</li>
            <li style="color:<?= ($laporan && $laporan['status_verifikasi'] === 'disetujui') ? '#15803d' : '#64748b' ?>;"><?= ($laporan && $laporan['status_verifikasi'] === 'disetujui') ? '✅' : '○' ?> Verifikasi laporan oleh dosen pembimbing</li>
        </ul>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>