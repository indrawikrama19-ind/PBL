<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('dospem');
$page_title = "Ringkasan";

$user = $_SESSION['user'];
$nama_dospem = trim($user['nama'] ?? '');
$periode_id = (int)($user['periode_id'] ?? 1);
$dospem_esc = mysqli_real_escape_string($conn, $nama_dospem);

// 1. Jumlah mahasiswa bimbingan aktif
$q_peserta = mysqli_query($conn, "SELECT COUNT(*) AS total FROM penempatan WHERE periode_id = $periode_id AND nama_dospem = '$dospem_esc'");
$jml_peserta = (int)(mysqli_fetch_assoc($q_peserta)['total'] ?? 0);

// 2. Logbook masuk menunggu verifikasi
$q_lb = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM logbook l
    JOIN penempatan p ON l.mahasiswa_id = p.mahasiswa_id AND l.periode_id = p.periode_id
    WHERE p.periode_id = $periode_id AND p.nama_dospem = '$dospem_esc' AND l.status = 'menunggu'
");
$jml_lb_menunggu = (int)(mysqli_fetch_assoc($q_lb)['total'] ?? 0);

// 3. Jumlah mahasiswa yang sudah siap dinilai (bimbingan dospem disetujui/selesai >= 8 & belum dinilai dospem)
$q_siap_nilai = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM (
        SELECT p.mahasiswa_id,
               (SELECT COUNT(*) FROM bimbingan b WHERE b.mahasiswa_id = p.mahasiswa_id AND b.periode_id = p.periode_id AND b.tujuan_pembimbing = 'dospem' AND b.status IN ('disetujui','selesai')) AS jml_bimb,
               (SELECT nilai_dospem FROM penilaian pn WHERE pn.mahasiswa_id = p.mahasiswa_id AND pn.periode_id = p.periode_id LIMIT 1) AS n_dospem
        FROM penempatan p
        WHERE p.periode_id = $periode_id AND p.nama_dospem = '$dospem_esc'
    ) t WHERE t.jml_bimb >= 8 AND t.n_dospem IS NULL
");
$jml_siap_nilai = (int)(mysqli_fetch_assoc($q_siap_nilai)['total'] ?? 0);

// Daftar bimbingan terbaru dari mahasiswa bimbingan dospem ini
$list_bimbingan = [];
$q_list = mysqli_query($conn, "
    SELECT b.*, u.nama AS nama_mhs, u.nim
    FROM bimbingan b
    JOIN users u ON b.mahasiswa_id = u.id
    JOIN penempatan p ON p.mahasiswa_id = u.id AND p.periode_id = b.periode_id
    WHERE b.periode_id = $periode_id AND b.tujuan_pembimbing = 'dospem' AND p.nama_dospem = '$dospem_esc'
    ORDER BY b.id DESC LIMIT 8
");
if ($q_list) {
    while ($r = mysqli_fetch_assoc($q_list)) {
        $list_bimbingan[] = $r;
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
                        <?php foreach ($list_bimbingan as $b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['nama_mhs']) ?></strong>
                                <div class="mhs-nim"><?= e($b['nim']) ?></div>
                            </td>
                            <td><?= e($b['topik']) ?></td>
                            <td><?= e($b['tanggal']) ?> (<?= substr($b['waktu'], 0, 5) ?>) • <?= e(ucfirst($b['metode'])) ?></td>
                            <td>
                                <?php if ($b['status'] === 'disetujui' || $b['status'] === 'selesai'): ?>
                                    <span class="badge badge-success">• <?= e(ucfirst($b['status'])) ?></span>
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