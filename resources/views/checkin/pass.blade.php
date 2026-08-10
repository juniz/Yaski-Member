<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Check-in | Yaski Member</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { background: #f5f7fb; min-height: 100vh; }
        .pass-card { max-width: 480px; margin: 2rem auto; }
        .qr-wrapper svg { max-width: 100%; height: auto; }
    </style>
</head>
<body>
    <main class="container py-3">
        <div class="card border-0 shadow-sm pass-card">
            <div class="card-body p-4 text-center">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Yaski" style="max-height: 64px" class="mb-3">
                <h4 class="mb-1">QR Check-in</h4>
                <p class="text-muted mb-4">Tunjukkan QR ini kepada petugas saat registrasi.</p>

                <div class="border rounded bg-white p-3 d-inline-block qr-wrapper mb-3">
                    {!! $qrSvg !!}
                </div>

                <div class="text-start border rounded p-3 bg-light">
                    <div class="mb-2">
                        <small class="text-muted d-block">Nama Peserta</small>
                        <strong>{{ $peserta->nama }}</strong>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">Workshop</small>
                        <strong>{{ $workshop->nama }}</strong>
                    </div>
                    @if($workshop->tgl_mulai)
                        <div class="mb-2">
                            <small class="text-muted d-block">Tanggal</small>
                            <span>{{ \Illuminate\Support\Carbon::parse($workshop->tgl_mulai)->translatedFormat('d F Y') }}</span>
                        </div>
                    @endif
                    <div>
                        <small class="text-muted d-block">Status</small>
                        @if($peserta->stts === 'hadir')
                            <span class="badge bg-success">Sudah Check-in</span>
                            <small class="text-muted d-block mt-1">{{ $peserta->updated_at ? $peserta->updated_at->translatedFormat('d F Y H:i') : '-' }}</small>
                        @else
                            <span class="badge bg-warning text-dark">Belum Check-in</span>
                        @endif
                    </div>
                </div>

                <p class="text-muted small mt-3 mb-0">QR ini khusus untuk {{ $peserta->nama }}. Jangan bagikan kepada peserta lain.</p>
            </div>
        </div>
    </main>
</body>
</html>
