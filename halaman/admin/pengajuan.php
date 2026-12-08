<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('admin');
$page_title = "Data Pengajuan";

$user = $_SESSION['user'];
$prodi_admin = trim($user['prodi'] ?? '');
$periode_id = (int)($user['periode_id'] ?? 1);
$notif = '';

// Proses Admin memverifikasi pengajuan & menetapkan dosen pembimbing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pengajuan'])) {
    $id_penempatan = (int)($_POST['id_penempatan'] ?? 0);
    $status_pkl = in_array($_POST['status_pkl'] ?? '', ['belum_mulai', 'aktif', 'selesai']) ? $_POST['status_pkl'] : 'aktif';
    $nama_dospem = trim($_POST['nama_dospem'] ?? '');
    $nama_pembimbing_ind = trim($_POST['nama_pembimbing_industri'] ?? '');

    if ($db_connected && $id_penempatan > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE penempatan SET status_pkl = ?, nama_dospem = ?, nama_pembimbing_industri = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $status_pkl, $nama_dospem, $nama_pembimbing_ind, $id_penempatan);
        mysqli_stmt_execute($stmt);
        $notif = "Status pengajuan dan penetapan pembimbing berhasil diperbarui!";
    }
}

$where_prodi = ($prodi_admin !== '') ? " AND u.prodi = '" . mysqli_real_escape_string($conn, $prodi_admin) . "'" : "";
$list = [];
$q = mysqli_query($conn, "
    SELECT p.*, u.nama AS nama_mhs, u.nim, u.email AS email_mhs, u.prodi
    FROM penempatan p
    JOIN users u ON p.mahasiswa_id = u.id
    WHERE p.periode_id = $periode_id $where_prodi
    ORDER BY p.id DESC
");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $list[] = $r;
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label">PRODI <?= e(strtoupper($prodi_admin)) ?></div>
        <h1>Data Pengajuan PKL</h1>
        <p>Kelola persetujuan penempatan mitra mahasiswa dan penetapan dosen pembimbing.</p>
    </div>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" id="searchPeng" onkeyup="filterTable('searchPeng','tblPeng')" class="input-control" placeholder="🔍 Cari mahasiswa atau perusahaan..." style="min-width:270px;">
        </div>
        <span class="card-subtitle"><strong><?= count($list) ?> pengajuan</strong> (Prodi <?= e($prodi_admin) ?>)</span>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="tblPeng">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>PERUSAHAAN / POSISI</th>
                    <th>DOSEN PEMBIMBING</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list)): ?>
                    <?php foreach ($list as $row): ?>
                    <tr>
                        <td>
                            <div class="mhs-name"><?= e($row['nama_mhs']) ?></div>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($row['nama_perusahaan']) ?></strong>
                            <div class="card-subtitle"><?= e($row['posisi']) ?> (<?= e($row['divisi']) ?>)</div>
                        </td>
                        <td>
                            <?= !empty($row['nama_dospem']) ? e($row['nama_dospem']) : '<span style="color:#b45309;font-size:12.5px;">Belum ditetapkan</span>' ?>
                        </td>
                        <td>
                            <?php if ($row['status_pkl'] === 'aktif'): ?>
                                <span class="badge badge-success">• Aktif</span>
                            <?php elseif ($row['status_pkl'] === 'selesai'): ?>
                                <span class="badge badge-info">• Selesai</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft btn-sm"
                                onclick='bukaModalKelola(<?= (int)$row["id"] ?>, <?= json_encode($row["nama_mhs"]) ?>, <?= json_encode($row["nama_perusahaan"]) ?>, <?= json_encode($row["status_pkl"]) ?>, <?= json_encode($row["nama_dospem"] ?? "") ?>, <?= json_encode($row["nama_pembimbing_industri"] ?? "") ?>)'>
                                Verifikasi / Atur
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:#64748b;">Belum ada data pengajuan PKL untuk prodi <?= e($prodi_admin) ?>.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL VERIFIKASI & PENETAPAN DOSPEM -->
<div class="modal-backdrop" id="modalKelolaPengajuan">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">VERIFIKASI PENGAJUAN PKL</div>
                <h3 id="modalMhsTitle">Kelola Pengajuan</h3>
                <p class="card-subtitle" id="modalPtSubtitle">-</p>
            </div>
            <button onclick="closeModal('modalKelolaPengajuan')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id_penempatan" id="inputIdPenempatan">
            <div class="form-group">
                <label>Status Pelaksanaan PKL</label>
                <select name="status_pkl" id="inputStatusPkl" class="select-control" required>
                    <option value="belum_mulai">Menunggu Verifikasi (Belum Mulai)</option>
                    <option value="aktif">Disetujui (Aktif PKL)</option>
                    <option value="selesai">Selesai PKL</option>
                </select>
            </div>
            <div class="form-group">
                <label>Dosen Pembimbing Akademik</label>
                <input type="text" name="nama_dospem" id="inputNamaDospem" class="input-control" placeholder="Contoh: Dr. Hendra Wijaya, M.Kom.">
            </div>
            <div class="form-group">
                <label>Pembimbing Industri (Opsional)</label>
                <input type="text" name="nama_pembimbing_industri" id="inputNamaInd" class="input-control" placeholder="Contoh: Budi Santoso, S.T.">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalKelolaPengajuan')">Batal</button>
                <button type="submit" name="update_pengajuan" class="btn btn-primary">✓ Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalKelola(id, namaMhs, namaPt, status, dospem, ind) {
    document.getElementById('inputIdPenempatan').value = id;
    document.getElementById('modalMhsTitle').textContent = namaMhs;
    document.getElementById('modalPtSubtitle').textContent = namaPt;
    document.getElementById('inputStatusPkl').value = status;
    document.getElementById('inputNamaDospem').value = dospem;
    document.getElementById('inputNamaInd').value = ind;
    openModal('modalKelolaPengajuan');
}
</script>

<?php include '../includes/layout_bottom.php'; ?>