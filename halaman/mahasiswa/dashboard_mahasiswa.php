<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('mahasiswa');
$page_title = "Ringkasan";

$user = $_SESSION['user'];
$mhs_id = (int)$user['id'];
$periode_id = (int)($user['periode_id'] ?? 1);
$nama_depan = explode(' ', trim($user['nama']))[0];

// Ambil data penempatan aktif mahasiswa
$penempatan = null;
$res_p = mysqli_query($conn, "SELECT * FROM penempatan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id LIMIT 1");
if ($res_p) {
    $penempatan = mysqli_fetch_assoc($res_p);
}

$nama_perusahaan = $penempatan['nama_perusahaan'] ?? 'Belum ada penempatan';
$posisi = $penempatan['posisi'] ?? '-';
$alamat = $penempatan['alamat_perusahaan'] ?? '-';
$pembimbing_ind = $penempatan['nama_pembimbing_industri'] ?? '-';
$tgl_mulai = !empty($penempatan['tanggal_mulai']) ? date('d M', strtotime($penempatan['tanggal_mulai'])) : '-';
$tgl_selesai = !empty($penempatan['tanggal_selesai']) ? date('d M Y', strtotime($penempatan['tanggal_selesai'])) : '-';

$words = explode(' ', trim($nama_perusahaan));
$inisial_pt = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));

// Hitung jumlah logbook
$res_lb = mysqli_query($conn, "SELECT COUNT(*) AS total FROM logbook WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id");
$total_lb = (int)(mysqli_fetch_assoc($res_lb)['total'] ?? 0);

// Hitung jumlah bimbingan & ambil agenda bimbingan mendatang
$res_bim = mysqli_query($conn, "SELECT COUNT(*) AS total FROM bimbingan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id");
$total_bim = (int)(mysqli_fetch_assoc($res_bim)['total'] ?? 0);

$agenda_list = [];
$res_ag = mysqli_query($conn, "SELECT * FROM bimbingan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id ORDER BY tanggal DESC LIMIT 3");
if ($res_ag) {
    while ($row = mysqli_fetch_assoc($res_ag)) {
        $agenda_list[] = $row;
    }
}

// Ambil status laporan terakhir
$res_lap = mysqli_query($conn, "SELECT status FROM laporan_pkl WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id ORDER BY id DESC LIMIT 1");
$lap = $res_lap ? mysqli_fetch_assoc($res_lap) : null;
$status_laporan = 'Belum ada';
if ($lap) {
    if ($lap['status'] === 'disetujui') $status_laporan = 'Disetujui';
    elseif ($lap['status'] === 'revisi') $status_laporan = 'Revisi';
    else $status_laporan = 'Draft';
}

include '../includes/layout_top.php';
?>

<!-- HERO BANNER -->
<div class="hero-banner">
    <div>
        <h1>Selamat pagi, <?= e($nama_depan) ?></h1>
        <p>Berikut ringkasan pendampingan PKL di <?= e($nama_perusahaan) ?>.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalLogbook')">+ Tulis logbook</button>
</div>

<!-- 4 STAT CARDS -->
<div class="stats-grid-4">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">HARI AKTIF</span>
            <span class="stat-icon">📅</span>
        </div>
        <div class="stat-value">42</div>
        <div class="stat-sub">dari total 60 hari PKL</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">LOGBOOK TERCATAT</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-value"><?= $total_lb ?></div>
        <div class="stat-sub">Aktivitas harian tersimpan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">BIMBINGAN</span>
            <span class="stat-icon">💬</span>
        </div>
        <div class="stat-value"><?= $total_bim ?></div>
        <div class="stat-sub">Total sesi bimbingan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">STATUS LAPORAN</span>
            <span class="stat-icon">📄</span>
        </div>
        <div class="stat-value"><?= e($status_laporan) ?></div>
        <div class="stat-sub">Periode <?= e($user['nama_periode'] ?? '2026/2027') ?></div>
    </div>
</div>

<div class="layout-2col">
    <!-- KOLOM KIRI -->
    <div>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-subtitle" style="font-weight:700;color:#1a66d2;">PERIODE <?= e(strtoupper($user['nama_periode'] ?? '2026/2027')) ?> • <?= e(strtoupper($user['gelombang'] ?? 'GELOMBANG 1')) ?></div>
                    <div class="card-title" style="font-size:18px;margin-top:2px;">Perjalanan PKL Anda</div>
                </div>
                <span class="badge badge-info">Sedang berjalan</span>
            </div>

            <!-- Stepper 5 Tahap -->
            <div class="stepper">
                <div class="step-item done">
                    <div class="step-dot">✓</div>
                    <div class="step-name">Pengajuan</div>
                    <div class="step-date">Selesai 12 Agu</div>
                </div>
                <div class="step-item done">
                    <div class="step-dot">✓</div>
                    <div class="step-name">Penempatan</div>
                    <div class="step-date">Selesai 28 Agu</div>
                </div>
                <div class="step-item active">
                    <div class="step-dot">3</div>
                    <div class="step-name">Pelaksanaan</div>
                    <div class="step-date">Sedang berjalan</div>
                </div>
                <div class="step-item">
                    <div class="step-dot">4</div>
                    <div class="step-name">Laporan</div>
                    <div class="step-date">Mulai 20 Nov</div>
                </div>
                <div class="step-item">
                    <div class="step-dot">5</div>
                    <div class="step-name">Selesai</div>
                    <div class="step-date"><?= e($tgl_selesai) ?></div>
                </div>
            </div>

            <!-- Kartu Perusahaan -->
            <div style="display:flex;justify-content:space-between;align-items:center;padding:16px;border:1px solid #e2e8f0;border-radius:12px;flex-wrap:wrap;gap:14px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div class="avatar-circle" style="width:44px;height:44px;font-size:15px;"><?= e($inisial_pt) ?></div>
                    <div>
                        <div style="font-weight:700;font-size:15px;"><?= e($nama_perusahaan) ?></div>
                        <div style="color:#64748b;font-size:13px;"><?= e($posisi) ?> • <?= e($alamat) ?></div>
                    </div>
                </div>
                <div>
                    <div style="font-size:11px;color:#64748b;">Pembimbing industri</div>
                    <div style="font-weight:600;"><?= e($pembimbing_ind) ?></div>
                </div>
                <div>
                    <div style="font-size:11px;color:#64748b;">Periode pelaksanaan</div>
                    <div style="font-weight:600;"><?= e($tgl_mulai) ?> - <?= e($tgl_selesai) ?></div>
                </div>
                <a href="detail_penempatan.php" class="btn btn-soft btn-sm">Detail penempatan →</a>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: AGENDA & PERLU PERHATIAN -->
    <div>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="stat-label">AGENDA</div>
                    <div class="card-title">Yang akan datang</div>
                </div>
            </div>

            <?php if (!empty($agenda_list)): ?>
                <?php foreach ($agenda_list as $ag): ?>
                <div class="agenda-item">
                    <div class="agenda-time"><?= e(date('H.i', strtotime($ag['waktu']))) ?></div>
                    <div>
                        <div style="font-weight:700;"><?= e($ag['topik']) ?></div>
                        <div class="card-subtitle"><?= e($ag['nama_pembimbing']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="card-subtitle">Belum ada agenda bimbingan terjadwal.</p>
            <?php endif; ?>

            <a href="bimbingan.php" style="display:block;margin-top:12px;color:#1a66d2;font-weight:600;font-size:13px;">Buka agenda terkait →</a>
        </div>

        <div class="card" style="background:#fffbeb;border-color:#fde68a;">
            <div class="stat-label" style="color:#b45309;">PERLU PERHATIAN</div>
            <div style="font-weight:700;font-size:15px;margin:6px 0;">Logbook hari ini belum dibuat</div>
            <p class="card-subtitle" style="margin-bottom:14px;">Catat aktivitas sebelum pukul 20.00 agar tetap sesuai jadwal.</p>
            <button class="btn btn-outline btn-sm" style="width:100%;" onclick="openModal('modalLogbook')">Tinjau sekarang →</button>
        </div>
    </div>
</div>

<!-- MODAL TULIS LOGBOOK HARIAN -->
<div class="modal-backdrop" id="modalLogbook">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">SIMPKL / FORMULIR</div>
                <h3 style="font-size:19px;">Tulis logbook harian</h3>
                <p class="card-subtitle">Catat aktivitas yang telah dilakukan. Logbook akan dikirim ke pembimbing industri.</p>
            </div>
            <button onclick="closeModal('modalLogbook')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="logbook.php">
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
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalLogbook')">Batal</button>
                <button type="submit" name="simpan_logbook" class="btn btn-primary">✓ Simpan logbook</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/layout_bottom.php'; ?>