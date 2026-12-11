
<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */

cek_login('mahasiswa');

$page_title = "Pengajuan PKL";

$user = $_SESSION['user'] ?? [];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);

$notif = '';
$error = '';

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!$conn || !$db_connected) {
    die("Koneksi database tidak tersedia.");
}

/* =========================
   DATA MAHASISWA
========================= */
$stmt_mhs = mysqli_prepare($conn, "
    SELECT * FROM mahasiswa
    WHERE user_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt_mhs, "i", $uid);
mysqli_stmt_execute($stmt_mhs);

$res_mhs = mysqli_stmt_get_result($stmt_mhs);
$mhs = $res_mhs ? mysqli_fetch_assoc($res_mhs) : null;

mysqli_stmt_close($stmt_mhs);

$periode_str = $mhs['periode'] ?? ($user['periode'] ?? '2026/2027 Ganjil');


/* =========================
   AMBIL PENGAJUAN TERBARU
========================= */
function ambil_pengajuan_mahasiswa($conn, $uid) {
    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM pengajuan_pkl
        WHERE user_id = ?
        ORDER BY pengajuan_id DESC
        LIMIT 1
    ");

    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = $result ? mysqli_fetch_assoc($result) : null;

    mysqli_stmt_close($stmt);

    return $data;
}


/* =========================
   PROSES PENGAJUAN BARU
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pengajuan'])) {

    $nim_val = $mhs['nim'] ?? ($user['nim'] ?? '');
    $nama_val = $mhs['nama_lengkap'] ?? ($user['nama'] ?? '');
    $prodi_val = $mhs['prodi_jurusan'] ?? ($user['prodi'] ?? '');
    $angkatan_val = (int)($mhs['angkatan'] ?? 0);
    $no_hp_val = $mhs['no_hp'] ?? '';

    $alamat_val = trim($_POST['alamat_perusahaan'] ?? '');
    $divisi_val = trim($_POST['divisi'] ?? '');
    $posisi_val = trim($_POST['posisi'] ?? '');
    $nama_pt_val = trim($_POST['nama_perusahaan'] ?? '');
    $tanggal_mulai = trim($_POST['tanggal_mulai'] ?? '');

    $nama_ind = trim($_POST['kontak_person'] ?? '');
    $email_ind = trim($_POST['email_kontak'] ?? '');
    $hp_ind = trim($_POST['no_hp_kontak'] ?? '');

    $existing = ambil_pengajuan_mahasiswa($conn, $uid);

    if ($nim_val === '' || $nama_val === '') {
        $error = "Data NIM atau nama mahasiswa belum lengkap.";
    } elseif (
        $existing &&
        $existing['status_pengajuan'] !== 'Menunggu Verifikasi'
    ) {
        $error = "Pengajuan sudah diproses Admin. Data tidak dapat diubah.";
    } elseif (
        $nama_pt_val === '' ||
        $divisi_val === '' ||
        $posisi_val === '' ||
        $alamat_val === ''
    ) {
        $error = "Lengkapi nama perusahaan, divisi, posisi, dan alamat perusahaan.";
    } else {

        mysqli_begin_transaction($conn);

        try {
            $perusahaan_id = (int)($existing['perusahaan_id'] ?? 0);

            if ($perusahaan_id > 0) {

                $stmt_pt = mysqli_prepare($conn, "
                    UPDATE perusahaan
                    SET nama_perusahaan = ?,
                        alamat_perusahaan = ?,
                        kontak_person = ?,
                        no_hp_kontak = ?,
                        email_kontak = ?
                    WHERE perusahaan_id = ?
                ");

                $kontak_simpan = $nama_ind !== ''
                    ? $nama_ind
                    : 'Pembimbing Industri';

                mysqli_stmt_bind_param(
                    $stmt_pt,
                    "sssssi",
                    $nama_pt_val,
                    $alamat_val,
                    $kontak_simpan,
                    $hp_ind,
                    $email_ind,
                    $perusahaan_id
                );

                if (!mysqli_stmt_execute($stmt_pt)) {
                    throw new Exception("Gagal memperbarui data perusahaan.");
                }

                mysqli_stmt_close($stmt_pt);

            } else {

                $kontak_simpan = $nama_ind !== ''
                    ? $nama_ind
                    : 'Pembimbing Industri';

                $stmt_pt = mysqli_prepare($conn, "
                    INSERT INTO perusahaan
                    (
                        nama_perusahaan,
                        alamat_perusahaan,
                        kontak_person,
                        no_hp_kontak,
                        email_kontak,
                        status_akun
                    )
                    VALUES (?, ?, ?, ?, ?, 'menunggu_akun')
                ");

                mysqli_stmt_bind_param(
                    $stmt_pt,
                    "sssss",
                    $nama_pt_val,
                    $alamat_val,
                    $kontak_simpan,
                    $hp_ind,
                    $email_ind
                );

                if (!mysqli_stmt_execute($stmt_pt)) {
                    throw new Exception("Gagal menyimpan perusahaan.");
                }

                $perusahaan_id = (int)mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_pt);
            }

            if ($existing) {

                $pid = (int)$existing['pengajuan_id'];

                $stmt = mysqli_prepare($conn, "
                    UPDATE pengajuan_pkl
                    SET prodi = ?,
                        angkatan = ?,
                        no_hp = ?,
                        alamat = ?,
                        perusahaan_id = ?,
                        divisi_penempatan = ?,
                        posisi = ?,
                        tanggal_mulai = ?,
                        lokasi_penempatan = ?
                    WHERE pengajuan_id = ?
                      AND status_pengajuan = 'Menunggu Verifikasi'
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "sississssi",
                    $prodi_val,
                    $angkatan_val,
                    $no_hp_val,
                    $alamat_val,
                    $perusahaan_id,
                    $divisi_val,
                    $posisi_val,
                    $tanggal_mulai,
                    $alamat_val,
                    $pid
                );

            } else {

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO pengajuan_pkl
                    (
                        user_id,
                        nim,
                        nama_lengkap,
                        prodi,
                        angkatan,
                        no_hp,
                        alamat,
                        perusahaan_id,
                        divisi_penempatan,
                        posisi,
                        tanggal_mulai,
                        lokasi_penempatan
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssississss",
                    $uid,
                    $nim_val,
                    $nama_val,
                    $prodi_val,
                    $angkatan_val,
                    $no_hp_val,
                    $alamat_val,
                    $perusahaan_id,
                    $divisi_val,
                    $posisi_val,
                    $tanggal_mulai,
                    $alamat_val
                );
            }

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal menyimpan pengajuan PKL.");
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            $notif = "Data pengajuan PKL berhasil disimpan. Silakan unggah dokumen persyaratan.";

        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $error = $ex->getMessage();
        }
    }
}


/* =========================
   PROSES TAMBAH DOSPEM INDUSTRI
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_dospem_industri'])) {

    $nama_pt = trim($_POST['nama_perusahaan'] ?? '');
    $alamat_pt = trim($_POST['alamat_perusahaan'] ?? '');
    $nama_pemb = trim($_POST['kontak_person'] ?? '');
    $email_pemb = trim($_POST['email_kontak'] ?? '');
    $no_hp_pemb = trim($_POST['no_hp_kontak'] ?? '');
    $divisi_pkl = trim($_POST['divisi_penempatan'] ?? '');

    $pgj = ambil_pengajuan_mahasiswa($conn, $uid);

    if ($nama_pt === '' || $nama_pemb === '' || $email_pemb === '') {
        $error = "Nama perusahaan, nama pembimbing, dan email wajib diisi.";

    } elseif (!$pgj) {
        $error = "Buat pengajuan PKL terlebih dahulu.";

    } elseif ($pgj['status_pengajuan'] !== 'Menunggu Verifikasi') {
        $error = "Data tidak dapat diubah karena pengajuan sudah diproses Admin.";

    } else {

        $pid = (int)$pgj['pengajuan_id'];
        $existing_pt_id = (int)($pgj['perusahaan_id'] ?? 0);

        if ($existing_pt_id > 0) {

            $stmt_pt = mysqli_prepare($conn, "
                UPDATE perusahaan
                SET nama_perusahaan = ?,
                    alamat_perusahaan = ?,
                    kontak_person = ?,
                    no_hp_kontak = ?,
                    email_kontak = ?
                WHERE perusahaan_id = ?
            ");

            mysqli_stmt_bind_param(
                $stmt_pt,
                "sssssi",
                $nama_pt,
                $alamat_pt,
                $nama_pemb,
                $no_hp_pemb,
                $email_pemb,
                $existing_pt_id
            );

            $pt_id = $existing_pt_id;

        } else {

            $stmt_pt = mysqli_prepare($conn, "
                INSERT INTO perusahaan
                (
                    nama_perusahaan,
                    alamat_perusahaan,
                    kontak_person,
                    no_hp_kontak,
                    email_kontak,
                    status_akun
                )
                VALUES (?, ?, ?, ?, ?, 'menunggu_akun')
            ");

            mysqli_stmt_bind_param(
                $stmt_pt,
                "sssss",
                $nama_pt,
                $alamat_pt,
                $nama_pemb,
                $no_hp_pemb,
                $email_pemb
            );

            $pt_id = 0;
        }

        if ($stmt_pt && mysqli_stmt_execute($stmt_pt)) {

            if ($pt_id === 0) {
                $pt_id = (int)mysqli_insert_id($conn);
            }

            mysqli_stmt_close($stmt_pt);

            $stmt_up = mysqli_prepare($conn, "
                UPDATE pengajuan_pkl
                SET perusahaan_id = ?,
                    divisi_penempatan = ?,
                    lokasi_penempatan = ?
                WHERE pengajuan_id = ?
                  AND status_pengajuan = 'Menunggu Verifikasi'
            ");

            mysqli_stmt_bind_param(
                $stmt_up,
                "issi",
                $pt_id,
                $divisi_pkl,
                $alamat_pt,
                $pid
            );

            if (mysqli_stmt_execute($stmt_up)) {
                $notif = "Data pembimbing industri berhasil disimpan.";
            } else {
                $error = "Gagal menghubungkan data perusahaan dengan pengajuan.";
            }

            mysqli_stmt_close($stmt_up);

        } else {
            $error = "Gagal menyimpan data perusahaan.";
        }
    }
}


/* =========================
   PROSES UPLOAD DOKUMEN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_dokumen'])) {

    $pgj = ambil_pengajuan_mahasiswa($conn, $uid);

    if (!$pgj) {
        $error = "Buat pengajuan PKL terlebih dahulu.";

    } elseif ($pgj['status_pengajuan'] !== 'Menunggu Verifikasi') {
        $error = "Dokumen tidak dapat diubah karena pengajuan sudah diproses Admin.";

    } else {

        $pid = (int)$pgj['pengajuan_id'];

        $jenis_dokumen = [
            'file_proposal' => 'proposal',
            'file_transkrip' => 'transkrip',
            'file_krs' => 'krs'
        ];

        $folder_utama = __DIR__ . '/../../uploads/dokumen_pengajuan/';

        $folder_map = [
            'proposal' => $folder_utama . 'proposal/',
            'transkrip' => $folder_utama . 'transkrip/',
            'krs' => $folder_utama . 'krs/'
        ];

        $berhasil_upload = [];
        $file_baru = [];
        $gagal_upload = '';

        foreach ($jenis_dokumen as $field => $folder) {

            if (
                !isset($_FILES[$field]) ||
                $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }

            $file = $_FILES[$field];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $gagal_upload = "Terjadi kesalahan saat mengunggah dokumen.";
                break;
            }

            if ($file['size'] > 5 * 1024 * 1024) {
                $gagal_upload = "Ukuran setiap dokumen maksimal 5 MB.";
                break;
            }

            $extension = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if ($extension !== 'pdf' || $mime !== 'application/pdf') {
                $gagal_upload = "Semua dokumen harus berformat PDF.";
                break;
            }

            if (!is_dir($folder_map[$folder])) {
                if (!mkdir($folder_map[$folder], 0755, true)) {
                    $gagal_upload = "Folder penyimpanan dokumen gagal dibuat.";
                    break;
                }
            }

            $nama_file = $folder . '_' . $uid . '_' . $pid . '_' .
                bin2hex(random_bytes(8)) . '.pdf';

            $tujuan = $folder_map[$folder] . $nama_file;

            if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
                $gagal_upload = "Gagal menyimpan file ke folder upload.";
                break;
            }

            $relative_path = 'uploads/dokumen_pengajuan/' .
                $folder . '/' . $nama_file;

            $berhasil_upload[$field] = $relative_path;
            $file_baru[] = $tujuan;
        }

        if ($gagal_upload !== '') {

            foreach ($file_baru as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }

            $error = $gagal_upload;

        } elseif (!empty($berhasil_upload)) {

            $set_clause = [];
            $types = '';
            $values = [];

            foreach ($berhasil_upload as $field => $path) {
                $set_clause[] = "$field = ?";
                $types .= 's';
                $values[] = $path;
            }

            $sql_update = "
                UPDATE pengajuan_pkl
                SET " . implode(', ', $set_clause) . "
                WHERE pengajuan_id = ?
                  AND user_id = ?
                  AND status_pengajuan = 'Menunggu Verifikasi'
            ";

            $stmt_upload = mysqli_prepare($conn, $sql_update);

            $types .= 'ii';
            $values[] = $pid;
            $values[] = $uid;

            mysqli_stmt_bind_param(
                $stmt_upload,
                $types,
                ...$values
            );

            if (mysqli_stmt_execute($stmt_upload)) {

                foreach ($berhasil_upload as $field => $path) {

                    $old_path = $pgj[$field] ?? '';

                    if ($old_path !== '' && $old_path !== $path) {
                        $old_full = realpath(__DIR__ . '/../../' . $old_path);
                        $upload_root = realpath($folder_utama);

                        if (
                            $old_full &&
                            $upload_root &&
                            strpos($old_full, $upload_root . DIRECTORY_SEPARATOR) === 0 &&
                            is_file($old_full)
                        ) {
                            unlink($old_full);
                        }
                    }
                }

                $notif = "Dokumen berhasil diunggah.";

            } else {

                foreach ($file_baru as $path) {
                    if (file_exists($path)) {
                        unlink($path);
                    }
                }

                $error = "Gagal menyimpan lokasi dokumen ke database.";
            }

            mysqli_stmt_close($stmt_upload);

        } else {
            $error = "Pilih minimal satu dokumen PDF untuk diunggah.";
        }
    }
}


/* =========================
   AMBIL DATA PENGAJUAN
========================= */
$list_penempatan = [];
$penempatan_aktif = null;

$stmt_list = mysqli_prepare($conn, "
    SELECT
        p.*,
        pr.nama_perusahaan,
        pr.alamat_perusahaan,
        pr.kontak_person,
        pr.email_kontak,
        pr.no_hp_kontak,
        pr.status_akun
    FROM pengajuan_pkl p
    LEFT JOIN perusahaan pr
        ON pr.perusahaan_id = p.perusahaan_id
    WHERE p.user_id = ?
    ORDER BY p.pengajuan_id DESC
");

mysqli_stmt_bind_param($stmt_list, "i", $uid);
mysqli_stmt_execute($stmt_list);

$res = mysqli_stmt_get_result($stmt_list);

if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $list_penempatan[] = $r;

        if ($penempatan_aktif === null) {
            $penempatan_aktif = $r;
        }
    }
}

mysqli_stmt_close($stmt_list);

$boleh_upload = (
    $penempatan_aktif &&
    $penempatan_aktif['status_pengajuan'] === 'Menunggu Verifikasi'
);


/* =========================
   CEK SURAT FINAL PKL
========================= */
$surat_final_tersedia = false;
$surat_final_url = '';

if (
    $penempatan_aktif &&
    !empty($penempatan_aktif['surat_final_path'])
) {
    $path_surat = str_replace(
        '\\',
        '/',
        $penempatan_aktif['surat_final_path']
    );

    $path_surat = ltrim($path_surat, '/');

    // Surat final hanya boleh berasal dari folder uploads/surat_final.
    if (
        strpos($path_surat, 'uploads/surat_final/') === 0 &&
        strpos($path_surat, '..') === false
    ) {
        $root_project = realpath(dirname(__DIR__, 2));
        $file_surat = realpath(dirname(__DIR__, 2) . '/' . $path_surat);

        if (
            $root_project &&
            $file_surat &&
            strpos(
                $file_surat,
                $root_project . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'surat_final' . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($file_surat)
        ) {
            $surat_final_tersedia = true;
            $surat_final_url = '../../' . $path_surat;
        }
    }
}


/* =========================
   DATA PERUSAHAAN
========================= */
$nama_pt_default = 'Mitra Industri PKL';

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label"><?= e(strtoupper($periode_str)) ?></div>
        <h1>Pengajuan PKL</h1>
        <p>Kelola pengajuan, dokumen, status, dan data pembimbing industri Anda.</p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn btn-outline" onclick="openModal('modalDospemIndustri')">
            + Tambah Data Dospem Industri
        </button>

        <button class="btn btn-primary" onclick="openModal('modalPengajuan')">
            + Pengajuan baru
        </button>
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
        <strong>Pengajuan PKL Anda terdaftar</strong><br>
        <span style="font-size:12.5px;">
            Pengajuan #<?= (int)$penempatan_aktif['pengajuan_id'] ?>
            atas nama <?= e($penempatan_aktif['nama_lengkap']) ?>
            (<?= e($penempatan_aktif['nim']) ?>).
        </span>
    </div>

    <a href="detail_penempatan.php?id=<?= (int)$penempatan_aktif['pengajuan_id'] ?>"
       class="btn btn-outline btn-sm">
        Detail penempatan →
    </a>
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

                <span class="badge badge-info">
                    <?= e($penempatan_aktif['status_pengajuan'] ?? 'Belum Mengajukan') ?>
                </span>
            </div>

            <div class="stepper">
                <div class="step-item done">
                    <div class="step-dot">1</div>
                    <div class="step-name">Pengajuan</div>
                    <div class="step-date">Pengiriman data</div>
                </div>

                <div class="step-item">
                    <div class="step-dot">2</div>
                    <div class="step-name">Penempatan</div>
                    <div class="step-date">Verifikasi kampus</div>
                </div>

                <div class="step-item">
                    <div class="step-dot">3</div>
                    <div class="step-name">Pelaksanaan</div>
                    <div class="step-date">Kegiatan PKL</div>
                </div>

                <div class="step-item">
                    <div class="step-dot">4</div>
                    <div class="step-name">Laporan</div>
                    <div class="step-date">Laporan akhir</div>
                </div>

                <div class="step-item">
                    <div class="step-dot">5</div>
                    <div class="step-name">Selesai</div>
                    <div class="step-date">Penyelesaian PKL</div>
                </div>
            </div>
        </div>


        <!-- DAFTAR PENGAJUAN -->
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Pengajuan saya</div>
                    <div class="card-subtitle">
                        <?= count($list_penempatan) ?> pengajuan
                    </div>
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
                                <div class="mhs-name">
                                    <?= e($p['nama_perusahaan'] ?: '-') ?>
                                </div>

                                <div class="mhs-nim">
                                    <?= e($p['divisi_penempatan'] ?: '-') ?>
                                    • <?= e($p['posisi'] ?: '-') ?>
                                </div>
                            </td>

                            <td>
                                <?php if (!empty($p['kontak_person'])): ?>
                                    <div style="font-weight:600;font-size:13px;">
                                        <?= e($p['kontak_person']) ?>
                                    </div>

                                    <div class="mhs-nim">
                                        <?= e($p['email_kontak'] ?: '-') ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color:#64748b;font-size:12.5px;">
                                        Belum diisi
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($p['kontak_person'])): ?>
                                    <?php if (($p['status_akun'] ?? '') === 'aktif'): ?>
                                        <span class="badge badge-success">
                                            • Akun Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">
                                            • Menunggu Admin
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button type="button"
                                            class="btn btn-soft btn-sm"
                                            onclick="openModal('modalDospemIndustri')">
                                        + Isi Data
                                    </button>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php
                                $status = $p['status_pengajuan'];

                                if ($status === 'Diteruskan ke KPS') {
                                    echo '<span class="badge badge-info">Diteruskan ke KPS</span>';
                                } elseif ($status === 'Ditolak') {
                                    echo '<span class="badge badge-danger">Ditolak Admin</span>';
                                } else {
                                    echo '<span class="badge badge-warning">Menunggu Verifikasi</span>';
                                }
                                ?>
                            </td>

                            <td>
                                <a href="detail_penempatan.php?id=<?= (int)$p['pengajuan_id'] ?>"
                                   class="btn btn-soft btn-sm">
                                    Lihat detail →
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5"
                                style="text-align:center;color:#64748b;">
                                Belum ada data pengajuan PKL.
                            </td>
                        </tr>

                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


        <!-- DOKUMEN PENGAJUAN -->
        <?php if ($penempatan_aktif): ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Dokumen Persyaratan PKL</div>
                    <div class="card-subtitle">
                        Unggah dokumen persyaratan dalam format PDF.
                    </div>
                </div>
            </div>

            <?php if ($boleh_upload): ?>

                <form method="POST"
                      enctype="multipart/form-data"
                      action="">

                    <div class="form-group">
                        <label>Proposal PKL (PDF)</label>

                        <input type="file"
                               name="file_proposal"
                               class="input-control"
                               accept=".pdf,application/pdf">

                        <?php if (!empty($penempatan_aktif['file_proposal'])): ?>
                            <p style="font-size:12px;margin-top:6px;">
                                <a href="../../<?= e($penempatan_aktif['file_proposal']) ?>"
                                   target="_blank" rel="noopener">
                                    Lihat Proposal yang sudah diunggah
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Transkrip Nilai (PDF)</label>

                        <input type="file"
                               name="file_transkrip"
                               class="input-control"
                               accept=".pdf,application/pdf">

                        <?php if (!empty($penempatan_aktif['file_transkrip'])): ?>
                            <p style="font-size:12px;margin-top:6px;">
                                <a href="../../<?= e($penempatan_aktif['file_transkrip']) ?>"
                                   target="_blank" rel="noopener">
                                    Lihat Transkrip yang sudah diunggah
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Kartu Rencana Studi / KRS (PDF)</label>

                        <input type="file"
                               name="file_krs"
                               class="input-control"
                               accept=".pdf,application/pdf">

                        <?php if (!empty($penempatan_aktif['file_krs'])): ?>
                            <p style="font-size:12px;margin-top:6px;">
                                <a href="../../<?= e($penempatan_aktif['file_krs']) ?>"
                                   target="_blank" rel="noopener">
                                    Lihat KRS yang sudah diunggah
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <p style="font-size:12px;color:#64748b;margin-bottom:14px;">
                        Format PDF, maksimal 5 MB untuk setiap dokumen.
                        Dokumen yang sudah diunggah dapat diganti selama
                        pengajuan masih menunggu verifikasi Admin.
                    </p>

                    <button type="submit"
                            name="upload_dokumen"
                            value="1"
                            class="btn btn-primary">
                        ↑ Upload Dokumen
                    </button>
                </form>

            <?php else: ?>

                <div class="alert alert-info">
                    Dokumen tidak dapat diubah karena pengajuan sudah
                    diproses Admin.
                </div>

                <div style="display:flex;flex-direction:column;gap:12px;">

                    <?php
                    $dokumen = [
                        'Proposal PKL' => $penempatan_aktif['file_proposal'] ?? '',
                        'Transkrip Nilai' => $penempatan_aktif['file_transkrip'] ?? '',
                        'KRS' => $penempatan_aktif['file_krs'] ?? ''
                    ];
                    ?>

                    <?php foreach ($dokumen as $label => $path): ?>
                        <div>
                            <strong><?= e($label) ?>:</strong>

                            <?php if ($path): ?>
                                <a href="../../<?= e($path) ?>"
                                   target="_blank" rel="noopener">
                                    Lihat / Unduh PDF
                                </a>
                            <?php else: ?>
                                <span style="color:#64748b;">
                                    Belum diunggah
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                </div>

            <?php endif; ?>
        </div>
        <?php endif; ?>


        <!-- SURAT FINAL PKL -->
        <?php if ($penempatan_aktif): ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Surat Final PKL</div>
                    <div class="card-subtitle">
                        Surat resmi PKL yang telah ditandatangani oleh Ketua Jurusan.
                    </div>
                </div>

                <?php if ($surat_final_tersedia): ?>
                    <span class="badge badge-success">Tersedia</span>
                <?php else: ?>
                    <span class="badge badge-warning">Belum tersedia</span>
                <?php endif; ?>
            </div>

            <?php if ($surat_final_tersedia): ?>

                <div class="alert alert-success">
                    <strong>Surat final PKL sudah diterbitkan!</strong><br>
                    Surat sudah diunggah oleh KPS. Kamu dapat melihat dan mengunduh dokumen di bawah ini.
                </div>

                <div style="
                    display:flex;
                    align-items:center;
                    justify-content:space-between;
                    gap:15px;
                    flex-wrap:wrap;
                    padding:15px;
                    border:1px solid #e2e8f0;
                    border-radius:10px;
                ">

                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="
                            width:44px;
                            height:44px;
                            display:flex;
                            align-items:center;
                            justify-content:center;
                            background:#fee2e2;
                            color:#dc2626;
                            border-radius:10px;
                            font-weight:700;
                        ">
                            PDF
                        </div>

                        <div>
                            <strong>Surat Final PKL</strong>

                            <div class="card-subtitle">
                                Dokumen resmi pengajuan PKL
                            </div>

                            <?php if (!empty($penempatan_aktif['surat_final_uploaded_at'])): ?>
                                <div class="card-subtitle">
                                    Diunggah:
                                    <?= e(date(
                                        'd F Y, H:i',
                                        strtotime($penempatan_aktif['surat_final_uploaded_at'])
                                    )) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">

                        <a
                            href="<?= e($surat_final_url) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-outline"
                        >
                            Lihat Surat
                        </a>

                        <a
                            href="<?= e($surat_final_url) ?>"
                            download="Surat_Final_PKL.pdf"
                            class="btn btn-primary"
                        >
                            Unduh PDF
                        </a>

                    </div>
                </div>

            <?php else: ?>

                <?php
                $status_kps_mahasiswa = strtolower(
                    trim((string)($penempatan_aktif['status_kps'] ?? ''))
                );
                ?>

                <?php if (in_array($status_kps_mahasiswa, ['disetujui', 'approved'], true)): ?>

                    <div class="alert alert-success">
                        <strong>Pengajuan PKL sudah disetujui KPS.</strong><br>
                        Surat final sedang menunggu proses unggah oleh KPS.
                        Silakan periksa kembali halaman ini secara berkala.
                    </div>

                <?php elseif (in_array($status_kps_mahasiswa, ['ditolak', 'rejected'], true)): ?>

                    <div class="alert alert-warning">
                        Pengajuan PKL kamu ditolak oleh KPS.
                        Silakan periksa catatan keputusan pada halaman detail pengajuan.
                    </div>

                <?php else: ?>

                    <div class="alert alert-info">
                        Surat final belum tersedia karena pengajuan PKL masih dalam proses verifikasi.
                        Surat akan muncul di halaman ini setelah proses persetujuan selesai dan KPS mengunggah dokumen final.
                    </div>

                <?php endif; ?>

            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>


    <!-- SIDEBAR -->
    <div>

        <div class="card">
            <div class="card-title" style="margin-bottom:10px;">
                DATA PEMBIMBING INDUSTRI
            </div>

            <?php if (!empty($penempatan_aktif['kontak_person'])): ?>

                <div style="font-size:13px;color:#334155;display:flex;flex-direction:column;gap:6px;">

                    <div>
                        <strong>Perusahaan:</strong>
                        <?= e($penempatan_aktif['nama_perusahaan']) ?>
                    </div>

                    <div>
                        <strong>Pembimbing:</strong>
                        <?= e($penempatan_aktif['kontak_person']) ?>
                    </div>

                    <div>
                        <strong>Email:</strong>
                        <?= e($penempatan_aktif['email_kontak'] ?: '-') ?>
                    </div>

                    <div>
                        <strong>No. HP:</strong>
                        <?= e($penempatan_aktif['no_hp_kontak'] ?: '-') ?>
                    </div>

                    <?php if ($boleh_upload): ?>
                    <div style="margin-top:4px;">
                        <button type="button"
                                class="btn btn-outline btn-sm"
                                onclick="openModal('modalDospemIndustri')">
                            ✎ Ubah Data Dospem Industri
                        </button>
                    </div>
                    <?php endif; ?>

                </div>

            <?php else: ?>

                <p style="font-size:13px;color:#475569;margin-bottom:10px;">
                    Tambahkan data pembimbing lapangan dari perusahaan
                    agar Admin Prodi dapat membuatkan akun SIMPKL.
                </p>

                <?php if ($boleh_upload || !$penempatan_aktif): ?>
                <button type="button"
                        class="btn btn-primary btn-sm"
                        onclick="openModal('modalDospemIndustri')">
                    + Tambah Data Dospem Industri
                </button>
                <?php endif; ?>

            <?php endif; ?>
        </div>


        <div class="card">
            <div class="card-title" style="margin-bottom:10px;">
                SEBELUM MENGAJUKAN
            </div>

            <ul style="padding-left:18px;color:#475569;font-size:13px;display:flex;flex-direction:column;gap:8px;">
                <li>Siapkan profil perusahaan dan rencana posisi PKL.</li>
                <li>Siapkan Proposal PKL dalam format PDF.</li>
                <li>Siapkan Transkrip Nilai dan KRS.</li>
                <li>Isi email aktif pembimbing industri untuk pembuatan akun.</li>
            </ul>
        </div>

    </div>
</div>


<!-- MODAL DOSPEM INDUSTRI -->
<div class="modal-backdrop" id="modalDospemIndustri">
    <div class="modal-box">

        <div class="modal-header">
            <div>
                <h3>Data Pembimbing Industri (Dospem Industri)</h3>
                <p class="card-subtitle">
                    Data ini akan diteruskan ke Admin untuk pembuatan akun.
                </p>
            </div>

            <button type="button"
                    onclick="closeModal('modalDospemIndustri')"
                    style="background:none;border:none;font-size:20px;cursor:pointer;">
                ✕
            </button>
        </div>

        <form method="POST" action="">

            <div class="form-group">
                <label>Nama Perusahaan / Instansi Mitra *</label>

                <input type="text"
                       name="nama_perusahaan"
                       class="input-control"
                       value="<?= e($penempatan_aktif['nama_perusahaan'] ?? '') ?>"
                       required>
            </div>

            <div class="form-grid-2">

                <div class="form-group">
                    <label>Nama Pembimbing Industri *</label>

                    <input type="text"
                           name="kontak_person"
                           class="input-control"
                           value="<?= e($penempatan_aktif['kontak_person'] ?? '') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Email Pembimbing Industri *</label>

                    <input type="email"
                           name="email_kontak"
                           class="input-control"
                           value="<?= e($penempatan_aktif['email_kontak'] ?? '') ?>"
                           required>
                </div>

            </div>

            <div class="form-grid-2">

                <div class="form-group">
                    <label>No. HP / WhatsApp Pembimbing</label>

                    <input type="text"
                           name="no_hp_kontak"
                           class="input-control"
                           value="<?= e($penempatan_aktif['no_hp_kontak'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Divisi / Unit Penempatan</label>

                    <input type="text"
                           name="divisi_penempatan"
                           class="input-control"
                           value="<?= e($penempatan_aktif['divisi_penempatan'] ?? '') ?>">
                </div>

            </div>

            <div class="form-group">
                <label>Alamat Lokasi Penempatan</label>

                <input type="text"
                       name="alamat_perusahaan"
                       class="input-control"
                       value="<?= e($penempatan_aktif['alamat_perusahaan'] ?? '') ?>">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">

                <button type="button"
                        class="btn btn-outline"
                        onclick="closeModal('modalDospemIndustri')">
                    Batal
                </button>

                <button type="submit"
                        name="simpan_dospem_industri"
                        value="1"
                        class="btn btn-primary">
                    ✓ Simpan Data Pembimbing
                </button>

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
                <p class="card-subtitle">
                    Isi data perusahaan tujuan PKL dan pembimbing industri.
                </p>
            </div>

            <button type="button"
                    onclick="closeModal('modalPengajuan')"
                    style="background:none;border:none;font-size:20px;cursor:pointer;">
                ✕
            </button>
        </div>

        <form method="POST" action="">

            <div class="form-group">
                <label>Nama Perusahaan / Mitra *</label>

                <input type="text"
                       name="nama_perusahaan"
                       class="input-control"
                       placeholder="PT Contoh Teknologi"
                       required>
            </div>

            <div class="form-grid-2">

                <div class="form-group">
                    <label>Divisi *</label>

                    <input type="text"
                           name="divisi"
                           class="input-control"
                           placeholder="Software Engineering"
                           required>
                </div>

                <div class="form-group">
                    <label>Posisi *</label>

                    <input type="text"
                           name="posisi"
                           class="input-control"
                           placeholder="Web Developer Intern"
                           required>
                </div>

            </div>

            <div class="form-group">
                <label>Alamat / Kota Perusahaan *</label>

                <input type="text"
                       name="alamat_perusahaan"
                       class="input-control"
                       placeholder="Jakarta Selatan"
                       required>
            </div>

            <div class="form-grid-2">

                <div class="form-group">
                    <label>Nama Pembimbing Industri</label>

                    <input type="text"
                           name="kontak_person"
                           class="input-control">
                </div>

                <div class="form-group">
                    <label>Email Pembimbing Industri</label>

                    <input type="email"
                           name="email_kontak"
                           class="input-control">
                </div>

            </div>

            <div class="form-grid-2">

                <div class="form-group">
                    <label>No. HP Pembimbing Industri</label>

                    <input type="text"
                           name="no_hp_kontak"
                           class="input-control">
                </div>

                <div class="form-group">
                    <label>Tanggal Mulai</label>

                    <input type="date"
                           name="tanggal_mulai"
                           class="input-control">
                </div>

            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;">

                <button type="button"
                        class="btn btn-outline"
                        onclick="closeModal('modalPengajuan')">
                    Batal
                </button>

                <button type="submit"
                        name="kirim_pengajuan"
                        value="1"
                        class="btn btn-primary">
                    Kirim Pengajuan
                </button>

            </div>

        </form>
    </div>
</div>


<?php include '../includes/layout_bottom.php'; ?>
