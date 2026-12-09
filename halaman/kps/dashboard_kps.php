<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('kps');
$page_title = "Dashboard";

$user = $_SESSION['user'];
$notif = '';
$error = '';

// Proses KPS menetapkan / mengubah Dosen Pembimbing untuk mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tetapkan_dospem'])) {
    $pengajuan_id = (int)($_POST['pengajuan_id'] ?? 0);
    $dospem_id = (int)($_POST['dospem_id'] ?? 0);

    if ($db_connected && $pengajuan_id > 0) {
        if ($dospem_id > 0) {
            $q_kuota = mysqli_query($conn, "
                SELECT d.nama_dosen, d.kuota_bimbingan,
                       (SELECT COUNT(*) FROM pengajuan_pkl p WHERE p.dospem_id = d.dospem_id AND p.pengajuan_id != $pengajuan_id) AS terpakai
                FROM dosen_pembimbing d
                WHERE d.dospem_id = $dospem_id LIMIT 1
            ");
            $info_dsn = $q_kuota ? mysqli_fetch_assoc($q_kuota) : null;

            if ($info_dsn && (int)$info_dsn['terpakai'] >= (int)$info_dsn['kuota_bimbingan']) {
                $error = "Kuota bimbingan " . $info_dsn['nama_dosen'] . " sudah penuh (" . $info_dsn['terpakai'] . "/" . $info_dsn['kuota_bimbingan'] . ").";
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET dospem_id = ? WHERE pengajuan_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $dospem_id, $pengajuan_id);
                mysqli_stmt_execute($stmt);
                $notif = "Dosen pembimbing berhasil ditetapkan untuk mahasiswa!";
            }
        } else {
            mysqli_query($conn, "UPDATE pengajuan_pkl SET dospem_id = NULL WHERE pengajuan_id = $pengajuan_id");
            $notif = "Penetapan dosen pembimbing berhasil dibatalkan.";
        }
    }
}

// Ambil daftar dosen pembimbing beserta jumlah bimbingan aktif
$list_dospem = [];
$q_dsn = mysqli_query($conn, "
    SELECT d.*,
           (SELECT COUNT(*) FROM pengajuan_pkl p WHERE p.dospem_id = d.dospem_id) AS jml_bimbingan
    FROM dosen_pembimbing d
    ORDER BY d.nama_dosen ASC
");
if ($q_dsn) {
    while ($r = mysqli_fetch_assoc($q_dsn)) {
        $list_dospem[] = $r;
    }
}

// Ambil daftar seluruh mahasiswa yang mengajukan PKL beserta nama & NIP/NIDN dospemnya
$list_pengajuan = [];
$jml_belum = 0;
$jml_sudah = 0;
$q_pgj = mysqli_query($conn, "
    SELECT p.*, m.periode, d.nama_dosen, d.nip_nidn
    FROM pengajuan_pkl p
    LEFT JOIN mahasiswa m ON p.user_id = m.user_id
    LEFT JOIN dosen_pembimbing d ON p.dospem_id = d.dospem_id
    ORDER BY (p.dospem_id IS NULL) DESC, p.pengajuan_id DESC
");
if ($q_pgj) {
    while ($r = mysqli_fetch_assoc($q_pgj)) {
        $list_pengajuan[] = $r;
        if (empty($r['dospem_id'])) $jml_belum++;
        else $jml_sudah++;
    }
}

include '../includes/layout_top.php';
?>

<div class="hero-banner">
    <div>
        <div class="stat-label">KOORDINATOR PROGRAM STUDI (KPS)</div>
        <h1>Selamat pagi, <?= e($user['nama']) ?></h1>
        <p>Tetapkan dan kelola pembagian dosen pembimbing akademik bagi mahasiswa peserta PKL.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="stats-grid-4">
    <div class="stat-card">
        <div class="stat-label">TOTAL PENGAJUAN</div>
        <div class="stat-value"><?= count($list_pengajuan) ?></div>
        <div class="stat-sub">Mahasiswa terdaftar PKL</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">BELUM ADA DOSPEM</div>
        <div class="stat-value"><?= $jml_belum ?></div>
        <div class="stat-sub">Perlu segera ditetapkan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">SUDAH DITETAPKAN</div>
        <div class="stat-value"><?= $jml_sudah ?></div>
        <div class="stat-sub">Memiliki dosen pembimbing</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">DOSEN PEMBIMBING</div>
        <div class="stat-value"><?= count($list_dospem) ?></div>
        <div class="stat-sub">Dosen aktif tersedia</div>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" id="cariKpsMhs" onkeyup="filterTable('cariKpsMhs','tblKpsMhs')" class="input-control" placeholder="🔍 Cari nama, NIM, prodi, atau dosen..." style="min-width:280px;">
        </div>
        <span class="card-subtitle"><strong><?= count($list_pengajuan) ?> mahasiswa</strong></span>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="tblKpsMhs">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>PROGRAM STUDI</th>
                    <th>PERIODE</th>
                    <th>DOSEN PEMBIMBING</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_pengajuan)): ?>
                    <?php foreach ($list_pengajuan as $row): ?>
                    <tr>
                        <td>
                            <div class="mhs-name"><?= e($row['nama_lengkap']) ?></div>
                            <div class="mhs-nim"><?= e($row['nim']) ?></div>
                        </td>
                        <td><?= e($row['prodi']) ?></td>
                        <td><?= e($row['periode'] ?? '2026/2027 Ganjil') ?></td>
                        <td>
                            <?php if (!empty($row['nama_dosen'])): ?>
                                <strong><?= e($row['nama_dosen']) ?></strong>
                                <div class="mhs-nim">NIP/NIDN. <?= e($row['nip_nidn']) ?></div>
                            <?php else: ?>
                                <span style="color:#b45309;font-size:12.5px;">Belum ditentukan</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row['dospem_id'])): ?>
                                <span class="badge badge-success">• Ditetapkan</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu KPS</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick='bukaModalPilihDospem(<?= (int)$row["pengajuan_id"] ?>, <?= json_encode($row["nama_lengkap"]) ?>, <?= json_encode($row["nim"] . " • " . $row["prodi"]) ?>, <?= (int)($row["dospem_id"] ?? 0) ?>)'>
                                <?= !empty($row['dospem_id']) ? '✎ Ubah Dospem' : '+ Pilih Dospem' ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748b;">Belum ada data pengajuan PKL mahasiswa.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL PILIH DOSEN PEMBIMBING -->
<div class="modal-backdrop" id="modalPilihDospem">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">PENETAPAN DOSEN PEMBIMBING</div>
                <h3 id="kpsNamaMhs">Pilih Dosen Pembimbing</h3>
                <p class="card-subtitle" id="kpsSubMhs">-</p>
            </div>
            <button onclick="closeModal('modalPilihDospem')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="pengajuan_id" id="inputKpsPengajuanId">
            <div class="form-group">
                <label>Dosen Pembimbing Akademik</label>
                <select name="dospem_id" id="inputKpsDospemId" class="select-control">
                    <option value="0">-- Belum Ditetapkan / Kosongkan --</option>
                    <?php foreach ($list_dospem as $dsn): ?>
                        <option value="<?= (int)$dsn['dospem_id'] ?>">
                            <?= e($dsn['nama_dosen']) ?> (Kuota: <?= (int)$dsn['jml_bimbingan'] ?> / <?= (int)$dsn['kuota_bimbingan'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalPilihDospem')">Batal</button>
                <button type="submit" name="tetapkan_dospem" class="btn btn-primary">✓ Simpan Penetapan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalPilihDospem(pengajuanId, namaMhs, subMhs, dospemId) {
    document.getElementById('inputKpsPengajuanId').value = pengajuanId;
    document.getElementById('kpsNamaMhs').textContent = namaMhs;
    document.getElementById('kpsSubMhs').textContent = subMhs;
    document.getElementById('inputKpsDospemId').value = dospemId;
    openModal('modalPilihDospem');
}
</script>

<?php include '../includes/layout_bottom.php'; ?>