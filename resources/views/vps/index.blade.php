@extends('layouts.master')
@section('title') Layanan VPS @endsection
@section('content')
@component('components.breadcrumb')
@slot('li_1') Menu @endslot
@slot('title') Layanan VPS @endslot
@endcomponent
<livewire:vps.vps-table />
@endsection
@section('script')
<script src="{{ URL::asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="{{ URL::asset('assets/js/pages/sweetalert.init.js') }}"></script>
<script src="{{ URL::asset('/assets/js/app.min.js') }}"></script>
<script>
    window.addEventListener('openRequestModal', event => {
        var myModal = new bootstrap.Modal(document.getElementById('request-vps-modal'));
        myModal.show();
    });
    window.addEventListener('closeRequestModal', event => {
        var modalEl = document.getElementById('request-vps-modal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }
    });
</script>
@endsection
