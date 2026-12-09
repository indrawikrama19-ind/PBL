<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Pengajuan PKL";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$notif = '';

$res_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE user_id = $uid LIMIT 1");
$mhs = $res_mhs ? mysqli_fetch_assoc($res_mhs) : null;
$periode_str = $mhs['periode'] ?? ($user['periode'] ?? '2026/2027 Ganjil');

// Proses simpan pengajuan baru ke tabel pengajuan_pkl
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pengajuan'])) {
    $nim_val = $mhs['nim'] ?? ($user['nim'] ?? '');
    $nama_val = $mhs['nama_lengkap'] ?? ($user['nama'] ?? '');
    $prodi_val = $mhs['prodi_jurusan'] ?? ($user['prodi'] ?? '');
    $angkatan_val = (int)($mhs['angkatan'] ?? 2023);
    $no_hp_val = $mhs['no_hp'] ?? '';
    $alamat_val = trim($_POST['alamat_perusahaan'] ?? ($mhs['alamat'] ?? ''));

    if ($db_connected && $nim_val !== '') {
        $q_cek = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE user_id = $uid LIMIT 1");
        if ($q_cek && ($existing = mysqli_fetch_assoc($q_cek))) {
            $pid = (int)$existing['pengajuan_id'];
            $stmt = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET prodi = ?, angkatan = ?, no_hp = ?, alamat = ? WHERE pengajuan_id = ?");
            mysqli_stmt_bind_param($stmt, "sissi", $prodi_val, $angkatan_val, $no_hp_val, $alamat_val, $pid);
            mysqli_stmt_execute($stmt);
            $notif = "Data pengajuan PKL berhasil diperbarui!";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pengajuan_pkl (user_id, nim, nama_lengkap, prodi, angkatan, no_hp, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssiss", $uid, $nim_val, $nama_val, $prodi_val, $angkatan_val, $no_hp_val, $alamat_val);
            mysqli_stmt_execute($stmt);
            $notif = "Pengajuan tempat PKL baru berhasil disimpan!";
        }
    }
}

// Ambil data pengajuan mahasiswa
$list_penempatan = [];
$penempatan_aktif = null;
$res = mysqli_query($conn, "SELECT * FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $list_penempatan[] = $r;
        if ($penempatan_aktif === null) {
            $penempatan_aktif = $r;
        }
    }
}

$res_pt = mysqli_query($conn, "SELECT nama_perusahaan FROM perusahaan ORDER BY perusahaan_id ASC LIMIT 1");
$pt = $res_pt ? mysqli_fetch_assoc($res_pt) : null;
$nama_pt_default = $pt['nama_perusahaan'] ?? 'Mitra Industri PKL';

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label"><?= e(strtoupper($periode_str)) ?></div>
        <h1>Pengajuan PKL</h1>
        <p>Kelola pengajuan, pantau status, dan lihat riwayat penempatan PKL Anda.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalPengajuan')">+ Pengajuan baru</button>
</div>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<?php if ($penempatan_aktif): ?>
<div class="alert alert-success">
    <div>
        <strong>Penempatan Anda sedang aktif</strong><br>
        <span style="font-size:12.5px;">Pengajuan #<?= (int)$penempatan_aktif['pengajuan_id'] ?> atas nama <?= e($penempatan_aktif['nama_lengkap']) ?> (<?= e($penempatan_aktif['nim']) ?>) telah terdaftar pada periode <?= e($periode_str) ?>.</span>
    </div>
    <a href="detail_penempatan.php?id=<?= (int)$penempatan_aktif['pengajuan_id'] ?>" class="btn btn-outline btn-sm">Detail penempatan →</a>
</div>
<?php endif; ?>

<div class="layout-2col">
    <div>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Status pengajuan & perjalanan PKL</div>
                    <div class="card-subtitle"><?= e($periode_str) ?></div>
                </div>
                <span class="badge badge-info">Pelaksanaan</span>
            </div>

            <div class="stepper">
                <div class="step-item done"><div class="step-dot">✓</div><div class="step-name">Pengajuan</div><div class="step-date">Selesai 12 Agu</div></div>
                <div class="step-item done"><div class="step-dot">✓</div><div class="step-name">Penempatan</div><div class="step-date">Selesai 28 Agu</div></div>
                <div class="step-item active"><div class="step-dot">3</div><div class="step-name">Pelaksanaan</div><div class="step-date">Sedang berjalan</div></div>
                <div class="step-item"><div class="step-dot">4</div><div class="step-name">Laporan</div><div class="step-date">Mulai 20 Nov</div></div>
                <div class="step-item"><div class="step-dot">5</div><div class="step-name">Selesai</div><div class="step-date">30 Jun 2026</div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Pengajuan saya</div>
                    <div class="card-subtitle"><?= count($list_penempatan) ?> pengajuan pada periode aktif</div>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>PERUSAHAAN / POSISI</th>
                            <th>DIVISI</th>
                            <th>PERIODE PELAKSANAAN</th>
                            <th>STATUS</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($list_penempatan)): ?>
                            <?php foreach ($list_penempatan as $p): ?>
                            <tr>
                                <td>
                                    <div class="mhs-name"><?= e($nama_pt_default) ?></div>
                                    <div class="mhs-nim"><?= e($p['nim']) ?> • <?= e($p['alamat'] ?: '-') ?></div>
                                </td>
                                <td><?= e($p['prodi']) ?></td>
                                <td><?= e($periode_str) ?></td>
                                <td><span class="badge badge-success">• Aktif</span></td>
                                <td><a href="detail_penempatan.php?id=<?= (int)$p['pengajuan_id'] ?>" class="btn btn-soft btn-sm">Lihat detail →</a></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center;color:#64748b;">Belum ada data pengajuan PKL pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-title" style="margin-bottom:10px;">SEBELUM MENGAJUKAN</div>
            <ul style="padding-left:18px;color:#475569;font-size:13px;display:flex;flex-direction:column;gap:8px;">
                <li>Siapkan profil perusahaan dan rencana posisi PKL.</li>
                <li>Lengkapi surat pengantar, CV, dan proposal PKL.</li>
                <li>Pengajuan baru disimpan terpisah dari penempatan aktif.</li>
            </ul>
        </div>
        <div class="card">
            <div class="card-title" style="margin-bottom:10px;">Dokumen pengajuan</div>
            <div style="padding:10px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:8px;font-size:13px;">📄 Surat_Pengantar_PNJ.pdf</div>
            <div style="padding:10px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;">📄 Surat_Balasan_Mitra.pdf</div>
        </div>
    </div>
</div>

<!-- MODAL PENGAJUAN BARU -->
<div class="modal-backdrop" id="modalPengajuan">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <h3>Pengajuan Tempat PKL Baru</h3>
                <p class="card-subtitle">Isi data perusahaan tujuan PKL Anda.</p>
            </div>
            <button onclick="closeModal('modalPengajuan')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Perusahaan / Mitra</label>
                <input type="text" name="nama_perusahaan" class="input-control" placeholder="PT Contoh Teknologi" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Divisi</label>
                    <input type="text" name="divisi" class="input-control" placeholder="Software Engineering" required>
                </div>
                <div class="form-group">
                    <label>Posisi</label>
                    <input type="text" name="posisi" class="input-control" placeholder="Web Developer Intern" required>
                </div>
            </div>
            <div class="form-group">
                <label>Alamat / Kota Perusahaan</label>
                <input type="text" name="alamat_perusahaan" class="input-control" placeholder="Jakarta Selatan" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="input-control" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="input-control" required>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalPengajuan')">Batal</button>
                <button type="submit" name="kirim_pengajuan" class="btn btn-primary">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>