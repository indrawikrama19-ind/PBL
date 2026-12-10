<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Detail Progres Mahasiswa";
$user = $_SESSION['user'] ?? [];
$uid = kps_get_active_user_id($user);
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$id = (int)($_GET['id'] ?? ($_POST['pengajuan_id'] ?? 0));
$data = kps_fetch_pengajuan_by_id($conn, $id);

if (!$data) {
    include '../includes/layout_top.php';
    kps_render_ui_styles();
    echo '<div class="alert alert-warning">Data progres mahasiswa tidak ditemukan.</div>';
    echo '<a href="monitoring_mahasiswa.php" class="btn btn-outline">← Kembali ke monitoring mahasiswa</a>';
    include '../includes/layout_bottom.php';
    exit;
}

$notif = '';
$error = '';
$sisa_sesi_default = 2;

// Ambil riwayat bimbingan dari tabel logbook_bimbingan bila ada
$riwayat_bimbingan = [];
if (kps_table_exists($conn, 'logbook_bimbingan')) {
    $resRb = mysqli_query($conn, "
        SELECT logbook_id, tanggal, catatan_bimbingan, status_verifikasi, catatan_dospem
        FROM logbook_bimbingan
        WHERE pengajuan_id = $id
        ORDER BY tanggal DESC, logbook_id DESC
    ");
    if ($resRb) {
        while ($rb = mysqli_fetch_assoc($resRb)) {
            $riwayat_bimbingan[] = $rb;
        }
    }
}

$sesi_acc = 0;
foreach ($riwayat_bimbingan as $rb) {
    if (in_array(strtolower((string)($rb['status_verifikasi'] ?? '')), ['disetujui_dospem', 'disetujui', 'selesai'], true)) {
        $sesi_acc++;
    }
}
if (empty($riwayat_bimbingan)) {
    $sesi_acc = 6;
    $riwayat_bimbingan = [
        ['tanggal' => '2026-10-21', 'catatan_bimbingan' => 'Evaluasi implementasi modul & revisi Bab III', 'status_verifikasi' => 'disetujui'],
        ['tanggal' => '2026-10-14', 'catatan_bimbingan' => 'Review integrasi fitur & hasil pengujian', 'status_verifikasi' => 'disetujui'],
        ['tanggal' => '2026-10-07', 'catatan_bimbingan' => 'Pembahasan analisis kebutuhan sistem & rencana kerja', 'status_verifikasi' => 'disetujui'],
    ];
}
$sesi_acc = min(8, $sesi_acc);
$sisa_sesi = max(0, 8 - $sesi_acc);
$persen_bimb = (int)round(($sesi_acc / 8) * 100);

$pesan_default = "Mohon jadwalkan {$sisa_sesi} sesi bimbingan tersisa bersama {$data['nama_dosen']} dan lengkapi progres laporan sebelum akhir periode PKL.";
$pesan_tindak_lanjut = trim((string)($_POST['pesan_tindak_lanjut'] ?? $pesan_default));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pengingat'])) {
    if ($pesan_tindak_lanjut === '') {
        $error = "Pesan tindak lanjut tidak boleh kosong.";
    } elseif (!$db_connected) {
        $error = "Koneksi database tidak aktif.";
    } else {
        kps_ensure_audit_table($conn);
        $stmtP = mysqli_prepare(
            $conn,
            "INSERT INTO kps_riwayat_keputusan (pengajuan_id, kps_user_id, keputusan, kategori_alasan, catatan) VALUES (?, ?, 'disetujui', 'Pengingat Tindak Lanjut KPS', ?)"
        );
        if ($stmtP) {
            $uBind = $uid > 0 ? $uid : null;
            mysqli_stmt_bind_param($stmtP, "iis", $id, $uBind, $pesan_tindak_lanjut);
            mysqli_stmt_execute($stmtP);
        }
        $notif = "Pengingat tindak lanjut berhasil dikirim dan dicatat untuk " . $data['nama_lengkap'] . " & " . $data['nama_dosen'] . ".";
    }
}

$logbook_pct = 86;
if (kps_table_exists($conn, 'logbook_harian')) {
    $resLh = mysqli_query($conn, "SELECT COUNT(*) AS tot, SUM(CASE WHEN LOWER(status_verifikasi)='disetujui' THEN 1 ELSE 0 END) AS ok FROM logbook_harian WHERE pengajuan_id = $id");
    if ($resLh && ($rLh = mysqli_fetch_assoc($resLh)) && (int)$rLh['tot'] > 0) {
        $logbook_pct = min(100, (int)round(((int)$rLh['ok'] / (int)$rLh['tot']) * 100));
    }
}

$laporan_pct = $sesi_acc >= 8 ? 100 : 60;
$laporan_label = $sesi_acc >= 8 ? 'Final • siap sidang' : 'Bab III • dalam penyusunan';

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
    .kps-milestone-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    @media (max-width: 820px) {
        .kps-milestone-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .kps-ms-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        background: #f8fafc;
        font-size: 13px;
    }
    .kps-ms-bar {
        height: 4px;
        border-radius: 999px;
        margin-bottom: 8px;
        background: #cbd5e1;
    }
    .kps-ms-bar.done { background: #16a34a; }
    .kps-ms-bar.active { background: #2563eb; }
</style>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <a href="monitoring_mahasiswa.php">Monitoring mahasiswa</a>
        <span>›</span>
        <strong>Detail progres mahasiswa</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <a href="monitoring_mahasiswa.php" style="font-size:13px;text-decoration:none;color:#2563eb;display:inline-block;margin-bottom:6px;">
            ← Kembali ke monitoring mahasiswa
        </a>
        <h1>Detail progres mahasiswa</h1>
        <p>Pantau ketercapaian PKL, riwayat bimbingan, dan tindak lanjut mahasiswa.</p>
    </div>
    <a href="monitoring_mahasiswa.php?export=csv" class="btn btn-outline">⬇ Unduh ringkasan</a>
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
            </div>
        </div>
        <span class="kps-pill kps-pill-info"><?= $sesi_acc >= 8 ? 'Siap Sidang / Selesai' : 'Sedang berjalan' ?></span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;font-size:13px;">
        <div>
            <div class="card-subtitle">PENEMPATAN</div>
            <strong><?= e($data['nama_perusahaan']) ?></strong>
        </div>
        <div>
            <div class="card-subtitle">POSISI / PERIODE</div>
            <strong><?= e($data['posisi']) ?> • <?= e($data['periode_usulan']) ?></strong>
        </div>
        <div>
            <div class="card-subtitle">DOSEN PEMBIMBING</div>
            <strong><?= e($data['nama_dosen']) ?></strong>
        </div>
        <div>
            <div class="card-subtitle">METODE / LOKASI</div>
            <strong><?= e($data['lokasi_metode']) ?></strong>
        </div>
    </div>
</div>

<div class="kps-grid-3">
    <div class="kps-stat">
        <div class="kps-stat-head"><span>Bimbingan</span></div>
        <div class="kps-stat-num" style="color:#2563eb;"><?= $sesi_acc ?> / 8 sesi</div>
        <div class="kps-stat-sub"><?= $persen_bimb ?>% • <?= $sisa_sesi > 0 ? 'Kurang ' . $sisa_sesi . ' sesi' : 'Target 8 sesi tercapai' ?></div>
        <div class="kps-progress-track" style="width:100%;margin-top:8px;">
            <div class="kps-progress-fill" style="width:<?= $persen_bimb ?>%;"></div>
        </div>
    </div>

    <div class="kps-stat">
        <div class="kps-stat-head"><span>Logbook</span></div>
        <div class="kps-stat-num" style="color:#15803d;"><?= $logbook_pct ?>%</div>
        <div class="kps-stat-sub">Catatan kegiatan harian terverifikasi</div>
        <div class="kps-progress-track" style="width:100%;margin-top:8px;">
            <div class="kps-progress-fill" style="width:<?= $logbook_pct ?>%;background:#16a34a;"></div>
        </div>
    </div>

    <div class="kps-stat">
        <div class="kps-stat-head"><span>Laporan PKL</span></div>
        <div class="kps-stat-num" style="color:#b45309;"><?= $laporan_pct ?>%</div>
        <div class="kps-stat-sub"><?= e($laporan_label) ?></div>
        <div class="kps-progress-track" style="width:100%;margin-top:8px;">
            <div class="kps-progress-fill" style="width:<?= $laporan_pct ?>%;background:#d97706;"></div>
        </div>
    </div>
</div>

<div class="kps-split-2">
    <div>
        <div class="card" style="margin-bottom:18px;">
            <div class="card-title" style="margin-bottom:12px;">Milestone PKL</div>
            <div class="kps-milestone-grid">
                <div class="kps-ms-card">
                    <div class="kps-ms-bar done"></div>
                    <div class="card-subtitle">01</div>
                    <strong>Penempatan</strong>
                    <div style="color:#15803d;font-size:12px;margin-top:2px;">Disetujui</div>
                </div>
                <div class="kps-ms-card">
                    <div class="kps-ms-bar active"></div>
                    <div class="card-subtitle">02</div>
                    <strong>Pelaksanaan</strong>
                    <div style="color:#2563eb;font-size:12px;margin-top:2px;">Berjalan</div>
                </div>
                <div class="kps-ms-card">
                    <div class="kps-ms-bar <?= $laporan_pct >= 60 ? 'active' : '' ?>"></div>
                    <div class="card-subtitle">03</div>
                    <strong>Laporan akhir</strong>
                    <div style="color:#b45309;font-size:12px;margin-top:2px;"><?= $laporan_pct >= 100 ? 'Selesai' : 'Dalam proses' ?></div>
                </div>
                <div class="kps-ms-card">
                    <div class="kps-ms-bar <?= $sesi_acc >= 8 ? 'active' : '' ?>"></div>
                    <div class="card-subtitle">04</div>
                    <strong>Sidang / nilai</strong>
                    <div style="color:#64748b;font-size:12px;margin-top:2px;"><?= $sesi_acc >= 8 ? 'Siap dinilai' : 'Menunggu 8x' ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Riwayat bimbingan</div>
                    <div class="card-subtitle"><?= $sesi_acc ?> sesi terlaksana dari target 8 sesi</div>
                </div>
            </div>

            <?php foreach (array_slice($riwayat_bimbingan, 0, 5) as $idx => $rb):
                $noSesi = max(1, $sesi_acc - $idx);
                $stVer = strtolower((string)($rb['status_verifikasi'] ?? 'disetujui'));
                $isAcc = in_array($stVer, ['disetujui_dospem', 'disetujui', 'selesai'], true);
            ?>
            <div class="kps-doc-item">
                <div>
                    <strong>Sesi <?= $noSesi ?> • <?= e((string)$rb['tanggal']) ?></strong>
                    <div class="card-subtitle"><?= e((string)$rb['catatan_bimbingan']) ?></div>
                </div>
                <span class="kps-pill <?= $isAcc ? 'kps-pill-ok' : 'kps-pill-warn' ?>">
                    <?= $isAcc ? 'Disetujui' : 'Menunggu' ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:10px;">Tindak lanjut KPS</div>

        <div class="alert alert-warning" style="margin-bottom:14px;">
            <strong><?= $sisa_sesi > 0 ? $sisa_sesi . ' sesi bimbingan belum terlaksana' : 'Target 8 sesi bimbingan telah tercapai' ?></strong>
            <div style="font-size:12px;margin-top:3px;">
                Koordinasikan jadwal penyelesaian dan pelaporan sebelum akhir periode PKL.
            </div>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="pengajuan_id" value="<?= (int)$data['pengajuan_id'] ?>">

            <div class="form-group">
                <label>Kepada</label>
                <input type="text" class="input-control" value="<?= e($data['nama_lengkap'] . ' + ' . $data['nama_dosen']) ?>" readonly>
            </div>

            <div class="form-group">
                <label>Pesan tindak lanjut</label>
                <textarea name="pesan_tindak_lanjut" class="textarea-control" rows="4" required><?= e($pesan_tindak_lanjut) ?></textarea>
            </div>

            <button type="submit" name="kirim_pengingat" class="btn btn-primary" style="width:100%;">
                Kirim pengingat
            </button>
            <div class="card-subtitle" style="margin-top:8px;">
                Pesan tindak lanjut akan tercatat ke log koordinasi KPS.
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>