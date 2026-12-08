<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('dospem');
$page_title = "Logbook Masuk";

$user = $_SESSION['user'];
$nama_dospem = trim($user['nama'] ?? '');
$periode_id = (int)($user['periode_id'] ?? 1);
$dospem_esc = mysqli_real_escape_string($conn, $nama_dospem);
$notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verifikasi_lb'])) {
    $id_lb = (int)($_POST['id_logbook'] ?? 0);
    $status_lb = in_array($_POST['status'] ?? '', ['disetujui', 'revisi']) ? $_POST['status'] : 'disetujui';
    $catatan_pemb = trim($_POST['catatan_pembimbing'] ?? '');

    if ($db_connected && $id_lb > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE logbook SET status = ?, catatan_pembimbing = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status_lb, $catatan_pemb, $id_lb);
        mysqli_stmt_execute($stmt);
        $notif = "Status logbook mahasiswa berhasil diperbarui!";
    }
}

$list_lb = [];
$q = mysqli_query($conn, "
    SELECT l.*, u.nama AS nama_mhs, u.nim
    FROM logbook l
    JOIN users u ON l.mahasiswa_id = u.id
    JOIN penempatan p ON p.mahasiswa_id = u.id AND p.periode_id = l.periode_id
    WHERE l.periode_id = $periode_id AND p.nama_dospem = '$dospem_esc'
    ORDER BY FIELD(l.status, 'menunggu', 'revisi', 'disetujui'), l.tanggal DESC, l.id DESC
");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $list_lb[] = $r;
    }
}

include '../includes/layout_top.php';
?>

<div class="hero-banner">
    <div>
        <h1>Logbook Masuk</h1>
        <p>Pantau dan verifikasi catatan aktivitas harian PKL seluruh mahasiswa bimbingan Anda.</p>
    </div>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="stat-label">LOGBOOK HARIAN MAHASISWA</div>
            <div class="card-title"><?= count($list_lb) ?> catatan ditemukan</div>
        </div>
        <input type="text" id="cariDospemLb" onkeyup="filterTable('cariDospemLb','tblDospemLb')" class="input-control" placeholder="🔍 Cari nama mahasiswa atau kegiatan...">
    </div>
    <div class="table-wrap">
        <table class="data-table" id="tblDospemLb">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>KEGIATAN HARIAN</th>
                    <th>TANGGAL & JAM</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_lb)): ?>
                    <?php foreach ($list_lb as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama_mhs']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($row['judul_kegiatan']) ?></strong>
                            <div class="card-subtitle"><?= e($row['uraian']) ?></div>
                            <?php if (!empty($row['kendala'])): ?>
                                <div class="mhs-nim" style="color:#b45309;">Kendala: <?= e($row['kendala']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['tanggal']) ?><div class="mhs-nim"><?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?></div></td>
                        <td>
                            <?php if ($row['status'] === 'disetujui'): ?>
                                <span class="badge badge-success">• Disetujui</span>
                            <?php elseif ($row['status'] === 'revisi'): ?>
                                <span class="badge badge-danger">• Revisi</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft btn-sm"
                                onclick='bukaModalLb(<?= (int)$row["id"] ?>, <?= json_encode($row["nama_mhs"]) ?>, <?= json_encode($row["judul_kegiatan"]) ?>, <?= json_encode($row["status"]) ?>, <?= json_encode($row["catatan_pembimbing"] ?? "") ?>)'>
                                Verifikasi
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada logbook harian yang masuk dari mahasiswa bimbingan Anda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="modalLbDospem">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">VERIFIKASI LOGBOOK</div>
                <h3 id="lbNamaMhs">Verifikasi Logbook</h3>
                <p class="card-subtitle" id="lbJudulKegiatan">-</p>
            </div>
            <button onclick="closeModal('modalLbDospem')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id_logbook" id="inputIdLogbook">
            <div class="form-group">
                <label>Status Verifikasi</label>
                <select name="status" id="inputStatusLb" class="select-control" required>
                    <option value="disetujui">Disetujui</option>
                    <option value="revisi">Perlu Revisi</option>
                </select>
            </div>
            <div class="form-group">
                <label>Catatan Pembimbing (Opsional)</label>
                <textarea name="catatan_pembimbing" id="inputCatatanLb" class="textarea-control" placeholder="Tambahkan catatan evaluasi logbook jika perlu..."></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalLbDospem')">Batal</button>
                <button type="submit" name="verifikasi_lb" class="btn btn-primary">✓ Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalLb(id, nama, judul, status, catatan) {
    document.getElementById('inputIdLogbook').value = id;
    document.getElementById('lbNamaMhs').textContent = nama;
    document.getElementById('lbJudulKegiatan').textContent = judul;
    document.getElementById('inputStatusLb').value = (status === 'revisi') ? 'revisi' : 'disetujui';
    document.getElementById('inputCatatanLb').value = catatan;
    openModal('modalLbDospem');
}
</script>

<?php include '../includes/layout_bottom.php'; ?>