<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Unggah Laporan";
$parent_page = "nilai_laporan.php";

$user = $_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);

$res_lap = mysqli_query($conn, "SELECT * FROM laporan_pkl WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id ORDER BY id DESC LIMIT 1");
$laporan_lama = $res_lap ? mysqli_fetch_assoc($res_lap) : null;

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <a href="nilai_laporan.php" style="color:#1a66d2;font-weight:600;font-size:13px;">← Kembali ke Nilai & laporan</a>
        <h1 style="margin-top:6px;">Unggah Laporan PKL</h1>
        <p>Kirimkan draft laporan untuk direview atau laporan akhir beserta lembar pengesahan.</p>
    </div>
</div>

<div class="card" style="max-width:720px;">
    <form method="POST" action="nilai_laporan.php" enctype="multipart/form-data">
        <div class="form-group">
            <label>Judul Laporan PKL</label>
            <input type="text" name="judul_laporan" class="input-control" placeholder="Contoh: Pengembangan Sistem Informasi Manajemen PKL Berbasis Web" value="<?= e($laporan_lama['judul_laporan'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Jenis Dokumen</label>
            <select name="jenis_dokumen" class="select-control" required>
                <option value="draft" <?= ($laporan_lama['jenis_dokumen'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft Laporan (Untuk Review Bab / Progres)</option>
                <option value="laporan_akhir" <?= ($laporan_lama['jenis_dokumen'] ?? '') === 'laporan_akhir' ? 'selected' : '' ?>>Laporan Akhir (Final Lengkap)</option>
            </select>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>File Laporan (PDF)</label>
                <input type="file" name="file_laporan" class="input-control" accept=".pdf,.doc,.docx" required>
            </div>
            <div class="form-group">
                <label>Lembar Pengesahan (Opsional / Wajib untuk Akhir)</label>
                <input type="file" name="file_pengesahan" class="input-control" accept=".pdf,.jpg,.png">
            </div>
        </div>

        <div class="form-group">
            <label>Catatan untuk Pembimbing</label>
            <textarea name="catatan_mahasiswa" class="textarea-control" placeholder="Tuliskan bagian bab yang sudah diselesaikan atau keterangan revisi..."><?= e($laporan_lama['catatan_mahasiswa'] ?? '') ?></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="nilai_laporan.php" class="btn btn-outline">Batal</a>
            <button type="submit" name="simpan_laporan" class="btn btn-primary">⬆ Unggah & Simpan Laporan</button>
        </div>
    </form>
</div>

<?php include '../includes/layout_bottom.php'; ?>