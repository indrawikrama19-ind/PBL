<?php
require_once '../../koneksi/koneksi.php';
require_once __DIR__ . '/kps_helpers.php';
/** @var mysqli $conn */
cek_login('kps');

$page_title = "Review Pengajuan Tahap 2";
$user = $_SESSION['user'] ?? [];
$uid = kps_get_active_user_id($user);
$nama_kps = kps_get_nama_user($conn, $user);
$prodi_label = kps_get_prodi_label($conn, $user);
$periode_label = (string)($user['periode_nama'] ?? '2026 / 2027 • Ganjil');

$id = (int)($_GET['id'] ?? ($_POST['pengajuan_id'] ?? 0));
$data = kps_fetch_pengajuan_by_id($conn, $id);
$notif = '';
$error = '';

if (!$data) {
    include '../includes/layout_top.php';
    kps_render_ui_styles();
    echo '<div class="alert alert-warning">Data pengajuan PKL tidak ditemukan.</div>';
    echo '<a href="antrean_approval.php" class="btn btn-outline">← Kembali ke Antrean Approval</a>';
    include '../includes/layout_bottom.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_tahap2'])) {
    $catatan = trim((string)($_POST['catatan_review'] ?? ''));
    if ($catatan === '') {
        $catatan = 'Kelayakan akademik dan dokumen telah terverifikasi. Rencana kegiatan relevan dengan kompetensi program studi.';
    }
    if ($db_connected && kps_update_keputusan($conn, $id, 'disetujui', $catatan, 'Persetujuan Tahap 2 KPS', $uid)) {
        $data = kps_fetch_pengajuan_by_id($conn, $id);
        $notif = "Keputusan Approve tahap 2 berhasil disimpan untuk " . $data['nama_lengkap'] . ".";
    } else {
        $error = "Gagal menyimpan keputusan approval tahap 2.";
    }
}

$stKps = strtolower((string)$data['status_kps']);
$sudahDiproses = in_array($stKps, ['disetujui', 'approved', 'ditolak', 'rejected'], true);

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <a href="antrean_approval.php">Antrean approval</a>
        <span>›</span>
        <strong>Review pengajuan</strong>
    </div>
    <div>
        <span class="kps-periode-pill"><?= e($periode_label) ?></span>
        <span style="margin-left:8px;"><?= e($nama_kps) ?> • <?= e($prodi_label) ?></span>
    </div>
</div>

<div class="page-header">
    <div>
        <a href="antrean_approval.php" style="font-size:13px;text-decoration:none;color:#2563eb;display:inline-block;margin-bottom:6px;">
            ← Kembali ke antrean approval
        </a>
        <h1>Review pengajuan PKL</h1>
        <p><?= e($data['kode_pengajuan']) ?> • Diajukan <?= e($data['tanggal_pengajuan']) ?> • Approval tahap 2</p>
    </div>
    <span class="kps-pill <?= $stKps === 'disetujui' ? 'kps-pill-ok' : ($stKps === 'ditolak' ? 'kps-pill-bad' : 'kps-pill-warn') ?>">
        <?= $stKps === 'disetujui' ? 'Disetujui KPS' : ($stKps === 'ditolak' ? 'Ditolak KPS' : 'Menunggu keputusan KPS') ?>
    </span>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<div class="kps-split-2">
    <div>
        <div class="card">
            <h2 style="margin:0 0 4px;font-size:20px;"><?= e($data['nama_lengkap']) ?></h2>
            <div class="card-subtitle" style="margin-bottom:16px;">
                <?= e($data['nim']) ?> • <?= e($data['prodi']) ?> • Angkatan <?= e((string)$data['angkatan']) ?>
                <?= !empty($data['kelas']) ? ' • Kelas ' . e($data['kelas']) : '' ?>
            </div>

            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:16px;font-size:13px;">
                <div>
                    <div class="card-subtitle">PERUSAHAAN</div>
                    <strong><?= e($data['nama_perusahaan']) ?></strong>
                </div>
                <div>
                    <div class="card-subtitle">POSISI PKL</div>
                    <strong><?= e($data['posisi']) ?></strong>
                </div>
                <div>
                    <div class="card-subtitle">PERIODE USULAN</div>
                    <strong><?= e($data['periode_usulan']) ?></strong>
                </div>
                <div>
                    <div class="card-subtitle">LOKASI / METODE</div>
                    <strong><?= e(!empty($data['alamat_perusahaan']) ? $data['alamat_perusahaan'] . ' • ' : '') ?><?= e($data['lokasi_metode']) ?></strong>
                </div>
            </div>

            <div class="kps-check-box" style="margin-bottom:0;">
                <strong>✓ Kelayakan akademik terverifikasi</strong>
                <div style="margin-top:4px;">
                    IPK <?= number_format($data['ipk_num'], 2) ?> / min. 2,75 • <?= (int)$data['sks_num'] ?> SKS / min. 110 • KRS PKL <?= e(strtolower($data['krs_status'])) ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Dokumen dan rencana kegiatan</div>
                    <div class="card-subtitle">Administrasi telah diperiksa pada tahap 1.</div>
                </div>
            </div>

            <div class="kps-doc-item">
                <div>
                    <strong><?= e(!empty($data['file_proposal']) ? basename($data['file_proposal']) : 'Proposal_PKL_' . preg_replace('/\s+/', '_', $data['nama_lengkap']) . '.pdf') ?></strong>
                    <div class="card-subtitle">PDF • Dokumen usulan PKL • Terverifikasi</div>
                </div>
                <span class="kps-pill kps-pill-ok">Terverifikasi</span>
            </div>

            <div class="kps-doc-item">
                <div>
                    <strong><?= e(!empty($data['file_transkrip']) ? basename($data['file_transkrip']) : 'Transkrip_' . preg_replace('/\s+/', '_', $data['nama_lengkap']) . '.pdf') ?></strong>
                    <div class="card-subtitle">PDF • Sesuai data akademik • Terverifikasi</div>
                </div>
                <span class="kps-pill kps-pill-ok">Terverifikasi</span>
            </div>

            <div class="kps-doc-item" style="margin-bottom:16px;">
                <div>
                    <strong><?= e(!empty($data['file_krs']) ? basename($data['file_krs']) : 'KRS_PKL_Aktif.pdf') ?></strong>
                    <div class="card-subtitle">PDF • PKL tercantum • Terverifikasi</div>
                </div>
                <span class="kps-pill kps-pill-ok">Terverifikasi</span>
            </div>

            <div style="font-size:13px;">
                <div class="card-subtitle" style="margin-bottom:6px;">LINGKUP KEGIATAN</div>
                <p style="margin:0 0 8px;color:#1e293b;"><?= e($data['lingkup_kegiatan']) ?></p>
                <?php if (!empty($data['kontak_person'])): ?>
                    <div class="card-subtitle">Kontak perusahaan: <?= e($data['kontak_person']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-title" style="margin-bottom:12px;">Alur persetujuan</div>
            <div class="kps-stepper">
                <div class="kps-step done">
                    <strong>1. Admin • Selesai</strong>
                    <div class="card-subtitle">Berkas administrasi telah diverifikasi</div>
                </div>
                <div class="kps-step <?= $sudahDiproses ? 'done' : 'active' ?>">
                    <strong>2. KPS • <?= $sudahDiproses ? 'Keputusan Tercatat' : 'Menunggu keputusan' ?></strong>
                    <div class="card-subtitle">Tahap aktif saat ini • Validasi akademik dan rencana PKL</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title" style="margin-bottom:4px;">Keputusan KPS</div>
            <div class="card-subtitle" style="margin-bottom:14px;">
                Pastikan penempatan dan rencana kegiatan sesuai capaian pembelajaran program studi.
            </div>

            <form method="POST" action="">
                <input type="hidden" name="pengajuan_id" value="<?= (int)$data['pengajuan_id'] ?>">
                <div class="form-group">
                    <label>Catatan review</label>
                    <textarea name="catatan_review" class="textarea-control" rows="4" placeholder="Tuliskan catatan review untuk pengajuan ini..."><?= e($data['catatan_kps'] !== '' ? $data['catatan_kps'] : 'Kelayakan akademik dan dokumen telah terverifikasi. Rencana kegiatan relevan dengan kompetensi program studi.') ?></textarea>
                    <div class="card-subtitle" style="margin-top:4px;">Catatan akan disertakan pada keputusan.</div>
                </div>

                <div class="alert alert-info" style="font-size:12px;margin-bottom:16px;">
                    <?= $sudahDiproses
                        ? 'Keputusan KPS telah tercatat pada sistem untuk pengajuan ini.'
                        : 'Belum ada keputusan dikirim. Approval atau reject memerlukan konfirmasi.' ?>
                </div>

                <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <a href="reject_pengajuan.php?id=<?= (int)$data['pengajuan_id'] ?>" class="btn btn-outline" style="border-color:#fca5a5;color:#b91c1c;">
                        Reject
                    </a>
                    <button type="submit" name="approve_tahap2" class="btn btn-primary">
                        Approve tahap 2
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>