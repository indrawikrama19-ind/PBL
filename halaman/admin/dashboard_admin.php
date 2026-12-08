<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('admin');
$page_title = "Ringkasan";

$user = $_SESSION['user'];
$prodi_admin = trim($user['prodi'] ?? '');
$periode_id = (int)($user['periode_id'] ?? 1);

$where_prodi_u = ($prodi_admin !== '') ? " AND u.prodi = '" . mysqli_real_escape_string($conn, $prodi_admin) . "'" : "";

// 1. Pengajuan baru (status belum_mulai / menunggu verifikasi)
$q_baru = mysqli_query($conn, "SELECT COUNT(*) AS total FROM penempatan p JOIN users u ON p.mahasiswa_id = u.id WHERE p.periode_id = $periode_id AND p.status_pkl = 'belum_mulai' $where_prodi_u");
$jml_pengajuan_baru = (int)(mysqli_fetch_assoc($q_baru)['total'] ?? 0);

// 2. Mahasiswa aktif di prodi admin
$q_mhs = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users u WHERE u.role = 'mahasiswa' AND u.periode_id = $periode_id $where_prodi_u");
$jml_mahasiswa = (int)(mysqli_fetch_assoc($q_mhs)['total'] ?? 0);

// 3. Mitra industri unik di prodi admin
$q_mitra = mysqli_query($conn, "SELECT COUNT(DISTINCT p.nama_perusahaan) AS total FROM penempatan p JOIN users u ON p.mahasiswa_id = u.id WHERE p.periode_id = $periode_id $where_prodi_u");
$jml_mitra = (int)(mysqli_fetch_assoc($q_mitra)['total'] ?? 0);

// 4. Perlu tindakan (belum ada dosen pembimbing)
$q_tindakan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM penempatan p JOIN users u ON p.mahasiswa_id = u.id WHERE p.periode_id = $periode_id AND (p.nama_dospem IS NULL OR p.nama_dospem = '') $where_prodi_u");
$jml_tindakan = (int)(mysqli_fetch_assoc($q_tindakan)['total'] ?? 0);

// Daftar pengajuan terbaru khusus prodi admin
$list_pengajuan = [];
$q_list = mysqli_query($conn, "
    SELECT p.*, u.nama AS nama_mhs, u.nim, u.prodi, pr.nama_periode
    FROM penempatan p
    JOIN users u ON p.mahasiswa_id = u.id
    LEFT JOIN periode pr ON p.periode_id = pr.id
    WHERE p.periode_id = $periode_id $where_prodi_u
    ORDER BY p.id DESC LIMIT 10
");
if ($q_list) {
    while ($r = mysqli_fetch_assoc($q_list)) {
        $list_pengajuan[] = $r;
    }
}

include '../includes/layout_top.php';
?>

<div class="hero-banner">
    <div>
        <div class="stat-label">ADMIN PRODI • <?= e(strtoupper($prodi_admin ?: 'SEMUA PRODI')) ?></div>
        <h1>Selamat pagi, <?= e($user['nama']) ?>.</h1>
        <p>Satu langkah kecil hari ini, satu progres nyata untuk PKL-mu.</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="mahasiswa.php" class="btn btn-outline" style="background:#fff;">+ Input Mahasiswa Sem. 7</a>
        <button class="btn btn-primary" onclick="alert('Laporan periodik prodi <?= e($prodi_admin) ?> diekspor!')">⬇ Ekspor Data PKL</button>
    </div>
</div>

<div class="stats-grid-4">
    <div class="stat-card">
        <div class="stat-label">PENGAJUAN BARU</div>
        <div class="stat-value"><?= $jml_pengajuan_baru ?></div>
        <div class="stat-sub">Perlu verifikasi berkas</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">MAHASISWA AKTIF</div>
        <div class="stat-value"><?= $jml_mahasiswa ?></div>
        <div class="stat-sub">Prodi <?= e($prodi_admin) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">MITRA INDUSTRI</div>
        <div class="stat-value"><?= $jml_mitra ?></div>
        <div class="stat-sub">Perusahaan mitra prodi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">PERLU TINDAKAN</div>
        <div class="stat-value"><?= $jml_tindakan ?></div>
        <div class="stat-sub">Penetapan dospem</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Pengajuan Terbaru (<?= e($prodi_admin) ?>)</div>
            <div class="card-subtitle">Data pengajuan dan penempatan PKL mahasiswa program studi Anda.</div>
        </div>
        <a href="pengajuan.php" class="btn btn-soft btn-sm">Kelola semua pengajuan →</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>NAMA / NIM</th>
                    <th>KETERANGAN</th>
                    <th>PERIODE</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_pengajuan)): ?>
                    <?php foreach ($list_pengajuan as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_mhs']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td><?= e($row['nama_perusahaan']) ?> • <?= e($row['posisi']) ?></td>
                        <td><?= e($row['nama_periode'] ?? '2026/2027 Ganjil') ?></td>
                        <td>
                            <?php if ($row['status_pkl'] === 'aktif'): ?>
                                <span class="badge badge-success">• Aktif</span>
                            <?php elseif ($row['status_pkl'] === 'selesai'): ?>
                                <span class="badge badge-info">• Selesai</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center;color:#64748b;">Belum ada pengajuan PKL untuk prodi <?= e($prodi_admin) ?>.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>