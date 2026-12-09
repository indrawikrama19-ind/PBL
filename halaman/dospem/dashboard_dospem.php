<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('dosen_pembimbing');
$page_title = "Ringkasan";

$user = $_SESSION['user'];$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$nama_dospem = trim($user['nama'] ?? '');

$dospem_id = (int)($user['dospem_id'] ?? 0);
if ($dospem_id <= 0 &&$uid > 0) {
    $q_dsn = mysqli_query($conn, "SELECT dospem_id, nama_dosen FROM dosen_pembimbing WHERE user_id = $uid LIMIT 1");
    if ($q_dsn && ($dsn = mysqli_fetch_assoc($q_dsn))) {
        $dospem_id = (int)$dsn['dospem_id'];
        if ($nama_dospem === '') $nama_dospem =$dsn['nama_dosen'];
    }
}

$where_dospem = ($dospem_id > 0) ? "p.dospem_id = $dospem_id" : "1=0";

// 1. Jumlah mahasiswa bimbingan aktif
$q_peserta = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengajuan_pkl p WHERE $where_dospem");
$jml_peserta = (int)(mysqli_fetch_assoc($q_peserta)['total'] ?? 0);

// 2. Logbook masuk menunggu verifikasi
$q_lb = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM logbook_harian l
    JOIN pengajuan_pkl p ON l.pengajuan_id = p.pengajuan_id
    WHERE $where_dospem AND l.status_verifikasi = 'pending'
");
$jml_lb_menunggu = (int)(mysqli_fetch_assoc($q_lb)['total'] ?? 0);

// 3. Jumlah mahasiswa yang sudah siap dinilai (bimbingan disetujui_dospem >= 8 & belum dinilai dospem)
$q_siap_nilai = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM (
        SELECT p.pengajuan_id,
               (SELECT COUNT(*) FROM logbook_bimbingan b WHERE b.pengajuan_id = p.pengajuan_id AND b.status_verifikasi = 'disetujui_dospem') AS jml_bimb,
               (SELECT nilai_dospem FROM penilaian_pkl pn WHERE pn.pengajuan_id = p.pengajuan_id LIMIT 1) AS n_dospem
        FROM pengajuan_pkl p
        WHERE $where_dospem
    ) t WHERE t.jml_bimb >= 8 AND t.n_dospem IS NULL
");
$jml_siap_nilai = (int)(mysqli_fetch_assoc($q_siap_nilai)['total'] ?? 0);

// Daftar bimbingan terbaru dari mahasiswa bimbingan dospem ini
$list_bimbingan = [];
$q_list = mysqli_query($conn, "
    SELECT b.*, p.nama_lengkap AS nama_mhs, p.nim
    FROM logbook_bimbingan b
    JOIN pengajuan_pkl p ON b.pengajuan_id = p.pengajuan_id
    WHERE $where_dospem
    ORDER BY b.logbook_id DESC LIMIT 8
");
if ($q_list) {
    while ($r = mysqli_fetch_assoc($q_list)) {
        $list_bimbingan[] =$r;
    }
}

include '../includes/layout_top.php';
?>

<div class="hero-banner">
    <div>
        <div class="stat-label">DOSEN PEMBIMBING AKADEMIK</div>
        <h1>Selamat pagi, <?= e($nama_dospem) ?></h1>
        <p>Pantau progres bimbingan (minimal 8x), verifikasi logbook, dan berikan penilaian PKL mahasiswa.</p>
    </div>
    <a href="bimbingan.php" class="btn btn-primary">💬 Kelola Bimbingan</a>
</div>

<div class="layout-2col" style="grid-template-columns: 280px 1fr;">
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">PESERTA BIMBINGAN</span><span class="stat-icon">🎓</span></div>
            <div class="stat-value"><?= $jml_peserta ?></div>
            <div class="stat-sub">Mahasiswa aktif PKL</div>
        </div>
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">LOGBOOK MASUK</span><span class="stat-icon">📓</span></div>
            <div class="stat-value"><?= $jml_lb_menunggu ?></div>
            <div class="stat-sub">Menunggu verifikasi</div>
        </div>
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">SIAP DINILAI (≥8x)</span><span class="stat-icon">⭐</span></div>
            <div class="stat-value"><?= $jml_siap_nilai ?></div>
            <div class="stat-sub">Syarat 8x bimbingan terpenuhi</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="stat-label">AKTIVITAS TERBARU</div>
                <div class="card-title">Pengajuan Bimbingan Mahasiswa</div>
            </div>
            <a href="bimbingan.php" class="btn btn-soft btn-sm">Lihat Semua →</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>MAHASISWA</th>
                        <th>TOPIK BIMBINGAN</th>
                        <th>JADWAL & METODE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($list_bimbingan)): ?>
                        <?php foreach ($list_bimbingan as$b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['nama_mhs']) ?></strong>
                                <div class="mhs-nim"><?= e($b['nim']) ?></div>
                            </td>
                            <td><?= e($b['catatan_bimbingan']) ?></td>
                            <td><?= e($b['tanggal']) ?> • Bimbingan Dospem</td>
                            <td>
                                <?php if ($b['status_verifikasi'] === 'disetujui_dospem'): ?>
                                    <span class="badge badge-success">• Disetujui</span>
                                <?php elseif ($b['status_verifikasi'] === 'revisi'): ?>
                                    <span class="badge badge-warning">• Revisi</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">• Menunggu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada riwayat bimbingan dari mahasiswa bimbingan Anda.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>