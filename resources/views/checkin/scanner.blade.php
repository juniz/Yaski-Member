@extends('layouts.master')

@section('title')
Scanner QR Check-in
@endsection

@section('content')
@component('components.breadcrumb')
@slot('li_1') Workshop @endslot
@slot('title') Scanner Check-in @endslot
@endcomponent

<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h4 class="mb-1">{{ $workshop->nama }}</h4>
                        <p id="scanner-instruction" class="text-muted mb-0">Arahkan kamera ke QR peserta.</p>
                    </div>
                    <a href="{{ route('workshop.daftar.hadir', $workshop->id) }}" class="btn btn-outline-primary">
                        <i class="bx bx-list-ul me-1"></i> Daftar Hadir
                    </a>
                </div>

                <div class="nav nav-pills nav-justified mb-4" role="tablist">
                    <button id="camera-tab" type="button" class="nav-link active" role="tab" aria-selected="true">
                        <i class="bx bx-camera me-1"></i> Kamera
                    </button>
                    <button id="physical-scanner-tab" type="button" class="nav-link" role="tab" aria-selected="false">
                        <i class="bx bx-barcode-reader me-1"></i> Scanner Fisik
                    </button>
                </div>

                <div id="camera-panel">
                    <div id="reader" style="max-width: 520px; margin: 0 auto;"></div>
                </div>

                <div id="physical-scanner-panel" class="d-none">
                    <div class="border rounded bg-light p-4 mx-auto" style="max-width: 520px;">
                        <div class="text-center mb-3">
                            <i class="bx bx-barcode-reader display-5 text-primary"></i>
                            <h5 class="mt-2 mb-1">Scanner QR Fisik</h5>
                            <p class="text-muted mb-0">Scan QR dengan alat USB/Bluetooth, atau masukkan token secara manual.</p>
                        </div>
                        <form id="physical-scanner-form">
                            <label for="physical-scanner-input" class="form-label">Token QR</label>
                            <div class="input-group">
                                <input id="physical-scanner-input" type="text" class="form-control" autocomplete="off" autofocus
                                    placeholder="Scan atau ketik token QR..." aria-describedby="physical-scanner-submit">
                                <button id="physical-scanner-submit" type="submit" class="btn btn-primary">
                                    Proses
                                </button>
                            </div>
                            <small class="text-muted d-block mt-2">Pastikan scanner diatur mengirim tombol Enter setelah scan.</small>
                        </form>
                    </div>
                </div>

                <div id="scan-result" class="mt-4" style="display: none;">
                    <div id="scan-alert" class="alert mb-0">
                        <div class="d-flex align-items-center gap-3">
                            <i id="scan-icon" class="bx fs-1"></i>
                            <div>
                                <h5 id="scan-title" class="mb-1"></h5>
                                <p id="scan-message" class="mb-0"></p>
                                <small id="scan-detail" class="d-block mt-1"></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <h5 class="mb-3">Riwayat Scan Terakhir</h5>
                <div id="scan-history" class="list-group list-group-flush">
                    <div id="scan-empty" class="text-muted text-center py-3">Belum ada scan.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
<script>
    (function () {
        const resultBox = document.getElementById('scan-result');
        const alertBox = document.getElementById('scan-alert');
        const titleBox = document.getElementById('scan-title');
        const messageBox = document.getElementById('scan-message');
        const detailBox = document.getElementById('scan-detail');
        const iconBox = document.getElementById('scan-icon');
        const historyBox = document.getElementById('scan-history');
        const emptyHistory = document.getElementById('scan-empty');
        const cameraTab = document.getElementById('camera-tab');
        const physicalScannerTab = document.getElementById('physical-scanner-tab');
        const cameraPanel = document.getElementById('camera-panel');
        const physicalScannerPanel = document.getElementById('physical-scanner-panel');
        const scannerInstruction = document.getElementById('scanner-instruction');
        const physicalScannerForm = document.getElementById('physical-scanner-form');
        const physicalScannerInput = document.getElementById('physical-scanner-input');
        const scanUrl = @json(route('workshop.checkin.scan', $workshop->id));
        const csrfToken = @json(csrf_token());
        let processing = false;
        let lastToken = null;
        let lastScanAt = 0;
        let activeMode = 'camera';
        let cameraScanner = null;
        let cameraRunning = false;

        function playTone(success) {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioContext.createOscillator();
                const gain = audioContext.createGain();
                oscillator.frequency.value = success ? 880 : 220;
                gain.gain.value = 0.08;
                oscillator.connect(gain);
                gain.connect(audioContext.destination);
                oscillator.start();
                oscillator.stop(audioContext.currentTime + 0.15);
            } catch (error) {
                // Browser dapat menolak audio tanpa interaksi user. Scan tetap berjalan.
            }
        }

        function showResult(data) {
            const isSuccess = data.status === 'success';
            const isAlready = data.status === 'already';
            const alertClass = isSuccess ? 'alert-success' : (isAlready ? 'alert-info' : 'alert-danger');
            const title = isSuccess ? 'Check-in Berhasil' : (isAlready ? 'Sudah Check-in' : 'Check-in Gagal');
            const icon = isSuccess ? 'bx-check-circle' : (isAlready ? 'bx-info-circle' : 'bx-x-circle');

            alertBox.className = 'alert mb-0 ' + alertClass;
            iconBox.className = 'bx fs-1 ' + icon;
            titleBox.textContent = title;
            messageBox.textContent = data.message || 'Terjadi kesalahan.';
            detailBox.textContent = data.peserta
                ? data.peserta.nama + ' · ' + data.peserta.instansi
                : '';
            resultBox.style.display = 'block';
            playTone(isSuccess || isAlready);
            addHistory(data, title, alertClass);
        }

        function addHistory(data, title, alertClass) {
            if (emptyHistory) {
                emptyHistory.remove();
            }

            const item = document.createElement('div');
            item.className = 'list-group-item px-0 d-flex justify-content-between align-items-start';

            const content = document.createElement('div');
            const name = document.createElement('strong');
            const detail = document.createElement('div');
            name.textContent = data.peserta ? data.peserta.nama : 'QR tidak dikenal';
            detail.className = 'text-muted small';
            detail.textContent = data.message || title;
            content.appendChild(name);
            content.appendChild(detail);

            const badge = document.createElement('span');
            badge.className = 'badge ' + alertClass.replace('alert-', 'bg-');
            badge.textContent = title;

            item.appendChild(content);
            item.appendChild(badge);
            historyBox.prepend(item);

            while (historyBox.children.length > 10) {
                historyBox.lastElementChild.remove();
            }
        }

        async function onScanSuccess(decodedText) {
            const token = String(decodedText || '').trim();
            const now = Date.now();

            if (!token || processing || (token === lastToken && now - lastScanAt < 3000)) {
                return;
            }

            processing = true;
            lastToken = token;
            lastScanAt = now;

            try {
                const response = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ token: token }),
                });

                const data = await response.json();
                showResult(data);
            } catch (error) {
                showResult({
                    status: 'error',
                    message: 'Tidak dapat menghubungi server. Coba scan ulang.',
                    peserta: null,
                });
            } finally {
                setTimeout(function () {
                    processing = false;
                }, 1200);

                if (activeMode === 'physical') {
                    physicalScannerInput.focus();
                }
            }
        }

        function startCamera() {
            if (cameraRunning) {
                return;
            }

            if (!cameraScanner) {
                cameraScanner = new Html5QrcodeScanner('reader', {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    rememberLastUsedCamera: true,
                    supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA],
                }, false);
            }

            cameraScanner.render(onScanSuccess, function () {
                // Error decode per frame normal; tidak perlu tampilkan ke user.
            });
            cameraRunning = true;
        }

        async function stopCamera() {
            if (!cameraScanner || !cameraRunning) {
                return;
            }

            cameraRunning = false;

            try {
                await cameraScanner.clear();
            } catch (error) {
                // Kamera mungkin belum aktif atau izin perangkat ditolak.
            }
        }

        async function switchScannerMode(mode) {
            if (mode === activeMode) {
                if (mode === 'physical') {
                    physicalScannerInput.focus();
                }
                return;
            }

            activeMode = mode;
            const useCamera = mode === 'camera';

            cameraTab.classList.toggle('active', useCamera);
            cameraTab.setAttribute('aria-selected', useCamera ? 'true' : 'false');
            physicalScannerTab.classList.toggle('active', !useCamera);
            physicalScannerTab.setAttribute('aria-selected', useCamera ? 'false' : 'true');
            cameraPanel.classList.toggle('d-none', !useCamera);
            physicalScannerPanel.classList.toggle('d-none', useCamera);
            scannerInstruction.textContent = useCamera
                ? 'Arahkan kamera ke QR peserta.'
                : 'Scan QR dengan scanner fisik atau masukkan token QR.';

            if (useCamera) {
                startCamera();
                return;
            }

            await stopCamera();
            physicalScannerInput.focus();
        }

        cameraTab.addEventListener('click', function () {
            switchScannerMode('camera');
        });

        physicalScannerTab.addEventListener('click', function () {
            switchScannerMode('physical');
        });

        physicalScannerForm.addEventListener('submit', function (event) {
            event.preventDefault();

            const token = physicalScannerInput.value.trim();
            if (!token) {
                physicalScannerInput.focus();
                return;
            }

            physicalScannerInput.value = '';
            onScanSuccess(token);
        });

        startCamera();
    })();
</script>
@endsection
