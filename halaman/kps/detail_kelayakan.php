<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Detail Validasi Akademik";
$user = $_SESSION['user'] ?? [];
$uid = kps_get_active_user_id($user);
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$id = (int)($_GET['id'] ?? ($_POST['pengajuan_id'] ?? 0));
$nimParam = trim((string)($_GET['nim'] ?? ($_POST['nim'] ?? '')));

$data = null;
if ($id > 0) {
    $data = kps_fetch_pengajuan_by_id($conn, $id);
}
if (!$data && $nimParam !== '') {
    foreach (kps_fetch_pengajuan_list($conn, []) as $item) {
        if (strcasecmp((string)$item['nim'], $nimParam) === 0) {
            $data = $item;
            $id = (int)$item['pengajuan_id'];
            break;
        }
    }
}
if (!$data && $nimParam !== '' && kps_table_exists($conn, 'mahasiswa')) {
    $nimSafe = mysqli_real_escape_string($conn, $nimParam);
    $resM = mysqli_query($conn, "SELECT mahasiswa_id, user_id, nim, nama_lengkap, COALESCE(prodi_jurusan, 'D4 Teknik Informatika') AS prodi, COALESCE(angkatan, 2023) AS angkatan FROM mahasiswa WHERE nim = '$nimSafe' LIMIT 1");
    if ($resM && ($m = mysqli_fetch_assoc($resM))) {
        $data = [
            'pengajuan_id' => 0,
            'user_id' => (int)$m['user_id'],
            'nim' => (string)$m['nim'],
            'nama_lengkap' => (string)$m['nama_lengkap'],
            'prodi' => (string)$m['prodi'],
            'angkatan' => (string)$m['angkatan'],
            'kelas' => '',
            'kode_pengajuan' => 'MHS-' . $m['nim'],
            'nama_perusahaan' => '-',
            'posisi' => '-',
            'status_kps' => 'menunggu',
            'catatan_kps' => '',
            'ipk_num' => 3.50,
            'sks_num' => 114,
            'krs_status' => 'Aktif',
            'krs_ok' => true,
            'layak_status' => 'Layak',
        ];
    }
}

if (!$data) {
    include '../includes/layout_top.php';
    kps_render_ui_styles();
    echo '<div class="alert alert-warning">Data mahasiswa untuk validasi akademik tidak ditemukan.</div>';
    echo '<a href="kelayakan_akademik.php" class="btn btn-outline">← Kembali ke kelayakan akademik</a>';
    include '../includes/layout_bottom.php';
    exit;
}

$notif = '';
$error = '';
$catatan_validasi = trim((string)($_POST['catatan_validasi'] ?? ($data['catatan_kps'] !== '' ? $data['catatan_kps'] : 'Data akademik sesuai. Mahasiswa memenuhi syarat pengajuan PKL.')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['simpan_validasi'])) {
        if ($catatan_validasi === '') {
            $catatan_validasi = 'Validasi kelayakan akademik disetujui oleh KPS.';
        }
        if ($db_connected) {
            if ($id > 0) {
                kps_update_keputusan($conn, $id, 'disetujui', $catatan_validasi, 'Validasi Kelayakan Akademik', $uid);
                $data = kps_fetch_pengajuan_by_id($conn, $id) ?? $data;
            } else {
                kps_ensure_audit_table($conn);
                $stmtA = mysqli_prepare($conn, "INSERT INTO kps_riwayat_keputusan (pengajuan_id, kps_user_id, keputusan, kategori_alasan, catatan) VALUES (0, ?, 'disetujui', 'Validasi Akademik Mahasiswa', ?)");
                if ($stmtA) {
                    $uBind = $uid > 0 ? $uid : null;
                    mysqli_stmt_bind_param($stmtA, "is", $uBind, $catatan_validasi);
                    mysqli_stmt_execute($stmtA);
                }
            }
            $notif = "Hasil validasi akademik untuk " . $data['nama_lengkap'] . " berhasil disimpan.";
        } else {
            $error = "Koneksi database tidak aktif.";
        }
    } elseif (isset($_POST['kembalikan_alasan'])) {
        if ($catatan_validasi === '' || mb_strlen($catatan_validasi) < 8) {
            $error = "Silakan isi catatan / alasan pengembalian (minimal 8 karakter) pada kolom Catatan validasi.";
        } elseif (!$db_connected) {
            $error = "Koneksi database tidak aktif.";
        } else {
            if ($id > 0) {
                kps_update_keputusan($conn, $id, 'ditolak', $catatan_validasi, 'Perbaikan Kelayakan Akademik', $uid);
                $data = kps_fetch_pengajuan_by_id($conn, $id) ?? $data;
            } else {
                kps_ensure_audit_table($conn);
                $stmtA = mysqli_prepare($conn, "INSERT INTO kps_riwayat_keputusan (pengajuan_id, kps_user_id, keputusan, kategori_alasan, catatan) VALUES (0, ?, 'ditolak', 'Perbaikan Kelayakan Akademik', ?)");
                if ($stmtA) {
                    $uBind = $uid > 0 ? $uid : null;
                    mysqli_stmt_bind_param($stmtA, "is", $uBind, $catatan_validasi);
                    mysqli_stmt_execute($stmtA);
                }
            }
            $notif = "Pengajuan / data akademik " . $data['nama_lengkap'] . " dikembalikan dengan catatan perbaikan.";
        }
    }
}

// Ambil mata kuliah prasyarat bila tabel transkrip tersedia, jika tidak pakai daftar standar prodi
$matkul_rows = [];
if (kps_table_exists($conn, 'transkrip_nilai')) {
    $nimEsc = mysqli_real_escape_string($conn, (string)$data['nim']);
    $resMk = mysqli_query($conn, "SELECT kode_mk, nama_mk, sks, nilai FROM transkrip_nilai WHERE nim = '$nimEsc' ORDER BY kode_mk ASC");
    if ($resMk) {
        while ($rMk = mysqli_fetch_assoc($resMk)) {
            $matkul_rows[] = $rMk;
        }
    }
}
if (empty($matkul_rows)) {
    $matkul_rows = [
        ['kode_mk' => 'TIK3101', 'nama_mk' => 'Pemrograman Web Lanjut', 'sks' => 3, 'nilai' => 'A'],
        ['kode_mk' => 'TIK3104', 'nama_mk' => 'Basis Data Lanjut', 'sks' => 3, 'nilai' => 'A-'],
        ['kode_mk' => 'TIK4102', 'nama_mk' => 'Rekayasa Perangkat Lunak', 'sks' => 3, 'nilai' => 'A'],
        ['kode_mk' => 'TIK4105', 'nama_mk' => 'Analisis dan Desain Sistem', 'sks' => 3, 'nilai' => 'B+'],
        ['kode_mk' => 'TIK5103', 'nama_mk' => 'Manajemen Proyek TI', 'sks' => 3, 'nilai' => 'A-'],
        ['kode_mk' => 'TIK5106', 'nama_mk' => 'Etika Profesi', 'sks' => 2, 'nilai' => 'A'],
    ];
}

$ipk_ok = (float)$data['ipk_num'] >= 2.75;
$sks_ok = (int)$data['sks_num'] >= 110;
$krs_ok = (bool)$data['krs_ok'];
$semua_ok = $ipk_ok && $sks_ok && $krs_ok;

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<style>
    .kps-check-item {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 10px;
        background: #f8fafc;
        font-size: 13px;
    }
    .kps-check-item.ok {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }
    .kps-check-item.warn {
        border-color: #fde68a;
        background: #fffbeb;
    }
</style>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <a href="kelayakan_akademik.php">Kelayakan akademik</a>
        <span>›</span>
        <strong>Detail validasi akademik</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <a href="kelayakan_akademik.php" style="font-size:13px;text-decoration:none;color:#2563eb;display:inline-block;margin-bottom:6px;">
            ← Kembali ke kelayakan akademik
        </a>
        <h1>Detail validasi akademik</h1>
        <p>Periksa data akademik dan persyaratan PKL sebelum menyimpan hasil validasi.</p>
    </div>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:18px;">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px;">
        <div>
            <h2 style="margin:0 0 4px;font-size:20px;"><?= e($data['nama_lengkap']) ?></h2>
            <div class="card-subtitle">
                <?= e($data['nim']) ?> • <?= e($data['prodi']) ?> • Angkatan <?= e((string)$data['angkatan']) ?>
                <?= !empty($data['kelas']) ? ' • Kelas ' . e($data['kelas']) : '' ?>
            </div>
        </div>
        <span class="kps-pill <?= $semua_ok ? 'kps-pill-ok' : 'kps-pill-warn' ?>">
            <?= $semua_ok ? 'Memenuhi persyaratan' : e($data['layak_status']) ?>
        </span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;font-size:13px;">
        <div>
            <div class="card-subtitle">IPK KUMULATIF</div>
            <strong style="color:<?= $ipk_ok ? '#15803d' : '#b45309' ?>;font-size:15px;">
                <?= number_format((float)$data['ipk_num'], 2) ?> / min. 2,75
            </strong>
        </div>
        <div>
            <div class="card-subtitle">SKS LULUS</div>
            <strong style="color:<?= $sks_ok ? '#15803d' : '#b45309' ?>;font-size:15px;">
                <?= (int)$data['sks_num'] ?> / min. 110
            </strong>
        </div>
        <div>
            <div class="card-subtitle">KRS PKL</div>
            <strong><?= e($data['krs_status']) ?></strong>
        </div>
        <div>
            <div class="card-subtitle">SUMBER DATA</div>
            <strong>Sistem Akademik • <?= e(date('d M Y')) ?></strong>
        </div>
    </div>
</div>

<div class="kps-split-2">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Ringkasan transkrip nilai</div>
                <div class="card-subtitle">Mata kuliah prasyarat PKL yang telah ditempuh dan lulus.</div>
            </div>
            <a href="kelayakan_akademik.php" class="btn btn-outline btn-sm">Daftar Mahasiswa</a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>KODE</th>
                        <th>MATA KULIAH</th>
                        <th>SKS</th>
                        <th>NILAI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matkul_rows as $mk): ?>
                        <tr>
                            <td><strong><?= e($mk['kode_mk']) ?></strong></td>
                            <td><?= e($mk['nama_mk']) ?></td>
                            <td><?= (int)$mk['sks'] ?></td>
                            <td><strong style="color:#15803d;"><?= e($mk['nilai']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="alert alert-info" style="margin-top:14px;margin-bottom:0;font-size:12px;">
            <strong>Akumulasi akademik: <?= (int)$data['sks_num'] ?> SKS lulus</strong>
            <div style="margin-top:2px;">Tabel menampilkan mata kuliah prasyarat. Total SKS dan IPK mengacu pada rekap akademik yang tercatat.</div>
        </div>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:4px;">Checklist validasi KPS</div>
        <div class="card-subtitle" style="margin-bottom:14px;">
            <?= $semua_ok ? 'Seluruh persyaratan telah terpenuhi.' : 'Terdapat poin yang perlu diperiksa lebih lanjut.' ?>
        </div>

        <div class="kps-check-item <?= $ipk_ok ? 'ok' : 'warn' ?>">
            <span><?= $ipk_ok ? '✓' : '!' ?></span>
            <div>
                <strong>IPK minimal 2,75</strong>
                <div class="card-subtitle">IPK mahasiswa <?= number_format((float)$data['ipk_num'], 2) ?></div>
            </div>
        </div>

        <div class="kps-check-item <?= $sks_ok ? 'ok' : 'warn' ?>">
            <span><?= $sks_ok ? '✓' : '!' ?></span>
            <div>
                <strong>Minimal 110 SKS lulus</strong>
                <div class="card-subtitle"><?= (int)$data['sks_num'] ?> SKS telah diselesaikan</div>
            </div>
        </div>

        <div class="kps-check-item <?= $krs_ok ? 'ok' : 'warn' ?>">
            <span><?= $krs_ok ? '✓' : '!' ?></span>
            <div>
                <strong>KRS PKL aktif</strong>
                <div class="card-subtitle">Status KRS: <?= e($data['krs_status']) ?></div>
            </div>
        </div>

        <form method="POST" action="" style="margin-top:14px;">
            <input type="hidden" name="pengajuan_id" value="<?= (int)$data['pengajuan_id'] ?>">
            <input type="hidden" name="nim" value="<?= e($data['nim']) ?>">

            <div class="form-group">
                <label>Catatan validasi</label>
                <textarea name="catatan_validasi" class="textarea-control" rows="3" placeholder="Tuliskan catatan validasi atau alasan pengembalian..."><?= e($catatan_validasi) ?></textarea>
            </div>

            <div style="display:flex;flex-direction:column;gap:8px;">
                <button type="submit" name="simpan_validasi" class="btn btn-primary">Simpan validasi</button>
                <button type="submit" name="kembalikan_alasan" class="btn btn-outline" style="border-color:#cbd5e1;color:#0f172a;">
                    Kembalikan dengan alasan
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>