<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Bimbingan";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$notif = '';

$res_p = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC LIMIT 1");
$pgj = $res_p ? mysqli_fetch_assoc($res_p) : null;
$pengajuan_id = (int)($pgj['pengajuan_id'] ?? 0);

// Proses simpan pengajuan bimbingan baru dari form tambah_bimbingan.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_bimbingan'])) {
    $nama_p = trim($_POST['nama_pembimbing'] ?? '');
    $topik = trim($_POST['topik'] ?? '');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $waktu = $_POST['waktu'] ?? '10:00';
    $metode = ($_POST['metode'] ?? 'luring') === 'daring' ? 'Daring' : 'Luring';
    $lokasi_atau_link = trim($_POST['lokasi_atau_link'] ?? '');
    $catatan = trim($_POST['catatan_bimbingan'] ?? '');

    $catatan_lengkap = $topik . ' (' . $metode . ($lokasi_atau_link !== '' ? ' - ' . $lokasi_atau_link : '') . ', ' . $waktu . ')' . ($catatan !== '' ? ' • ' . $catatan : '');

    if ($db_connected && $pengajuan_id > 0 && $topik !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO logbook_bimbingan (pengajuan_id, tanggal, catatan_bimbingan, status_verifikasi) VALUES (?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "iss", $pengajuan_id, $tanggal, $catatan_lengkap);
        mysqli_stmt_execute($stmt);
        $notif = "Jadwal bimbingan baru berhasil diajukan!";
    }
}

$list = [];
if ($db_connected && $pengajuan_id > 0) {
    $res = mysqli_query($conn, "SELECT * FROM logbook_bimbingan WHERE pengajuan_id = $pengajuan_id ORDER BY tanggal DESC, logbook_id DESC");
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
                    <option>Revisi</option>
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
                                <strong><?= e($b['catatan_bimbingan']) ?></strong>
                                <?php if (!empty($b['catatan_dospem'])): ?>
                                    <div class="card-subtitle" style="margin-top:2px;">Catatan Dospem: <?= e($b['catatan_dospem']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div>Dosen Pembimbing</div>
                                <div class="card-subtitle"><?= !empty($b['file_lampiran']) ? '📎 ' . e($b['file_lampiran']) : '-' ?></div>
                            </td>
                            <td><?= e(date('d M Y', strtotime($b['tanggal']))) ?></td>
                            <td>
                                <?php if ($b['status_verifikasi'] === 'disetujui_dospem'): ?>
                                    <span class="badge badge-success">• Disetujui</span>
                                <?php elseif ($b['status_verifikasi'] === 'revisi'): ?>
                                    <span class="badge badge-info">• Revisi</span>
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
                    <div class="agenda-time"><?= e(date('d/m', strtotime($ag['tanggal']))) ?></div>
                    <div>
                        <div style="font-weight:700;"><?= e($ag['catatan_bimbingan']) ?></div>
                        <div class="card-subtitle"><?= e(ucfirst(str_replace('_', ' ', $ag['status_verifikasi']))) ?></div>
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