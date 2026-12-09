<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Pengajuan PKL";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$notif = '';
$error = '';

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
    $divisi_val = trim($_POST['divisi'] ?? '');
    $nama_pt_val = trim($_POST['nama_perusahaan'] ?? '');

    // Opsional: jika mahasiswa sekaligus mengisi data dospem industri di form pengajuan
    $nama_ind = trim($_POST['kontak_person'] ?? '');
    $email_ind = trim($_POST['email_kontak'] ?? '');
    $hp_ind = trim($_POST['no_hp_kontak'] ?? '');

    if ($db_connected && $nim_val !== '') {
        $perusahaan_id_baru = null;

        if ($nama_pt_val !== '') {
            $stmt_pt = mysqli_prepare($conn, "INSERT INTO perusahaan (nama_perusahaan, alamat_perusahaan, kontak_person, no_hp_kontak, email_kontak, status_akun) VALUES (?, ?, ?, ?, ?, 'menunggu_akun')");
            $kontak_simpan = $nama_ind !== '' ? $nama_ind : 'Pembimbing Industri';
            $email_simpan = $email_ind !== '' ? $email_ind : null;
            mysqli_stmt_bind_param($stmt_pt, "sssss", $nama_pt_val, $alamat_val, $kontak_simpan, $hp_ind, $email_simpan);
            if (mysqli_stmt_execute($stmt_pt)) {
                $perusahaan_id_baru = (int)mysqli_insert_id($conn);
            }
        }

        $q_cek = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE user_id = $uid LIMIT 1");
        if ($q_cek && ($existing = mysqli_fetch_assoc($q_cek))) {
            $pid = (int)$existing['pengajuan_id'];
            if ($perusahaan_id_baru !== null) {
                $stmt = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET prodi = ?, angkatan = ?, no_hp = ?, alamat = ?, perusahaan_id = ?, divisi_penempatan = ?, lokasi_penempatan = ? WHERE pengajuan_id = ?");
                mysqli_stmt_bind_param($stmt, "sississi", $prodi_val, $angkatan_val, $no_hp_val, $alamat_val, $perusahaan_id_baru, $divisi_val, $alamat_val, $pid);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET prodi = ?, angkatan = ?, no_hp = ?, alamat = ?, divisi_penempatan = ? WHERE pengajuan_id = ?");
                mysqli_stmt_bind_param($stmt, "sisssi", $prodi_val, $angkatan_val, $no_hp_val, $alamat_val, $divisi_val, $pid);
            }
            mysqli_stmt_execute($stmt);
            $notif = "Data pengajuan PKL berhasil diperbarui!";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pengajuan_pkl (user_id, nim, nama_lengkap, prodi, angkatan, no_hp, alamat, perusahaan_id, divisi_penempatan, lokasi_penempatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssississ", $uid, $nim_val, $nama_val, $prodi_val, $angkatan_val, $no_hp_val, $alamat_val, $perusahaan_id_baru, $divisi_val, $alamat_val);
            mysqli_stmt_execute($stmt);
            $notif = "Pengajuan tempat PKL baru berhasil disimpan!";
        }
    }
}

// Proses khusus tombol "+ Tambah Data Dospem Industri"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_dospem_industri'])) {
    $nama_pt      = trim($_POST['nama_perusahaan'] ?? '');
    $alamat_pt    = trim($_POST['alamat_perusahaan'] ?? '');
    $nama_pemb    = trim($_POST['kontak_person'] ?? '');
    $email_pemb   = trim($_POST['email_kontak'] ?? '');
    $no_hp_pemb   = trim($_POST['no_hp_kontak'] ?? '');
    $divisi_pkl   = trim($_POST['divisi_penempatan'] ?? '');

    if ($nama_pt === '' || $nama_pemb === '' || $email_pemb === '') {
        $error = "Nama perusahaan, nama pembimbing industri, dan email pembimbing wajib diisi.";
    } elseif ($db_connected) {
        $q_pgj = mysqli_query($conn, "SELECT pengajuan_id, perusahaan_id FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC LIMIT 1");
        $pgj = $q_pgj ? mysqli_fetch_assoc($q_pgj) : null;

        if (!$pgj) {
            $error = "Buat pengajuan PKL terlebih dahulu sebelum menambahkan data pembimbing industri.";
        } else {
            $pid = (int)$pgj['pengajuan_id'];
            $existing_pt_id = (int)($pgj['perusahaan_id'] ?? 0);

            if ($existing_pt_id > 0) {
                $stmt_pt = mysqli_prepare($conn, "UPDATE perusahaan SET nama_perusahaan = ?, alamat_perusahaan = ?, kontak_person = ?, no_hp_kontak = ?, email_kontak = ?, status_akun = IF(user_id IS NULL, 'menunggu_akun', status_akun) WHERE perusahaan_id = ?");
                mysqli_stmt_bind_param($stmt_pt, "sssssi", $nama_pt, $alamat_pt, $nama_pemb, $no_hp_pemb, $email_pemb, $existing_pt_id);
                mysqli_stmt_execute($stmt_pt);
                $pt_id = $existing_pt_id;
            } else {
                $stmt_pt = mysqli_prepare($conn, "INSERT INTO perusahaan (nama_perusahaan, alamat_perusahaan, kontak_person, no_hp_kontak, email_kontak, status_akun) VALUES (?, ?, ?, ?, ?, 'menunggu_akun')");
                mysqli_stmt_bind_param($stmt_pt, "sssss", $nama_pt, $alamat_pt, $nama_pemb, $no_hp_pemb, $email_pemb);
                mysqli_stmt_execute($stmt_pt);
                $pt_id = (int)mysqli_insert_id($conn);
            }

            $stmt_up = mysqli_prepare($conn, "UPDATE pengajuan_pkl SET perusahaan_id = ?, divisi_penempatan = ?, lokasi_penempatan = ? WHERE pengajuan_id = ?");
            mysqli_stmt_bind_param($stmt_up, "issi", $pt_id, $divisi_pkl, $alamat_pt, $pid);
            mysqli_stmt_execute($stmt_up);

            $notif = "Data pembimbing industri berhasil ditambahkan! Menunggu admin membuatkan akun login untuk " . $nama_pemb . ".";
        }
    }
}

// Ambil data pengajuan mahasiswa beserta data perusahaan & pembimbing industri
$list_penempatan = [];
$penempatan_aktif = null;
$res = mysqli_query($conn, "
    SELECT p.*, pr.nama_perusahaan, pr.alamat_perusahaan, pr.kontak_person, pr.email_kontak, pr.no_hp_kontak, pr.status_akun
    FROM pengajuan_pkl p
    LEFT JOIN perusahaan pr ON pr.perusahaan_id = p.perusahaan_id
    WHERE p.user_id = $uid
    ORDER BY p.pengajuan_id DESC
");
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
        <p>Kelola pengajuan, pantau status, dan daftarkan data pembimbing industri Anda.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn btn-outline" onclick="openModal('modalDospemIndustri')">+ Tambah Data Dospem Industri</button>
        <button class="btn btn-primary" onclick="openModal('modalPengajuan')">+ Pengajuan baru</button>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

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
                            <th>PEMBIMBING INDUSTRI</th>
                            <th>STATUS AKUN INDUSTRI</th>
                            <th>STATUS PKL</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($list_penempatan)): ?>
                            <?php foreach ($list_penempatan as $p): ?>
                            <tr>
                                <td>
                                    <div class="mhs-name"><?= e($p['nama_perusahaan'] ?: $nama_pt_default) ?></div>
                                    <div class="mhs-nim"><?= e($p['divisi_penempatan'] ?: $p['prodi']) ?> • <?= e($p['alamat'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($p['kontak_person'])): ?>
                                        <div style="font-weight:600;font-size:13px;"><?= e($p['kontak_person']) ?></div>
                                        <div class="mhs-nim"><?= e($p['email_kontak'] ?: '-') ?></div>
                                    <?php else: ?>
                                        <span style="color:#64748b;font-size:12.5px;">Belum diisi</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($p['kontak_person'])): ?>
                                        <?php if (($p['status_akun'] ?? '') === 'aktif'): ?>
                                            <span class="badge badge-success">• Akun Aktif</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">• Menunggu Admin</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-soft btn-sm" onclick="openModal('modalDospemIndustri')">+ Isi Data</button>
                                    <?php endif; ?>
                                </td>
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
            <div class="card-title" style="margin-bottom:10px;">DATA PEMBIMBING INDUSTRI</div>
            <?php if (!empty($penempatan_aktif['kontak_person'])): ?>
                <div style="font-size:13px;color:#334155;display:flex;flex-direction:column;gap:6px;">
                    <div><strong>Perusahaan:</strong> <?= e($penempatan_aktif['nama_perusahaan']) ?></div>
                    <div><strong>Pembimbing:</strong> <?= e($penempatan_aktif['kontak_person']) ?></div>
                    <div><strong>Email:</strong> <?= e($penempatan_aktif['email_kontak'] ?: '-') ?></div>
                    <div><strong>No. HP:</strong> <?= e($penempatan_aktif['no_hp_kontak'] ?: '-') ?></div>
                    <div style="margin-top:4px;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalDospemIndustri')">✎ Ubah Data Dospem Industri</button>
                    </div>
                </div>
            <?php else: ?>
                <p style="font-size:13px;color:#475569;margin-bottom:10px;">
                    Tambahkan data pembimbing lapangan dari perusahaan agar Admin Prodi dapat membuatkan akun SIMPKL untuk verifikasi logbook & penilaian industri.
                </p>
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalDospemIndustri')">+ Tambah Data Dospem Industri</button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title" style="margin-bottom:10px;">SEBELUM MENGAJUKAN</div>
            <ul style="padding-left:18px;color:#475569;font-size:13px;display:flex;flex-direction:column;gap:8px;">
                <li>Siapkan profil perusahaan dan rencana posisi PKL.</li>
                <li>Lengkapi surat pengantar, CV, dan proposal PKL.</li>
                <li>Isi email aktif pembimbing industri untuk pembuatan akun.</li>
            </ul>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH / UBAH DATA DOSPEM INDUSTRI -->
<div class="modal-backdrop" id="modalDospemIndustri">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <h3>Data Pembimbing Industri (Dospem Industri)</h3>
                <p class="card-subtitle">Data ini akan diteruskan ke Admin untuk pembuatan akun login pembimbing industri.</p>
            </div>
            <button onclick="closeModal('modalDospemIndustri')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Perusahaan / Instansi Mitra *</label>
                <input type="text" name="nama_perusahaan" class="input-control" placeholder="Contoh: PT Teknologi Nusantara" value="<?= e($penempatan_aktif['nama_perusahaan'] ?? '') ?>" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nama Pembimbing Industri *</label>
                    <input type="text" name="kontak_person" class="input-control" placeholder="Contoh: Rudi Hartono, S.Kom." value="<?= e($penempatan_aktif['kontak_person'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Pembimbing Industri *</label>
                    <input type="email" name="email_kontak" class="input-control" placeholder="rudi.hartono@perusahaan.com" value="<?= e($penempatan_aktif['email_kontak'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>No. HP / WhatsApp Pembimbing</label>
                    <input type="text" name="no_hp_kontak" class="input-control" placeholder="0812xxxxxxxx" value="<?= e($penempatan_aktif['no_hp_kontak'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Divisi / Unit Penempatan</label>
                    <input type="text" name="divisi_penempatan" class="input-control" placeholder="Contoh: Software Engineering" value="<?= e($penempatan_aktif['divisi_penempatan'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Alamat Lokasi Penempatan</label>
                <input type="text" name="alamat_perusahaan" class="input-control" placeholder="Contoh: Jl. Margonda Raya, Depok" value="<?= e($penempatan_aktif['alamat_perusahaan'] ?? ($penempatan_aktif['alamat'] ?? '')) ?>">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalDospemIndustri')">Batal</button>
                <button type="submit" name="simpan_dospem_industri" class="btn btn-primary">✓ Simpan Data Pembimbing</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PENGAJUAN BARU -->
<div class="modal-backdrop" id="modalPengajuan">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <h3>Pengajuan Tempat PKL Baru</h3>
                <p class="card-subtitle">Isi data perusahaan tujuan PKL dan pembimbing industri Anda.</p>
            </div>
            <button onclick="closeModal('modalPengajuan')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Perusahaan / Mitra *</label>
                <input type="text" name="nama_perusahaan" class="input-control" placeholder="PT Contoh Teknologi" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Divisi *</label>
                    <input type="text" name="divisi" class="input-control" placeholder="Software Engineering" required>
                </div>
                <div class="form-group">
                    <label>Posisi *</label>
                    <input type="text" name="posisi" class="input-control" placeholder="Web Developer Intern" required>
                </div>
            </div>
            <div class="form-group">
                <label>Alamat / Kota Perusahaan *</label>
                <input type="text" name="alamat_perusahaan" class="input-control" placeholder="Jakarta Selatan" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nama Pembimbing Industri</label>
                    <input type="text" name="kontak_person" class="input-control" placeholder="Nama pembimbing lapangan">
                </div>
                <div class="form-group">
                    <label>Email Pembimbing Industri</label>
                    <input type="email" name="email_kontak" class="input-control" placeholder="pembimbing@perusahaan.com">
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>No. HP Pembimbing Industri</label>
                    <input type="text" name="no_hp_kontak" class="input-control" placeholder="0812xxxxxxxx">
                </div>
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="input-control">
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