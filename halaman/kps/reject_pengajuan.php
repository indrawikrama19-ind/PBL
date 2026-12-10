<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Konfirmasi Reject Pengajuan";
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
    echo '<div class="alert alert-warning">Data pengajuan PKL tidak ditemukan.</div>';
    echo '<a href="antrean_approval.php" class="btn btn-outline">← Kembali ke Antrean Approval</a>';
    include '../includes/layout_bottom.php';
    exit;
}

$kategori_opsi = [
    'Rencana kegiatan perlu diperjelas',
    'Ketidaksesuaian bidang PKL dengan kurikulum prodi',
    'Persyaratan akademik / transkrip perlu diperbaiki',
    'Informasi perusahaan atau periode PKL belum lengkap',
];

$kategori = trim((string)($_POST['kategori_alasan'] ?? $kategori_opsi[0]));
$detail_alasan = trim((string)($_POST['detail_alasan'] ?? ''));
$error = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_reject'])) {
    if (!in_array($kategori, $kategori_opsi, true)) {
        $error = "Silakan pilih kategori alasan penolakan yang valid.";
    } elseif ($detail_alasan === '') {
        $error = "Detail alasan penolakan wajib diisi agar mahasiswa dapat melakukan perbaikan.";
    } elseif (!$db_connected) {
        $error = "Koneksi database tidak aktif.";
    } else {
        $catatanGabungan = $kategori . " — " . $detail_alasan;
        if (kps_update_keputusan($conn, $id, 'ditolak', $catatanGabungan, $kategori, $uid)) {
            $sukses = true;
            $data = kps_fetch_pengajuan_by_id($conn, $id);
        } else {
            $error = "Gagal menyimpan keputusan penolakan ke database.";
        }
    }
}

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <a href="antrean_approval.php">Antrean approval</a>
        <span>›</span>
        <a href="review_pengajuan.php?id=<?= (int)$data['pengajuan_id'] ?>">Review pengajuan</a>
        <span>›</span>
        <strong>Konfirmasi reject</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <a href="review_pengajuan.php?id=<?= (int)$data['pengajuan_id'] ?>" style="font-size:13px;text-decoration:none;color:#2563eb;display:inline-block;margin-bottom:6px;">
            ← Kembali ke review pengajuan
        </a>
        <h1>Konfirmasi reject pengajuan</h1>
        <p>Periksa alasan dan dampak keputusan sebelum dikirim kepada mahasiswa.</p>
    </div>
</div>

<?php if ($sukses): ?>
    <div class="alert alert-success">
        Keputusan <strong>Ditolak KPS</strong> untuk <strong><?= e($data['nama_lengkap']) ?></strong> (<?= e($data['kode_pengajuan']) ?>) telah tersimpan.
        <div style="margin-top:10px;">
            <a href="antrean_approval.php" class="btn btn-primary btn-sm">Kembali ke Antrean Approval</a>
        </div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:18px;">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <div class="card-subtitle"><?= e($data['kode_pengajuan']) ?></div>
            <h2 style="margin:2px 0 4px;font-size:19px;"><?= e($data['nama_lengkap']) ?></h2>
            <div class="card-subtitle"><?= e($data['nim']) ?> • <?= e($data['nama_perusahaan']) ?> • <?= e($data['posisi']) ?></div>
        </div>
        <div style="text-align:right;">
            <span class="kps-pill <?= $sukses ? 'kps-pill-bad' : 'kps-pill-warn' ?>">
                <?= $sukses ? 'Status: Ditolak KPS' : 'Draf • belum dikirim' ?>
            </span>
            <div class="card-subtitle" style="margin-top:4px;">Status pengajuan: <?= $sukses ? 'Ditolak KPS' : 'Menunggu KPS' ?></div>
        </div>
    </div>
</div>

<div class="kps-split-2">
    <div class="card">
        <div class="card-title" style="margin-bottom:4px;">Alasan penolakan</div>
        <div class="card-subtitle" style="margin-bottom:16px;">Alasan yang jelas membantu mahasiswa melakukan perbaikan.</div>

        <form method="POST" action="">
            <input type="hidden" name="pengajuan_id" value="<?= (int)$data['pengajuan_id'] ?>">

            <div class="form-group">
                <label>Kategori alasan *</label>
                <select name="kategori_alasan" class="select-control" required>
                    <?php foreach ($kategori_opsi as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= $kategori === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Detail alasan *</label>
                <textarea name="detail_alasan" class="textarea-control" rows="5" required placeholder="Jelaskan bagian yang perlu diperbaiki oleh mahasiswa..."><?= e($detail_alasan) ?></textarea>
                <div class="card-subtitle" style="margin-top:4px;">
                    <?= $detail_alasan !== '' ? 'Alasan telah diisi • Akan terlihat oleh mahasiswa dan Admin.' : 'Wajib diisi sebelum keputusan dikirim.' ?>
                </div>
            </div>

            <div class="alert alert-warning" style="margin-bottom:18px;">
                <strong>Pengajuan akan dikembalikan kepada mahasiswa</strong>
                <div style="font-size:12px;margin-top:2px;">Mahasiswa perlu memperbaiki dokumen atau rencana kegiatan dan mengajukan ulang.</div>
            </div>

            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <a href="review_pengajuan.php?id=<?= (int)$data['pengajuan_id'] ?>" class="btn btn-outline">Batal</a>
                <button type="submit" name="kirim_reject" class="btn kps-btn-danger">Kirim keputusan reject</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:4px;">Dampak keputusan</div>
        <div class="card-subtitle" style="margin-bottom:14px;">Tinjau sebelum mengirim</div>

        <ul class="kps-impact-list">
            <li>
                <strong>1. Status menjadi Ditolak KPS</strong>
                <div class="card-subtitle">Berubah setelah tombol kirim keputusan ditekan.</div>
            </li>
            <li>
                <strong>2. Dikembalikan ke mahasiswa</strong>
                <div class="card-subtitle">Alasan penolakan disertakan agar perbaikan dapat ditindaklanjuti.</div>
            </li>
            <li>
                <strong>3. Catatan tercatat di sistem</strong>
                <div class="card-subtitle">Mahasiswa dan Admin dapat meninjau riwayat keputusan KPS.</div>
            </li>
            <li>
                <strong>4. Pengajuan dapat diperbaiki</strong>
                <div class="card-subtitle">Mahasiswa dapat memperbarui data dan mengajukan ulang untuk ditinjau.</div>
            </li>
        </ul>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>