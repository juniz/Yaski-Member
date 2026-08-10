<?php

namespace App\Http\Livewire\Profile;

use Livewire\Component;
use App\Models\Peserta;
use App\Models\Sertifikat;
use App\Models\Transaction;
use App\Services\CheckinService;

class RiwayatWorkshop extends Component
{
    public $transactions = [];
    public $selectedWorkshop = null;
    public $selectedTransaction = null;
    public $selectedSertifikats = [];
    public $selectedCheckinPeserta = null;
    public $checkinMessage = null;
    public $checkinType = 'success';
    protected $listeners = ['load-riwayat-workshop' => 'getWorkshop'];

    public function render()
    {
        return view('livewire.profile.riwayat-workshop');
    }

    public function showMateri($workshopId)
    {
        $this->selectedWorkshop = \App\Models\Workshop::with('materials')->find($workshopId);
        $this->dispatchBrowserEvent('openMateriModal');
    }

    public function showSertifikat($transactionId)
    {
        $this->selectedTransaction = Transaction::with(['workshop', 'peserta'])->find($transactionId);

        if (!$this->selectedTransaction) {
            $this->selectedSertifikats = collect();
            $this->dispatchBrowserEvent('openSertifikatModal');
            return;
        }

        $pesertaIds = $this->selectedTransaction->peserta->pluck('id');
        $this->selectedSertifikats = Sertifikat::with('peserta')
            ->where('workshop_id', $this->selectedTransaction->workshop_id)
            ->whereIn('peserta_id', $pesertaIds)
            ->orderBy('no_urut')
            ->get();

        $this->dispatchBrowserEvent('openSertifikatModal');
    }

    public function showBuktiCheckin($pesertaId)
    {
        $fasyankes = \App\Models\Fasyankes::where('user_id', auth()->user()->id)->first();

        $this->selectedCheckinPeserta = Peserta::with(['transaction.workshop'])
            ->where('id', $pesertaId)
            ->where('stts', 'hadir')
            ->whereHas('transaction', function ($query) use ($fasyankes) {
                $query->where('kd_rs', $fasyankes->kode ?? '-')
                    ->where('stts', 'dibayar');
            })
            ->first();

        $this->dispatchBrowserEvent('openBuktiCheckinModal');
    }

    public function getWorkshop()
    {
        $fasyankes = \App\Models\Fasyankes::where('user_id', auth()->user()->id)->first();
        $this->transactions = Transaction::with(['workshop.materials', 'peserta'])
            ->where('kd_rs', $fasyankes->kode ?? '-')
            ->where('stts', 'dibayar')
            ->get();
    }

    public function checkInPeserta($pesertaId)
    {
        $this->checkinMessage = null;
        $fasyankes = \App\Models\Fasyankes::where('user_id', auth()->user()->id)->first();

        $peserta = Peserta::with('transaction')
            ->where('id', $pesertaId)
            ->whereHas('transaction', function ($query) use ($fasyankes) {
                $query->where('kd_rs', $fasyankes->kode ?? '-')
                    ->where('stts', 'dibayar');
            })
            ->first();

        if (!$peserta || !$peserta->transaction) {
            $this->checkinType = 'danger';
            $this->checkinMessage = 'Data peserta tidak ditemukan atau tidak dapat melakukan check-in.';
            return;
        }

        $result = app(CheckinService::class)->checkin(
            (int) $peserta->id,
            (int) $peserta->transaction->workshop_id,
            auth()->id()
        );

        $this->checkinType = $result['status'] === 'success'
            ? 'success'
            : ($result['status'] === 'already' ? 'info' : 'danger');
        $this->checkinMessage = $result['message'];
        $this->getWorkshop();
    }

    public function bayar($id)
    {
        try {
            $transaction = Transaction::find($id);
            $peserta = Peserta::where('transaction_id', $id)->get();
            $peserta->each(function ($p) {
                $p->update(['transaction_id' => null]);
            });
        } catch (\Exception $e) {
            $this->alert('error', $e->getMessage());
        }
    }
}
