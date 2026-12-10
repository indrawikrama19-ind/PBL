<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli|false $conn */
cek_login('dosen_pembimbing');
$page_title = "Nilai & Laporan";

$user = $_SESSION['user'];
$uid = (int)($user['user_id'] ?? $user['id'] ?? 0);
$dospem_id = (int)($user['dospem_id'] ?? 0);
if ($dospem_id <= 0 && $uid > 0) {
    $q_dsn = mysqli_query($conn, "SELECT dospem_id FROM dosen_pembimbing WHERE user_id = $uid LIMIT 1");
    if ($q_dsn && ($dsn = mysqli_fetch_assoc($q_dsn))) {
        $dospem_id = (int)$dsn['dospem_id'];
    }
}
$where_dospem = ($dospem_id > 0) ? "p.dospem_id = $dospem_id" : "1=0";
$notif = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_nilai_dospem'])) {
    $pengajuan_id = (int)($_POST['mahasiswa_id'] ?? 0);
    $nilai_dospem = (float)($_POST['nilai_dospem'] ?? 0);
    $catatan = trim($_POST['catatan_dospem'] ?? '');

    if ($db_connected && $pengajuan_id > 0) {
        $q_cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM logbook_bimbingan WHERE pengajuan_id = $pengajuan_id AND status_verifikasi = 'disetujui_dospem'");
        $jml_bimb = (int)(mysqli_fetch_assoc($q_cek)['total'] ?? 0);

        if ($jml_bimb < 8) {
            $error = "Penilaian ditolak! Mahasiswa baru melaksanakan $jml_bimb dari minimal 8 kali bimbingan yang disetujui.";
        } elseif ($nilai_dospem < 0 || $nilai_dospem > 100) {
            $error = "Nilai harus berada di rentang 0 sampai 100.";
        } else {
            $q_ind = mysqli_query($conn, "SELECT nilai_id, nilai_instansi FROM penilaian_pkl WHERE pengajuan_id = $pengajuan_id LIMIT 1");
            $row_ind = $q_ind ? mysqli_fetch_assoc($q_ind) : null;
            $n_ind = ($row_ind && $row_ind['nilai_instansi'] !== null) ? (float)$row_ind['nilai_instansi'] : null;

            $nilai_akhir = ($n_ind !== null) ? round(($n_ind * 0.6) + ($nilai_dospem * 0.4), 2) : null;
            $grade = null;
            if ($nilai_akhir !== null) {
                if ($nilai_akhir >= 85) $grade = 'A';
                elseif ($nilai_akhir >= 80) $grade = 'A-';
                elseif ($nilai_akhir >= 75) $grade = 'B+';
                elseif ($nilai_akhir >= 70) $grade = 'B';
                elseif ($nilai_akhir >= 65) $grade = 'B-';
                elseif ($nilai_akhir >= 60) $grade = 'C+';
                elseif ($nilai_akhir >= 55) $grade = 'C';
                else $grade = 'D';
            }

            if ($row_ind) {
                $id_pn = (int)$row_ind['nilai_id'];
                $stmt = mysqli_prepare($conn, "UPDATE penilaian_pkl SET nilai_dospem = ?, nilai_akhir = ?, grade = ? WHERE nilai_id = ?");
                mysqli_stmt_bind_param($stmt, "ddsi", $nilai_dospem, $nilai_akhir, $grade, $id_pn);
                mysqli_stmt_execute($stmt);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO penilaian_pkl (pengajuan_id, nilai_dospem, nilai_akhir, grade) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "idds", $pengajuan_id, $nilai_dospem, $nilai_akhir, $grade);
                mysqli_stmt_execute($stmt);
            }

            if ($catatan !== '') {
                $stmt_lap = mysqli_prepare($conn, "UPDATE laporan_akhir SET catatan_dospem = ? WHERE pengajuan_id = ?");
                mysqli_stmt_bind_param($stmt_lap, "si", $catatan, $pengajuan_id);
                mysqli_stmt_execute($stmt_lap);
            }

            $notif = "Nilai Dosen Pembimbing berhasil disimpan!";
        }
    }
}

$res_pt = mysqli_query($conn, "SELECT nama_perusahaan FROM perusahaan ORDER BY perusahaan_id ASC LIMIT 1");
$pt = $res_pt ? mysqli_fetch_assoc($res_pt) : null;
$nama_pt_default = $pt['nama_perusahaan'] ?? 'Mitra Industri PKL';

$list_nilai = [];
$q = mysqli_query($conn, "
    SELECT p.pengajuan_id AS mhs_id, p.nim, p.nama_lengkap AS nama,
           pn.nilai_instansi AS nilai_industri, pn.nilai_dospem, pn.nilai_akhir, pn.grade,
           la.catatan_dospem,
           (SELECT COUNT(*) FROM logbook_bimbingan b WHERE b.pengajuan_id = p.pengajuan_id AND b.status_verifikasi = 'disetujui_dospem') AS jml_bimb
    FROM pengajuan_pkl p
    LEFT JOIN penilaian_pkl pn ON pn.pengajuan_id = p.pengajuan_id
    LEFT JOIN laporan_akhir la ON la.pengajuan_id = p.pengajuan_id
    WHERE $where_dospem
    ORDER BY p.nama_lengkap ASC
");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $list_nilai[] = $r;
    }
}

include '../includes/layout_top.php';
?>

<div class="page-header">
    <div>
        <h1>Nilai dan Laporan</h1>
        <p>Rekap nilai akhir (60% Pembimbing Industri + 40% Dosen Pembimbing). Form nilai terbuka otomatis setelah <strong>8x bimbingan</strong> disetujui.</p>
    </div>
    <button type="button" class="btn btn-primary" id="inputScoreButton">
        <span>✎</span> Input Nilai (VS 2022)
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($notif): ?>
    <div class="alert alert-success"><?= e($notif) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>NIM dan MAHASISWA</th>
                    <th>SYARAT BIMBINGAN</th>
                    <th>NILAI INDUSTRI (60%)</th>
                    <th>NILAI DOSPEM (40%)</th>
                    <th>NILAI AKHIR</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_nilai)): ?>
                    <?php
                    foreach ($list_nilai as $row):
                        $bimb = (int)$row['jml_bimb'];
                        $bisa_nilai = $bimb >= 8;
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($row['nama']) ?></strong>
                            <div class="mhs-nim"><?= e($row['nim']) ?> • <?= e($nama_pt_default) ?></div>
                        </td>
                        <td>
                            <?php if ($bisa_nilai): ?>
                                <span class="badge badge-success">✓ <?= $bimb ?> / 8 Kali</span>
                            <?php else: ?>
                                <span class="badge badge-warning">🔒 <?= $bimb ?> / 8 Kali</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['nilai_industri'] !== null ? number_format((float)$row['nilai_industri'], 1) : '<span class="card-subtitle">Belum ada</span>' ?></td>
                        <td><?= $row['nilai_dospem'] !== null ? '<strong>' . number_format((float)$row['nilai_dospem'], 1) . '</strong>' : '<span class="card-subtitle">Belum dinilai</span>' ?></td>
                        <td>
                            <?php if ($row['nilai_akhir'] !== null): ?>
                                <strong><?= number_format((float)$row['nilai_akhir'], 1) ?> (<?= e($row['grade']) ?>)</strong>
                            <?php else: ?>
                                <span class="card-subtitle">Menunggu lengkap</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($bisa_nilai): ?>
                                <button type="button" class="btn btn-primary btn-sm"
                                    onclick='bukaModalNilai(<?= (int)$row["mhs_id"] ?>, <?= json_encode($row["nama"]) ?>, <?= json_encode($row["nilai_dospem"] ?? "") ?>, <?= json_encode($row["catatan_dospem"] ?? "") ?>)'>
                                    ⭐ Input Nilai
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline btn-sm" disabled title="Minimal 8x bimbingan disetujui">
                                    🔒 Terkunci (Min. 8x)
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada data mahasiswa bimbingan Anda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="modalNilaiDospem">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="stat-label">PENILAIAN DOSEN PEMBIMBING (BOBOT 40%)</div>
                <h3 id="nilaiNamaMhs">Input Nilai Mahasiswa</h3>
            </div>
            <button onclick="closeModal('modalNilaiDospem')" style="background:none;border:none;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="mahasiswa_id" id="inputNilaiMhsId">
            <div class="form-group">
                <label>Nilai Bimbingan dan Laporan Akhir (0 - 100)</label>
                <input type="number" step="0.01" min="0" max="100" name="nilai_dospem" id="inputNilaiAngka" class="input-control" placeholder="Contoh: 88.5" required>
            </div>
            <div class="form-group">
                <label>Catatan Evaluasi / Sidang PKL</label>
                <textarea name="catatan_dospem" id="inputCatatanNilai" class="textarea-control" placeholder="Catatan evaluasi laporan PKL mahasiswa..."></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalNilaiDospem')">Batal</button>
                <button type="submit" name="simpan_nilai_dospem" class="btn btn-primary">✓ Simpan Nilai</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalNilai(mhsId, nama, nilai, catatan) {
    document.getElementById('inputNilaiMhsId').value = mhsId;
    document.getElementById('nilaiNamaMhs').textContent = nama;
    document.getElementById('inputNilaiAngka').value = nilai;
    document.getElementById('inputCatatanNilai').value = catatan;
    openModal('modalNilaiDospem');
}
document.getElementById("inputScoreButton").addEventListener("click", function () {
    const btn = this;
    const teksAsli = btn.innerHTML;

    btn.innerHTML = '<span>⏳</span> Membuka VS 2022...';
    btn.disabled = true;

    fetch("../../buka_vs.php")
        .then(response => response.text())
        .then(data => {
            console.log(data);
            setTimeout(() => {
                btn.innerHTML = teksAsli;
                btn.disabled = false;
            }, 3000);
        })
        .catch(error => {
            alert("Gagal menjalankan perintah buka VS 2022.");
            btn.innerHTML = teksAsli;
            btn.disabled = false;
        });
});
</script>

<?php include '../includes/layout_bottom.php'; ?>