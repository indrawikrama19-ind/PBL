Imports System.Drawing.Drawing2D
Imports MySql.Data.MySqlClient

Public Class Form1

    Private isLoaded As Boolean = False

    Private Sub Form1_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        txtPassword.UseSystemPasswordChar = True
        LoadLogo()
        isLoaded = True
        ArrangeLayout()
    End Sub

    Private Sub Form1_Resize(sender As Object, e As EventArgs) Handles MyBase.Resize
        If isLoaded Then ArrangeLayout()
    End Sub

    Private Sub LoadLogo()
        Dim fileLogo As String = "Logo_Politeknik_Negeri_Jakarta.jpg"
        Dim candidates As String() = {
            IO.Path.Combine(Application.StartupPath, fileLogo),
            IO.Path.GetFullPath(IO.Path.Combine(Application.StartupPath, "..\..\..\", fileLogo))
        }

        For Each p As String In candidates
            If IO.File.Exists(p) Then
                Using ms As New IO.MemoryStream(IO.File.ReadAllBytes(p))
                    picLogo.Image = Image.FromStream(ms)
                End Using
                Exit For
            End If
        Next
    End Sub

    Private Sub btnLogin_Click(sender As Object, e As EventArgs) Handles btnLogin.Click
        Dim loginInput As String = txtEmail.Text.Trim()
        Dim passInput As String = txtPassword.Text.Trim()

        If String.IsNullOrEmpty(loginInput) OrElse String.IsNullOrEmpty(passInput) Then
            MessageBox.Show("Email/Username dan Password wajib diisi!", "Peringatan", MessageBoxButtons.OK, MessageBoxIcon.Warning)
            Return
        End If

        Dim kon As New koneksi()
        Using conn As MySqlConnection = kon.GetConn()
            Try
                conn.Open()
                Dim sql As String = "SELECT u.user_id, u.username, u.email, u.role, " &
                                    "COALESCE(dp.nama_dosen, p.kontak_person, u.username) AS nama_tampil " &
                                    "FROM users u " &
                                    "LEFT JOIN dosen_pembimbing dp ON u.user_id = dp.user_id " &
                                    "LEFT JOIN perusahaan p ON u.user_id = p.user_id " &
                                    "WHERE (u.email = @login OR u.username = @login) AND u.password = @pass LIMIT 1"

                Using cmd As New MySqlCommand(sql, conn)
                    cmd.Parameters.AddWithValue("@login", loginInput)
                    cmd.Parameters.AddWithValue("@pass", passInput)

                    Using rd As MySqlDataReader = cmd.ExecuteReader()
                        If rd.Read() Then
                            Dim role As String = rd("role").ToString()

                            ' Hanya role dosen_pembimbing dan dospem_industri yang diizinkan login
                            If role <> "dosen_pembimbing" AndAlso role <> "dospem_industri" Then
                                MessageBox.Show("Akses ditolak! Aplikasi ini hanya untuk Dosen Pembimbing dan Pembimbing Industri.",
                                                "Akses Ditolak", MessageBoxButtons.OK, MessageBoxIcon.Warning)
                                Return
                            End If

                            GlobalVar.CurrentUserId = Convert.ToInt32(rd("user_id"))
                            GlobalVar.CurrentUsername = rd("username").ToString()
                            GlobalVar.CurrentRole = role
                            GlobalVar.CurrentNamaUser = rd("nama_tampil").ToString()

                            MessageBox.Show($"Selamat datang, {GlobalVar.CurrentNamaUser}!", "Login Berhasil", MessageBoxButtons.OK, MessageBoxIcon.Information)

                            If role = "dosen_pembimbing" Then
                                Form2.Show()
                            ElseIf role = "dospem_industri" Then
                                Form3.Show()
                            End If
                            Me.Hide()
                        Else
                            MessageBox.Show("Email/Username atau Password salah!", "Login Gagal", MessageBoxButtons.OK, MessageBoxIcon.Error)
                        End If
                    End Using
                End Using
            Catch ex As Exception
                MessageBox.Show("Gagal terhubung ke database db_sistem_pkl: " & ex.Message, "Error Database", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End Using
    End Sub

    Private Sub lnkForgot_LinkClicked(sender As Object, e As LinkLabelLinkClickedEventArgs) Handles lnkForgot.LinkClicked
        MessageBox.Show("Silakan hubungi Admin/Panitia PKL PNJ untuk reset password akun SIMPKL Anda.", "Lupa Password", MessageBoxButtons.OK, MessageBoxIcon.Information)
    End Sub

    Private Sub ArrangeLayout()
        Dim w As Integer = Me.ClientSize.Width
        Dim h As Integer = Me.ClientSize.Height
        If w <= 0 OrElse h <= 0 Then Return

        If w >= 720 Then
            Dim leftW As Integer = CInt(w * 0.45)
            Dim totalH As Integer = Math.Max(h, 540)
            Panel1.Location = New Point(0, 0)
            Panel1.Size = New Size(leftW, totalH)

            lblWelcomeTitle.TextAlign = ContentAlignment.MiddleCenter
            lblWelcomeTitle.Location = New Point(16, CInt(totalH * 0.19))
            lblWelcomeTitle.Size = New Size(leftW - 32, 34)

            lblWelcomeSub.TextAlign = ContentAlignment.MiddleCenter
            lblWelcomeSub.Location = New Point(16, lblWelcomeTitle.Bottom + 4)
            lblWelcomeSub.Size = New Size(leftW - 32, 30)

            lblWelcomeDesc.Visible = True
            lblWelcomeDesc.Location = New Point(24, lblWelcomeSub.Bottom + 8)
            lblWelcomeDesc.Size = New Size(leftW - 48, 56)

            Dim logoSize As Integer = Math.Min(150, leftW - 80)
            picLogo.Size = New Size(logoSize, logoSize)
            picLogo.Location = New Point((leftW - logoSize) \ 2, lblWelcomeDesc.Bottom + 22)

            Dim rightX As Integer = leftW
            Dim rightW As Integer = w - leftW
            Dim cardW As Integer = Math.Min(360, rightW - 44)
            Dim cardH As Integer = 355
            Dim startY As Integer = Math.Max(28, (totalH - (cardH + 92)) \ 2)

            lblBrand.Location = New Point(rightX + 16, startY)
            lblBrand.Size = New Size(rightW - 32, 46)

            lblBrandSub.Location = New Point(rightX + 16, lblBrand.Bottom + 2)
            lblBrandSub.Size = New Size(rightW - 32, 20)

            pnlCard.Size = New Size(cardW, cardH)
            pnlCard.Location = New Point(rightX + (rightW - cardW) \ 2, lblBrandSub.Bottom + 20)
        Else
            Panel1.Location = New Point(0, 0)
            Panel1.Size = New Size(w, 130)

            picLogo.Size = New Size(68, 68)
            picLogo.Location = New Point(20, 31)

            lblWelcomeTitle.TextAlign = ContentAlignment.MiddleLeft
            lblWelcomeTitle.Location = New Point(100, 34)
            lblWelcomeTitle.Size = New Size(w - 116, 28)

            lblWelcomeSub.TextAlign = ContentAlignment.MiddleLeft
            lblWelcomeSub.Location = New Point(100, 64)
            lblWelcomeSub.Size = New Size(w - 116, 26)

            lblWelcomeDesc.Visible = False

            lblBrand.Location = New Point(16, Panel1.Bottom + 16)
            lblBrand.Size = New Size(w - 32, 44)

            lblBrandSub.Location = New Point(16, lblBrand.Bottom + 2)
            lblBrandSub.Size = New Size(w - 32, 20)

            Dim cardW As Integer = Math.Min(380, w - 32)
            Dim cardH As Integer = 340
            pnlCard.Size = New Size(cardW, cardH)
            pnlCard.Location = New Point((w - cardW) \ 2, lblBrandSub.Bottom + 16)
        End If

        Dim innerW As Integer = pnlCard.Width - 48
        lblHeader.Location = New Point(16, 24)
        lblHeader.Size = New Size(pnlCard.Width - 32, 34)

        lblSubtitle.Location = New Point(16, 58)
        lblSubtitle.Size = New Size(pnlCard.Width - 32, 22)

        pnlEmail.Location = New Point(24, 98)
        pnlEmail.Size = New Size(innerW, 42)
        txtEmail.Size = New Size(innerW - 34, 22)

        pnlPassword.Location = New Point(24, 152)
        pnlPassword.Size = New Size(innerW, 42)
        btnTogglePass.Location = New Point(innerW - 38, 9)
        txtPassword.Size = New Size(innerW - 62, 22)

        chkRemember.Location = New Point(28, 206)
        lnkForgot.Location = New Point(pnlCard.Width - 24 - lnkForgot.Width, 207)

        btnLogin.Location = New Point(24, 252)
        btnLogin.Size = New Size(innerW, 44)

        SetRoundedRegion(pnlCard, 22)
        SetRoundedRegion(pnlEmail, 20)
        SetRoundedRegion(pnlPassword, 20)
        SetRoundedRegion(btnLogin, 22)
        SetRoundedRegion(picLogo, 16)
        pnlCard.Invalidate()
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

    Private Sub pnlCard_Paint(sender As Object, e As PaintEventArgs) Handles pnlCard.Paint
        e.Graphics.SmoothingMode = SmoothingMode.AntiAlias
        Dim rect As New Rectangle(0, 0, pnlCard.Width - 1, pnlCard.Height - 1)
        Using pen As New Pen(Color.FromArgb(226, 232, 240), 1.5F)
            e.Graphics.DrawPath(pen, GetRoundedPath(rect, 22))
        End Using
    End Sub

    Private Sub btnTogglePass_Click(sender As Object, e As EventArgs) Handles btnTogglePass.Click
        txtPassword.UseSystemPasswordChar = Not txtPassword.UseSystemPasswordChar
        btnTogglePass.ForeColor = If(txtPassword.UseSystemPasswordChar, Color.FromArgb(100, 116, 139), Color.FromArgb(37, 99, 235))
    End Sub

    Private Sub btnLogin_MouseEnter(sender As Object, e As EventArgs) Handles btnLogin.MouseEnter
        btnLogin.BackColor = Color.FromArgb(59, 130, 246)
    End Sub

    Private Sub btnLogin_MouseLeave(sender As Object, e As EventArgs) Handles btnLogin.MouseLeave
        btnLogin.BackColor = Color.FromArgb(108, 155, 210)
    End Sub

End Class