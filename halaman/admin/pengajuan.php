<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('admin');
$page_title = "Data Pengajuan";

$user = $_SESSION['user'];
$prodi_admin = trim($user['admin_jurusan'] ?? $user['prodi'] ?? '');
$notif = '';

// Proses Admin memperbarui data pengajuan mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pengajuan'])) {
    $id_pengajuan = (int)($_POST['id_penempatan'] ?? 0);
    $prodi_baru = trim($_POST['prodi'] ?? '');
    $alamat_baru = trim($_POST['alamat'] ?? '');

    if ($db_connected && $id_pengajuan > 0) {
        if ($prodi_baru !== '' || $alamat_baru !== '') {
            $q_cur = mysqli_query($conn, "SELECT prodi, alamat FROM pengajuan_pkl WHERE pengajuan_id = $id_pengajuan LIMIT 1");
            $cur = $q_cur ? mysqli_fetch_assoc($q_cur) : null;
            $p_save = $prodi_baru !== '' ? $prodi_baru : ($cur['prodi'] ?? '');
            $a_save = $alamat_baru !== '' ? $alamat_baru : ($cur['alamat'] ?? '');

            $stmt = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET prodi = ?, alamat = ? WHERE pengajuan_id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $p_save, $a_save, $id_pengajuan);
            mysqli_stmt_execute($stmt);
        }
        $notif = "Data pengajuan mahasiswa berhasil diperbarui!";
    }
}

$where_prodi = "";
if ($prodi_admin !== '') {
    $esc = mysqli_real_escape_string($conn, $prodi_admin);
    if (strtoupper($prodi_admin) === 'TI') {
        $where_prodi = " AND (p.prodi = 'TI' OR p.prodi LIKE '%Teknik Informatika%')";
    } else {
        $where_prodi = " AND p.prodi LIKE '%$esc%'";
    }
}

$list = [];
$q = mysqli_query($conn, "
    SELECT p.*, u.email AS email_mhs, m.periode
    FROM pengajuan_pkl p
    JOIN users u ON p.user_id = u.user_id
    LEFT JOIN mahasiswa m ON m.user_id = u.user_id
    WHERE 1=1 $where_prodi
    ORDER BY p.pengajuan_id DESC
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
                            <div class="mhs-name"><?= e($row['nama_lengkap']) ?></div>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($row['prodi']) ?></strong>
                            <div class="card-subtitle"><?= e($row['alamat'] ?: '-') ?> (Periode: <?= e($row['periode'] ?? '2026/2027 Ganjil') ?>)</div>
                        </td>
                        <td>
                            <span style="color:#64748b;font-size:12.5px;">Menunggu skema relasi dospem</span>
                        </td>
                        <td>
                            <span class="badge badge-success">• Aktif</span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft btn-sm"
                                onclick='bukaModalKelola(<?= (int)$row["pengajuan_id"] ?>, <?= json_encode($row["nama_lengkap"]) ?>, <?= json_encode($row["prodi"] . " • " . ($row["alamat"] ?? "")) ?>, "aktif", "", "")'>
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