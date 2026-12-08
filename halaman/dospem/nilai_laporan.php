<?php
require_once '../../koneksi/koneksi.php';
/** @var mysqli $conn */
cek_login('dospem');
$page_title = "Nilai & Laporan";

$user = $_SESSION['user'];
$nama_dospem = trim($user['nama'] ?? '');
$periode_id = (int)($user['periode_id'] ?? 1);
$dospem_esc = mysqli_real_escape_string($conn, $nama_dospem);
$notif = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_nilai_dospem'])) {
    $mhs_id = (int)($_POST['mahasiswa_id'] ?? 0);
    $nilai_dospem = (float)($_POST['nilai_dospem'] ?? 0);
    $catatan = trim($_POST['catatan_dospem'] ?? '');

    if ($db_connected && $mhs_id > 0) {
        $q_cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM bimbingan WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id AND tujuan_pembimbing = 'dospem' AND status IN ('disetujui','selesai')");
        $jml_bimb = (int)(mysqli_fetch_assoc($q_cek)['total'] ?? 0);

        if ($jml_bimb < 8) {
            $error = "Penilaian ditolak! Mahasiswa baru melaksanakan $jml_bimb dari minimal 8 kali bimbingan yang disetujui.";
        } elseif ($nilai_dospem < 0 || $nilai_dospem > 100) {
            $error = "Nilai harus berada di rentang 0 sampai 100.";
        } else {
            $q_ind = mysqli_query($conn, "SELECT id, nilai_industri FROM penilaian WHERE mahasiswa_id = $mhs_id AND periode_id = $periode_id LIMIT 1");
            $row_ind = $q_ind ? mysqli_fetch_assoc($q_ind) : null;
            $n_ind = ($row_ind && $row_ind['nilai_industri'] !== null) ? (float)$row_ind['nilai_industri'] : null;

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
                $id_pn = (int)$row_ind['id'];
                $stmt = mysqli_prepare($conn, "UPDATE penilaian SET nilai_dospem = ?, nilai_akhir = ?, grade = ?, catatan_dospem = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ddssi", $nilai_dospem, $nilai_akhir, $grade, $catatan, $id_pn);
                mysqli_stmt_execute($stmt);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO penilaian (mahasiswa_id, periode_id, nilai_dospem, nilai_akhir, grade, catatan_dospem) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiddss", $mhs_id, $periode_id, $nilai_dospem, $nilai_akhir, $grade, $catatan);
                mysqli_stmt_execute($stmt);
            }
            $notif = "Nilai Dosen Pembimbing berhasil disimpan!";
        }
    }
}

$list_nilai = [];
$q = mysqli_query($conn, "
    SELECT u.id AS mhs_id, u.nim, u.nama, p.nama_perusahaan,
           pn.nilai_industri, pn.nilai_dospem, pn.nilai_akhir, pn.grade, pn.catatan_dospem,
           (SELECT COUNT(*) FROM bimbingan b WHERE b.mahasiswa_id = u.id AND b.periode_id = $periode_id AND b.tujuan_pembimbing = 'dospem' AND b.status IN ('disetujui','selesai')) AS jml_bimb
    FROM penempatan p
    JOIN users u ON p.mahasiswa_id = u.id
    LEFT JOIN penilaian pn ON pn.mahasiswa_id = u.id AND pn.periode_id = $periode_id
    WHERE p.periode_id = $periode_id AND p.nama_dospem = '$dospem_esc'
    ORDER BY u.nama ASC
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
                            <div class="mhs-nim"><?= e($row['nim']) ?> • <?= e($row['nama_perusahaan']) ?></div>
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
</script>

<?php include '../includes/layout_bottom.php'; ?>