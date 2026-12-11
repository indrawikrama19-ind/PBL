Imports System.Drawing.Drawing2D
Imports System.Windows

Public Class Form4

    Private isLoaded As Boolean = False

    Private Sub Form4_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        isLoaded = True
        ArrangeLayout()
    End Sub

    Private Sub Form4_Resize(sender As Object, e As EventArgs) Handles MyBase.Resize
        If isLoaded Then ArrangeLayout()
    End Sub

    Private Sub ArrangeLayout()
        Dim w As Integer = Me.ClientSize.Width
        If w <= 0 Then Return

        Dim isMobile As Boolean = (w < 640)
        Dim margin As Integer = If(isMobile, 16, 32)
        Dim contentW As Integer = Math.Min(820, w - (margin * 2))
        Dim startX As Integer = (w - contentW) \ 2

        pnlTop.Location = New Point(0, 0)
        pnlTop.Size = New Size(Math.Max(w, contentW + margin * 2), 64)
        lblPageTitle.Location = New Point(startX, 10)
        lblPageSub.Location = New Point(startX + 2, 38)

        lblSectionTitle.Location = New Point(startX, 88)
        lblSectionSub.MaximumSize = New Size(contentW, 0)
        lblSectionSub.Location = New Point(startX, 122)

        Dim cardTop As Integer = lblSectionSub.Bottom + 20
        If isMobile Then
            ' Stacked 1 Kolom (Mobile)
            Button1.Location = New Point(startX, cardTop)
            Button1.Size = New Size(contentW, 165)

            Button2.Location = New Point(startX, Button1.Bottom + 14)
            Button2.Size = New Size(contentW, 165)

            lblFooter.Location = New Point(startX, Button2.Bottom + 22)
            lblFooter.Size = New Size(contentW, 20)
        Else
            ' Side-by-Side 2 Kolom (Desktop)
            Dim gap As Integer = 24
            Dim cardW As Integer = (contentW - gap) \ 2
            Button1.Location = New Point(startX, cardTop)
            Button1.Size = New Size(cardW, 210)

            Button2.Location = New Point(startX + cardW + gap, cardTop)
            Button2.Size = New Size(cardW, 210)

            lblFooter.Location = New Point(startX, Button1.Bottom + 28)
            lblFooter.Size = New Size(contentW, 20)
        End If

        SetRoundedRegion(Button1, 16)
        SetRoundedRegion(Button2, 16)
        Button1.Invalidate()
        Button2.Invalidate()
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

    Private Sub Cards_Paint(sender As Object, e As PaintEventArgs) Handles Button1.Paint, Button2.Paint
        Dim btn As Button = DirectCast(sender, Button)
        e.Graphics.SmoothingMode = SmoothingMode.AntiAlias

        Dim accentColor As Color = If(btn Is Button1, Color.FromArgb(37, 99, 235), Color.FromArgb(14, 116, 144))
        Using accentBrush As New SolidBrush(accentColor)
            e.Graphics.FillRectangle(accentBrush, 0, 0, btn.Width, 6)
        End Using

        Dim rect As New Rectangle(0, 0, btn.Width - 1, btn.Height - 1)
        Using pen As New Pen(Color.FromArgb(203, 213, 225), 1.5F)
            e.Graphics.DrawPath(pen, GetRoundedPath(rect, 16))
        End Using
    End Sub

    Private Sub Card_MouseEnter(sender As Object, e As EventArgs) Handles Button1.MouseEnter, Button2.MouseEnter
        DirectCast(sender, Button).BackColor = Color.FromArgb(239, 246, 255)
    End Sub

    Private Sub Card_MouseLeave(sender As Object, e As EventArgs) Handles Button1.MouseLeave, Button2.MouseLeave
        DirectCast(sender, Button).BackColor = Color.White
    End Sub

    Private Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click
        Form2.Show()
    End Sub

    Private Sub Button2_Click(sender As Object, e As EventArgs) Handles Button2.Click
        Form3.Show()
    End Sub

End Class