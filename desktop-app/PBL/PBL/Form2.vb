Imports System.Drawing.Drawing2D
Imports System.Globalization
Imports System.Diagnostics
Imports MySql.Data.MySqlClient
Imports Newtonsoft.Json.Linq

Public Class Form2

    Private isLoaded As Boolean = False

    Private Sub Form2_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        isLoaded = True
        ArrangeLayout()
        LoadMahasiswa()
    End Sub

    Private Sub LoadMahasiswa()
        Dim kon As New koneksi()
        Using conn As MySqlConnection = kon.GetConn()
            Try
                conn.Open()
                Dim sql As String = "SELECT p.pengajuan_id, CONCAT(p.nim, ' - ', p.nama_lengkap) AS label_mhs " &
                                        "FROM pengajuan_pkl p " &
                                        "LEFT JOIN dosen_pembimbing dp ON p.dospem_id = dp.dospem_id " &
                                        "WHERE (SELECT COUNT(*) FROM logbook_bimbingan lb WHERE lb.pengajuan_id = p.pengajuan_id) >= 8 " &
                                        "AND EXISTS (SELECT 1 FROM laporan_akhir la WHERE la.pengajuan_id = p.pengajuan_id AND la.laporan_url IS NOT NULL AND TRIM(la.laporan_url) <> '') "

                If GlobalVar.CurrentRole = "dosen_pembimbing" AndAlso GlobalVar.CurrentUserId > 0 Then
                    sql &= "AND (dp.user_id = @uid OR p.dospem_id IS NULL) "
                End If
                sql &= "ORDER BY p.nim ASC"

                Using cmd As New MySqlCommand(sql, conn)
                    If GlobalVar.CurrentRole = "dosen_pembimbing" AndAlso GlobalVar.CurrentUserId > 0 Then
                        cmd.Parameters.AddWithValue("@uid", GlobalVar.CurrentUserId)
                    End If

                    Dim dt As New DataTable()
                    Using da As New MySqlDataAdapter(cmd)
                        da.Fill(dt)
                    End Using

                    ComboBox1.DataSource = dt
                    ComboBox1.DisplayMember = "label_mhs"
                    ComboBox1.ValueMember = "pengajuan_id"

                    If dt.Rows.Count = 0 Then
                        MessageBox.Show("Belum ada mahasiswa bimbingan Anda yang memenuhi syarat penilaian (minimal 8x bimbingan dan sudah upload laporan akhir).",
                                            "Informasi", MessageBoxButtons.OK, MessageBoxIcon.Information)
                    End If
                End Using
            Catch ex As Exception
                MessageBox.Show("Gagal memuat data mahasiswa: " & ex.Message, "Error Database", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End Using
    End Sub

    Private Function AmbilNilaiIndustriDariDB(pengajuanId As Integer) As Double
        Dim kon As New koneksi()
        Using conn As MySqlConnection = kon.GetConn()
            conn.Open()
            Dim sql As String = "SELECT nilai_instansi FROM penilaian_pkl WHERE pengajuan_id = @pid LIMIT 1"
            Using cmd As New MySqlCommand(sql, conn)
                cmd.Parameters.AddWithValue("@pid", pengajuanId)
                Dim res As Object = cmd.ExecuteScalar()
                If res IsNot Nothing AndAlso Not IsDBNull(res) Then
                    Return Convert.ToDouble(res)
                End If
            End Using
        End Using
        Return -1
    End Function

    Private Function JalankanFuzzyPython(nilaiInd As Double, nilaiPnj As Double) As (SkorAkhir As Double, Grade As String)
        Dim scriptPath As String = IO.Path.Combine(Application.StartupPath, "fuzzy_mamdani.py")
        If Not IO.File.Exists(scriptPath) Then
            scriptPath = IO.Path.GetFullPath(IO.Path.Combine(Application.StartupPath, "..\..\..\fuzzy_mamdani.py"))
        End If

        Dim argInd As String = nilaiInd.ToString("0.##", CultureInfo.InvariantCulture)
        Dim argPnj As String = nilaiPnj.ToString("0.##", CultureInfo.InvariantCulture)

        Dim psi As New ProcessStartInfo()
        psi.FileName = "python"
        psi.Arguments = $"""{scriptPath}"" {argInd} {argPnj}"
        psi.UseShellExecute = False
        psi.RedirectStandardOutput = True
        psi.RedirectStandardError = True
        psi.CreateNoWindow = True

        Using proc As Process = Process.Start(psi)
            Dim output As String = proc.StandardOutput.ReadToEnd().Trim()
            Dim errOut As String = proc.StandardError.ReadToEnd().Trim()
            proc.WaitForExit()

            If proc.ExitCode <> 0 OrElse String.IsNullOrEmpty(output) Then
                Throw New Exception("Gagal menjalankan fuzzy_mamdani.py: " & errOut)
            End If

            Dim jsonObj As JObject = JObject.Parse(output)
            Dim skor As Double = jsonObj("skor_akhir").Value(Of Double)()
            Dim grd As String = jsonObj("grade").Value(Of String)()
            Return (skor, grd)
        End Using
    End Function

    Private Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click
        If ComboBox1.SelectedValue Is Nothing Then
            MessageBox.Show("Tidak ada mahasiswa yang memenuhi syarat untuk dinilai!", "Peringatan", MessageBoxButtons.OK, MessageBoxIcon.Warning)
            Return
        End If

        Dim pengajuanId As Integer = Convert.ToInt32(ComboBox1.SelectedValue)
        Dim totalPnj As Double = CDbl(NumericUpDown1.Value + NumericUpDown2.Value + NumericUpDown3.Value +
                                          NumericUpDown4.Value + NumericUpDown5.Value + NumericUpDown6.Value +
                                          NumericUpDown7.Value + NumericUpDown8.Value + NumericUpDown9.Value)

        ' Jika input > 100 (misal 9 indikator masing-masing 0-100), normalisasi ke skala 0-100
        Dim nilaiDospem As Double = If(totalPnj > 100, Math.Round(totalPnj / 9.0, 2), Math.Round(totalPnj, 2))

        Try
            Dim nilaiInd As Double = AmbilNilaiIndustriDariDB(pengajuanId)
            Dim kon As New koneksi()

            Using conn As MySqlConnection = kon.GetConn()
                conn.Open()
                Dim cekSql As String = "SELECT COUNT(*) FROM penilaian_pkl WHERE pengajuan_id = @pid"
                Dim adaData As Boolean = False
                Using cmdCek As New MySqlCommand(cekSql, conn)
                    cmdCek.Parameters.AddWithValue("@pid", pengajuanId)
                    adaData = Convert.ToInt32(cmdCek.ExecuteScalar()) > 0
                End Using

                ' Jika industri belum menilai, tetap simpan nilai_dospem dulu tanpa hitung Fuzzy
                If nilaiInd < 0 Then
                    Dim sqlDospemOnly As String
                    If adaData Then
                        sqlDospemOnly = "UPDATE penilaian_pkl SET nilai_dospem = @pnj WHERE pengajuan_id = @pid"
                    Else
                        sqlDospemOnly = "INSERT INTO penilaian_pkl (pengajuan_id, nilai_dospem) VALUES (@pid, @pnj)"
                    End If

                    Using cmdSave As New MySqlCommand(sqlDospemOnly, conn)
                        cmdSave.Parameters.AddWithValue("@pid", pengajuanId)
                        cmdSave.Parameters.AddWithValue("@pnj", nilaiDospem)
                        cmdSave.ExecuteNonQuery()
                    End Using

                    MessageBox.Show($"Nilai Dosen Pembimbing ({nilaiDospem}) berhasil disimpan!{vbCrLf}{vbCrLf}" &
                                        "Catatan: Nilai Akhir & Grade belum dihitung karena Pembimbing Industri belum menginput nilai.",
                                        "Tersimpan (Menunggu Nilai Industri)", MessageBoxButtons.OK, MessageBoxIcon.Information)
                    Return
                End If

                ' Jika nilai industri sudah ada, langsung hitung Fuzzy Mamdani
                Dim hasilFuzzy = JalankanFuzzyPython(nilaiInd, nilaiDospem)

                Dim sqlSave As String
                If adaData Then
                    sqlSave = "UPDATE penilaian_pkl SET nilai_dospem = @pnj, nilai_akhir = @akhir, grade = @grade WHERE pengajuan_id = @pid"
                Else
                    sqlSave = "INSERT INTO penilaian_pkl (pengajuan_id, nilai_instansi, nilai_dospem, nilai_akhir, grade) VALUES (@pid, @ind, @pnj, @akhir, @grade)"
                End If

                Using cmdSave As New MySqlCommand(sqlSave, conn)
                    cmdSave.Parameters.AddWithValue("@pid", pengajuanId)
                    cmdSave.Parameters.AddWithValue("@ind", nilaiInd)
                    cmdSave.Parameters.AddWithValue("@pnj", nilaiDospem)
                    cmdSave.Parameters.AddWithValue("@akhir", hasilFuzzy.SkorAkhir)
                    cmdSave.Parameters.AddWithValue("@grade", hasilFuzzy.Grade)
                    cmdSave.ExecuteNonQuery()
                End Using

                MessageBox.Show($"Penilaian berhasil disimpan ke db_sistem_pkl!{vbCrLf}{vbCrLf}" &
                                    $"Nilai Industri (60%): {nilaiInd}{vbCrLf}" &
                                    $"Nilai Dospem PNJ (40%): {nilaiDospem}{vbCrLf}" &
                                    $"Nilai Akhir (Fuzzy): {hasilFuzzy.SkorAkhir}{vbCrLf}" &
                                    $"Grade: {hasilFuzzy.Grade}",
                                    "Hasil Penilaian PKL", MessageBoxButtons.OK, MessageBoxIcon.Information)
            End Using

        Catch ex As Exception
            MessageBox.Show("Terjadi kesalahan saat memproses penilaian: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub Form2_FormClosed(sender As Object, e As FormClosedEventArgs) Handles MyBase.FormClosed
        Form1.Show()
    End Sub

    Private Sub Form2_Resize(sender As Object, e As EventArgs) Handles MyBase.Resize
        If isLoaded Then ArrangeLayout()
    End Sub

    Private Sub ArrangeLayout()
        Dim w As Integer = Me.ClientSize.Width
        If w <= 0 Then Return

        Dim isMobile As Boolean = (w < 680)
        Dim margin As Integer = If(isMobile, 14, 24)
        Dim contentW As Integer = Math.Min(940, w - (margin * 2))
        Dim startX As Integer = (w - contentW) \ 2

        pnlTop.Location = New Point(0, 0)
        pnlTop.Size = New Size(Math.Max(w, contentW + margin * 2), 62)
        lblPageTitle.Location = New Point(startX, 10)
        lblPageTitle.Text = If(isMobile, "simpkl • Penilaian Dospem (F6)", "simpkl • Penilaian Dosen Pembimbing (F6)")
        lblPageSub.Location = New Point(startX + 2, 38)
        lblPageSub.Text = If(isMobile, "Evaluasi Laporan, Presentasi & Bimbingan", "Evaluasi Laporan, Presentasi, dan Bimbingan PKL — Politeknik Negeri Jakarta")

        GroupBox1.Location = New Point(startX, 74)
        If isMobile Then
            GroupBox1.Size = New Size(contentW, 82)
            Label1.Location = New Point(16, 12)
            ComboBox1.Location = New Point(16, 38)
            ComboBox1.Size = New Size(contentW - 32, 29)
        Else
            GroupBox1.Size = New Size(contentW, 58)
            Label1.Location = New Point(20, 19)
            ComboBox1.Location = New Point(165, 15)
            ComboBox1.Size = New Size(Math.Min(450, contentW - 190), 29)
        End If

        LayoutSectionCard(GroupBox2, lblSec1,
                              {Label2, Label3, Label4},
                              {NumericUpDown1, NumericUpDown2, NumericUpDown3},
                              startX, GroupBox1.Bottom + 12, contentW, isMobile)

        LayoutSectionCard(GroupBox3, lblSec2,
                              {Label7, Label8, Label5, Label6},
                              {NumericUpDown4, NumericUpDown6, NumericUpDown7, NumericUpDown5},
                              startX, GroupBox2.Bottom + 12, contentW, isMobile)

        LayoutSectionCard(GroupBox4, lblSec3,
                              {Label12, Label10},
                              {NumericUpDown9, NumericUpDown8},
                              startX, GroupBox3.Bottom + 12, contentW, isMobile)

        Dim btnY As Integer = GroupBox4.Bottom + 16
        If isMobile Then
            Button1.Location = New Point(startX, btnY)
            Button1.Size = New Size(contentW, 44)
        Else
            Button1.Size = New Size(250, 44)
            Button1.Location = New Point(startX + contentW - 250, btnY)
        End If

        SetRoundedRegion(GroupBox1, 14)
        SetRoundedRegion(GroupBox2, 14)
        SetRoundedRegion(GroupBox3, 14)
        SetRoundedRegion(GroupBox4, 14)
        SetRoundedRegion(Button1, 22)

        GroupBox1.Invalidate()
        GroupBox2.Invalidate()
        GroupBox3.Invalidate()
        GroupBox4.Invalidate()
    End Sub

    Private Sub LayoutSectionCard(card As Panel, header As Label, labels() As Label, inputs() As NumericUpDown, x As Integer, y As Integer, width As Integer, isMobile As Boolean)
        Dim pad As Integer = If(isMobile, 16, 20)
        header.Location = New Point(pad, 12)

        If isMobile Then
            Dim curY As Integer = 42
            Dim itemW As Integer = width - (pad * 2)
            For i As Integer = 0 To labels.Length - 1
                labels(i).MaximumSize = New Size(itemW, 0)
                labels(i).Location = New Point(pad, curY)
                inputs(i).Location = New Point(pad, labels(i).Bottom + 4)
                inputs(i).Size = New Size(itemW, 30)
                curY = inputs(i).Bottom + 10
            Next
            card.Location = New Point(x, y)
            card.Size = New Size(width, curY + 4)
        Else
            Dim gap As Integer = 24
            Dim colW As Integer = (width - (pad * 2) - gap) \ 2
            Dim rows As Integer = CInt(Math.Ceiling(labels.Length / 2.0))
            For i As Integer = 0 To labels.Length - 1
                Dim col As Integer = i Mod 2
                Dim row As Integer = i \ 2
                Dim ix As Integer = pad + col * (colW + gap)
                Dim iy As Integer = 42 + row * 58
                labels(i).MaximumSize = New Size(colW, 0)
                labels(i).Location = New Point(ix, iy)
                inputs(i).Location = New Point(ix, iy + 21)
                inputs(i).Size = New Size(colW, 30)
            Next
            card.Location = New Point(x, y)
            card.Size = New Size(width, 42 + rows * 58 + 6)
        End If
    End Sub

    Private Function GetRoundedPath(rect As Rectangle, radius As Integer) As GraphicsPath
        Dim path As New GraphicsPath()
        Dim d As Integer = radius * 2
        path.AddArc(rect.X, rect.Y, d, d, 180, 90)
        path.AddArc(rect.Right - d, rect.Y, d, d, 270, 90)
        path.AddArc(rect.Right - d, rect.Bottom - d, d, d, 0, 90)
        path.AddArc(rect.X, rect.Bottom - d, d, d, 90, 90)
        path.CloseFigure()
        Return path
    End Function

    Private Sub SetRoundedRegion(ctrl As Control, radius As Integer)
        Dim rect As New Rectangle(0, 0, ctrl.Width, ctrl.Height)
        ctrl.Region = New Region(GetRoundedPath(rect, radius))
    End Sub

    Private Sub Cards_Paint(sender As Object, e As PaintEventArgs) Handles GroupBox1.Paint, GroupBox2.Paint, GroupBox3.Paint, GroupBox4.Paint
        Dim pnl As Panel = DirectCast(sender, Panel)
        e.Graphics.SmoothingMode = SmoothingMode.AntiAlias
        Dim rect As New Rectangle(0, 0, pnl.Width - 1, pnl.Height - 1)
        Using pen As New Pen(Color.FromArgb(226, 232, 240), 1.5F)
            e.Graphics.DrawPath(pen, GetRoundedPath(rect, 14))
        End Using
    End Sub

    Private Sub Button1_MouseEnter(sender As Object, e As EventArgs) Handles Button1.MouseEnter
        Button1.BackColor = Color.FromArgb(29, 78, 216)
    End Sub

    Private Sub Button1_MouseLeave(sender As Object, e As EventArgs) Handles Button1.MouseLeave
        Button1.BackColor = Color.FromArgb(37, 99, 235)
    End Sub

End Class