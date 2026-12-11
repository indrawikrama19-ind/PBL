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

/*
|--------------------------------------------------------------------------
| Jika data pengajuan tidak ditemukan
|--------------------------------------------------------------------------
*/

if (!$data) {
    include '../includes/layout_top.php';
    kps_render_ui_styles();

    echo '<div class="alert alert-warning">Data pengajuan PKL tidak ditemukan.</div>';
    echo '<a href="antrean_approval.php" class="btn btn-outline">← Kembali ke Antrean Approval</a>';

    include '../includes/layout_bottom.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| PROSES APPROVAL TAHAP 2
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_tahap2'])) {

    $statusSekarang = strtolower(trim((string)($data['status_kps'] ?? '')));

    if (in_array($statusSekarang, ['disetujui', 'approved'], true)) {
        $error = "Pengajuan ini sudah disetujui sebelumnya.";

    } elseif (in_array($statusSekarang, ['ditolak', 'rejected'], true)) {
        $error = "Pengajuan yang sudah ditolak tidak dapat disetujui kembali.";

    } else {
        $catatan = trim((string)($_POST['catatan_review'] ?? ''));

        if ($catatan === '') {
            $catatan = 'Kelayakan akademik dan dokumen telah terverifikasi. Rencana kegiatan relevan dengan kompetensi program studi.';
        }

        if (
            isset($db_connected) &&
            $db_connected &&
            kps_update_keputusan(
                $conn,
                $id,
                'disetujui',
                $catatan,
                'Persetujuan Tahap 2 KPS',
                $uid
            )
        ) {
            $data = kps_fetch_pengajuan_by_id($conn, $id);

            $notif = "Pengajuan berhasil disetujui. Silakan unggah surat final setelah ditandatangani Kajur.";

        } else {
            $error = "Gagal menyimpan keputusan approval tahap 2.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| AMBIL INFORMASI SURAT FINAL
|--------------------------------------------------------------------------
*/

$surat_final_path = '';
$surat_final_uploaded_at = '';

$stmtSurat = $conn->prepare("
    SELECT
        surat_final_path,
        surat_final_uploaded_at
    FROM pengajuan_pkl
    WHERE pengajuan_id = ?
    LIMIT 1
");

if ($stmtSurat) {
    $stmtSurat->bind_param("i", $id);
    $stmtSurat->execute();

    $hasilSurat = $stmtSurat->get_result()->fetch_assoc();

    if ($hasilSurat) {
        $surat_final_path = (string)($hasilSurat['surat_final_path'] ?? '');
        $surat_final_uploaded_at = (string)($hasilSurat['surat_final_uploaded_at'] ?? '');
    }

    $stmtSurat->close();
}

/*
|--------------------------------------------------------------------------
| PROSES UPLOAD SURAT FINAL
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_surat_final'])) {

    // Ambil status terbaru langsung dari database.
    $statusTerbaru = '';

    $stmtStatus = $conn->prepare("
        SELECT status_kps, surat_final_path
        FROM pengajuan_pkl
        WHERE pengajuan_id = ?
        LIMIT 1
    ");

    if ($stmtStatus) {
        $stmtStatus->bind_param("i", $id);
        $stmtStatus->execute();

        $hasilStatus = $stmtStatus->get_result()->fetch_assoc();

        if ($hasilStatus) {
            $statusTerbaru = strtolower(trim((string)$hasilStatus['status_kps']));
            $surat_final_path = (string)($hasilStatus['surat_final_path'] ?? '');
        }

        $stmtStatus->close();
    }

    if (!in_array($statusTerbaru, ['disetujui', 'approved'], true)) {

        $error = "Surat final hanya dapat diunggah setelah pengajuan disetujui KPS.";

    } elseif (!isset($db_connected) || !$db_connected) {

        $error = "Koneksi database tidak tersedia.";

    } elseif (
        !isset($_FILES['surat_final']) ||
        $_FILES['surat_final']['error'] !== UPLOAD_ERR_OK
    ) {

        $kodeError = $_FILES['surat_final']['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($kodeError === UPLOAD_ERR_INI_SIZE || $kodeError === UPLOAD_ERR_FORM_SIZE) {
            $error = "Ukuran file terlalu besar.";
        } elseif ($kodeError === UPLOAD_ERR_NO_FILE) {
            $error = "Silakan pilih file surat final terlebih dahulu.";
        } else {
            $error = "Terjadi kesalahan ketika mengunggah file.";
        }

    } else {

        $file = $_FILES['surat_final'];
        $maksUkuran = 5 * 1024 * 1024;

        if ($file['size'] <= 0) {

            $error = "File yang dipilih kosong.";

        } elseif ($file['size'] > $maksUkuran) {

            $error = "Ukuran surat final maksimal 5 MB.";

        } else {

            $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if ($ekstensi !== 'pdf' || $mime !== 'application/pdf') {

                $error = "File harus berupa PDF yang valid.";

            } else {

                // Folder upload berada di root project PBL-main.
                $folderUpload = dirname(__DIR__, 2) . '/uploads/surat_final/';

                if (!is_dir($folderUpload)) {
                    mkdir($folderUpload, 0775, true);
                }

                if (!is_dir($folderUpload) || !is_writable($folderUpload)) {

                    $error = "Folder uploads/surat_final tidak dapat digunakan. Periksa izin folder.";

                } else {

                    // Buat nama file unik agar tidak menimpa file lain.
                    $namaFile = 'surat_final_' .
                        $id . '_' .
                        date('YmdHis') . '_' .
                        bin2hex(random_bytes(4)) .
                        '.pdf';

                    $tujuanFile = $folderUpload . $namaFile;

                    $pathRelatif = 'uploads/surat_final/' . $namaFile;

                    if (!move_uploaded_file($file['tmp_name'], $tujuanFile)) {

                        $error = "Gagal menyimpan file surat final.";

                    } else {

                        /*
                         * Simpan lokasi file ke database.
                         * Status KPS diperiksa kembali agar tidak berubah
                         * menjadi status lain sebelum proses upload selesai.
                         */

                        $stmtUpload = $conn->prepare("
                            UPDATE pengajuan_pkl
                            SET
                                surat_final_path = ?,
                                surat_final_uploaded_at = NOW()
                            WHERE pengajuan_id = ?
                              AND LOWER(status_kps) IN ('disetujui', 'approved')
                        ");

                        if ($stmtUpload) {

                            $stmtUpload->bind_param("si", $pathRelatif, $id);

                            $berhasil = $stmtUpload->execute();
                            $jumlahBerubah = $stmtUpload->affected_rows;

                            $stmtUpload->close();

                            if ($berhasil && $jumlahBerubah > 0) {

                                // Hapus file lama setelah database berhasil diperbarui.
                                if ($surat_final_path !== '') {

                                    $pathLama = str_replace('\\', '/', $surat_final_path);

                                    if (strpos($pathLama, 'uploads/surat_final/') === 0) {

                                        $fileLama = dirname(__DIR__, 2) . '/' . $pathLama;

                                        $rootUpload = realpath($folderUpload);
                                        $realFileLama = realpath($fileLama);

                                        if (
                                            $rootUpload !== false &&
                                            $realFileLama !== false &&
                                            strpos(
                                                $realFileLama,
                                                $rootUpload . DIRECTORY_SEPARATOR
                                            ) === 0 &&
                                            is_file($realFileLama)
                                        ) {
                                            @unlink($realFileLama);
                                        }
                                    }
                                }

                                $surat_final_path = $pathRelatif;
                                $surat_final_uploaded_at = date('Y-m-d H:i:s');

                                $notif = "Surat final berhasil diunggah. Mahasiswa sekarang dapat melihat dan mengunduh surat tersebut.";

                            } else {

                                // Hapus file baru jika database gagal diperbarui.
                                @unlink($tujuanFile);

                                $error = "Gagal menyimpan lokasi surat final ke database.";
                            }

                        } else {

                            @unlink($tujuanFile);

                            $error = "Query penyimpanan surat final gagal disiapkan.";
                        }
                    }
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| STATUS PENGAJUAN
|--------------------------------------------------------------------------
*/

$stKps = strtolower((string)($data['status_kps'] ?? ''));

$sudahDiproses = in_array(
    $stKps,
    ['disetujui', 'approved', 'ditolak', 'rejected'],
    true
);

$kpsDisetujui = in_array($stKps, ['disetujui', 'approved'], true);
$kpsDitolak = in_array($stKps, ['ditolak', 'rejected'], true);

include '../includes/layout_top.php';
kps_render_ui_styles();
?>

<!-- =========================================================
     HEADER KONTEKS
========================================================= -->

<div class="kps-top-context">
    <div class="kps-breadcrumb">
        <span>SIMPKL</span>
        <span>›</span>
        <a href="antrean_approval.php">Antrean approval</a>
        <span>›</span>
        <strong>Review pengajuan</strong>
    </div>

    <div>
        <span class="kps-periode-pill">
            <?= e($periode_label) ?>
        </span>

        <span style="margin-left:8px;">
            <?= e($nama_kps) ?> • <?= e($prodi_label) ?>
        </span>
    </div>
</div>

<!-- =========================================================
     JUDUL HALAMAN
========================================================= -->

<div class="page-header">
    <div>
        <a
            href="antrean_approval.php"
            style="font-size:13px;text-decoration:none;color:#2563eb;display:inline-block;margin-bottom:6px;"
        >
            ← Kembali ke antrean approval
        </a>

        <h1>Review pengajuan PKL</h1>

        <p>
            <?= e($data['kode_pengajuan'] ?? '-') ?>
            • Diajukan <?= e($data['tanggal_pengajuan'] ?? '-') ?>
            • Approval tahap 2
        </p>
    </div>

    <span class="kps-pill <?= $kpsDisetujui ? 'kps-pill-ok' : ($kpsDitolak ? 'kps-pill-bad' : 'kps-pill-warn') ?>">
        <?= $kpsDisetujui
            ? 'Disetujui KPS'
            : ($kpsDitolak ? 'Ditolak KPS' : 'Menunggu keputusan KPS') ?>
    </span>
</div>

<!-- =========================================================
     NOTIFIKASI
========================================================= -->

<?php if ($notif): ?>
    <div class="alert alert-success">
        <?= e($notif) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-warning">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<!-- =========================================================
     KONTEN UTAMA
========================================================= -->

<div class="kps-split-2">

    <!-- KOLOM KIRI -->
    <div>

        <!-- INFORMASI MAHASISWA -->

        <div class="card">

            <h2 style="margin:0 0 4px;font-size:20px;">
                <?= e($data['nama_lengkap'] ?? '-') ?>
            </h2>

            <div class="card-subtitle" style="margin-bottom:16px;">
                <?= e($data['nim'] ?? '-') ?>
                • <?= e($data['prodi'] ?? '-') ?>
                • Angkatan <?= e((string)($data['angkatan'] ?? '-')) ?>

                <?= !empty($data['kelas'])
                    ? ' • Kelas ' . e($data['kelas'])
                    : '' ?>
            </div>

            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:16px;font-size:13px;">

                <div>
                    <div class="card-subtitle">PERUSAHAAN</div>
                    <strong><?= e($data['nama_perusahaan'] ?? '-') ?></strong>
                </div>

                <div>
                    <div class="card-subtitle">POSISI PKL</div>
                    <strong><?= e($data['posisi'] ?? '-') ?></strong>
                </div>

                <div>
                    <div class="card-subtitle">PERIODE USULAN</div>
                    <strong><?= e($data['periode_usulan'] ?? '-') ?></strong>
                </div>

                <div>
                    <div class="card-subtitle">LOKASI / METODE</div>
                    <strong>
                        <?= e(!empty($data['alamat_perusahaan'])
                            ? $data['alamat_perusahaan'] . ' • '
                            : '') ?>
                        <?= e($data['lokasi_metode'] ?? '-') ?>
                    </strong>
                </div>

            </div>

            <div class="kps-check-box" style="margin-bottom:0;">

                <strong>✓ Kelayakan akademik terverifikasi</strong>

                <div style="margin-top:4px;">
                    IPK <?= number_format((float)($data['ipk_num'] ?? 0), 2) ?>
                    / min. 2,75
                    • <?= (int)($data['sks_num'] ?? 0) ?> SKS
                    / min. 110
                    • KRS PKL <?= e(strtolower((string)($data['krs_status'] ?? '-'))) ?>
                </div>

            </div>
        </div>

        <!-- DOKUMEN PENGAJUAN -->

        <div class="card">

            <div class="card-header">
                <div>
                    <div class="card-title">
                        Dokumen dan rencana kegiatan
                    </div>

                    <div class="card-subtitle">
                        Administrasi telah diperiksa pada tahap 1.
                    </div>
                </div>
            </div>

            <div class="kps-doc-item">
                <div>
                    <strong>
                        <?= e(!empty($data['file_proposal'])
                            ? basename($data['file_proposal'])
                            : 'Proposal belum tersedia') ?>
                    </strong>

                    <div class="card-subtitle">
                        PDF • Dokumen usulan PKL
                    </div>
                </div>

                <span class="kps-pill kps-pill-ok">
                    Terverifikasi
                </span>
            </div>

            <div class="kps-doc-item">
                <div>
                    <strong>
                        <?= e(!empty($data['file_transkrip'])
                            ? basename($data['file_transkrip'])
                            : 'Transkrip belum tersedia') ?>
                    </strong>

                    <div class="card-subtitle">
                        PDF • Transkrip nilai
                    </div>
                </div>

                <span class="kps-pill kps-pill-ok">
                    Terverifikasi
                </span>
            </div>

            <div class="kps-doc-item" style="margin-bottom:16px;">
                <div>
                    <strong>
                        <?= e(!empty($data['file_krs'])
                            ? basename($data['file_krs'])
                            : 'KRS belum tersedia') ?>
                    </strong>

                    <div class="card-subtitle">
                        PDF • Kartu Rencana Studi
                    </div>
                </div>

                <span class="kps-pill kps-pill-ok">
                    Terverifikasi
                </span>
            </div>

            <div style="font-size:13px;">

                <div class="card-subtitle" style="margin-bottom:6px;">
                    LINGKUP KEGIATAN
                </div>

                <p style="margin:0 0 8px;color:#1e293b;">
                    <?= e($data['lingkup_kegiatan'] ?? '-') ?>
                </p>

                <?php if (!empty($data['kontak_person'])): ?>
                    <div class="card-subtitle">
                        Kontak perusahaan:
                        <?= e($data['kontak_person']) ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>

    <!-- KOLOM KANAN -->
    <div>

        <!-- ALUR PERSETUJUAN -->

        <div class="card">

            <div class="card-title" style="margin-bottom:12px;">
                Alur persetujuan
            </div>

            <div class="kps-stepper">

                <div class="kps-step done">
                    <strong>1. Admin • Selesai</strong>

                    <div class="card-subtitle">
                        Berkas administrasi telah diverifikasi
                    </div>
                </div>

                <div class="kps-step <?= $sudahDiproses ? 'done' : 'active' ?>">

                    <strong>
                        2. KPS •
                        <?= $sudahDiproses
                            ? 'Keputusan Tercatat'
                            : 'Menunggu keputusan' ?>
                    </strong>

                    <div class="card-subtitle">
                        Validasi akademik dan rencana PKL
                    </div>

                </div>

            </div>
        </div>

        <!-- KEPUTUSAN KPS -->

        <div class="card">

            <div class="card-title" style="margin-bottom:4px;">
                Keputusan KPS
            </div>

            <div class="card-subtitle" style="margin-bottom:14px;">
                Pastikan penempatan dan rencana kegiatan sesuai capaian pembelajaran program studi.
            </div>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="pengajuan_id"
                    value="<?= (int)$data['pengajuan_id'] ?>"
                >

                <div class="form-group">

                    <label>Catatan review</label>

                    <textarea
                        name="catatan_review"
                        class="textarea-control"
                        rows="4"
                        placeholder="Tuliskan catatan review untuk pengajuan ini..."
                        <?= $sudahDiproses ? 'readonly' : '' ?>
                    ><?= e(
                        !empty($data['catatan_kps'])
                            ? $data['catatan_kps']
                            : 'Kelayakan akademik dan dokumen telah terverifikasi. Rencana kegiatan relevan dengan kompetensi program studi.'
                    ) ?></textarea>

                    <div class="card-subtitle" style="margin-top:4px;">
                        Catatan akan disertakan pada keputusan.
                    </div>

                </div>

                <div class="alert alert-info" style="font-size:12px;margin-bottom:16px;">

                    <?= $sudahDiproses
                        ? 'Keputusan KPS telah tercatat pada sistem untuk pengajuan ini.'
                        : 'Belum ada keputusan dikirim. Silakan periksa kembali data sebelum memberikan persetujuan.' ?>

                </div>

                <?php if (!$sudahDiproses): ?>

                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">

                        <a
                            href="reject_pengajuan.php?id=<?= (int)$data['pengajuan_id'] ?>"
                            class="btn btn-outline"
                            style="border-color:#fca5a5;color:#b91c1c;"
                        >
                            Reject
                        </a>

                        <button
                            type="submit"
                            name="approve_tahap2"
                            class="btn btn-primary"
                        >
                            Approve tahap 2
                        </button>

                    </div>

                <?php endif; ?>

            </form>
        </div>

        <!-- =================================================
             UPLOAD SURAT FINAL
        ================================================== -->

        <div class="card">

            <div class="card-title" style="margin-bottom:4px;">
                Surat final PKL
            </div>

            <div class="card-subtitle" style="margin-bottom:14px;">
                Unggah surat yang telah ditandatangani Kajur secara offline.
                Surat ini akan diberikan kepada mahasiswa melalui sistem.
            </div>

            <?php if ($surat_final_path !== ''): ?>

                <div class="alert alert-success" style="font-size:13px;">

                    <strong>✓ Surat final sudah tersedia.</strong>

                    <?php if ($surat_final_uploaded_at !== ''): ?>
                        <br>
                        Diunggah pada:
                        <?= e($surat_final_uploaded_at) ?>
                    <?php endif; ?>

                </div>

                <?php
                $pathAman = str_replace('\\', '/', $surat_final_path);
                $pathAman = ltrim($pathAman, '/');

                $linkSuratValid = (
                    strpos($pathAman, 'uploads/surat_final/') === 0 &&
                    strpos($pathAman, '..') === false
                );
                ?>

                <?php if ($linkSuratValid): ?>

                    <a
                        href="../../<?= e($pathAman) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-outline"
                        style="display:inline-block;margin-bottom:14px;"
                    >
                        Lihat surat final
                    </a>

                <?php endif; ?>

            <?php else: ?>

                <div class="alert alert-info" style="font-size:13px;">
                    Belum ada surat final yang diunggah untuk mahasiswa ini.
                </div>

            <?php endif; ?>

            <?php if ($kpsDisetujui): ?>

                <form method="POST" action="" enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="pengajuan_id"
                        value="<?= (int)$data['pengajuan_id'] ?>"
                    >

                    <div class="form-group">

                        <label for="surat_final">
                            Pilih surat final (PDF)
                        </label>

                        <input
                            type="file"
                            name="surat_final"
                            id="surat_final"
                            class="input-control"
                            accept=".pdf,application/pdf"
                            required
                        >

                        <div class="card-subtitle" style="margin-top:5px;">
                            Format PDF, maksimal 5 MB.
                            <?php if ($surat_final_path !== ''): ?>
                                Upload file baru untuk mengganti surat sebelumnya.
                            <?php endif; ?>
                        </div>

                    </div>

                    <button
                        type="submit"
                        name="upload_surat_final"
                        class="btn btn-primary"
                    >
                        <?= $surat_final_path !== ''
                            ? 'Ganti surat final'
                            : 'Upload surat final' ?>
                    </button>

                </form>

            <?php elseif ($kpsDitolak): ?>

                <div class="alert alert-warning" style="font-size:13px;">
                    Pengajuan ini ditolak KPS. Surat final tidak dapat diunggah.
                </div>

            <?php else: ?>

                <div class="alert alert-warning" style="font-size:13px;">
                    Upload surat final hanya tersedia setelah pengajuan disetujui KPS.
                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php include '../includes/layout_bottom.php'; ?>