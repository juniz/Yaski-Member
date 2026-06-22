@extends('layouts.master')
@section('title') Persetujuan VPS @endsection
@section('content')
@component('components.breadcrumb')
@slot('li_1') Admin @endslot
@slot('title') Persetujuan VPS @endslot
@endcomponent
<livewire:vps.vps-persetujuan />
@endsection
@section('script')
<script src="{{ URL::asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="{{ URL::asset('assets/js/pages/sweetalert.init.js') }}"></script>
<script src="{{ URL::asset('/assets/js/app.min.js') }}"></script>
<script>
    window.addEventListener('openApprovalModal', event => {
        var myModal = new bootstrap.Modal(document.getElementById('approve-vps-modal'));
        myModal.show();
    });
    window.addEventListener('closeApprovalModal', event => {
        var modalEl = document.getElementById('approve-vps-modal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }
    });
</script>
@endsection
