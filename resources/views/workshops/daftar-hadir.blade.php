@extends('layouts.master')

@section('title')
Daftar Hadir Peserta Workshop
@endsection
@section('css')
<link href="{{ URL::asset('assets/libs/glightbox/glightbox.min.css') }}" rel="stylesheet">
@endsection

@section('content')
@component('components.breadcrumb')
@slot('li_1') Pages @endslot
@slot('title') Daftar Hadir WORKSHOP @endslot
@endcomponent
@component('components.alert')@endcomponent
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap gap-2 mb-4 justify-content-end">
                    <a href="{{ route('workshop.scanner', $id) }}" class="btn btn-primary">
                        <i class="bx bx-camera me-1"></i> Buka Scanner QR
                    </a>
                    <button type="button" class="btn btn-info" onclick="confirmGenerateTokens()">
                        <i class="bx bx-qr me-1"></i> Generate Semua Token QR
                    </button>
                </div>
                <livewire:daftar-hadir-table :id-workshop="$id" />
                {{-- <livewire:transaction-table :id-workshop="$id" /> --}}
                {{-- <livewire:component.scan-qr /> --}}
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ URL::asset('assets/libs/datatables.net/datatables.net.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/datatables.net-bs4/datatables.net-bs4.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/datatables.net-buttons/datatables.net-buttons.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/datatables.net-buttons-bs4/datatables.net-buttons-bs4.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/jszip/jszip.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/pdfmake/pdfmake.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/datatables.net-responsive/datatables.net-responsive.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/datatables.net-responsive-bs4/datatables.net-responsive-bs4.min.js') }}">
</script>
<script src="{{ URL::asset('assets/js/pages/datatables.init.js') }}"></script>
<script src="{{ URL::asset('/assets/js/app.min.js') }}"></script>
<script src="{{ URL::asset('assets/libs/glightbox/glightbox.min.js') }}"></script>
<script src="{{ URL::asset('assets/js/pages/lightbox.init.js') }}"></script>
<script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
<script>
    var windowSizeArray = [ "width=200,height=200",
                            "width=300,height=400,scrollbars=yes" ];
    Livewire.on('openLabel', function($data){
        window.open($data['url'], "popup_id", windowSizeArray[1])
    })

    Livewire.on('openKwitansi', function($data){
        var html = $data['template'];
        var printWindow = window.open('', '', 'height=874,width=1240');
        printWindow.document.write(html);
    })

    Livewire.on('copyToClipboard', async function($data) {
        try {
            await navigator.clipboard.writeText($data['text']);
            await Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: $data['message'],
                timer: 1600,
                showConfirmButton: false,
            });
        } catch (error) {
            await Swal.fire({
                icon: 'error',
                title: 'Gagal menyalin link',
                text: 'Silakan salin manual: ' + $data['text'],
            });
        }
    });

    Livewire.on('qrTokensGenerated', function($data) {
        Swal.fire({
            icon: 'success',
            title: 'Token QR Siap',
            text: $data['message'],
        });
    });

    window.addEventListener('openWa', function(event) {
        window.open(event.detail.url, '_blank');
    });

    async function confirmGenerateTokens() {
        const result = await Swal.fire({
            icon: 'question',
            title: 'Generate token QR?',
            text: 'Token akan dibuat untuk semua peserta dengan transaksi dibayar.',
            showCancelButton: true,
            confirmButtonText: 'Generate',
            cancelButtonText: 'Batal',
        });

        if (result.isConfirmed) {
            Livewire.emitTo('daftar-hadir-table', 'generateAllTokens');
        }
    }

    Livewire.on('scanQr', () => {
        $('#qrcode-modal').modal('show');
    });

    window.addEventListener('editNamaSertifikatAdmin', async function (event) {
        const payload = event.detail || {};
        const result = await Swal.fire({
            title: 'Edit Nama Sertifikat',
            input: 'text',
            inputValue: payload.nama || '',
            inputLabel: 'Nama yang akan tampil di sertifikat',
            inputPlaceholder: 'Masukkan nama sertifikat',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return 'Nama sertifikat wajib diisi';
                }
            },
        });

        if (!result.isConfirmed) {
            return;
        }

        Livewire.emitTo(payload.component, 'simpanNamaSertifikat', payload.sertifikat_id, result.value);
    });

    $("#qrcode-button").click(function () {
        let transaction = $(this).data('id');
        Livewire.emit('transaction-set', transaction);
        $('#qrcode-modal').modal('show');
    });

    function onScanSuccess(decodedText, decodedResult) {
        // Handle on success condition with the decoded text or result.
        // console.log(`Scan result: ${decodedText}`, decodedResult);
        Livewire.emit('get-transaction', decodedText);
    }

    var html5QrcodeScanner = new Html5QrcodeScanner(
        "reader", { fps: 10, qrbox: 250 });
    html5QrcodeScanner.render(onScanSuccess);
</script>

@endsection
