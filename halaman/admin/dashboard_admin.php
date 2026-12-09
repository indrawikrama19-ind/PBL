<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('admin');
$page_title = "Ringkasan";

$user = $_SESSION['user'];
$prodi_admin = trim($user['admin_jurusan'] ?? $user['prodi'] ?? '');

// Filter prodi/jurusan (mendukung kode singkat TI/TMJ/TMD/RKS maupun nama lengkap seperti Teknik Informatika)
$where_prodi_m = "";
$where_prodi_p = "";
if ($prodi_admin !== '') {
    $esc = mysqli_real_escape_string($conn, $prodi_admin);
    if (strtoupper($prodi_admin) === 'TI') {
        $where_prodi_m = " AND (m.prodi_jurusan = 'TI' OR m.prodi_jurusan LIKE '%Teknik Informatika%')";
        $where_prodi_p = " AND (p.prodi = 'TI' OR p.prodi LIKE '%Teknik Informatika%')";
    } else {
        $where_prodi_m = " AND m.prodi_jurusan LIKE '%$esc%'";
        $where_prodi_p = " AND p.prodi LIKE '%$esc%'";
    }
}

// 1. Pengajuan baru / terdaftar di jurusan admin
$q_baru = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengajuan_pkl p WHERE 1=1 $where_prodi_p");
$jml_pengajuan_baru = (int)(mysqli_fetch_assoc($q_baru)['total'] ?? 0);

// 2. Mahasiswa aktif di jurusan admin
$q_mhs = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mahasiswa m WHERE 1=1 $where_prodi_m");
$jml_mahasiswa = (int)(mysqli_fetch_assoc($q_mhs)['total'] ?? 0);

// 3. Mitra industri terdaftar
$q_mitra = mysqli_query($conn, "SELECT COUNT(*) AS total FROM perusahaan");
$jml_mitra = (int)(mysqli_fetch_assoc($q_mitra)['total'] ?? 0);

// 4. Perlu tindakan (laporan akhir masih pending di jurusan admin)
$q_tindakan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM laporan_akhir la JOIN pengajuan_pkl p ON la.pengajuan_id = p.pengajuan_id WHERE la.status_verifikasi = 'pending' $where_prodi_p");
$jml_tindakan = (int)(mysqli_fetch_assoc($q_tindakan)['total'] ?? 0);

// Daftar pengajuan terbaru khusus jurusan admin
$list_pengajuan = [];
$q_list = mysqli_query($conn, "
    SELECT p.*, m.periode
    FROM pengajuan_pkl p
    LEFT JOIN mahasiswa m ON p.user_id = m.user_id
    WHERE 1=1 $where_prodi_p
    ORDER BY p.pengajuan_id DESC LIMIT 10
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
                            <strong><?= e($row['nama_lengkap']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td><?= e($row['prodi']) ?> • <?= e($row['alamat'] ?: '-') ?></td>
                        <td><?= e($row['periode'] ?? '2026/2027 Ganjil') ?></td>
                        <td><span class="badge badge-success">• Aktif</span></td>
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