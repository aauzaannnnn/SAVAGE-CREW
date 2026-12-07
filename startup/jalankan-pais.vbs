' Nyalakan PAIS tanpa jendela terminal: Apache, MySQL, lalu penjadwal Laravel
' (kirim reminder + bot Telegram). Aman dijalankan berkali-kali: yang sudah jalan dilewati.
' Dipasang di folder Startup Windows supaya otomatis jalan setiap laptop dinyalakan.

Option Explicit
Dim sh, wmi, xampp, pais
Set sh = CreateObject("WScript.Shell")
Set wmi = GetObject("winmgmts:\\.\root\cimv2")
xampp = "C:\xampp"
pais = xampp & "\htdocs\01_Proter\pais"

Function Jalan(nama, potongPerintah)
    Dim q, p
    Jalan = False
    Set q = wmi.ExecQuery("SELECT CommandLine FROM Win32_Process WHERE Name = '" & nama & "'")
    For Each p In q
        If potongPerintah = "" Then
            Jalan = True
        ElseIf Not IsNull(p.CommandLine) Then
            If InStr(1, p.CommandLine, potongPerintah, vbTextCompare) > 0 Then Jalan = True
        End If
    Next
End Function

If Not Jalan("mysqld.exe", "") Then
    sh.CurrentDirectory = xampp
    sh.Run """" & xampp & "\mysql\bin\mysqld.exe"" --defaults-file=""" & xampp & "\mysql\bin\my.ini"" --standalone", 0, False
End If

If Not Jalan("httpd.exe", "") Then
    sh.CurrentDirectory = xampp
    sh.Run """" & xampp & "\apache\bin\httpd.exe""", 0, False
End If

' Beri waktu MySQL siap sebelum penjadwal mulai membaca database.
WScript.Sleep 10000

If Not Jalan("php.exe", "schedule:work") Then
    sh.CurrentDirectory = pais
    sh.Run """" & xampp & "\php\php.exe"" artisan schedule:work", 0, False
End If
