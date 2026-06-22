<?php

namespace App\Http\Livewire\Vps;

use Livewire\Component;
use App\Models\VpsRequest;
use Livewire\WithPagination;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use App\Jobs\SendVpsApprovalMail;

class VpsPersetujuan extends Component
{
    use WithPagination, LivewireAlert;

    public $search;
    public $jenis = 'all';

    // Approval input
    public $selectedVpsId;
    public $ip_tunnel;

    protected $queryString = ['search'];
    protected $paginationTheme = 'bootstrap';
    protected $listeners = ['refreshAdminVpsTable' => '$refresh'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openApprovalModal($id)
    {
        $this->resetValidation();
        $this->selectedVpsId = $id;
        $this->ip_tunnel = '';
        $this->dispatchBrowserEvent('openApprovalModal');
    }

    public function approveVps()
    {
        $this->validate([
            'ip_tunnel' => 'required|ip',
        ], [
            'ip_tunnel.required' => 'IP Tunnel wajib diisi untuk mengaktifkan VPS',
            'ip_tunnel.ip' => 'IP Tunnel harus berupa alamat IPv4 atau IPv6 yang valid',
        ]);

        try {
            $vps = VpsRequest::findOrFail($this->selectedVpsId);

            $hasHadTrial = VpsRequest::where('user_id', $vps->user_id)
                ->whereNotNull('trial_ends_at')
                ->exists();

            // Allowed to approve if:
            // 1. Paid upfront (stts = dibayar)
            // 2. Already active (editing IP) (stts = aktif)
            // 3. Pending trial request (stts = pending and has no prior trial)
            $isTrialApproval = ($vps->stts === 'pending' && !$hasHadTrial);

            if ($vps->stts !== 'dibayar' && $vps->stts !== 'aktif' && !$isTrialApproval) {
                $this->alert('warning', 'Hanya permintaan VPS dengan status Lunas atau Pengajuan Trial Baru yang dapat disetujui.');
                return;
            }

            $updateData = [
                'ip_tunnel' => $this->ip_tunnel,
                'stts' => 'aktif',
            ];

            if ($isTrialApproval) {
                $updateData['trial_ends_at'] = now()->addDays(7);
            } elseif ($vps->stts === 'dibayar') {
                // If it was paid upfront, set expiration to 1 year
                $updateData['expired_at'] = now()->addYear();
            }

            $vps->update($updateData);

            // Dispatch job to send email notification to client
            SendVpsApprovalMail::dispatch($vps);

            $this->dispatchBrowserEvent('closeApprovalModal');
            $this->alert('success', 'VPS berhasil diaktifkan dengan IP Tunnel: ' . $this->ip_tunnel);
            $this->emit('refreshAdminVpsTable');
        } catch (\Exception $e) {
            $this->alert('error', 'Gagal memproses persetujuan VPS: ' . $e->getMessage());
        }
    }

    public function cancelVps($id)
    {
        try {
            $vps = VpsRequest::findOrFail($id);
            $vps->update([
                'stts' => 'batal',
            ]);
            $this->alert('success', 'Permintaan VPS #' . $vps->order_id . ' berhasil dibatalkan.');
            $this->emit('refreshAdminVpsTable');
        } catch (\Exception $e) {
            $this->alert('error', 'Gagal membatalkan permintaan VPS: ' . $e->getMessage());
        }
    }

    public function render()
    {
        VpsRequest::autoExpire();

        $query = VpsRequest::with('user.fasyankes')
            ->where(function ($q) {
                $q->where('order_id', 'like', '%' . $this->search . '%')
                  ->orWhere('username_winbox', 'like', '%' . $this->search . '%')
                  ->orWhere('username_cpanel', 'like', '%' . $this->search . '%')
                  ->orWhereHas('user.fasyankes', function ($sub) {
                      $sub->where('nama', 'like', '%' . $this->search . '%');
                  })
                  ->orWhereHas('user', function ($sub) {
                      $sub->where('name', 'like', '%' . $this->search . '%');
                  });
            });

        if ($this->jenis !== 'all') {
            $query->where('stts', $this->jenis);
        }

        $vpsRequests = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('livewire.vps.persetujuan', [
            'vpsRequests' => $vpsRequests,
        ]);
    }
}
