<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()>
Partial Class Form2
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
        GroupBox1 = New Panel()
        Label1 = New Label()
        ComboBox1 = New ComboBox()
        GroupBox2 = New Panel()
        lblSec1 = New Label()
        Label2 = New Label()
        NumericUpDown1 = New NumericUpDown()
        Label3 = New Label()
        NumericUpDown2 = New NumericUpDown()
        Label4 = New Label()
        NumericUpDown3 = New NumericUpDown()
        GroupBox3 = New Panel()
        lblSec2 = New Label()
        Label7 = New Label()
        NumericUpDown4 = New NumericUpDown()
        Label8 = New Label()
        NumericUpDown6 = New NumericUpDown()
        Label5 = New Label()
        NumericUpDown7 = New NumericUpDown()
        Label6 = New Label()
        NumericUpDown5 = New NumericUpDown()
        GroupBox4 = New Panel()
        lblSec3 = New Label()
        Label12 = New Label()
        NumericUpDown9 = New NumericUpDown()
        Label10 = New Label()
        NumericUpDown8 = New NumericUpDown()
        Button1 = New Button()
        pnlTop.SuspendLayout()
        GroupBox1.SuspendLayout()
        GroupBox2.SuspendLayout()
        CType(NumericUpDown1, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown2, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown3, ComponentModel.ISupportInitialize).BeginInit()
        GroupBox3.SuspendLayout()
        CType(NumericUpDown4, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown6, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown7, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown5, ComponentModel.ISupportInitialize).BeginInit()
        GroupBox4.SuspendLayout()
        CType(NumericUpDown9, ComponentModel.ISupportInitialize).BeginInit()
        CType(NumericUpDown8, ComponentModel.ISupportInitialize).BeginInit()
        SuspendLayout()
        ' 
        ' pnlTop
        ' 
        pnlTop.BackColor = Color.White
        pnlTop.Controls.Add(lblPageSub)
        pnlTop.Controls.Add(lblPageTitle)
        pnlTop.Location = New Point(0, 0)
        pnlTop.Name = "pnlTop"
        pnlTop.Size = New Size(960, 62)
        pnlTop.TabIndex = 0
        ' 
        ' lblPageTitle
        ' 
        lblPageTitle.AutoSize = True
        lblPageTitle.Font = New Font("Segoe UI", 13.0F, FontStyle.Bold)
        lblPageTitle.ForeColor = Color.FromArgb(15, 41, 66)
        lblPageTitle.Location = New Point(24, 10)
        lblPageTitle.Name = "lblPageTitle"
        lblPageTitle.Size = New Size(406, 30)
        lblPageTitle.TabIndex = 0
        lblPageTitle.Text = "simpkl • Penilaian Dosen Pembimbing (F6)"
        ' 
        ' lblPageSub
        ' 
        lblPageSub.AutoSize = True
        lblPageSub.Font = New Font("Segoe UI", 8.5F, FontStyle.Regular)
        lblPageSub.ForeColor = Color.FromArgb(100, 116, 139)
        lblPageSub.Location = New Point(26, 38)
        lblPageSub.Name = "lblPageSub"
        lblPageSub.Size = New Size(358, 19)
        lblPageSub.TabIndex = 1
        lblPageSub.Text = "Evaluasi Laporan, Presentasi, dan Bimbingan PKL — Politeknik Negeri Jakarta"
        ' 
        ' GroupBox1
        ' 
        GroupBox1.BackColor = Color.White
        GroupBox1.Controls.Add(ComboBox1)
        GroupBox1.Controls.Add(Label1)
        GroupBox1.Location = New Point(24, 74)
        GroupBox1.Name = "GroupBox1"
        GroupBox1.Size = New Size(912, 58)
        GroupBox1.TabIndex = 1
        ' 
        ' Label1
        ' 
        Label1.AutoSize = True
        Label1.Font = New Font("Segoe UI", 9.5F, FontStyle.Bold)
        Label1.ForeColor = Color.FromArgb(30, 41, 59)
        Label1.Location = New Point(20, 19)
        Label1.Name = "Label1"
        Label1.Size = New Size(125, 21)
        Label1.TabIndex = 0
        Label1.Text = "Data Mahasiswa"
        ' 
        ' ComboBox1
        ' 
        ComboBox1.DropDownStyle = ComboBoxStyle.DropDownList
        ComboBox1.FlatStyle = FlatStyle.Flat
        ComboBox1.Font = New Font("Segoe UI", 9.5F)
        ComboBox1.FormattingEnabled = True
        ComboBox1.Location = New Point(165, 15)
        ComboBox1.Name = "ComboBox1"
        ComboBox1.Size = New Size(430, 29)
        ComboBox1.TabIndex = 1
        ' 
        ' GroupBox2
        ' 
        GroupBox2.BackColor = Color.White
        GroupBox2.Controls.Add(NumericUpDown3)
        GroupBox2.Controls.Add(Label4)
        GroupBox2.Controls.Add(NumericUpDown2)
        GroupBox2.Controls.Add(Label3)
        GroupBox2.Controls.Add(NumericUpDown1)
        GroupBox2.Controls.Add(Label2)
        GroupBox2.Controls.Add(lblSec1)
        GroupBox2.Location = New Point(24, 144)
        GroupBox2.Name = "GroupBox2"
        GroupBox2.Size = New Size(912, 162)
        GroupBox2.TabIndex = 2
        ' 
        ' lblSec1
        ' 
        lblSec1.AutoSize = True
        lblSec1.Font = New Font("Segoe UI", 10.5F, FontStyle.Bold)
        lblSec1.ForeColor = Color.FromArgb(29, 78, 216)
        lblSec1.Location = New Point(20, 12)
        lblSec1.Name = "lblSec1"
        lblSec1.Size = New Size(206, 25)
        lblSec1.TabIndex = 0
        lblSec1.Text = "1. Penilaian Laporan PKL"
        ' 
        ' Label2
        ' 
        Label2.AutoSize = True
        Label2.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label2.ForeColor = Color.FromArgb(51, 65, 85)
        Label2.Location = New Point(20, 42)
        Label2.Name = "Label2"
        Label2.Size = New Size(334, 20)
        Label2.TabIndex = 1
        Label2.Text = "1.1 Kesesuaian judul dengan produk yang dihasilkan"
        ' 
        ' NumericUpDown1
        ' 
        NumericUpDown1.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown1.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown1.Location = New Point(20, 64)
        NumericUpDown1.Name = "NumericUpDown1"
        NumericUpDown1.Size = New Size(420, 30)
        NumericUpDown1.TabIndex = 2
        ' 
        ' Label3
        ' 
        Label3.AutoSize = True
        Label3.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label3.ForeColor = Color.FromArgb(51, 65, 85)
        Label3.Location = New Point(472, 42)
        Label3.Name = "Label3"
        Label3.Size = New Size(336, 20)
        Label3.TabIndex = 3
        Label3.Text = "1.2 Tata bahasa dan tata tulis dengan baik dan benar"
        ' 
        ' NumericUpDown2
        ' 
        NumericUpDown2.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown2.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown2.Location = New Point(472, 64)
        NumericUpDown2.Name = "NumericUpDown2"
        NumericUpDown2.Size = New Size(420, 30)
        NumericUpDown2.TabIndex = 4
        ' 
        ' Label4
        ' 
        Label4.AutoSize = True
        Label4.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label4.ForeColor = Color.FromArgb(51, 65, 85)
        Label4.Location = New Point(20, 100)
        Label4.Name = "Label4"
        Label4.Size = New Size(330, 20)
        Label4.TabIndex = 5
        Label4.Text = "1.3 Penyusunan laporan dengan format yang benar"
        ' 
        ' NumericUpDown3
        ' 
        NumericUpDown3.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown3.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown3.Location = New Point(20, 122)
        NumericUpDown3.Name = "NumericUpDown3"
        NumericUpDown3.Size = New Size(420, 30)
        NumericUpDown3.TabIndex = 6
        ' 
        ' GroupBox3
        ' 
        GroupBox3.BackColor = Color.White
        GroupBox3.Controls.Add(NumericUpDown5)
        GroupBox3.Controls.Add(Label6)
        GroupBox3.Controls.Add(NumericUpDown7)
        GroupBox3.Controls.Add(Label5)
        GroupBox3.Controls.Add(NumericUpDown6)
        GroupBox3.Controls.Add(Label8)
        GroupBox3.Controls.Add(NumericUpDown4)
        GroupBox3.Controls.Add(Label7)
        GroupBox3.Controls.Add(lblSec2)
        GroupBox3.Location = New Point(24, 318)
        GroupBox3.Name = "GroupBox3"
        GroupBox3.Size = New Size(912, 162)
        GroupBox3.TabIndex = 3
        ' 
        ' lblSec2
        ' 
        lblSec2.AutoSize = True
        lblSec2.Font = New Font("Segoe UI", 10.5F, FontStyle.Bold)
        lblSec2.ForeColor = Color.FromArgb(29, 78, 216)
        lblSec2.Location = New Point(20, 12)
        lblSec2.Name = "lblSec2"
        lblSec2.Size = New Size(256, 25)
        lblSec2.TabIndex = 0
        lblSec2.Text = "2. Penilaian Presentasi & Sikap"
        ' 
        ' Label7
        ' 
        Label7.AutoSize = True
        Label7.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label7.ForeColor = Color.FromArgb(51, 65, 85)
        Label7.Location = New Point(20, 42)
        Label7.Name = "Label7"
        Label7.Size = New Size(310, 20)
        Label7.TabIndex = 1
        Label7.Text = "2.1 Penguasaan materi sesuai kegiatan magang"
        ' 
        ' NumericUpDown4
        ' 
        NumericUpDown4.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown4.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown4.Location = New Point(20, 64)
        NumericUpDown4.Name = "NumericUpDown4"
        NumericUpDown4.Size = New Size(420, 30)
        NumericUpDown4.TabIndex = 2
        ' 
        ' Label8
        ' 
        Label8.AutoSize = True
        Label8.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label8.ForeColor = Color.FromArgb(51, 65, 85)
        Label8.Location = New Point(472, 42)
        Label8.Name = "Label8"
        Label8.Size = New Size(298, 20)
        Label8.TabIndex = 3
        Label8.Text = "2.2 Menunjukkan kemampuan berkomunikasi"
        ' 
        ' NumericUpDown6
        ' 
        NumericUpDown6.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown6.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown6.Location = New Point(472, 64)
        NumericUpDown6.Name = "NumericUpDown6"
        NumericUpDown6.Size = New Size(420, 30)
        NumericUpDown6.TabIndex = 4
        ' 
        ' Label5
        ' 
        Label5.AutoSize = True
        Label5.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label5.ForeColor = Color.FromArgb(51, 65, 85)
        Label5.Location = New Point(20, 100)
        Label5.Name = "Label5"
        Label5.Size = New Size(254, 20)
        Label5.TabIndex = 5
        Label5.Text = "2.3 Menunjukkan etika/sikap yang baik"
        ' 
        ' NumericUpDown7
        ' 
        NumericUpDown7.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown7.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown7.Location = New Point(20, 122)
        NumericUpDown7.Name = "NumericUpDown7"
        NumericUpDown7.Size = New Size(420, 30)
        NumericUpDown7.TabIndex = 6
        ' 
        ' Label6
        ' 
        Label6.AutoSize = True
        Label6.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label6.ForeColor = Color.FromArgb(51, 65, 85)
        Label6.Location = New Point(472, 100)
        Label6.Name = "Label6"
        Label6.Size = New Size(316, 20)
        Label6.TabIndex = 7
        Label6.Text = "2.4 Menjawab pertanyaan dengan tepat dan jelas"
        ' 
        ' NumericUpDown5
        ' 
        NumericUpDown5.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown5.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown5.Location = New Point(472, 122)
        NumericUpDown5.Name = "NumericUpDown5"
        NumericUpDown5.Size = New Size(420, 30)
        NumericUpDown5.TabIndex = 8
        ' 
        ' GroupBox4
        ' 
        GroupBox4.BackColor = Color.White
        GroupBox4.Controls.Add(NumericUpDown8)
        GroupBox4.Controls.Add(Label10)
        GroupBox4.Controls.Add(NumericUpDown9)
        GroupBox4.Controls.Add(Label12)
        GroupBox4.Controls.Add(lblSec3)
        GroupBox4.Location = New Point(24, 492)
        GroupBox4.Name = "GroupBox4"
        GroupBox4.Size = New Size(912, 106)
        GroupBox4.TabIndex = 4
        ' 
        ' lblSec3
        ' 
        lblSec3.AutoSize = True
        lblSec3.Font = New Font("Segoe UI", 10.5F, FontStyle.Bold)
        lblSec3.ForeColor = Color.FromArgb(29, 78, 216)
        lblSec3.Location = New Point(20, 12)
        lblSec3.Name = "lblSec3"
        lblSec3.Size = New Size(242, 25)
        lblSec3.TabIndex = 0
        lblSec3.Text = "3. Penilaian Proses Bimbingan"
        ' 
        ' Label12
        ' 
        Label12.AutoSize = True
        Label12.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label12.ForeColor = Color.FromArgb(51, 65, 85)
        Label12.Location = New Point(20, 42)
        Label12.Name = "Label12"
        Label12.Size = New Size(286, 20)
        Label12.TabIndex = 1
        Label12.Text = "3.1 Melaksanakan minimal 4 kali bimbingan"
        ' 
        ' NumericUpDown9
        ' 
        NumericUpDown9.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown9.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown9.Location = New Point(20, 64)
        NumericUpDown9.Name = "NumericUpDown9"
        NumericUpDown9.Size = New Size(420, 30)
        NumericUpDown9.TabIndex = 2
        ' 
        ' Label10
        ' 
        Label10.AutoSize = True
        Label10.Font = New Font("Segoe UI", 9.0F, FontStyle.Regular)
        Label10.ForeColor = Color.FromArgb(51, 65, 85)
        Label10.Location = New Point(472, 42)
        Label10.Name = "Label10"
        Label10.Size = New Size(382, 20)
        Label10.TabIndex = 3
        Label10.Text = "3.2 Menunjukkan bukti kemajuan bimbingan secara berkala"
        ' 
        ' NumericUpDown8
        ' 
        NumericUpDown8.BorderStyle = BorderStyle.FixedSingle
        NumericUpDown8.Font = New Font("Segoe UI", 10.0F)
        NumericUpDown8.Location = New Point(472, 64)
        NumericUpDown8.Name = "NumericUpDown8"
        NumericUpDown8.Size = New Size(420, 30)
        NumericUpDown8.TabIndex = 4
        ' 
        ' Button1
        ' 
        Button1.BackColor = Color.FromArgb(37, 99, 235)
        Button1.Cursor = Cursors.Hand
        Button1.FlatAppearance.BorderSize = 0
        Button1.FlatStyle = FlatStyle.Flat
        Button1.Font = New Font("Segoe UI", 10.0F, FontStyle.Bold)
        Button1.ForeColor = Color.White
        Button1.Location = New Point(686, 612)
        Button1.Name = "Button1"
        Button1.Size = New Size(250, 44)
        Button1.TabIndex = 5
        Button1.Text = "Hitung Nilai Akhir (Fuzzy)"
        Button1.UseVisualStyleBackColor = False
        ' 
        ' Form2
        ' 
        AutoScaleDimensions = New SizeF(8.0F, 20.0F)
        AutoScaleMode = AutoScaleMode.Font
        AutoScroll = True
        AutoScrollMargin = New Size(0, 20)
        BackColor = Color.FromArgb(244, 247, 250)
        ClientSize = New Size(960, 672)
        Controls.Add(Button1)
        Controls.Add(GroupBox4)
        Controls.Add(GroupBox3)
        Controls.Add(GroupBox2)
        Controls.Add(GroupBox1)
        Controls.Add(pnlTop)
        FormBorderStyle = FormBorderStyle.Sizable
        MaximizeBox = True
        MinimumSize = New Size(380, 560)
        Name = "Form2"
        StartPosition = FormStartPosition.CenterScreen
        Text = "Penilaian Dosen Pembimbing (F6) - SIMPKL PNJ"
        pnlTop.ResumeLayout(False)
        pnlTop.PerformLayout()
        GroupBox1.ResumeLayout(False)
        GroupBox1.PerformLayout()
        GroupBox2.ResumeLayout(False)
        GroupBox2.PerformLayout()
        CType(NumericUpDown1, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown2, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown3, ComponentModel.ISupportInitialize).EndInit()
        GroupBox3.ResumeLayout(False)
        GroupBox3.PerformLayout()
        CType(NumericUpDown4, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown6, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown7, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown5, ComponentModel.ISupportInitialize).EndInit()
        GroupBox4.ResumeLayout(False)
        GroupBox4.PerformLayout()
        CType(NumericUpDown9, ComponentModel.ISupportInitialize).EndInit()
        CType(NumericUpDown8, ComponentModel.ISupportInitialize).EndInit()
        ResumeLayout(False)
    End Sub

    Friend WithEvents pnlTop As Panel
    Friend WithEvents lblPageTitle As Label
    Friend WithEvents lblPageSub As Label
    Friend WithEvents GroupBox1 As Panel
    Friend WithEvents Label1 As Label
    Friend WithEvents ComboBox1 As ComboBox
    Friend WithEvents GroupBox2 As Panel
    Friend WithEvents lblSec1 As Label
    Friend WithEvents Label2 As Label
    Friend WithEvents Label4 As Label
    Friend WithEvents NumericUpDown2 As NumericUpDown
    Friend WithEvents Label3 As Label
    Friend WithEvents NumericUpDown1 As NumericUpDown
    Friend WithEvents NumericUpDown3 As NumericUpDown
    Friend WithEvents GroupBox3 As Panel
    Friend WithEvents lblSec2 As Label
    Friend WithEvents NumericUpDown4 As NumericUpDown
    Friend WithEvents Label5 As Label
    Friend WithEvents NumericUpDown5 As NumericUpDown
    Friend WithEvents Label6 As Label
    Friend WithEvents NumericUpDown6 As NumericUpDown
    Friend WithEvents Label7 As Label
    Friend WithEvents NumericUpDown7 As NumericUpDown
    Friend WithEvents Label8 As Label
    Friend WithEvents GroupBox4 As Panel
    Friend WithEvents lblSec3 As Label
    Friend WithEvents NumericUpDown8 As NumericUpDown
    Friend WithEvents NumericUpDown9 As NumericUpDown
    Friend WithEvents Label10 As Label
    Friend WithEvents Label12 As Label
    Friend WithEvents Button1 As Button

End Class