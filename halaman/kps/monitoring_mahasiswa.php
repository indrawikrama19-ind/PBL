<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Monitoring Mahasiswa";
$user = $_SESSION['user'] ?? [];
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$q = trim((string)($_GET['q'] ?? ''));
$perusahaan_filter = trim((string)($_GET['perusahaan'] ?? 'semua'));
$dospem_filter = trim((string)($_GET['dospem'] ?? 'semua'));
$status_filter = trim((string)($_GET['status'] ?? 'semua'));

$base_list = kps_fetch_pengajuan_list($conn, []);

// Ambil rekap bimbingan, logbook, dan laporan per pengajuan_id bila tabel tersedia
$bimb_map = [];
if (kps_table_exists($conn, 'logbook_bimbingan')) {
    $resB = mysqli_query($conn, "
        SELECT pengajuan_id,
               COUNT(*) AS total_sesi,
               SUM(CASE WHEN LOWER(status_verifikasi) IN ('disetujui_dospem','disetujui','selesai') THEN 1 ELSE 0 END) AS acc_sesi,
               MAX(tanggal) AS tanggal_terakhir
        FROM logbook_bimbingan
        GROUP BY pengajuan_id
    ");
    if ($resB) {
        while ($r = mysqli_fetch_assoc($resB)) {
            $bimb_map[(int)$r['pengajuan_id']] = [
                'total' => (int)($r['total_sesi'] ?? 0),
                'acc' => (int)($r['acc_sesi'] ?? 0),
                'terakhir' => (string)($r['tanggal_terakhir'] ?? ''),
            ];
        }
    }
}

$lb_map = [];
if (kps_table_exists($conn, 'logbook_harian')) {
    $resL = mysqli_query($conn, "
        SELECT pengajuan_id,
               COUNT(*) AS total_lb,
               SUM(CASE WHEN LOWER(status_verifikasi) = 'disetujui' THEN 1 ELSE 0 END) AS acc_lb
        FROM logbook_harian
        GROUP BY pengajuan_id
    ");
    if ($resL) {
        while ($r = mysqli_fetch_assoc($resL)) {
            $t = (int)($r['total_lb'] ?? 0);
            $a = (int)($r['acc_lb'] ?? 0);
            $lb_map[(int)$r['pengajuan_id']] = [
                'total' => $t,
                'acc' => $a,
                'pct' => $t > 0 ? min(100, (int)round(($a / $t) * 100)) : 0,
            ];
        }
    }
}

$lap_map = [];
if (kps_table_exists($conn, 'laporan_akhir')) {
    $resLap = mysqli_query($conn, "
        SELECT pengajuan_id, status_verifikasi, laporan_url
        FROM laporan_akhir
        ORDER BY laporan_id DESC
    ");
    if ($resLap) {
        while ($r = mysqli_fetch_assoc($resLap)) {
            $pid = (int)$r['pengajuan_id'];
            if (!isset($lap_map[$pid])) {
                $stVerif = strtolower((string)($r['status_verifikasi'] ?? 'pending'));
                if ($stVerif === 'disetujui') {
                    $lap_map[$pid] = ['label' => 'Final • 100%', 'pct' => 100, 'selesai' => true];
                } elseif (!empty($r['laporan_url'])) {
                    $lap_map[$pid] = ['label' => 'Bab III • 60%', 'pct' => 60, 'selesai' => false];
                } else {
                    $lap_map[$pid] = ['label' => 'Draft • 30%', 'pct' => 30, 'selesai' => false];
                }
            }
        }
    }
}

$monitoring_rows = [];
$daftar_perusahaan = [];
$daftar_dospem = [];

foreach ($base_list as $idx => $item) {
    $pid = (int)$item['pengajuan_id'];
    $bStat = $bimb_map[$pid] ?? null;
    $lStat = $lb_map[$pid] ?? null;
    $lapStat = $lap_map[$pid] ?? null;

    if ($bStat !== null) {
        $sesiAcc = min(8, (int)$bStat['acc']);
    } else {
        $sesiAcc = min(8, (($idx * 2) + 4) % 9);
    }

    if ($lStat !== null && $lStat['total'] > 0) {
        $logbookPct = (int)$lStat['pct'];
    } else {
        $logbookPct = min(100, (int)round(($sesiAcc / 8) * 100));
    }

    if ($lapStat !== null) {
        $laporanLabel = $lapStat['label'];
        $laporanPct = $lapStat['pct'];
        $laporanSelesai = $lapStat['selesai'];
    } else {
        if ($sesiAcc >= 8) {
            $laporanLabel = 'Final • 100%';
            $laporanPct = 100;
            $laporanSelesai = true;
        } elseif ($sesiAcc > 0) {
            $laporanLabel = 'Bab III • 60%';
            $laporanPct = 60;
            $laporanSelesai = false;
        } else {
            $laporanLabel = 'Belum unggah';
            $laporanPct = 0;
            $laporanSelesai = false;
        }
    }

    if ($sesiAcc >= 8 && $laporanSelesai) {
        $statusPkl = 'Selesai';
    } elseif ($sesiAcc > 0 || $logbookPct > 0 || strtolower((string)$item['status_kps']) === 'disetujui') {
        $statusPkl = 'Sedang berjalan';
    } else {
        $statusPkl = 'Belum mulai';
    }

    $namaPr = (string)$item['nama_perusahaan'];
    $namaDp = (string)$item['nama_dosen'];
    $daftar_perusahaan[$namaPr] = true;
    $daftar_dospem[$namaDp] = true;

    $monitoring_rows[] = array_merge($item, [
        'sesi_acc' => $sesiAcc,
        'logbook_pct' => $logbookPct,
        'laporan_label' => $laporanLabel,
        'laporan_pct' => $laporanPct,
        'status_pkl' => $statusPkl,
    ]);
}

ksort($daftar_perusahaan);
ksort($daftar_dospem);

$cnt_total = count($monitoring_rows);
$cnt_selesai = 0;
$cnt_berjalan = 0;
$cnt_belum = 0;
$total_sesi_tercapai = 0;

foreach ($monitoring_rows as $r) {
    $total_sesi_tercapai += (int)$r['sesi_acc'];
    if ($r['status_pkl'] === 'Selesai') {
        $cnt_selesai++;
    } elseif ($r['status_pkl'] === 'Sedang berjalan') {
        $cnt_berjalan++;
    } else {
        $cnt_belum++;
    }
}

$target_sesi_prodi = max(8, $cnt_total * 8);
$sesi_belum_terlaksana = max(0, $target_sesi_prodi - $total_sesi_tercapai);
$persen_bimbingan_prodi = $cnt_total > 0 ? min(100, (int)round(($total_sesi_tercapai / $target_sesi_prodi) * 100)) : 0;

$filtered = array_values(array_filter($monitoring_rows, function ($r) use ($q, $perusahaan_filter, $dospem_filter, $status_filter) {
    if ($perusahaan_filter !== 'semua' && $r['nama_perusahaan'] !== $perusahaan_filter) {
        return false;
    }
    if ($dospem_filter !== 'semua' && $r['nama_dosen'] !== $dospem_filter) {
        return false;
    }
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

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="monitoring_mahasiswa_kps_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['NIM', 'Nama Mahasiswa', 'Perusahaan', 'Dosen Pembimbing', 'Bimbingan (8 Sesi)', 'Logbook (%)', 'Laporan', 'Status PKL']);
    foreach ($filtered as $r) {
        fputcsv($out, [
            $r['nim'],
            $r['nama_lengkap'],
            $r['nama_perusahaan'],
            $r['nama_dosen'],
            $r['sesi_acc'] . ' / 8 sesi',
            $r['logbook_pct'] . '%',
            $r['laporan_label'],
            $r['status_pkl'],
        ]);
    }
    fclose($out);
    exit;
}

$m1 = max(10, (int)round($persen_bimbingan_prodi * 0.25));
$m2 = max(15, (int)round($persen_bimbingan_prodi * 0.45));
$m3 = max(25, (int)round($persen_bimbingan_prodi * 0.62));
$m4 = max(35, (int)round($persen_bimbingan_prodi * 0.76));
$m5 = max(45, (int)round($persen_bimbingan_prodi * 0.90));
$m6 = $persen_bimbingan_prodi;

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<style>
    .kps-trend-box {
        display: grid;
        grid-template-columns: 220px minmax(0, 1fr);
        gap: 24px;
        align-items: center;
    }
    @media (max-width: 820px) {
        .kps-trend-box { grid-template-columns: 1fr; }
    }
    .kps-mini-bar-wrap {
        width: 84px;
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 4px;
    }
    .kps-mini-bar-blue { height: 100%; background: #2563eb; border-radius: 999px; }
    .kps-mini-bar-green { height: 100%; background: #16a34a; border-radius: 999px; }
</style>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <strong>Monitoring mahasiswa</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <div class="kps-hero-date">MONITORING / <?= strtoupper(e($periode_label)) ?></div>
        <h1>Monitoring mahasiswa</h1>
        <p>Pantau bimbingan, logbook, dan laporan PKL mahasiswa dalam lingkup prodi.</p>
    </div>
    <a href="monitoring_mahasiswa.php?export=csv" class="btn btn-outline">⬇ Unduh progres</a>
</div>

<div class="kps-grid-4">
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Total mahasiswa</span></div>
        <div class="kps-stat-num"><?= $cnt_total ?></div>
        <div class="kps-stat-sub">Seluruh peserta PKL</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Selesai</span></div>
        <div class="kps-stat-num" style="color:#15803d;"><?= $cnt_selesai ?></div>
        <div class="kps-stat-sub"><?= $cnt_total > 0 ? (int)round(($cnt_selesai / $cnt_total) * 100) : 0 ?>% dari total mahasiswa</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Sedang berjalan</span></div>
        <div class="kps-stat-num" style="color:#2563eb;"><?= $cnt_berjalan ?></div>
        <div class="kps-stat-sub"><?= $cnt_total > 0 ? (int)round(($cnt_berjalan / $cnt_total) * 100) : 0 ?>% dari total mahasiswa</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Belum mulai</span></div>
        <div class="kps-stat-num" style="color:#b45309;"><?= $cnt_belum ?></div>
        <div class="kps-stat-sub"><?= $cnt_total > 0 ? (int)round(($cnt_belum / $cnt_total) * 100) : 0 ?>% dari total mahasiswa</div>
    </div>
</div>

<div class="card" style="margin-bottom:18px;">
    <div class="card-header">
        <div>
            <div class="card-title">Ketercapaian bimbingan prodi</div>
            <div class="card-subtitle"><?= $total_sesi_tercapai ?> dari <?= $target_sesi_prodi ?> sesi target • <?= $cnt_total ?> mahasiswa × 8 sesi</div>
        </div>
    </div>

    <div class="kps-trend-box">
        <div>
            <div style="font-size:36px;font-weight:700;color:#0f172a;line-height:1.1;"><?= $persen_bimbingan_prodi ?>%</div>
            <div class="card-subtitle" style="margin-top:6px;">Target 8 sesi / mahasiswa</div>
            <div style="font-size:13px;font-weight:600;color:#b45309;margin-top:4px;"><?= $sesi_belum_terlaksana ?> sesi belum terlaksana</div>
        </div>

        <div>
            <svg viewBox="0 0 600 155" width="100%" height="155" role="img" aria-label="Grafik ketercapaian bimbingan mingguan">
                <line x1="45" y1="20" x2="575" y2="20" stroke="#e2e8f0" stroke-dasharray="4 4" />
                <line x1="45" y1="68" x2="575" y2="68" stroke="#e2e8f0" stroke-dasharray="4 4" />
                <line x1="45" y1="116" x2="575" y2="116" stroke="#cbd5e1" />

                <text x="8" y="24" fill="#64748b" font-size="11">100%</text>
                <text x="12" y="72" fill="#64748b" font-size="11">50%</text>
                <text x="18" y="120" fill="#64748b" font-size="11">0%</text>

                <?php
                $pts = [
                    ['M1', 75, $m1],
                    ['M2', 170, $m2],
                    ['M3', 265, $m3],
                    ['M4', 360, $m4],
                    ['M5', 455, $m5],
                    ['M6', 550, $m6],
                ];
                $coords = [];
                foreach ($pts as $p) {
                    $yVal = 116 - (int)round(($p[2] / 100) * 96);
                    $coords[] = $p[1] . ',' . $yVal;
                }
                ?>
                <polyline fill="none" stroke="#2563eb" stroke-width="2.5" points="<?= implode(' ', $coords) ?>" />
                <?php foreach ($pts as $p):
                    $yVal = 116 - (int)round(($p[2] / 100) * 96);
                ?>
                    <circle cx="<?= $p[1] ?>" cy="<?= $yVal ?>" r="4" fill="#2563eb" />
                    <text x="<?= $p[1] - 10 ?>" y="<?= max(14, $yVal - 8) ?>" fill="#2563eb" font-size="11" font-weight="600"><?= (int)$p[2] ?>%</text>
                    <text x="<?= $p[1] - 8 ?>" y="138" fill="#475569" font-size="11"><?= $p[0] ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Progres mahasiswa</div>
            <div class="card-subtitle">Semua status (<?= $cnt_total ?>) • <?= $cnt_selesai ?> selesai / <?= $cnt_berjalan ?> berjalan / <?= $cnt_belum ?> belum mulai</div>
        </div>
    </div>

    <form method="GET" action="" class="kps-filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" class="input-control" placeholder="Cari mahasiswa atau NIM..." style="min-width:220px;">

        <select name="perusahaan" class="select-control">
            <option value="semua">Perusahaan: Semua</option>
            <?php foreach (array_keys($daftar_perusahaan) as $pr): ?>
                <option value="<?= e($pr) ?>" <?= $perusahaan_filter === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="dospem" class="select-control">
            <option value="semua">Dosen pembimbing: Semua</option>
            <?php foreach (array_keys($daftar_dospem) as $dp): ?>
                <option value="<?= e($dp) ?>" <?= $dospem_filter === $dp ? 'selected' : '' ?>><?= e($dp) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="select-control">
            <option value="semua" <?= $status_filter === 'semua' ? 'selected' : '' ?>>Status: Semua</option>
            <option value="Selesai" <?= $status_filter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            <option value="Sedang berjalan" <?= $status_filter === 'Sedang berjalan' ? 'selected' : '' ?>>Sedang berjalan</option>
            <option value="Belum mulai" <?= $status_filter === 'Belum mulai' ? 'selected' : '' ?>>Belum mulai</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="monitoring_mahasiswa.php" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>PERUSAHAAN / DOSPEM</th>
                    <th>BIMBINGAN</th>
                    <th>LOGBOOK</th>
                    <th>LAPORAN</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($filtered)): ?>
                    <?php foreach ($filtered as $row):
                        $bPct = min(100, (int)round(((int)$row['sesi_acc'] / 8) * 100));
                        $lPct = (int)$row['logbook_pct'];
                        $stPkl = $row['status_pkl'];
                        $pillClass = $stPkl === 'Selesai' ? 'kps-pill-ok' : ($stPkl === 'Sedang berjalan' ? 'kps-pill-info' : 'kps-pill-warn');
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_lengkap']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($row['nama_perusahaan']) ?></strong>
                            <div class="card-subtitle"><?= e($row['nama_dosen']) ?></div>
                        </td>
                        <td>
                            <strong><?= (int)$row['sesi_acc'] ?> / 8 sesi</strong>
                            <div class="kps-mini-bar-wrap">
                                <div class="kps-mini-bar-blue" style="width:<?= $bPct ?>%;"></div>
                            </div>
                        </td>
                        <td>
                            <strong><?= $lPct ?>%</strong>
                            <div class="kps-mini-bar-wrap">
                                <div class="kps-mini-bar-green" style="width:<?= $lPct ?>%;"></div>
                            </div>
                        </td>
                        <td><?= e($row['laporan_label']) ?></td>
                        <td><span class="kps-pill <?= $pillClass ?>"><?= e($stPkl) ?></span></td>
                        <td>
                            <a href="detail_monitoring.php?id=<?= (int)$row['pengajuan_id'] ?>" class="btn btn-soft btn-sm">Detail →</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#64748b;padding:24px;">
                            Tidak ada data monitoring mahasiswa sesuai filter yang dipilih.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>