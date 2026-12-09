<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Detail Penempatan";
$parent_page = "pengajuan.php";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$id_pengajuan = (int)($_GET['id'] ?? 0);

$res_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE user_id = $uid LIMIT 1");
$mhs = $res_mhs ? mysqli_fetch_assoc($res_mhs) : null;
$periode_str = $mhs['periode'] ?? ($user['periode'] ?? '2026/2027 Ganjil');

if ($id_pengajuan > 0) {
    $res = mysqli_query($conn, "SELECT * FROM pengajuan_pkl WHERE pengajuan_id = $id_pengajuan AND user_id = $uid LIMIT 1");
} else {
    $res = mysqli_query($conn, "SELECT * FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC LIMIT 1");
}
$detail = $res ? mysqli_fetch_assoc($res) : null;

$res_pt = mysqli_query($conn, "SELECT * FROM perusahaan ORDER BY perusahaan_id ASC LIMIT 1");
$pt = $res_pt ? mysqli_fetch_assoc($res_pt) : null;

$res_dsn = mysqli_query($conn, "SELECT * FROM dosen_pembimbing ORDER BY dospem_id ASC LIMIT 1");
$dsn = $res_dsn ? mysqli_fetch_assoc($res_dsn) : null;

$nama_pt = $pt['nama_perusahaan'] ?? 'Belum ada data penempatan';
$divisi = $detail['prodi'] ?? ($mhs['prodi_jurusan'] ?? '-');
$posisi = 'Praktik Kerja Lapangan';
$alamat = $pt['alamat_perusahaan'] ?? ($detail['alamat'] ?? '-');
$pembimbing_ind = $pt['kontak_person'] ?? 'Belum ditentukan';
$nama_dospem = $dsn['nama_dosen'] ?? 'Belum ditentukan';

$tgl_mulai = '05 Jan';
$tgl_selesai = '30 Jun 2026';

$words_pt = explode(' ', trim($nama_pt));
$inisial_pt = strtoupper(substr($words_pt[0], 0, 1) . (isset($words_pt[1]) ? substr($words_pt[1], 0, 1) : ''));

$words_ind = explode(' ', trim($pembimbing_ind));
$inisial_ind = strtoupper(substr($words_ind[0], 0, 1) . (isset($words_ind[1]) ? substr($words_ind[1], 0, 1) : ''));

$words_dsn = explode(' ', trim($nama_dospem));
$inisial_dsn = strtoupper(substr($words_dsn[0], 0, 1) . (isset($words_dsn[1]) ? substr($words_dsn[1], 0, 1) : ''));

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <a href="pengajuan.php" style="color:#1a66d2;font-weight:600;font-size:13px;">← Kembali ke pengajuan PKL</a>
        <h1 style="margin-top:6px;">Detail penempatan</h1>
        <p>Informasi tempat PKL, pembimbing, dan dokumen pelaksanaan Anda.</p>
    </div>
    <?php if ($detail): ?>
        <span class="badge badge-success">Pelaksanaan Aktif</span>
    <?php else: ?>
        <span class="badge badge-warning">Menunggu / Belum Mulai</span>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div style="display:flex;align-items:center;gap:14px;">
            <div class="avatar-circle" style="width:52px;height:52px;font-size:18px;"><?= e($inisial_pt) ?></div>
            <div>
                <div class="stat-label">PENEMPATAN • <?= e(strtoupper($periode_str)) ?></div>
                <h2 style="font-size:20px;"><?= e($nama_pt) ?></h2>
                <p class="card-subtitle"><?= e($posisi) ?> (<?= e($divisi) ?>) • <?= e($alamat) ?></p>
            </div>
        </div>
        <div style="text-align:right;">
            <div class="stat-label">HARI AKTIF</div>
            <div style="font-size:22px;font-weight:800;color:#1a66d2;">42 / 60 hari (70%)</div>
            <div class="card-subtitle">Periode: <?= e($tgl_mulai) ?> - <?= e($tgl_selesai) ?></div>
        </div>
    </div>
</div>

<div class="form-grid-2">
    <div class="card">
        <div class="card-title" style="margin-bottom:14px;">Pembimbing industri</div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
            <div class="avatar-circle"><?= e($inisial_ind) ?></div>
            <div>
                <div class="mhs-name"><?= e($pembimbing_ind) ?></div>
                <div class="mhs-nim">Pembimbing industri • <?= e($nama_pt) ?></div>
            </div>
        </div>
        <p class="card-subtitle">Divisi: <?= e($divisi) ?></p>
        <p class="card-subtitle" style="margin-bottom:14px;">Lokasi penempatan: <?= e($alamat) ?></p>
        <a href="bimbingan.php" class="btn btn-soft btn-sm">Lihat jadwal bimbingan →</a>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:14px;">Dosen pembimbing</div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
            <div class="avatar-circle"><?= e($inisial_dsn) ?></div>
            <div>
                <div class="mhs-name"><?= e($nama_dospem) ?></div>
                <div class="mhs-nim">Dosen pembimbing akademik • Politeknik Negeri Jakarta</div>
            </div>
        </div>
        <p class="card-subtitle">Program Studi: <?= e($divisi) ?></p>
        <p class="card-subtitle" style="margin-bottom:14px;">Mahasiswa: <?= e($user['nama']) ?> (<?= e($user['nim']) ?>)</p>
        <a href="bimbingan.php" class="btn btn-soft btn-sm">Lihat jadwal bimbingan →</a>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>