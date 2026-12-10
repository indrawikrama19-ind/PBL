<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Kelayakan Akademik";
$user = $_SESSION['user'] ?? [];
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$tab = trim((string)($_GET['tab'] ?? 'semua'));
$q = trim((string)($_GET['q'] ?? ''));
$angkatan = trim((string)($_GET['angkatan'] ?? 'semua'));
$krs_filter = trim((string)($_GET['krs'] ?? 'semua'));
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 8;

$semua_data = kps_fetch_pengajuan_list($conn, []);

// Jika tabel pengajuan_pkl kosong namun tabel mahasiswa ada data, ambil dari mahasiswa
if (empty($semua_data) && kps_table_exists($conn, 'mahasiswa')) {
    $hasKelas = kps_column_exists($conn, 'mahasiswa', 'kelas');
    $selKelas = $hasKelas ? "COALESCE(kelas, '')" : "''";
    $resMhs = mysqli_query($conn, "SELECT mahasiswa_id, user_id, nim, nama_lengkap, COALESCE(prodi_jurusan, 'D4 Teknik Informatika') AS prodi, COALESCE(angkatan, 2023) AS angkatan, $selKelas AS kelas FROM mahasiswa ORDER BY nama_lengkap ASC");
    if ($resMhs) {
        $idx = 1;
        while ($m = mysqli_fetch_assoc($resMhs)) {
            $ipkVal = 3.50;
            $sksVal = 114;
            $krsVal = 'Aktif';
            $semua_data[] = [
                'pengajuan_id' => 0,
                'user_id' => (int)$m['user_id'],
                'nim' => (string)$m['nim'],
                'nama_lengkap' => (string)$m['nama_lengkap'],
                'prodi' => (string)$m['prodi'],
                'angkatan' => (string)$m['angkatan'],
                'kelas' => (string)$m['kelas'],
                'kode_pengajuan' => 'MHS-' . str_pad((string)$idx++, 4, '0', STR_PAD_LEFT),
                'nama_perusahaan' => '-',
                'posisi' => '-',
                'status_admin' => 'terverifikasi',
                'status_kps' => 'menunggu',
                'tanggal_pengajuan' => date('Y-m-d'),
                'ipk_num' => $ipkVal,
                'sks_num' => $sksVal,
                'krs_status' => $krsVal,
                'krs_ok' => true,
                'layak_status' => 'Layak',
                'progres_pct' => 50,
                'hari_antre' => 1,
            ];
        }
    }
}

$daftar_angkatan = [];
$cnt_memenuhi = 0;
$cnt_tidak = 0;
$cnt_review = 0;

foreach ($semua_data as $item) {
    if (!empty($item['angkatan'])) {
        $daftar_angkatan[(string)$item['angkatan']] = true;
    }
    if ($item['layak_status'] === 'Layak') {
        $cnt_memenuhi++;
    } elseif ($item['layak_status'] === 'Tidak memenuhi') {
        $cnt_tidak++;
    } else {
        $cnt_review++;
    }
}
krsort($daftar_angkatan);

$filtered = array_values(array_filter($semua_data, function ($item) use ($tab, $q, $angkatan, $krs_filter) {
    if ($tab === 'memenuhi' && $item['layak_status'] !== 'Layak') {
        return false;
    }
    if ($tab === 'tidak_memenuhi' && $item['layak_status'] !== 'Tidak memenuhi') {
        return false;
    }
    if ($tab === 'perlu_review' && $item['layak_status'] !== 'Perlu review') {
        return false;
    }

    if ($angkatan !== 'semua' && (string)$item['angkatan'] !== $angkatan) {
        return false;
    }

    if ($krs_filter !== 'semua') {
        $isAktif = (bool)$item['krs_ok'];
        if ($krs_filter === 'aktif' && !$isAktif) {
            return false;
        }
        if ($krs_filter === 'tidak_aktif' && $isAktif) {
            return false;
        }
    }

    if ($q !== '') {
        $needle = mb_strtolower($q);
        $haystack = mb_strtolower(($item['nama_lengkap'] ?? '') . ' ' . ($item['nim'] ?? '') . ' ' . ($item['kode_pengajuan'] ?? ''));
        if (mb_strpos($haystack, $needle) === false) {
            return false;
        }
    }

    return true;
}));

// Ekspor CSV data kelayakan bila diminta
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kelayakan_akademik_kps_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['NIM', 'Nama Mahasiswa', 'Prodi', 'Angkatan', 'IPK', 'SKS Lulus', 'Status KRS', 'Kelayakan']);
    foreach ($filtered as $row) {
        fputcsv($out, [
            $row['nim'],
            $row['nama_lengkap'],
            $row['prodi'],
            $row['angkatan'],
            number_format((float)$row['ipk_num'], 2),
            (int)$row['sks_num'],
            $row['krs_status'],
            $row['layak_status'],
        ]);
    }
    fclose($out);
    exit;
}

$total_filtered = count($filtered);
$total_pages = max(1, (int)ceil($total_filtered / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;
$page_items = array_slice($filtered, $offset, $per_page);

function kps_kelayakan_query(array $overrides = []): string {
    $base = [
        'tab' => $_GET['tab'] ?? 'semua',
        'q' => $_GET['q'] ?? '',
        'angkatan' => $_GET['angkatan'] ?? 'semua',
        'krs' => $_GET['krs'] ?? 'semua',
        'page' => $_GET['page'] ?? 1,
    ];
    $merged = array_merge($base, $overrides);
    return '?' . http_build_query($merged);
}

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<style>
    .kps-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }
    .kps-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #cbd5e1;
        color: #334155;
        background: #ffffff;
    }
    .kps-tab-btn.active {
        background: #eff6ff;
        border-color: #2563eb;
        color: #1d4ed8;
    }
    .kps-syarat-note {
        font-size: 12px;
        color: #2563eb;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 14px;
        font-weight: 500;
    }
    .kps-pagination {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 16px;
        font-size: 13px;
        color: #64748b;
    }
    .kps-page-links {
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .kps-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        text-decoration: none;
        color: #334155;
        font-weight: 600;
        background: #ffffff;
    }
    .kps-page-link.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
</style>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <strong>Kelayakan akademik</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <div class="kps-hero-date">AKADEMIK / <?= strtoupper(e($prodi_label)) ?></div>
        <h1>Kelayakan akademik</h1>
        <p>Validasi persyaratan akademik sebelum pengajuan memasuki approval KPS.</p>
    </div>
    <a href="<?= e(kps_kelayakan_query(['export' => 'csv', 'page' => 1])) ?>" class="btn btn-outline">
        ⬇ Unduh data akademik
    </a>
</div>

<div class="kps-grid-4">
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Mahasiswa terdaftar</span></div>
        <div class="kps-stat-num"><?= count($semua_data) ?></div>
        <div class="kps-stat-sub">Seluruh mahasiswa prodi</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Memenuhi syarat</span></div>
        <div class="kps-stat-num" style="color:#15803d;"><?= $cnt_memenuhi ?></div>
        <div class="kps-stat-sub">IPK dan SKS sesuai ketentuan</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Tidak memenuhi</span></div>
        <div class="kps-stat-num" style="color:#b91c1c;"><?= $cnt_tidak ?></div>
        <div class="kps-stat-sub">Perlu pemenuhan persyaratan</div>
    </div>
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Perlu review</span></div>
        <div class="kps-stat-num" style="color:#b45309;"><?= $cnt_review ?></div>
        <div class="kps-stat-sub">Data akademik perlu diperiksa</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Daftar kelayakan mahasiswa</div>
            <div class="card-subtitle">Sumber data akademik prodi • Sinkronisasi <?= e(date('d M Y')) ?></div>
        </div>
    </div>

    <div class="kps-tabs">
        <a href="<?= e(kps_kelayakan_query(['tab' => 'semua', 'page' => 1])) ?>" class="kps-tab-btn <?= $tab === 'semua' ? 'active' : '' ?>">
            Semua (<?= count($semua_data) ?>)
        </a>
        <a href="<?= e(kps_kelayakan_query(['tab' => 'memenuhi', 'page' => 1])) ?>" class="kps-tab-btn <?= $tab === 'memenuhi' ? 'active' : '' ?>">
            Memenuhi (<?= $cnt_memenuhi ?>)
        </a>
        <a href="<?= e(kps_kelayakan_query(['tab' => 'tidak_memenuhi', 'page' => 1])) ?>" class="kps-tab-btn <?= $tab === 'tidak_memenuhi' ? 'active' : '' ?>">
            Tidak memenuhi (<?= $cnt_tidak ?>)
        </a>
        <a href="<?= e(kps_kelayakan_query(['tab' => 'perlu_review', 'page' => 1])) ?>" class="kps-tab-btn <?= $tab === 'perlu_review' ? 'active' : '' ?>">
            Perlu review (<?= $cnt_review ?>)
        </a>
    </div>

    <form method="GET" action="" class="kps-filter-bar">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input type="text" name="q" value="<?= e($q) ?>" class="input-control" placeholder="Cari nama mahasiswa atau NIM..." style="min-width:240px;">

        <select name="angkatan" class="select-control">
            <option value="semua">Angkatan: Semua</option>
            <?php foreach (array_keys($daftar_angkatan) as $thn): ?>
                <option value="<?= e($thn) ?>" <?= $angkatan === $thn ? 'selected' : '' ?>>Angkatan: <?= e($thn) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="krs" class="select-control">
            <option value="semua" <?= $krs_filter === 'semua' ? 'selected' : '' ?>>KRS: Semua</option>
            <option value="aktif" <?= $krs_filter === 'aktif' ? 'selected' : '' ?>>KRS: Aktif</option>
            <option value="tidak_aktif" <?= $krs_filter === 'tidak_aktif' ? 'selected' : '' ?>>KRS: Belum aktif</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        <a href="kelayakan_akademik.php" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <div class="kps-syarat-note">
        Syarat: IPK ≥ 2,75 • SKS lulus ≥ 110 • KRS PKL aktif
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>MAHASISWA / NIM</th>
                    <th>IPK</th>
                    <th>SKS LULUS</th>
                    <th>KRS PKL</th>
                    <th>KELAYAKAN</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($page_items)): ?>
                    <?php foreach ($page_items as $row):
                        $layak = $row['layak_status'];
                        if ($layak === 'Layak') {
                            $badgeClass = 'kps-pill-ok';
                            $labelKelayakan = 'Memenuhi';
                        } elseif ($layak === 'Tidak memenuhi') {
                            $badgeClass = 'kps-pill-bad';
                            $labelKelayakan = 'Tidak memenuhi';
                        } else {
                            $badgeClass = 'kps-pill-warn';
                            $labelKelayakan = 'Perlu review';
                        }

                        $detailUrl = 'detail_kelayakan.php?' . http_build_query([
                            'id' => (int)$row['pengajuan_id'],
                            'nim' => (string)$row['nim'],
                        ]);
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_lengkap']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td><strong><?= number_format((float)$row['ipk_num'], 2) ?></strong></td>
                        <td><?= (int)$row['sks_num'] ?></td>
                        <td><?= e($row['krs_status']) ?></td>
                        <td><span class="kps-pill <?= $badgeClass ?>"><?= e($labelKelayakan) ?></span></td>
                        <td>
                            <a href="<?= e($detailUrl) ?>" class="btn btn-soft btn-sm">Detail validasi →</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748b;padding:24px;">
                            Tidak ada data mahasiswa yang sesuai dengan filter kelayakan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="kps-pagination">
        <div>
            <?php
            $mulai = $total_filtered > 0 ? ($offset + 1) : 0;
            $akhir = min($total_filtered, $offset + count($page_items));
            ?>
            Menampilkan <?= $mulai ?>–<?= $akhir ?> dari <?= $total_filtered ?> mahasiswa • Status kelayakan bukan keputusan final sebelum validasi detail.
        </div>
        <?php if ($total_pages > 1): ?>
            <div class="kps-page-links">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <a href="<?= e(kps_kelayakan_query(['page' => $p])) ?>" class="kps-page-link <?= $p === $page ? 'active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>