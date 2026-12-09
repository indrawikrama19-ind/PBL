<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('admin');
$page_title = "Mahasiswa Aktif";

$user = $_SESSION['user'];
$prodi_admin = trim($user['admin_jurusan'] ?? $user['prodi'] ?? 'TI');
$periode_nama = trim($user['periode'] ?? '2026/2027 Ganjil');

$notif = '';
$error = '';
$akun_baru = null;
$akun_industri_baru = null;

// Proses Admin menambah mahasiswa baru semester 7
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_mahasiswa'])) {
    $nim = trim($_POST['nim'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $email_kampus = trim($_POST['email'] ?? '');
    $password_plain = trim($_POST['password'] ?? '');

    if ($password_plain === '') {
        $password_plain = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6);
    }

    if ($nim === '' || $nama === '' || $email_kampus === '') {
        $error = "NIM, Nama Lengkap, dan Email Kampus wajib diisi.";
    } elseif ($db_connected) {
        $cek_u = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($cek_u, "s", $email_kampus);
        mysqli_stmt_execute($cek_u);
        $res_cek_u = mysqli_stmt_get_result($cek_u);

        $cek_m = mysqli_prepare($conn, "SELECT mahasiswa_id FROM mahasiswa WHERE nim = ? LIMIT 1");
        mysqli_stmt_bind_param($cek_m, "s", $nim);
        mysqli_stmt_execute($cek_m);
        $res_cek_m = mysqli_stmt_get_result($cek_m);

        if (mysqli_fetch_assoc($res_cek_u) || mysqli_fetch_assoc($res_cek_m)) {
            $error = "Mahasiswa dengan NIM atau Email Kampus tersebut sudah terdaftar di sistem.";
        } else {
            $username_base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email_kampus)[0]));
            if ($username_base === '') $username_base = 'mhs' . $nim;

            $stmt_u = mysqli_prepare($conn, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'mahasiswa')");
            mysqli_stmt_bind_param($stmt_u, "sss", $username_base, $email_kampus, $password_plain);

            if (mysqli_stmt_execute($stmt_u)) {
                $new_uid = (int)mysqli_insert_id($conn);
                $angkatan_now = (int)date('Y') - 3;
                $prodi_simpan = (strtoupper($prodi_admin) === 'TI') ? 'Teknik Informatika' : $prodi_admin;

                $stmt_m = mysqli_prepare($conn, "INSERT INTO mahasiswa (user_id, nim, nama_lengkap, prodi_jurusan, angkatan, periode) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_m, "isssis", $new_uid, $nim, $nama, $prodi_simpan, $angkatan_now, $periode_nama);

                if (mysqli_stmt_execute($stmt_m)) {
                    $notif = "Akun mahasiswa semester 7 berhasil dibuat! Mahasiswa kini dapat login menggunakan email kampus.";
                    $akun_baru = [
                        'nim' => $nim,
                        'nama' => $nama,
                        'email' => $email_kampus,
                        'password' => $password_plain,
                        'prodi' => $prodi_admin
                    ];
                } else {
                    $error = "Gagal menyimpan profil mahasiswa: " . mysqli_error($conn);
                }
            } else {
                $error = "Gagal menyimpan akun user: " . mysqli_error($conn);
            }
        }
    }
}

// Proses Admin membuatkan akun login untuk Dospem Industri yang diajukan mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_akun_industri'])) {
    $perusahaan_id = (int)($_POST['perusahaan_id'] ?? 0);
    $password_ind  = trim($_POST['password_industri'] ?? 'pkl12345');
    if ($password_ind === '') $password_ind = 'pkl12345';

    if ($perusahaan_id > 0 && $db_connected) {
        $q_pt = mysqli_query($conn, "SELECT * FROM perusahaan WHERE perusahaan_id = $perusahaan_id LIMIT 1");
        $pt_data = $q_pt ? mysqli_fetch_assoc($q_pt) : null;

        if (!$pt_data) {
            $error = "Data perusahaan / pembimbing industri tidak ditemukan.";
        } elseif (empty($pt_data['email_kontak'])) {
            $error = "Email pembimbing industri kosong, tidak dapat membuat akun.";
        } else {
            $email_ind = trim($pt_data['email_kontak']);
            $nama_ind  = trim($pt_data['kontak_person'] ?: 'Pembimbing Industri');
            $nama_pt   = trim($pt_data['nama_perusahaan'] ?: 'Perusahaan Mitra');

            $cek_u = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($cek_u, "s", $email_ind);
            mysqli_stmt_execute($cek_u);
            $res_u = mysqli_stmt_get_result($cek_u);
            $u_exist = mysqli_fetch_assoc($res_u);

            if ($u_exist) {
                $uid_ind = (int)$u_exist['user_id'];
            } else {
                $uname_ind = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email_ind)[0]));
                if ($uname_ind === '') $uname_ind = 'industri' . $perusahaan_id;

                $stmt_ui = mysqli_prepare($conn, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'dospem_industri')");
                mysqli_stmt_bind_param($stmt_ui, "sss", $uname_ind, $email_ind, $password_ind);
                mysqli_stmt_execute($stmt_ui);
                $uid_ind = (int)mysqli_insert_id($conn);
            }

            if ($uid_ind > 0) {
                mysqli_query($conn, "UPDATE perusahaan SET user_id = $uid_ind, status_akun = 'aktif' WHERE perusahaan_id = $perusahaan_id");
                $notif = "Akun Pembimbing Industri berhasil dibuat dan diaktifkan!";
                $akun_industri_baru = [
                    'nama'       => $nama_ind,
                    'perusahaan' => $nama_pt,
                    'email'      => $email_ind,
                    'password'   => $password_ind
                ];
            } else {
                $error = "Gagal membuat akun user pembimbing industri.";
            }
        }
    }
}

// Ambil seluruh mahasiswa pada jurusan admin ini
$where_prodi = "";
if ($prodi_admin !== '') {
    $esc = mysqli_real_escape_string($conn, $prodi_admin);
    if (strtoupper($prodi_admin) === 'TI') {
        $where_prodi = " AND (m.prodi_jurusan = 'TI' OR m.prodi_jurusan LIKE '%Teknik Informatika%')";
    } else {
        $where_prodi = " AND m.prodi_jurusan LIKE '%$esc%'";
    }
}

$list_mhs = [];
$q_mhs = mysqli_query($conn, "
    SELECT m.*, u.email, u.password, p.pengajuan_id, p.alamat AS alamat_pkl
    FROM mahasiswa m
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN pengajuan_pkl p ON p.user_id = u.user_id
    WHERE u.role = 'mahasiswa' $where_prodi
    ORDER BY m.mahasiswa_id DESC
");
if ($q_mhs) {
    while ($r = mysqli_fetch_assoc($q_mhs)) {
        $list_mhs[] = $r;
    }
}

// Ambil daftar pengajuan akun dospem_industri dari mahasiswa
$list_industri = [];
$q_ind = mysqli_query($conn, "
    SELECT
        pr.perusahaan_id,
        pr.nama_perusahaan,
        pr.kontak_person,
        pr.email_kontak,
        pr.no_hp_kontak,
        pr.status_akun,
        u.password AS password_akun,
        GROUP_CONCAT(DISTINCT CONCAT(p.nama_lengkap, ' (', p.nim, ')') SEPARATOR ', ') AS daftar_mahasiswa
    FROM perusahaan pr
    LEFT JOIN users u ON u.user_id = pr.user_id
    LEFT JOIN pengajuan_pkl p ON p.perusahaan_id = pr.perusahaan_id
    WHERE pr.email_kontak IS NOT NULL AND pr.email_kontak <> ''
    GROUP BY pr.perusahaan_id
    ORDER BY FIELD(pr.status_akun, 'menunggu_akun', 'aktif'), pr.perusahaan_id DESC
");
if ($q_ind) {
    while ($ri = mysqli_fetch_assoc($q_ind)) {
        $list_industri[] = $ri;
    }
}

$password_default_gen = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6);

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <div class="stat-label">PRODI <?= e(strtoupper($prodi_admin)) ?> • <?= e(strtoupper($periode_nama)) ?></div>
        <h1>Daftar Mahasiswa Aktif PKL</h1>
        <p>Input akun mahasiswa semester 7 dan buatkan akun pembimbing industri yang diajukan mahasiswa.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalTambahMhs')">+ Tambah Mahasiswa Sem. 7</button>
</div>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($notif && $akun_baru): 
    $subjek_email = rawurlencode("Akun Login SIMPKL PNJ - " . $akun_baru['nama'] . " (" . $akun_baru['nim'] . ")");
    $isi_email = rawurlencode(
        "Halo " . $akun_baru['nama'] . " (" . $akun_baru['nim'] . "),\n\n" .
        "Akun SIMPKL Politeknik Negeri Jakarta Anda untuk program studi " . $akun_baru['prodi'] . " telah aktif.\n" .
        "Silakan login menggunakan kredensial berikut:\n\n" .
        "Email Kampus : " . $akun_baru['email'] . "\n" .
        "Password     : " . $akun_baru['password'] . "\n\n" .
        "Terima kasih,\nAdmin PKL " . $akun_baru['prodi']
    );
?>
    <div class="alert alert-success" style="flex-wrap:wrap;gap:12px;">
        <div>
            <strong><?= e($notif) ?></strong><br>
            <span style="font-size:13px;">
                Nama: <strong><?= e($akun_baru['nama']) ?></strong> • 
                Email Kampus: <strong><?= e($akun_baru['email']) ?></strong> • 
                Password: <code style="background:#fff;padding:2px 6px;border-radius:4px;font-weight:700;"><?= e($akun_baru['password']) ?></code>
            </span>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="mailto:<?= e($akun_baru['email']) ?>?subject=<?= $subjek_email ?>&body=<?= $isi_email ?>" class="btn btn-primary btn-sm">✉ Kirim ke Email Kampus</a>
            <button type="button" class="btn btn-outline btn-sm" style="background:#fff;" onclick="salinAkun('<?= e($akun_baru['email']) ?>', '<?= e($akun_baru['password']) ?>')">📋 Salin Akun</button>
        </div>
    </div>
<?php endif; ?>

<?php if ($notif && $akun_industri_baru): 
    $subj_ind = rawurlencode("Akun Pembimbing Industri SIMPKL PNJ - " . $akun_industri_baru['perusahaan']);
    $isi_ind = rawurlencode(
        "Yth. Bapak/Ibu " . $akun_industri_baru['nama'] . " (" . $akun_industri_baru['perusahaan'] . "),\n\n" .
        "Akun Pembimbing Industri pada SIMPKL Politeknik Negeri Jakarta telah dibuat.\n" .
        "Silakan login untuk verifikasi logbook dan penilaian PKL mahasiswa:\n\n" .
        "Email    : " . $akun_industri_baru['email'] . "\n" .
        "Password : " . $akun_industri_baru['password'] . "\n\n" .
        "Terima kasih,\nAdmin PKL PNJ"
    );
?>
    <div class="alert alert-success" style="flex-wrap:wrap;gap:12px;">
        <div>
            <strong><?= e($notif) ?></strong><br>
            <span style="font-size:13px;">
                Pembimbing: <strong><?= e($akun_industri_baru['nama']) ?></strong> (<?= e($akun_industri_baru['perusahaan']) ?>) • 
                Email: <strong><?= e($akun_industri_baru['email']) ?></strong> • 
                Password: <code style="background:#fff;padding:2px 6px;border-radius:4px;font-weight:700;"><?= e($akun_industri_baru['password']) ?></code>
            </span>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="mailto:<?= e($akun_industri_baru['email']) ?>?subject=<?= $subj_ind ?>&body=<?= $isi_ind ?>" class="btn btn-primary btn-sm">✉ Kirim ke Email Pembimbing</a>
            <button type="button" class="btn btn-outline btn-sm" style="background:#fff;" onclick="salinAkun('<?= e($akun_industri_baru['email']) ?>', '<?= e($akun_industri_baru['password']) ?>')">📋 Salin Akun</button>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-left">
            <input type="text" id="searchMhs" onkeyup="filterTable('searchMhs','tblMhs')" class="input-control" placeholder="🔍 Cari NIM, nama, atau email kampus..." style="min-width:280px;">
        </div>
        <span class="card-subtitle"><strong><?= count($list_mhs) ?> mahasiswa terdaftar</strong> (Prodi <?= e($prodi_admin) ?>)</span>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="tblMhs">
            <thead>
                <tr>
                    <th>MAHASISWA</th>
                    <th>EMAIL KAMPUS (USERNAME)</th>
                    <th>PASSWORD</th>
                    <th>STATUS PENEMPATAN</th>
                    <th>DISTRIBUSI AKUN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_mhs)): ?>
                    <?php foreach ($list_mhs as $m): 
                        $subj = rawurlencode("Akun Login SIMPKL PNJ - " . $m['nama_lengkap']);
                        $body = rawurlencode(
                            "Halo " . $m['nama_lengkap'] . " (" . $m['nim'] . "),\n\n" .
                            "Berikut adalah akun SIMPKL PNJ Anda:\n" .
                            "Email Kampus : " . $m['email'] . "\n" .
                            "Password     : " . $m['password'] . "\n\n" .
                            "Admin PKL " . $prodi_admin
                        );
                    ?>
                    <tr>
                        <td>
                            <div class="mhs-name"><?= e($m['nama_lengkap']) ?></div>
                            <div class="mhs-nim"><?= e($m['nim']) ?> • <?= e($m['prodi_jurusan']) ?> (<?= e($m['periode'] ?? $periode_nama) ?>)</div>
                        </td>
                        <td><strong><?= e($m['email']) ?></strong></td>
                        <td><code style="background:#f1f5f9;padding:3px 8px;border-radius:6px;font-weight:700;"><?= e($m['password']) ?></code></td>
                        <td>
                            <?php if (!empty($m['pengajuan_id'])): ?>
                                <div style="font-weight:600;font-size:13px;">Pengajuan #<?= (int)$m['pengajuan_id'] ?></div>
                                <span class="badge badge-success">• Terdaftar PKL</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">• Belum Mengajukan</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                <a href="mailto:<?= e($m['email']) ?>?subject=<?= $subj ?>&body=<?= $body ?>" class="btn btn-soft btn-sm">✉ Email</a>
                                <button type="button" class="btn btn-outline btn-sm" onclick="salinAkun('<?= e($m['email']) ?>', '<?= e($m['password']) ?>')">Salin</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:#64748b;">Belum ada mahasiswa semester 7 yang di-input untuk prodi <?= e($prodi_admin) ?>.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- CARD PEMBUATAN AKUN DOSPEM INDUSTRI DARI PENGAJUAN MAHASISWA -->
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <div>
            <div class="card-title">Pengajuan Akun Pembimbing Industri (Dospem Industri)</div>
            <div class="card-subtitle">Data pembimbing industri yang diajukan mahasiswa pada formulir pengajuan PKL.</div>
        </div>
        <span class="badge badge-info"><?= count($list_industri) ?> pembimbing industri</span>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>PEMBIMBING & PERUSAHAAN</th>
                    <th>EMAIL LOGIN</th>
                    <th>MAHASISWA BINAAN</th>
                    <th>STATUS AKUN</th>
                    <th>AKSI ADMIN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_industri)): ?>
                    <?php foreach ($list_industri as $ind): ?>
                    <tr>
                        <td>
                            <div class="mhs-name"><?= e($ind['kontak_person']) ?></div>
                            <div class="mhs-nim"><?= e($ind['nama_perusahaan']) ?> • <?= e($ind['no_hp_kontak'] ?: '-') ?></div>
                        </td>
                        <td>
                            <strong><?= e($ind['email_kontak']) ?></strong>
                            <?php if (!empty($ind['password_akun'])): ?>
                                <div class="mhs-nim">Pass: <code><?= e($ind['password_akun']) ?></code></div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12.5px;color:#334155;">
                            <?= e($ind['daftar_mahasiswa'] ?: '-') ?>
                        </td>
                        <td>
                            <?php if ($ind['status_akun'] === 'aktif'): ?>
                                <span class="badge badge-success">• Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-warning">• Menunggu Akun</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($ind['status_akun'] !== 'aktif'): ?>
                                <form method="POST" action="" style="display:flex;gap:6px;align-items:center;">
                                    <input type="hidden" name="perusahaan_id" value="<?= (int)$ind['perusahaan_id'] ?>">
                                    <input type="text" name="password_industri" value="pkl12345" class="input-control" style="width:95px;padding:4px 8px;font-size:12px;" title="Password awal">
                                    <button type="submit" name="buat_akun_industri" class="btn btn-primary btn-sm">✓ Buatin Akun</button>
                                </form>
                            <?php else: 
                                $subj_i = rawurlencode("Akun Pembimbing Industri SIMPKL PNJ - " . $ind['nama_perusahaan']);
                                $body_i = rawurlencode(
                                    "Yth. Bapak/Ibu " . $ind['kontak_person'] . ",\n\n" .
                                    "Akun Pembimbing Industri SIMPKL PNJ Anda:\n" .
                                    "Email    : " . $ind['email_kontak'] . "\n" .
                                    "Password : " . ($ind['password_akun'] ?? 'pkl12345') . "\n\n" .
                                    "Admin PKL PNJ"
                                );
                            ?>
                                <div style="display:flex;gap:6px;">
                                    <a href="mailto:<?= e($ind['email_kontak']) ?>?subject=<?= $subj_i ?>&body=<?= $body_i ?>" class="btn btn-soft btn-sm">✉ Email</a>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="salinAkun('<?= e($ind['email_kontak']) ?>', '<?= e($ind['password_akun'] ?? 'pkl12345') ?>')">Salin</button>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:#64748b;">Belum ada data pembimbing industri yang diajukan mahasiswa.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH MAHASISWA SEMESTER 7 -->
<div class="modal-backdrop" id="modalTambahMhs">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">ADMIN • <?= e(strtoupper($prodi_admin)) ?></div>
                <h3>Input Mahasiswa Semester 7</h3>
                <p class="card-subtitle">Mahasiswa yang di-input akan langsung memiliki akses login ke SIMPKL.</p>
            </div>
            <button onclick="closeModal('modalTambahMhs')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <div class="form-grid-2">
                <div class="form-group">
                    <label>NIM Mahasiswa</label>
                    <input type="text" name="nim" class="input-control" placeholder="Contoh: 2307411025" required>
                </div>
                <div class="form-group">
                    <label>Program Studi (Otomatis)</label>
                    <input type="text" class="input-control" value="<?= e($prodi_admin) ?>" readonly style="background:#f8fafc;color:#475569;">
                </div>
            </div>
            <div class="form-group">
                <label>Nama Lengkap Mahasiswa</label>
                <input type="text" name="nama" class="input-control" placeholder="Contoh: Farhan Ramadhan" required>
            </div>
            <div class="form-group">
                <label>Email Kampus Mahasiswa (Username Login)</label>
                <input type="email" name="email" class="input-control" placeholder="nama.mahasiswa@stu.pnj.ac.id" required>
            </div>
            <div class="form-group">
                <label>Password Awal (Otomatis ter-generate, bisa diubah)</label>
                <input type="text" name="password" class="input-control" value="<?= e($password_default_gen) ?>" required>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalTambahMhs')">Batal</button>
                <button type="submit" name="tambah_mahasiswa" class="btn btn-primary">✓ Simpan & Buat Akun</button>
            </div>
        </form>
    </div>
</div>

<script>
function salinAkun(email, password) {
    const teks = "Akun Login SIMPKL PNJ\nEmail: " + email + "\nPassword: " + password;
    navigator.clipboard.writeText(teks).then(function() {
        alert("Kredensial akun berhasil disalin ke clipboard:\n\n" + teks);
    });
}
</script>

<?php include '../includes/layout_bottom.php'; ?>