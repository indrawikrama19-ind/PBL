<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('dosen_pembimbing');
$page_title = "Bimbingan";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$dospem_id = (int)($user['dospem_id'] ?? 0);
if ($dospem_id <= 0 && $uid > 0) {
    $q_dsn = mysqli_query($conn, "SELECT dospem_id FROM dosen_pembimbing WHERE user_id = $uid LIMIT 1");
    if ($q_dsn && ($dsn = mysqli_fetch_assoc($q_dsn))) {
        $dospem_id = (int)$dsn['dospem_id'];
    }
}
$where_dospem = ($dospem_id > 0) ? "p.dospem_id = $dospem_id" : "1=0";
$notif = '';

// ACC / Setujui sesi bimbingan mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acc_bimbingan'])) {
    $id_bimb = (int)($_POST['id_bimbingan'] ?? 0);
    $status_input = $_POST['status'] ?? 'disetujui';
    $status_baru = ($status_input === 'revisi') ? 'revisi' : 'disetujui_dospem';
    $catatan_dospem = trim($_POST['catatan_bimbingan'] ?? '');

    if ($db_connected && $id_bimb > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE logbook_bimbingan SET status_verifikasi = ?, catatan_dospem = ? WHERE logbook_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status_baru, $catatan_dospem, $id_bimb);
        mysqli_stmt_execute($stmt);
        $notif = "Status sesi bimbingan berhasil diperbarui (terhitung ke progres minimal 8x)!";
    }
}

$res_pt = mysqli_query($conn, "SELECT nama_perusahaan FROM perusahaan ORDER BY perusahaan_id ASC LIMIT 1");
$pt = $res_pt ? mysqli_fetch_assoc($res_pt) : null;
$nama_pt_default = $pt['nama_perusahaan'] ?? 'Mitra Industri PKL';

// Daftar mahasiswa bimbingan beserta progres jumlah bimbingan disetujui (X / 8)
$list_mhs = [];
$q_mhs = mysqli_query($conn, "
    SELECT p.pengajuan_id, p.nim, p.nama_lengkap AS nama, p.prodi, p.alamat,
           (SELECT COUNT(*) FROM logbook_bimbingan b WHERE b.pengajuan_id = p.pengajuan_id AND b.status_verifikasi = 'disetujui_dospem') AS jml_acc,
           (SELECT COUNT(*) FROM logbook_bimbingan b2 WHERE b2.pengajuan_id = p.pengajuan_id AND b2.status_verifikasi = 'pending') AS jml_pending
    FROM pengajuan_pkl p
    WHERE $where_dospem
    ORDER BY p.nama_lengkap ASC
");
if ($q_mhs) {
    while ($r = mysqli_fetch_assoc($q_mhs)) {
        $list_mhs[] = $r;
    }
}

// Daftar sesi bimbingan yang masuk
$list_sesi = [];
$q_sesi = mysqli_query($conn, "
    SELECT b.*, p.nama_lengkap AS nama_mhs, p.nim
    FROM logbook_bimbingan b
    JOIN pengajuan_pkl p ON b.pengajuan_id = p.pengajuan_id
    WHERE $where_dospem
    ORDER BY FIELD(b.status_verifikasi, 'pending', 'revisi', 'disetujui_dospem'), b.tanggal DESC, b.logbook_id DESC
");
if ($q_sesi) {
    while ($r = mysqli_fetch_assoc($q_sesi)) {
        $list_sesi[] = $r;
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <h1>Bimbingan PKL</h1>
        <p>Pantau progres minimal <strong>8x bimbingan</strong> dan verifikasi jadwal/hasil bimbingan mahasiswa.</p>
    </div>
    <span class="badge badge-info">Syarat Penilaian: Min. 8x Bimbingan</span>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<!-- TABEL PROGRES MAHASISWA BIMBINGAN -->
<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" id="cariMhsDospem" onkeyup="filterTable('cariMhsDospem','tblMhsDospem')" class="input-control" placeholder="🔍 Cari nama atau NIM mahasiswa..." style="min-width:260px;">
        </div>
        <span class="card-subtitle"><strong><?= count($list_mhs) ?> mahasiswa</strong> dibimbing</span>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="tblMhsDospem">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NIM</th>
                    <th>NAMA MAHASISWA</th>
                    <th>TEMPAT PKL</th>
                    <th>PROGRES BIMBINGAN</th>
                    <th>KELAYAKAN NILAI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_mhs)): ?>
                    <?php foreach ($list_mhs as $idx => $m): 
                        $acc = (int)$m['jml_acc'];
                        $layak = $acc >= 8;
                    ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= e($m['nim']) ?></td>
                        <td>
                            <strong><?= e($m['nama']) ?></strong>
                            <div class="mhs-nim"><?= e($m['prodi']) ?></div>
                        </td>
                        <td><?= e($nama_pt_default) ?></td>
                        <td>
                            <strong><?= $acc ?> / 8 Kali</strong>
                            <?php if ((int)$m['jml_pending'] > 0): ?>
                                <div class="mhs-nim" style="color:#b45309;"><?= (int)$m['jml_pending'] ?> menunggu ACC</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($layak): ?>
                                <span class="badge badge-success">✓ Memenuhi Syarat (≥8x)</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Kurang <?= 8 - $acc ?>x lagi</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada mahasiswa bimbingan yang ditetapkan untuk Anda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- DAFTAR SESI BIMBINGAN UNTUK DI-ACC -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Jadwal & Catatan Bimbingan Masuk</div>
            <div class="card-subtitle">Setujui atau tandai selesai agar dihitung ke syarat minimal 8 kali bimbingan.</div>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>TANGGAL & WAKTU</th>
                    <th>TOPIK & METODE</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_sesi)): ?>
                    <?php foreach ($list_sesi as $s): ?>
                    <tr>
                        <td>
                            <strong><?= e($s['nama_mhs']) ?></strong>
                            <div class="mhs-nim"><?= e($s['nim']) ?></div>
                        </td>
                        <td><?= e($s['tanggal']) ?></td>
                        <td>
                            <strong><?= e($s['catatan_bimbingan']) ?></strong>
                            <div class="card-subtitle"><?= !empty($s['file_lampiran']) ? '📎 ' . e($s['file_lampiran']) : 'Bimbingan Akademik' ?></div>
                            <?php if (!empty($s['catatan_dospem'])): ?>
                                <div class="mhs-nim" style="color:#15803d;">Catatan: <?= e($s['catatan_dospem']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($s['status_verifikasi'] === 'disetujui_dospem'): ?>
                                <span class="badge badge-success">• Disetujui</span>
                            <?php elseif ($s['status_verifikasi'] === 'revisi'): ?>
                                <span class="badge badge-warning">• Revisi</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft btn-sm"
                                onclick='bukaModalAcc(<?= (int)$s["logbook_id"] ?>, <?= json_encode($s["nama_mhs"]) ?>, <?= json_encode($s["catatan_bimbingan"]) ?>, <?= json_encode($s["status_verifikasi"]) ?>, <?= json_encode($s["catatan_dospem"] ?? "") ?>)'>
                                ✓ Verifikasi
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada jadwal bimbingan masuk.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="modalAccBimbingan">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">VERIFIKASI BIMBINGAN</div>
                <h3 id="accNamaMhs">Verifikasi Bimbingan</h3>
                <p class="card-subtitle" id="accTopikMhs">-</p>
            </div>
            <button onclick="closeModal('modalAccBimbingan')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id_bimbingan" id="inputIdBimbingan">
            <div class="form-group">
                <label>Status Bimbingan</label>
                <select name="status" id="inputStatusBimbingan" class="select-control" required>
                    <option value="disetujui">Disetujui (Jadwal ACC)</option>
                    <option value="selesai">Selesai Terlaksana</option>
                </select>
            </div>
            <div class="form-group">
                <label>Catatan / Arahan Bimbingan</label>
                <textarea name="catatan_bimbingan" id="inputCatatanBimbingan" class="textarea-control" placeholder="Contoh: Lanjutkan penyusunan Bab 3 dan siapkan demo aplikasi..."></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAccBimbingan')">Batal</button>
                <button type="submit" name="acc_bimbingan" class="btn btn-primary">✓ Simpan Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalAcc(id, nama, topik, status, catatan) {
    document.getElementById('inputIdBimbingan').value = id;
    document.getElementById('accNamaMhs').textContent = nama;
    document.getElementById('accTopikMhs').textContent = topik;
    document.getElementById('inputStatusBimbingan').value = (status === 'disetujui_dospem') ? 'selesai' : 'disetujui';
    document.getElementById('inputCatatanBimbingan').value = catatan;
    openModal('modalAccBimbingan');
}
</script>

<?php include '../includes/layout_bottom.php'; ?>