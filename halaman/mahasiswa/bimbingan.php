<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Bimbingan";

$user = $_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);
$notif = '';

// Proses simpan pengajuan bimbingan baru dari form tambah_bimbingan.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_bimbingan'])) {
    $tujuan = ($_POST['tujuan_pembimbing'] ?? 'dospem') === 'industri' ? 'industri' : 'dospem';
    $nama_p = trim($_POST['nama_pembimbing'] ?? '');
    $topik = trim($_POST['topik'] ?? '');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $waktu = $_POST['waktu'] ?? '10:00:00';
    $metode = ($_POST['metode'] ?? 'luring') === 'daring' ? 'daring' : 'luring';
    $lokasi_atau_link = trim($_POST['lokasi_atau_link'] ?? '');
    $catatan = trim($_POST['catatan_bimbingan'] ?? '');

    if ($db_connected && $topik !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO bimbingan (mahasiswa_id, periode_id, tujuan_pembimbing, nama_pembimbing, topik, tanggal, waktu, metode, lokasi_atau_link, catatan_bimbingan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')");
        mysqli_stmt_bind_param($stmt, "iissssssss", $mhs_id, $periode_id, $tujuan, $nama_p, $topik, $tanggal, $waktu, $metode, $lokasi_atau_link, $catatan);
        mysqli_stmt_execute($stmt);
        $notif = "Jadwal bimbingan baru berhasil diajukan!";
    }
}

$list = [];
if ($db_connected) {
    $res = mysqli_query($conn, "SELECT * FROM bimbingan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id ORDER BY tanggal DESC, id DESC");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $list[] = $r;
        }
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label" style="color:#16a34a;">• MENU MAHASISWA</div>
        <h1>Bimbingan</h1>
        <p>Pantau sesi bimbingan bersama dosen dan pembimbing industri.</p>
    </div>
    <a href="tambah_bimbingan.php" class="btn btn-primary">+ Tambah Bimbingan</a>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="layout-2col">
    <div class="card">
        <div class="toolbar">
            <div class="toolbar-left">
                <input type="text" id="searchBim" onkeyup="filterTable('searchBim','tblBim')" class="input-control" placeholder="🔍 Cari bimbingan..." style="min-width:250px;">
                <select class="select-control">
                    <option>Semua status</option>
                    <option>Menunggu</option>
                    <option>Disetujui</option>
                    <option>Selesai</option>
                </select>
            </div>
            <span class="card-subtitle"><strong><?= count($list) ?> Data ditemukan</strong></span>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="tblBim">
                <thead>
                    <tr>
                        <th>NAMA / KEGIATAN</th>
                        <th>KETERANGAN</th>
                        <th>PERIODE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($list)): ?>
                        <?php foreach ($list as $b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['topik']) ?></strong>
                                <?php if (!empty($b['catatan_bimbingan'])): ?>
                                    <div class="card-subtitle" style="margin-top:2px;"><?= e($b['catatan_bimbingan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= e($b['nama_pembimbing']) ?></div>
                                <div class="card-subtitle"><?= e(ucfirst($b['metode'])) ?> • <?= e($b['lokasi_atau_link'] ?: '-') ?></div>
                            </td>
                            <td><?= e(date('d M Y', strtotime($b['tanggal']))) ?> • <?= e(date('H.i', strtotime($b['waktu']))) ?></td>
                            <td>
                                <?php if ($b['status'] === 'selesai'): ?>
                                    <span class="badge badge-success">• Selesai</span>
                                <?php elseif ($b['status'] === 'disetujui'): ?>
                                    <span class="badge badge-info">• Disetujui</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">• Menunggu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;color:#64748b;">Belum ada jadwal bimbingan pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="stat-label">AGENDA</div>
            <div class="card-title" style="margin-bottom:12px;">Yang akan datang</div>
            <?php if (!empty($list)): ?>
                <?php foreach (array_slice($list, 0, 2) as $ag): ?>
                <div class="agenda-item">
                    <div class="agenda-time"><?= e(date('H.i', strtotime($ag['waktu']))) ?></div>
                    <div>
                        <div style="font-weight:700;"><?= e($ag['topik']) ?></div>
                        <div class="card-subtitle"><?= e($ag['nama_pembimbing']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="card-subtitle">Belum ada agenda bimbingan mendatang.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>