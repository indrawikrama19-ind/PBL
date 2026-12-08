<?php
require_once '../koneksi/koneksi.php';
/** @var mysqli|false $conn */
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($db_connected) {
        $stmt = mysqli_prepare($conn, "SELECT u.*, p.nama_periode, p.gelombang FROM users u LEFT JOIN periode p ON u.periode_id = p.id WHERE u.email = ? AND u.password = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        if ($user) {
            $parts = explode(' ', trim($user['nama']));
            $user['inisial'] = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
            $user['jabatan'] = ($user['role'] === 'admin' && !empty($user['prodi']))
                ? 'Admin • ' . $user['prodi']
                : ($user['role'] === 'dospem' ? 'Dosen Pembimbing' : ucfirst($user['role']));
            $_SESSION['user'] = $user;
            if ($user['role'] === 'mahasiswa') {
                header("Location: mahasiswa/dashboard_mahasiswa.php");
            } elseif ($user['role'] === 'admin') {
                header("Location: admin/dashboard_admin.php");
            } elseif ($user['role'] === 'dospem') {
                header("Location: dospem/dashboard_dospem.php");
            } else {
                header("Location: " . $user['role'] . "/ringkasan.php");
            }
            exit;
        } else {
            $error = "Email atau password tidak sesuai.";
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
                    <input type="email" id="emailInput" name="email" class="auth-input" placeholder="Email Kampus" value="surya.wijaya@pnj.ac.id" required>
                </div>

                <div class="auth-input-group">
                    <input type="password" id="passwordInput" name="password" class="auth-input" placeholder="Password" value="123456" required>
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
                <strong>Klik untuk isi otomatis akun demo (Password: 123456):</strong>
                <div class="demo-pill-row">
                    <button type="button" class="demo-pill" onclick="fillDemo('admin.ti@pnj.ac.id','123456')">Admin TI</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('admin.tmj@pnj.ac.id','123456')">Admin TMJ</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('raka.pratama@mhs.ac.id','123456')">Mahasiswa (Raka)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('surya.wijaya@pnj.ac.id','123456')">Dospem (Pak Surya)</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../style/app.js"></script>
</body>
</html>