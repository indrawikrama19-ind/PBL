<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()>
Partial Class Form4
    Inherits System.Windows.Forms.Form

    <System.Diagnostics.DebuggerNonUserCode()>
    Protected Overrides Sub Dispose(ByVal disposing As Boolean)
        Try
            If disposing AndAlso components IsNot Nothing Then
                components.Dispose()
            End If
        Finally
            MyBase.Dispose(disposing)
        End Try
    End Sub

    Private components As System.ComponentModel.IContainer

    <System.Diagnostics.DebuggerStepThrough()>
    Private Sub InitializeComponent()
        pnlTop = New Panel()
        lblPageTitle = New Label()
        lblPageSub = New Label()
        lblSectionTitle = New Label()
        lblSectionSub = New Label()
        Button1 = New Button()
        Button2 = New Button()
        lblFooter = New Label()
        pnlTop.SuspendLayout()
        SuspendLayout()
        ' 
        ' pnlTop
        ' 
        pnlTop.BackColor = Color.White
        pnlTop.Controls.Add(lblPageSub)
        pnlTop.Controls.Add(lblPageTitle)
        pnlTop.Location = New Point(0, 0)
        pnlTop.Name = "pnlTop"
        pnlTop.Size = New Size(820, 64)
        pnlTop.TabIndex = 0
        ' 
        ' lblPageTitle
        ' 
        lblPageTitle.AutoSize = True
        lblPageTitle.Font = New Font("Segoe UI", 13.0F, FontStyle.Bold)
        lblPageTitle.ForeColor = Color.FromArgb(15, 41, 66)
        lblPageTitle.Location = New Point(28, 10)
        lblPageTitle.Name = "lblPageTitle"
        lblPageTitle.Size = New Size(318, 30)
        lblPageTitle.TabIndex = 0
        lblPageTitle.Text = "simpkl • Dashboard Penilaian PKL"
        ' 
        ' lblPageSub
        ' 
        lblPageSub.AutoSize = True
        lblPageSub.Font = New Font("Segoe UI", 8.5F, FontStyle.Regular)
        lblPageSub.ForeColor = Color.FromArgb(100, 116, 139)
        lblPageSub.Location = New Point(30, 38)
        lblPageSub.Name = "lblPageSub"
        lblPageSub.Size = New Size(334, 19)
        lblPageSub.TabIndex = 1
        lblPageSub.Text = "Sistem Informasi Manajemen PKL — Politeknik Negeri Jakarta"
        ' 
        ' lblSectionTitle
        ' 
        lblSectionTitle.AutoSize = True
        lblSectionTitle.Font = New Font("Segoe UI", 14.5F, FontStyle.Bold)
        lblSectionTitle.ForeColor = Color.FromArgb(15, 41, 66)
        lblSectionTitle.Location = New Point(32, 92)
        lblSectionTitle.Name = "lblSectionTitle"
        lblSectionTitle.Size = New Size(224, 32)
        lblSectionTitle.TabIndex = 1
        lblSectionTitle.Text = "Pilih Modul Penilaian"
        ' 
        ' lblSectionSub
        ' 
        lblSectionSub.AutoSize = True
        lblSectionSub.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        lblSectionSub.ForeColor = Color.FromArgb(100, 116, 139)
        lblSectionSub.Location = New Point(32, 126)
        lblSectionSub.Name = "lblSectionSub"
        lblSectionSub.Size = New Size(412, 20)
        lblSectionSub.TabIndex = 2
        lblSectionSub.Text = "Klik salah satu kartu di bawah untuk membuka formulir penilaian."
        ' 
        ' Button1
        ' 
        Button1.BackColor = Color.White
        Button1.Cursor = Cursors.Hand
        Button1.FlatAppearance.BorderSize = 0
        Button1.FlatStyle = FlatStyle.Flat
        Button1.Font = New Font("Segoe UI", 10.0F, FontStyle.Regular)
        Button1.ForeColor = Color.FromArgb(15, 41, 66)
        Button1.Location = New Point(32, 168)
        Button1.Name = "Button1"
        Button1.Padding = New Padding(22, 22, 22, 18)
        Button1.Size = New Size(364, 210)
        Button1.TabIndex = 3
        Button1.Text = "FORM F6 • DOSEN PEMBIMBING" & vbCrLf & vbCrLf & "Penilaian Dospem PNJ" & vbCrLf & "Evaluasi laporan, presentasi, sikap, dan progres bimbingan mahasiswa."
        Button1.TextAlign = ContentAlignment.MiddleLeft
        Button1.UseVisualStyleBackColor = False
        ' 
        ' Button2
        ' 
        Button2.BackColor = Color.White
        Button2.Cursor = Cursors.Hand
        Button2.FlatAppearance.BorderSize = 0
        Button2.FlatStyle = FlatStyle.Flat
        Button2.Font = New Font("Segoe UI", 10.0F, FontStyle.Regular)
        Button2.ForeColor = Color.FromArgb(15, 41, 66)
        Button2.Location = New Point(424, 168)
        Button2.Name = "Button2"
        Button2.Padding = New Padding(22, 22, 22, 18)
        Button2.Size = New Size(364, 210)
        Button2.TabIndex = 4
        Button2.Text = "FORM F5 • PEMBIMBING INDUSTRI" & vbCrLf & vbCrLf & "Penilaian Industri" & vbCrLf & "Evaluasi kompetensi non-teknis, literasi teknologi, dan teknis lapangan."
        Button2.TextAlign = ContentAlignment.MiddleLeft
        Button2.UseVisualStyleBackColor = False
        ' 
        ' lblFooter
        ' 
        lblFooter.Font = New Font("Segoe UI", 8.5F, FontStyle.Regular)
        lblFooter.ForeColor = Color.FromArgb(148, 163, 184)
        lblFooter.Location = New Point(32, 408)
        lblFooter.Name = "lblFooter"
        lblFooter.Size = New Size(756, 20)
        lblFooter.TabIndex = 5
        lblFooter.Text = "SIMPKL • Politeknik Negeri Jakarta"
        lblFooter.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' Form4
        ' 
        AutoScaleDimensions = New SizeF(8.0F, 20.0F)
        AutoScaleMode = AutoScaleMode.Font
        AutoScroll = True
        AutoScrollMargin = New Size(0, 20)
        BackColor = Color.FromArgb(244, 247, 250)
        ClientSize = New Size(820, 450)
        Controls.Add(lblFooter)
        Controls.Add(Button2)
        Controls.Add(Button1)
        Controls.Add(lblSectionSub)
        Controls.Add(lblSectionTitle)
        Controls.Add(pnlTop)
        FormBorderStyle = FormBorderStyle.Sizable
        MaximizeBox = True
        MinimumSize = New Size(380, 520)
        Name = "Form4"
        StartPosition = FormStartPosition.CenterScreen
        Text = "Dashboard Penilaian - SIMPKL PNJ"
        pnlTop.ResumeLayout(False)
        pnlTop.PerformLayout()
        ResumeLayout(False)
        PerformLayout()
    End Sub

    Friend WithEvents pnlTop As Panel
    Friend WithEvents lblPageTitle As Label
    Friend WithEvents lblPageSub As Label
    Friend WithEvents lblSectionTitle As Label
    Friend WithEvents lblSectionSub As Label
    Friend WithEvents Button1 As Button
    Friend WithEvents Button2 As Button
    Friend WithEvents lblFooter As Label

End Class