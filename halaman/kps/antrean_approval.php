<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Antrean Approval Tahap 2";
$user = $_SESSION['user'] ?? [];
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$q = trim((string)($_GET['q'] ?? ''));
$perusahaan = trim((string)($_GET['perusahaan'] ?? 'semua'));
$status_kps = trim((string)($_GET['status'] ?? 'menunggu'));
$tanggal_dari = trim((string)($_GET['dari'] ?? ''));
$tanggal_sampai = trim((string)($_GET['sampai'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'terlama'));

$semua_tahap2 = kps_fetch_pengajuan_list($conn, ['only_stage2' => true]);
$daftar_perusahaan = [];
foreach ($semua_tahap2 as $row) {
    $daftar_perusahaan[$row['nama_perusahaan']] = true;
}
ksort($daftar_perusahaan);

$filtered = kps_fetch_pengajuan_list($conn, [
    'only_stage2' => true,
    'q' => $q,
    'perusahaan' => $perusahaan,
    'status_kps' => $status_kps,
    'tanggal_dari' => $tanggal_dari,
    'tanggal_sampai' => $tanggal_sampai,
    'sort' => $sort,
]);

$jml_menunggu = 0;
$jml_admin_verif = 0;
$max_hari_antre = 0;
foreach ($semua_tahap2 as $row) {
    if (strtolower((string)$row['status_kps']) === 'menunggu') {
        $jml_menunggu++;
        if ((int)$row['hari_antre'] > $max_hari_antre) {
            $max_hari_antre = (int)$row['hari_antre'];
        }
    }
    if (in_array(strtolower((string)$row['status_admin']), ['terverifikasi', 'disetujui', 'lolos', 'approved'], true)) {
        $jml_admin_verif++;
    }
}

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <strong>Antrean approval</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <div class="kps-hero-date">PERSETUJUAN / TAHAP 2 KPS</div>
        <h1>Antrean approval KPS</h1>
        <p>Prioritaskan pengajuan terlama yang sudah lolos verifikasi administrasi tahap 1.</p>
    </div>
    <a href="dashboard_kps.php" class="btn btn-outline">← Kembali ke Ringkasan</a>
</div>

<div class="kps-grid-4">
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Menunggu KPS</span></div>
        <div class="kps-stat-num" style="color:#2563eb;"><?= $jml_menunggu ?></div>
        <div class="kps-stat-sub">Seluruhnya berada di tahap 2</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Admin terverifikasi</span></div>
        <div class="kps-stat-num" style="color:#15803d;"><?= $jml_admin_verif ?> / <?= count($semua_tahap2) ?></div>
        <div class="kps-stat-sub">Berkas administrasi lengkap</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Antrean terlama</span></div>
        <div class="kps-stat-num" style="color:#b45309;"><?= $max_hari_antre > 0 ? $max_hari_antre . ' hari' : '0 hari' ?></div>
        <div class="kps-stat-sub">Menunggu keputusan tahap 2</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Alur persetujuan</span></div>
        <div class="kps-stat-num">2 tahap</div>
        <div class="kps-stat-sub">Admin → KPS → keputusan</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Pengajuan siap ditinjau</div>
            <div class="card-subtitle"><?= count($filtered) ?> pengajuan • <?= $sort === 'terbaru' ? 'Urutan terbaru lebih dahulu' : 'Urutan terlama lebih dahulu' ?></div>
        </div>
    </div>

    <form method="GET" action="" class="kps-filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" class="input-control" placeholder="Cari nama / NIM / nomor pengajuan..." style="min-width:230px;">
        <input type="date" name="dari" value="<?= e($tanggal_dari) ?>" class="input-control" title="Tanggal mulai">
        <input type="date" name="sampai" value="<?= e($tanggal_sampai) ?>" class="input-control" title="Tanggal akhir">

        <select name="perusahaan" class="select-control">
            <option value="semua">Perusahaan: Semua</option>
            <?php foreach (array_keys($daftar_perusahaan) as $namaPr): ?>
                <option value="<?= e($namaPr) ?>" <?= $perusahaan === $namaPr ? 'selected' : '' ?>><?= e($namaPr) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="select-control">
            <option value="menunggu" <?= $status_kps === 'menunggu' ? 'selected' : '' ?>>Status: Menunggu</option>
            <option value="disetujui" <?= $status_kps === 'disetujui' ? 'selected' : '' ?>>Status: Disetujui</option>
            <option value="ditolak" <?= $status_kps === 'ditolak' ? 'selected' : '' ?>>Status: Ditolak</option>
            <option value="semua" <?= $status_kps === 'semua' ? 'selected' : '' ?>>Status: Semua</option>
        </select>

        <select name="sort" class="select-control">
            <option value="terlama" <?= $sort === 'terlama' ? 'selected' : '' ?>>Terlama</option>
            <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
            <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama A-Z</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        <a href="antrean_approval.php" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <div class="alert alert-info" style="margin-bottom:16px;">
        ✓ Tahap 1 Admin selesai. Tinjau kesesuaian akademik dan rencana PKL sebelum memberikan keputusan.
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>PERUSAHAAN / POSISI</th>
                    <th>DIAJUKAN</th>
                    <th>VERIFIKASI ADMIN</th>
                    <th>STATUS KPS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($filtered)): ?>
                    <?php foreach ($filtered as $row):
                        $stKps = strtolower((string)$row['status_kps']);
                        $kpsClass = in_array($stKps, ['disetujui', 'approved'], true)
                            ? 'kps-pill-ok'
                            : (in_array($stKps, ['ditolak', 'rejected'], true) ? 'kps-pill-bad' : 'kps-pill-warn');
                        $kpsLabel = in_array($stKps, ['disetujui', 'approved'], true)
                            ? 'Disetujui'
                            : (in_array($stKps, ['ditolak', 'rejected'], true) ? 'Ditolak' : 'Menunggu');
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_lengkap']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?> • <?= e($row['kode_pengajuan']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($row['nama_perusahaan']) ?></strong>
                            <div class="card-subtitle"><?= e($row['posisi']) ?></div>
                        </td>
                        <td><?= e($row['tanggal_pengajuan']) ?></td>
                        <td><span class="kps-pill kps-pill-ok">Terverifikasi</span></td>
                        <td><span class="kps-pill <?= $kpsClass ?>"><?= e($kpsLabel) ?></span></td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="review_pengajuan.php?id=<?= (int)$row['pengajuan_id'] ?>" class="btn btn-soft btn-sm">Review →</a>
                                <?php if ($kpsLabel === 'Menunggu'): ?>
                                    <a href="reject_pengajuan.php?id=<?= (int)$row['pengajuan_id'] ?>" class="btn btn-outline btn-sm" style="border-color:#fca5a5;color:#b91c1c;">Reject</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748b;padding:24px;">
                            Tidak ada data pengajuan yang sesuai dengan filter saat ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>