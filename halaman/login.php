<?php
require_once '../koneksi/koneksi.php';
/** @var mysqli|false $conn */
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($db_connected) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE (email = ? OR username = ?) AND password = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "sss", $email, $email, $password);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);

        if ($user) {
            $uid = (int)$user['user_id'];
            $role = $user['role'];

            $user['id'] = $uid;
            $user['nama'] = $user['username'];
            $user['prodi'] = '';
            $user['nim'] = '';
            $user['periode'] = '2026/2027 Ganjil';
            $user['mahasiswa_id'] = null;
            $user['pengajuan_id'] = null;
            $user['admin_jurusan'] = null;
            $user['dospem_id'] = null;
            $user['perusahaan_id'] = null;
            $user['nama_perusahaan'] = '';

            if ($role === 'mahasiswa') {
                $q_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE user_id = $uid LIMIT 1");
                if ($q_mhs && ($mhs = mysqli_fetch_assoc($q_mhs))) {
                    $user['mahasiswa_id'] = (int)$mhs['mahasiswa_id'];
                    $user['nama'] = $mhs['nama_lengkap'];
                    $user['nim'] = $mhs['nim'];
                    $user['prodi'] = $mhs['prodi_jurusan'] ?? '';
                    $user['periode'] = $mhs['periode'] ?? '2026/2027 Ganjil';
                    $user['angkatan'] = $mhs['angkatan'] ?? '';
                    $user['no_hp'] = $mhs['no_hp'] ?? '';
                    $user['alamat'] = $mhs['alamat'] ?? '';
                }
                $q_pgj = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE user_id = $uid ORDER BY pengajuan_id DESC LIMIT 1");
                if ($q_pgj && ($pgj = mysqli_fetch_assoc($q_pgj))) {
                    $user['pengajuan_id'] = (int)$pgj['pengajuan_id'];
                }
            } elseif ($role === 'admin') {
                $q_adm = mysqli_query($conn, "SELECT * FROM admin WHERE user_id = $uid LIMIT 1");
                if ($q_adm && ($adm = mysqli_fetch_assoc($q_adm))) {
                    $user['admin_id'] = (int)$adm['admin_id'];
                    $user['nama'] = $adm['nama_admin'];
                    $user['admin_jurusan'] = $adm['admin_jurusan'];
                    $user['prodi'] = $adm['admin_jurusan'];
                }
            } elseif ($role === 'dosen_pembimbing') {
                $q_dsn = mysqli_query($conn, "SELECT * FROM dosen_pembimbing WHERE user_id = $uid LIMIT 1");
                if ($q_dsn && ($dsn = mysqli_fetch_assoc($q_dsn))) {
                    $user['dospem_id'] = (int)$dsn['dospem_id'];
                    $user['nama'] = $dsn['nama_dosen'];
                }
            } elseif ($role === 'dospem_industri') {
                $q_ind = mysqli_query($conn, "SELECT * FROM perusahaan WHERE user_id = $uid LIMIT 1");
                if ($q_ind && ($ind = mysqli_fetch_assoc($q_ind))) {
                    $user['perusahaan_id'] = (int)$ind['perusahaan_id'];
                    $user['nama'] = $ind['kontak_person'] ?: $user['username'];
                    $user['nama_perusahaan'] = $ind['nama_perusahaan'] ?? '';
                    $user['alamat_perusahaan'] = $ind['alamat_perusahaan'] ?? '';
                    $user['no_hp_kontak'] = $ind['no_hp_kontak'] ?? '';
                }
            } elseif ($role === 'panitia') {
                $q_pan = mysqli_query($conn, "SELECT * FROM panitia WHERE user_id = $uid LIMIT 1");
                if ($q_pan && ($pan = mysqli_fetch_assoc($q_pan))) {
                    $user['nama'] = $pan['nama_panitia'];
                }
            } elseif ($role === 'kps') {
                $q_kps = mysqli_query($conn, "SELECT * FROM kps WHERE user_id = $uid LIMIT 1");
                if ($q_kps && ($kps = mysqli_fetch_assoc($q_kps))) {
                    $user['nama'] = $kps['nama_kps'];
                }
            }

            $parts = explode(' ', trim($user['nama']));
            $user['inisial'] = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
            $user['jabatan'] = ($role === 'admin' && !empty($user['admin_jurusan']))
                ? 'Admin • ' . $user['admin_jurusan']
                : ($role === 'dosen_pembimbing' ? 'Dosen Pembimbing'
                : ($role === 'dospem_industri' ? 'Pembimbing Industri' : ucfirst($role)));

            $_SESSION['user'] = $user;

            if ($role === 'mahasiswa') {
                header("Location: mahasiswa/dashboard_mahasiswa.php");
            } elseif ($role === 'admin') {
                header("Location: admin/dashboard_admin.php");
            } elseif ($role === 'dosen_pembimbing') {
                header("Location: dospem/dashboard_dospem.php");
            } elseif ($role === 'dospem_industri') {
                header("Location: dospem_industri/dashboard_dospem_industri.php");
            } elseif ($role === 'kps') {
                header("Location: kps/dashboard_kps.php");
            } else {
                header("Location: " . $role . "/ringkasan.php");
            }
            exit;
        } else {
            $error = "Email/username atau password tidak sesuai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIMPKL Politeknik Negeri Jakarta</title>
    <link rel="stylesheet" href="../style/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-left">
        <div>
            <div class="auth-badge">WELCOME TO PKL SYSTEM</div>
            <h1>Start Your<br>Internship Journey</h1>
            <p class="lead">A centralized platform to manage internship applications, approvals, monitoring, and reporting.</p>
            <div class="auth-tagline">One System. Every PKL Process.</div>
        </div>

        <div class="auth-campus-brand">
            <div class="pnj-crest">PNJ</div>
            <div>
                <div style="font-weight:800;font-size:15px;letter-spacing:0.5px;">POLITEKNIK NEGERI JAKARTA</div>
                <div style="font-size:12px;opacity:0.85;">Sistem Informasi Manajemen Praktik Kerja Lapangan</div>
            </div>
        </div>
    </div>

    <div class="auth-right">
        <div class="auth-card">
            <h2>Welcome Back!</h2>
            <p class="subtitle">Sign in to continue to your PKL dashboard.</p>

            <?php if ($error): ?>
                <div class="alert alert-warning" style="text-align:left;font-size:12.5px;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="auth-input-group">
                    <input type="text" id="emailInput" name="email" class="auth-input" placeholder="Email atau Username" value="andi.pratama@example.com" required>
                </div>

                <div class="auth-input-group">
                    <input type="password" id="passwordInput" name="password" class="auth-input" placeholder="Password" value="pkl12345" required>
                    <button type="button" class="toggle-eye" onclick="togglePassword()" title="Lihat Password">👁</button>
                </div>

                <div class="auth-options">
                    <label>
                        <input type="checkbox" name="remember" checked>
                        <span>Remember me</span>
                    </label>
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-auth">Login</button>
            </form>

            <div class="demo-accounts">
                <strong>Klik untuk isi otomatis akun demo (Password: pkl12345):</strong>
                <div class="demo-pill-row">
                    <button type="button" class="demo-pill" onclick="fillDemo('maya.anggraini@kampus.ac.id','pkl12345')">Admin TI (Maya)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('larasati.putri@kampus.ac.id','pkl12345')">Admin TMJ (Larasati)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('andi.pratama@example.com','pkl12345')">Mahasiswa (Andi)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('budi.santoso@kampus.ac.id','pkl12345')">Dospem (Pak Budi)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('rudi.hartono@industri.com','pkl12345')">Industri (Pak Rudi)</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../style/app.js"></script>
</body>
</html>