<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Tambah Bimbingan";
$parent_page = "bimbingan.php";

$user = $_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);

$res_p = mysqli_query($conn, "SELECT nama_dospem, nama_pembimbing_industri FROM penempatan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id LIMIT 1");
$penempatan = $res_p ? mysqli_fetch_assoc($res_p) : null;
$nama_dospem = $penempatan['nama_dospem'] ?? 'Dr. Hendra Wijaya, M.Kom.';
$nama_industri = $penempatan['nama_pembimbing_industri'] ?? 'Pembimbing Industri';

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <a href="bimbingan.php" style="color:#1a66d2;font-weight:600;font-size:13px;">← Kembali ke daftar bimbingan</a>
        <h1 style="margin-top:6px;">Ajukan Jadwal Bimbingan</h1>
        <p>Buat jadwal sesi konsultasi dengan dosen pembimbing atau pembimbing industri.</p>
    </div>
</div>

<div class="card" style="max-width:720px;">
    <form method="POST" action="bimbingan.php">
        <div class="form-grid-2">
            <div class="form-group">
                <label>Tujuan Pembimbing</label>
                <select name="tujuan_pembimbing" id="tujuanPembimbing" class="select-control" onchange="updateNamaPembimbing()" required>
                    <option value="dospem">Dosen Pembimbing</option>
                    <option value="industri">Pembimbing Industri</option>
                </select>
            </div>
            <div class="form-group">
                <label>Nama Pembimbing</label>
                <input type="text" name="nama_pembimbing" id="namaPembimbing" class="input-control" value="<?= e($nama_dospem) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Topik Bimbingan</label>
            <input type="text" name="topik" class="input-control" placeholder="Contoh: Konsultasi Bab 2 & Sistematika Laporan PKL" required>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Tanggal</label>
                <input type="date" name="tanggal" class="input-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Waktu</label>
                <input type="time" name="waktu" class="input-control" value="10:00" required>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Metode</label>
                <select name="metode" class="select-control" required>
                    <option value="luring">Luring (Tatap Muka)</option>
                    <option value="daring">Daring (Online)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Lokasi atau Link Meeting</label>
                <input type="text" name="lokasi_atau_link" class="input-control" placeholder="Contoh: Ruang Dosen Lt. 2 / https://meet.google.com/..." required>
            </div>
        </div>

        <div class="form-group">
            <label>Catatan Tambahan (Opsional)</label>
            <textarea name="catatan_bimbingan" class="textarea-control" placeholder="Tuliskan poin diskusi atau berkas yang akan dikonsultasikan..."></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="bimbingan.php" class="btn btn-outline">Batal</a>
            <button type="submit" name="ajukan_bimbingan" class="btn btn-primary">✓ Ajukan Bimbingan</button>
        </div>
    </form>
</div>

<script>
function updateNamaPembimbing() {
    const tujuan = document.getElementById('tujuanPembimbing').value;
    const inputNama = document.getElementById('namaPembimbing');
    inputNama.value = (tujuan === 'industri') ? <?= json_encode($nama_industri) ?> : <?= json_encode($nama_dospem) ?>;
}
</script>

<?php include '../includes/layout_bottom.php'; ?>