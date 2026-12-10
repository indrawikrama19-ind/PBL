<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()>
Partial Class Form1
    Inherits System.Windows.Forms.Form

    <System.Diagnostics.DebuggerNonUserCode()>
    Protected Overrides Sub Dispose(disposing As Boolean)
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
        Panel1 = New Panel()
        lblWelcomeTitle = New Label()
        lblWelcomeSub = New Label()
        lblWelcomeDesc = New Label()
        picLogo = New PictureBox()
        lblBrand = New Label()
        lblBrandSub = New Label()
        pnlCard = New Panel()
        lblHeader = New Label()
        lblSubtitle = New Label()
        pnlEmail = New Panel()
        txtEmail = New TextBox()
        pnlPassword = New Panel()
        txtPassword = New TextBox()
        btnTogglePass = New Label()
        chkRemember = New CheckBox()
        lnkForgot = New LinkLabel()
        btnLogin = New Button()
        Panel1.SuspendLayout()
        CType(picLogo, System.ComponentModel.ISupportInitialize).BeginInit()
        pnlCard.SuspendLayout()
        pnlEmail.SuspendLayout()
        pnlPassword.SuspendLayout()
        SuspendLayout()
        ' 
        ' Panel1
        ' 
        Panel1.BackColor = Color.FromArgb(164, 194, 214)
        Panel1.Controls.Add(picLogo)
        Panel1.Controls.Add(lblWelcomeDesc)
        Panel1.Controls.Add(lblWelcomeSub)
        Panel1.Controls.Add(lblWelcomeTitle)
        Panel1.Location = New Point(0, 0)
        Panel1.Name = "Panel1"
        Panel1.Size = New Size(410, 560)
        Panel1.TabIndex = 0
        ' 
        ' lblWelcomeTitle
        ' 
        lblWelcomeTitle.Font = New Font("Segoe UI", 14.0F, FontStyle.Bold)
        lblWelcomeTitle.ForeColor = Color.FromArgb(22, 50, 79)
        lblWelcomeTitle.Location = New Point(20, 108)
        lblWelcomeTitle.Name = "lblWelcomeTitle"
        lblWelcomeTitle.Size = New Size(370, 34)
        lblWelcomeTitle.TabIndex = 1
        lblWelcomeTitle.Text = "WELCOME TO PKL SYSTEM"
        lblWelcomeTitle.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' lblWelcomeSub
        ' 
        lblWelcomeSub.Font = New Font("Segoe UI", 11.5F, FontStyle.Bold)
        lblWelcomeSub.ForeColor = Color.FromArgb(30, 58, 95)
        lblWelcomeSub.Location = New Point(20, 144)
        lblWelcomeSub.Name = "lblWelcomeSub"
        lblWelcomeSub.Size = New Size(370, 30)
        lblWelcomeSub.TabIndex = 2
        lblWelcomeSub.Text = "Start Your Internship Journey"
        lblWelcomeSub.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' lblWelcomeDesc
        ' 
        lblWelcomeDesc.Font = New Font("Segoe UI", 8.5F, FontStyle.Regular)
        lblWelcomeDesc.ForeColor = Color.FromArgb(44, 76, 107)
        lblWelcomeDesc.Location = New Point(35, 180)
        lblWelcomeDesc.Name = "lblWelcomeDesc"
        lblWelcomeDesc.Size = New Size(340, 54)
        lblWelcomeDesc.TabIndex = 3
        lblWelcomeDesc.Text = "A centralized platform to manage internship applications, approvals, monitoring, and reporting." & vbCrLf & "One System. Every PKL Process."
        lblWelcomeDesc.TextAlign = ContentAlignment.TopCenter
        ' 
        ' picLogo
        ' 
        picLogo.BackColor = Color.White
        picLogo.Location = New Point(130, 260)
        picLogo.Name = "picLogo"
        picLogo.Padding = New Padding(8)
        picLogo.Size = New Size(150, 150)
        picLogo.SizeMode = PictureBoxSizeMode.Zoom
        picLogo.TabIndex = 4
        picLogo.TabStop = False
        ' 
        ' lblBrand
        ' 
        lblBrand.Font = New Font("Segoe UI", 24.0F, FontStyle.Bold)
        lblBrand.ForeColor = Color.FromArgb(15, 41, 66)
        lblBrand.Location = New Point(435, 44)
        lblBrand.Name = "lblBrand"
        lblBrand.Size = New Size(400, 48)
        lblBrand.TabIndex = 1
        lblBrand.Text = "simpkl"
        lblBrand.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' lblBrandSub
        ' 
        lblBrandSub.Font = New Font("Segoe UI", 8.0F, FontStyle.Bold)
        lblBrandSub.ForeColor = Color.FromArgb(71, 85, 105)
        lblBrandSub.Location = New Point(435, 92)
        lblBrandSub.Name = "lblBrandSub"
        lblBrandSub.Size = New Size(400, 20)
        lblBrandSub.TabIndex = 2
        lblBrandSub.Text = "POLITEKNIK NEGERI JAKARTA"
        lblBrandSub.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' pnlCard
        ' 
        pnlCard.BackColor = Color.White
        pnlCard.Controls.Add(btnLogin)
        pnlCard.Controls.Add(lnkForgot)
        pnlCard.Controls.Add(chkRemember)
        pnlCard.Controls.Add(pnlPassword)
        pnlCard.Controls.Add(pnlEmail)
        pnlCard.Controls.Add(lblSubtitle)
        pnlCard.Controls.Add(lblHeader)
        pnlCard.Location = New Point(460, 130)
        pnlCard.Name = "pnlCard"
        pnlCard.Size = New Size(350, 365)
        pnlCard.TabIndex = 3
        ' 
        ' lblHeader
        ' 
        lblHeader.Font = New Font("Segoe UI", 15.5F, FontStyle.Bold)
        lblHeader.ForeColor = Color.FromArgb(15, 41, 66)
        lblHeader.Location = New Point(20, 26)
        lblHeader.Name = "lblHeader"
        lblHeader.Size = New Size(310, 34)
        lblHeader.TabIndex = 0
        lblHeader.Text = "Welcome Back"
        lblHeader.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' lblSubtitle
        ' 
        lblSubtitle.Font = New Font("Segoe UI", 8.5F, FontStyle.Regular)
        lblSubtitle.ForeColor = Color.FromArgb(100, 116, 139)
        lblSubtitle.Location = New Point(20, 60)
        lblSubtitle.Name = "lblSubtitle"
        lblSubtitle.Size = New Size(310, 22)
        lblSubtitle.TabIndex = 1
        lblSubtitle.Text = "Sign in to continue to your PKL dashboard."
        lblSubtitle.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' pnlEmail
        ' 
        pnlEmail.BackColor = Color.FromArgb(238, 243, 249)
        pnlEmail.Controls.Add(txtEmail)
        pnlEmail.Location = New Point(28, 102)
        pnlEmail.Name = "pnlEmail"
        pnlEmail.Size = New Size(294, 42)
        pnlEmail.TabIndex = 2
        ' 
        ' txtEmail
        ' 
        txtEmail.BackColor = Color.FromArgb(238, 243, 249)
        txtEmail.BorderStyle = BorderStyle.None
        txtEmail.Font = New Font("Segoe UI", 9.5F)
        txtEmail.ForeColor = Color.FromArgb(30, 41, 59)
        txtEmail.Location = New Point(18, 11)
        txtEmail.Name = "txtEmail"
        txtEmail.PlaceholderText = "Email / Username"
        txtEmail.Size = New Size(258, 22)
        txtEmail.TabIndex = 0
        ' 
        ' pnlPassword
        ' 
        pnlPassword.BackColor = Color.FromArgb(238, 243, 249)
        pnlPassword.Controls.Add(btnTogglePass)
        pnlPassword.Controls.Add(txtPassword)
        pnlPassword.Location = New Point(28, 158)
        pnlPassword.Name = "pnlPassword"
        pnlPassword.Size = New Size(294, 42)
        pnlPassword.TabIndex = 3
        ' 
        ' txtPassword
        ' 
        txtPassword.BackColor = Color.FromArgb(238, 243, 249)
        txtPassword.BorderStyle = BorderStyle.None
        txtPassword.Font = New Font("Segoe UI", 9.5F)
        txtPassword.ForeColor = Color.FromArgb(30, 41, 59)
        txtPassword.Location = New Point(18, 11)
        txtPassword.Name = "txtPassword"
        txtPassword.PlaceholderText = "Password"
        txtPassword.Size = New Size(228, 22)
        txtPassword.TabIndex = 0
        ' 
        ' btnTogglePass
        ' 
        btnTogglePass.BackColor = Color.Transparent
        btnTogglePass.Cursor = Cursors.Hand
        btnTogglePass.Font = New Font("Segoe UI", 9.5F)
        btnTogglePass.ForeColor = Color.FromArgb(100, 116, 139)
        btnTogglePass.Location = New Point(252, 9)
        btnTogglePass.Name = "btnTogglePass"
        btnTogglePass.Size = New Size(28, 24)
        btnTogglePass.TabIndex = 1
        btnTogglePass.Text = "👁"
        btnTogglePass.TextAlign = ContentAlignment.MiddleCenter
        ' 
        ' chkRemember
        ' 
        chkRemember.AutoSize = True
        chkRemember.Cursor = Cursors.Hand
        chkRemember.Font = New Font("Segoe UI", 8.0F)
        chkRemember.ForeColor = Color.FromArgb(100, 116, 139)
        chkRemember.Location = New Point(34, 212)
        chkRemember.Name = "chkRemember"
        chkRemember.Size = New Size(110, 21)
        chkRemember.TabIndex = 4
        chkRemember.Text = "Remember me"
        chkRemember.UseVisualStyleBackColor = True
        ' 
        ' lnkForgot
        ' 
        lnkForgot.ActiveLinkColor = Color.FromArgb(29, 78, 216)
        lnkForgot.AutoSize = True
        lnkForgot.Font = New Font("Segoe UI", 8.0F)
        lnkForgot.LinkBehavior = LinkBehavior.HoverUnderline
        lnkForgot.LinkColor = Color.FromArgb(59, 130, 246)
        lnkForgot.Location = New Point(214, 213)
        lnkForgot.Name = "lnkForgot"
        lnkForgot.Size = New Size(105, 19)
        lnkForgot.TabIndex = 5
        lnkForgot.TabStop = True
        lnkForgot.Text = "Forgot Password?"
        ' 
        ' btnLogin
        ' 
        btnLogin.BackColor = Color.FromArgb(108, 155, 210)
        btnLogin.Cursor = Cursors.Hand
        btnLogin.FlatAppearance.BorderSize = 0
        btnLogin.FlatStyle = FlatStyle.Flat
        btnLogin.Font = New Font("Segoe UI", 10.5F, FontStyle.Bold)
        btnLogin.ForeColor = Color.White
        btnLogin.Location = New Point(28, 260)
        btnLogin.Name = "btnLogin"
        btnLogin.Size = New Size(294, 44)
        btnLogin.TabIndex = 6
        btnLogin.Text = "Login"
        btnLogin.UseVisualStyleBackColor = False
        ' 
        ' Form1
        ' 
        AcceptButton = btnLogin
        AutoScaleDimensions = New SizeF(8.0F, 20.0F)
        AutoScaleMode = AutoScaleMode.Font
        AutoScroll = True
        BackColor = Color.FromArgb(244, 247, 250)
        ClientSize = New Size(860, 560)
        Controls.Add(pnlCard)
        Controls.Add(lblBrandSub)
        Controls.Add(lblBrand)
        Controls.Add(Panel1)
        FormBorderStyle = FormBorderStyle.Sizable
        MaximizeBox = True
        MinimumSize = New Size(380, 620)
        Name = "Form1"
        StartPosition = FormStartPosition.CenterScreen
        Text = "Login - SIMPKL PNJ"
        Panel1.ResumeLayout(False)
        CType(picLogo, System.ComponentModel.ISupportInitialize).EndInit()
        pnlCard.ResumeLayout(False)
        pnlCard.PerformLayout()
        pnlEmail.ResumeLayout(False)
        pnlEmail.PerformLayout()
        pnlPassword.ResumeLayout(False)
        pnlPassword.PerformLayout()
        ResumeLayout(False)
    End Sub

    Friend WithEvents Panel1 As Panel
    Friend WithEvents lblWelcomeTitle As Label
    Friend WithEvents lblWelcomeSub As Label
    Friend WithEvents lblWelcomeDesc As Label
    Friend WithEvents picLogo As PictureBox
    Friend WithEvents lblBrand As Label
    Friend WithEvents lblBrandSub As Label
    Friend WithEvents pnlCard As Panel
    Friend WithEvents lblHeader As Label
    Friend WithEvents lblSubtitle As Label
    Friend WithEvents pnlEmail As Panel
    Friend WithEvents txtEmail As TextBox
    Friend WithEvents pnlPassword As Panel
    Friend WithEvents txtPassword As TextBox
    Friend WithEvents btnTogglePass As Label
    Friend WithEvents chkRemember As CheckBox
    Friend WithEvents lnkForgot As LinkLabel
    Friend WithEvents btnLogin As Button

End Class