<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan & Aktivasi VPS Yaski</title>
    <style>
        body {
            font-family: 'Roboto', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333333;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .header {
            background-color: #1f5f8b;
            padding: 30px 20px;
            text-align: center;
        }
        .header img {
            max-width: 150px;
            height: auto;
        }
        .content {
            padding: 40px 30px;
        }
        .content h2 {
            color: #1f5f8b;
            margin-top: 0;
            font-weight: 400;
        }
        .content p {
            line-height: 1.6;
            font-size: 15px;
            color: #555555;
        }
        .info-card {
            background-color: #f8fafc;
            border-left: 4px solid #1f5f8b;
            padding: 20px;
            margin: 25px 0;
            border-radius: 0 4px 4px 0;
        }
        .info-card h3 {
            margin-top: 0;
            color: #1f5f8b;
            font-size: 16px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 8px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 8px 0;
            font-size: 14px;
        }
        .info-table td.label {
            color: #718096;
            width: 35%;
            font-weight: 500;
        }
        .info-table td.value {
            color: #2d3748;
            font-weight: 600;
        }
        .code-block {
            font-family: Consolas, Monaco, monospace;
            background-color: #edf2f7;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 13px;
        }
        .footer {
            background-color: #edf2f7;
            text-align: center;
            padding: 20px;
            font-size: 12px;
            color: #718096;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{ asset('assets/images/logo.png') }}" alt="Yaski Logo">
        </div>
        <div class="content">
            <h2>Layanan VPS Anda Telah Aktif!</h2>
            <p>Yth. Perwakilan <strong>{{ $vps->user->fasyankes->nama ?? $vps->user->name }}</strong>,</p>
            <p>Kami ingin menginformasikan bahwa permintaan layanan VPS Anda dengan Nomor Pesanan <strong>{{ $vps->order_id }}</strong> telah disetujui dan diaktifkan oleh Administrator Yaski.</p>
            
            <p>Berikut adalah rincian koneksi dan kredensial VPS Anda:</p>

            <div class="info-card">
                <h3>Rincian Koneksi</h3>
                <table class="info-table">
                    <tr>
                        <td class="label">IP Tunnel (Alamat VPS)</td>
                        <td class="value"><span class="code-block" style="background-color: #e2f0fd; color: #0b5ed7;">{{ $vps->ip_tunnel }}</span></td>
                    </tr>
                </table>
            </div>

            <div class="info-card">
                <h3>Kredensial Winbox</h3>
                <table class="info-table">
                    <tr>
                        <td class="label">Username</td>
                        <td class="value">{{ $vps->username_winbox }}</td>
                    </tr>
                    <tr>
                        <td class="label">Password</td>
                        <td class="value"><span class="code-block">{{ $vps->password_winbox }}</span></td>
                    </tr>
                </table>
            </div>

            <div class="info-card">
                <h3>Kredensial cPanel</h3>
                <table class="info-table">
                    <tr>
                        <td class="label">Username</td>
                        <td class="value">{{ $vps->username_cpanel }}</td>
                    </tr>
                    <tr>
                        <td class="label">Password</td>
                        <td class="value"><span class="code-block">{{ $vps->password_cpanel }}</span></td>
                    </tr>
                </table>
            </div>

            <p style="margin-top: 30px;"><strong>Petunjuk Koneksi:</strong></p>
            <ul>
                <li style="margin-bottom: 8px; font-size: 14px; color: #555555;">Gunakan aplikasi <strong>Winbox</strong> untuk mengelola VPS Anda dengan memasukkan alamat IP Tunnel di atas.</li>
                <li style="margin-bottom: 8px; font-size: 14px; color: #555555;">Untuk akses dashboard web control panel, Anda dapat membuka halaman cPanel menggunakan rincian kredensial cPanel yang tertera.</li>
                <li style="margin-bottom: 8px; font-size: 14px; color: #555555;">Unduhan Invoice Pembayaran resmi telah dilampirkan bersama email ini atau dapat diunduh kapan saja melalui portal member Anda.</li>
            </ul>

            <p style="margin-top: 35px; font-size: 14px;">Jika Anda memiliki pertanyaan lebih lanjut, silakan hubungi tim dukungan kami.</p>
            <p style="font-size: 14px; margin-bottom: 0;">Salam hangat,<br><strong>Tim IT Yayasan Yaski</strong></p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Yayasan Yaski. Hak Cipta Dilindungi.
        </div>
    </div>
</body>
</html>
