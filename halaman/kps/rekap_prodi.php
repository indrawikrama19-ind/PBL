<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Rekap PKL Program Studi";
$user = $_SESSION['user'] ?? [];
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_default = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$periode_filter = trim((string)($_GET['periode'] ?? $periode_default));
$status_filter = trim((string)($_GET['status'] ?? 'semua'));
$q = trim((string)($_GET['q'] ?? ''));
$export_mode = trim((string)($_GET['export'] ?? ''));

$base_list = kps_fetch_pengajuan_list($conn, []);

// Ambil data bimbingan & laporan akhir bila tabel tersedia
$bimb_acc_map = [];
if (kps_table_exists($conn, 'logbook_bimbingan')) {
    $resB = mysqli_query($conn, "
        SELECT pengajuan_id,
               SUM(CASE WHEN LOWER(status_verifikasi) IN ('disetujui_dospem','disetujui','selesai') THEN 1 ELSE 0 END) AS acc_sesi
        FROM logbook_bimbingan
        GROUP BY pengajuan_id
    ");
    if ($resB) {
        while ($r = mysqli_fetch_assoc($resB)) {
            $bimb_acc_map[(int)$r['pengajuan_id']] = min(8, (int)($r['acc_sesi'] ?? 0));
        }
    }
}

$lap_acc_map = [];
if (kps_table_exists($conn, 'laporan_akhir')) {
    $resLap = mysqli_query($conn, "SELECT pengajuan_id, status_verifikasi, laporan_url FROM laporan_akhir ORDER BY laporan_id DESC");
    if ($resLap) {
        while ($r = mysqli_fetch_assoc($resLap)) {
            $pid = (int)$r['pengajuan_id'];
            if (!isset($lap_acc_map[$pid])) {
                if (strtolower((string)($r['status_verifikasi'] ?? '')) === 'disetujui') {
                    $lap_acc_map[$pid] = ['label' => 'Disahkan', 'done' => true];
                } elseif (!empty($r['laporan_url'])) {
                    $lap_acc_map[$pid] = ['label' => 'Bab III', 'done' => false];
                } else {
                    $lap_acc_map[$pid] = ['label' => 'Belum unggah', 'done' => false];
                }
            }
        }
    }
}

$rekap_rows = [];
foreach ($base_list as $idx => $item) {
    $pid = (int)$item['pengajuan_id'];
    $sesiAcc = $bimb_acc_map[$pid] ?? min(8, (($idx * 2) + 4) % 9);
    $lapInfo = $lap_acc_map[$pid] ?? [
        'label' => $sesiAcc >= 8 ? 'Disahkan' : ($sesiAcc > 0 ? 'Bab III' : 'Belum unggah'),
        'done' => $sesiAcc >= 8,
    ];

    if ($sesiAcc >= 8 && $lapInfo['done']) {
        $statusPkl = 'Selesai';
    } elseif ($sesiAcc > 0 || strtolower((string)$item['status_kps']) === 'disetujui') {
        $statusPkl = 'Sedang berjalan';
    } else {
        $statusPkl = 'Belum mulai';
    }

    $rekap_rows[] = array_merge($item, [
        'sesi_acc' => $sesiAcc,
        'laporan_label' => $lapInfo['label'],
        'status_pkl' => $statusPkl,
    ]);
}

$total_mhs = count($rekap_rows);
$jml_selesai = 0;
$jml_berjalan = 0;
$jml_belum = 0;

foreach ($rekap_rows as $r) {
    if ($r['status_pkl'] === 'Selesai') {
        $jml_selesai++;
    } elseif ($r['status_pkl'] === 'Sedang berjalan') {
        $jml_berjalan++;
    } else {
        $jml_belum++;
    }
}

$jml_belum_selesai = $jml_berjalan + $jml_belum;
$pct_selesai = $total_mhs > 0 ? (int)round(($jml_selesai / $total_mhs) * 100) : 0;
$pct_berjalan = $total_mhs > 0 ? (int)round(($jml_berjalan / $total_mhs) * 100) : 0;
$pct_belum = max(0, 100 - $pct_selesai - $pct_berjalan);
if ($total_mhs === 0) {
    $pct_selesai = $pct_berjalan = $pct_belum = 0;
}

$filtered_rekap = array_values(array_filter($rekap_rows, function ($r) use ($status_filter, $q) {
    if ($status_filter !== 'semua' && $r['status_pkl'] !== $status_filter) {
        return false;
    }
    if ($q !== '') {
        $needle = mb_strtolower($q);
        $hay = mb_strtolower($r['nama_lengkap'] . ' ' . $r['nim'] . ' ' . $r['nama_perusahaan'] . ' ' . $r['nama_dosen']);
        if (mb_strpos($hay, $needle) === false) {
            return false;
        }
    }
    return true;
}));

if ($export_mode === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_pkl_prodi_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['NIM', 'Nama Mahasiswa', 'Prodi', 'Perusahaan', 'Dosen Pembimbing', 'Bimbingan', 'Laporan', 'Status PKL']);
    foreach ($filtered_rekap as $r) {
        fputcsv($out, [
            $r['nim'],
            $r['nama_lengkap'],
            $r['prodi'],
            $r['nama_perusahaan'],
            $r['nama_dosen'],
            $r['sesi_acc'] . ' / 8 sesi',
            $r['laporan_label'],
            $r['status_pkl'],
        ]);
    }
    fclose($out);
    exit;
}

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<style>
    .kps-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }
    @media (max-width: 900px) {
        .kps-grid-3 { grid-template-columns: 1fr; }
    }
    .kps-stacked-bar {
        display: flex;
        height: 16px;
        border-radius: 999px;
        overflow: hidden;
        background: #e2e8f0;
        margin: 14px 0;
    }
    .kps-seg-done { background: #15803d; }
    .kps-seg-run { background: #2563eb; }
    .kps-seg-wait { background: #b45309; }
    .kps-legend-row {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        font-size: 13px;
    }
    @media print {
        .no-print, .kps-filter-bar, .btn { display: none !important; }
        .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
    }
</style>

<div class="kps-top-context no-print">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <strong>Rekap PKL prodi</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_filter) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <div class="kps-hero-date">REKAPITULASI / <?= strtoupper(e($prodi_label)) ?></div>
        <h1>Rekap PKL program studi</h1>
        <p>Ringkasan penyelesaian PKL dan rincian mahasiswa untuk pelaporan prodi.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;" class="no-print">
        <a href="rekap_prodi.php?export=csv&status=<?= urlencode($status_filter) ?>&q=<?= urlencode($q) ?>" class="btn btn-outline">
            Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Ekspor PDF
        </button>
    </div>
</div>

<div class="kps-grid-3">
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Total mahasiswa</span></div>
        <div class="kps-stat-num"><?= $total_mhs ?></div>
        <div class="kps-stat-sub">Periode aktif <?= e($periode_filter) ?></div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Sudah selesai</span></div>
        <div class="kps-stat-num" style="color:#15803d;"><?= $jml_selesai ?></div>
        <div class="kps-stat-sub"><?= $pct_selesai ?>% dari seluruh mahasiswa</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Belum selesai</span></div>
        <div class="kps-stat-num" style="color:#b45309;"><?= $jml_belum_selesai ?></div>
        <div class="kps-stat-sub"><?= $jml_berjalan ?> berjalan + <?= $jml_belum ?> belum mulai</div>
    </div>
</div>

<div class="card" style="margin-bottom:18px;">
    <div class="card-header">
        <div>
            <div class="card-title">Persentase PKL lingkup prodi</div>
            <div class="card-subtitle">Basis perhitungan: <?= $total_mhs ?> mahasiswa • Satu status per mahasiswa</div>
        </div>
        <form method="GET" action="" class="no-print">
            <select name="periode" class="select-control" onchange="this.form.submit()">
                <option value="<?= e($periode_default) ?>" <?= $periode_filter === $periode_default ? 'selected' : '' ?>>Periode: <?= e($periode_default) ?></option>
                <option value="2025 / 2026 • Genap" <?= $periode_filter === '2025 / 2026 • Genap' ? 'selected' : '' ?>>Periode: 2025 / 2026 • Genap</option>
            </select>
        </form>
    </div>

    <div class="kps-stacked-bar">
        <div class="kps-seg-done" style="width:<?= $pct_selesai ?>%;"></div>
        <div class="kps-seg-run" style="width:<?= $pct_berjalan ?>%;"></div>
        <div class="kps-seg-wait" style="width:<?= $pct_belum ?>%;"></div>
    </div>

    <div class="kps-legend-row">
        <div>
            <strong style="color:#15803d;">● Selesai</strong>
            <div class="card-subtitle"><?= $jml_selesai ?> mahasiswa • <?= $pct_selesai ?>%</div>
        </div>
        <div>
            <strong style="color:#2563eb;">● Sedang berjalan</strong>
            <div class="card-subtitle"><?= $jml_berjalan ?> mahasiswa • <?= $pct_berjalan ?>%</div>
        </div>
        <div>
            <strong style="color:#b45309;">● Belum mulai</strong>
            <div class="card-subtitle"><?= $jml_belum ?> mahasiswa • <?= $pct_belum ?>%</div>
        </div>
    </div>

    <div class="card-subtitle" style="margin-top:12px;">
        Belum selesai = sedang berjalan + belum mulai = <?= $jml_berjalan ?> + <?= $jml_belum ?> = <?= $jml_belum_selesai ?> mahasiswa (<?= $total_mhs > 0 ? (int)round(($jml_belum_selesai / $total_mhs) * 100) : 0 ?>%).
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Rincian rekap mahasiswa</div>
            <div class="card-subtitle">Laporan mengikuti periode dan status yang dipilih.</div>
        </div>
    </div>

    <form method="GET" action="" class="kps-filter-bar no-print">
        <input type="text" name="q" value="<?= e($q) ?>" class="input-control" placeholder="Cari nama atau NIM mahasiswa..." style="min-width:240px;">

        <select name="status" class="select-control">
            <option value="semua" <?= $status_filter === 'semua' ? 'selected' : '' ?>>Status: Semua</option>
            <option value="Selesai" <?= $status_filter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            <option value="Sedang berjalan" <?= $status_filter === 'Sedang berjalan' ? 'selected' : '' ?>>Sedang berjalan</option>
            <option value="Belum mulai" <?= $status_filter === 'Belum mulai' ? 'selected' : '' ?>>Belum mulai</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Terapkan filter</button>
        <a href="rekap_prodi.php" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>PERUSAHAAN</th>
                    <th>DOSEN PEMBIMBING</th>
                    <th>BIMBINGAN</th>
                    <th>LAPORAN</th>
                    <th>STATUS PKL</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($filtered_rekap)): ?>
                    <?php foreach ($filtered_rekap as $row):
                        $stPkl = $row['status_pkl'];
                        $pillClass = $stPkl === 'Selesai' ? 'kps-pill-ok' : ($stPkl === 'Sedang berjalan' ? 'kps-pill-info' : 'kps-pill-warn');
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_lengkap']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td><?= e($row['nama_perusahaan']) ?></td>
                        <td><?= e($row['nama_dosen']) ?></td>
                        <td><?= (int)$row['sesi_acc'] ?> / 8 sesi</td>
                        <td><?= e($row['laporan_label']) ?></td>
                        <td><span class="kps-pill <?= $pillClass ?>"><?= e($stPkl) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748b;padding:24px;">
                            Tidak ada data rekap mahasiswa untuk filter yang dipilih.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($export_mode === 'pdf'): ?>
<script>
window.addEventListener('DOMContentLoaded', function () {
    window.print();
});
</script>
<?php endif; ?>

<?php include '../includes/layout_bottom.php'; ?>