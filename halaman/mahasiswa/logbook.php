<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Logbook";

$user = $_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);
$notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_logbook'])) {
    $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
    $jam_mulai = trim($_POST['jam_mulai'] ?? '08:30:00');
    $jam_selesai = trim($_POST['jam_selesai'] ?? '17:00:00');
    $judul_kegiatan = trim($_POST['judul_kegiatan'] ?? '');
    $uraian = trim($_POST['uraian'] ?? '');
    $kendala = trim($_POST['kendala'] ?? '');

    if ($db_connected && $judul_kegiatan !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO logbook (mahasiswa_id, periode_id, tanggal, jam_mulai, jam_selesai, judul_kegiatan, uraian, kendala, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')");
        mysqli_stmt_bind_param($stmt, "iissssss", $mhs_id, $periode_id, $tanggal, $jam_mulai, $jam_selesai, $judul_kegiatan, $uraian, $kendala);
        mysqli_stmt_execute($stmt);
        $notif = "Logbook harian berhasil disimpan dan dikirim ke pembimbing industri!";
    }
}

$rows = [];
if ($db_connected) {
    $res = mysqli_query($conn, "SELECT * FROM logbook WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id ORDER BY tanggal DESC, id DESC");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <h1>Logbook</h1>
        <p>Catat dan verifikasi aktivitas harian selama pelaksanaan PKL.</p>
    </div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-outline" onclick="alert('Rekap logbook CSV berhasil diunduh!')">⬇ Unduh CSV</button>
        <button class="btn btn-primary" onclick="openModal('modalLogbook')">+ Tambah logbook</button>
    </div>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="layout-2col">
    <div class="card">
        <div class="toolbar">
            <div class="toolbar-left">
                <input type="text" id="searchLb" onkeyup="filterTable('searchLb','tblLb')" class="input-control" placeholder="🔍 Cari logbook..." style="min-width:250px;">
                <select class="select-control">
                    <option>Semua status</option>
                    <option>Disetujui</option>
                    <option>Menunggu</option>
                    <option>Revisi</option>
                </select>
            </div>
            <span class="card-subtitle"><strong><?= count($rows) ?> data ditemukan</strong></span>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="tblLb">
                <thead>
                    <tr>
                        <th>NAMA / KEGIATAN</th>
                        <th>KETERANGAN</th>
                        <th>PERIODE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <strong><?= e($row['judul_kegiatan']) ?></strong>
                                <?php if (!empty($row['catatan_pembimbing'])): ?>
                                    <div class="card-subtitle" style="color:#1a66d2;margin-top:2px;">Catatan: <?= e($row['catatan_pembimbing']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="card-subtitle">
                                <?= e($row['uraian']) ?> • <?= e(date('H:i', strtotime($row['jam_mulai']))) ?> - <?= e(date('H:i', strtotime($row['jam_selesai']))) ?>
                            </td>
                            <td><?= e(date('d M Y', strtotime($row['tanggal']))) ?></td>
                            <td>
                                <?php if ($row['status'] === 'disetujui'): ?>
                                    <span class="badge badge-success">• Disetujui</span>
                                <?php elseif ($row['status'] === 'revisi'): ?>
                                    <span class="badge badge-warning">• Revisi</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">• Menunggu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;color:#64748b;">Belum ada catatan logbook pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card" style="background:#fffbeb;border-color:#fde68a;">
            <div class="stat-label" style="color:#b45309;">PERLU PERHATIAN</div>
            <div style="font-weight:700;margin:6px 0;">Logbook hari ini belum dibuat</div>
            <p class="card-subtitle" style="margin-bottom:12px;">Catat aktivitas sebelum pukul 20.00 agar tetap sesuai jadwal.</p>
            <button class="btn btn-outline btn-sm" style="width:100%;" onclick="openModal('modalLogbook')">Tinjau sekarang →</button>
        </div>

        <div class="card">
            <div class="stat-label" style="margin-bottom:10px;">AKSI CEPAT</div>
            <button class="btn btn-soft" style="width:100%;margin-bottom:8px;" onclick="openModal('modalLogbook')">+ Tulis logbook</button>
            <button class="btn btn-outline" style="width:100%;" onclick="alert('Rekap periode diunduh!')">⬇ Unduh rekap periode</button>
        </div>
    </div>
</div>

<!-- MODAL TULIS LOGBOOK -->
<div class="modal-backdrop" id="modalLogbook">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">SIMPKL / FORMULIR</div>
                <h3>Tulis logbook harian</h3>
                <p class="card-subtitle">Catat aktivitas yang telah dilakukan. Logbook akan dikirim ke pembimbing industri.</p>
            </div>
            <button onclick="closeModal('modalLogbook')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label>Tanggal aktivitas</label>
                <input type="date" name="tanggal" class="input-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Judul kegiatan</label>
                <input type="text" name="judul_kegiatan" class="input-control" placeholder="Contoh: Implementasi fitur laporan" required>
            </div>
            <div class="form-group">
                <label>Uraian pekerjaan</label>
                <textarea name="uraian" class="textarea-control" placeholder="Jelaskan pekerjaan dan hasil yang dicapai..." required></textarea>
            </div>
            <div class="form-group">
                <label>Kendala (opsional)</label>
                <input type="text" name="kendala" class="input-control" placeholder="Contoh: Tidak ada kendala">
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Jam Mulai</label>
                    <input type="time" name="jam_mulai" class="input-control" value="08:30" required>
                </div>
                <div class="form-group">
                    <label>Jam Selesai</label>
                    <input type="time" name="jam_selesai" class="input-control" value="17:00" required>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalLogbook')">Batal</button>
                <button type="submit" name="simpan_logbook" class="btn btn-primary">✓ Simpan logbook</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>