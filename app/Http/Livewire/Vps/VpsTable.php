<?php

namespace App\Http\Livewire\Vps;

use Livewire\Component;
use App\Models\VpsRequest;
use Livewire\WithPagination;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Illuminate\Support\Str;
use App\Invoice\Transaction as InvoiceTransaction;

class VpsTable extends Component
{
    use WithPagination, LivewireAlert;

    public $search;
    public $jenis = 'all';

    // Form inputs
    public $username_winbox;
    public $password_winbox;
    public $username_cpanel;
    public $password_cpanel;

    protected $queryString = ['search'];
    protected $paginationTheme = 'bootstrap';
    protected $listeners = ['refreshVpsTable' => '$refresh'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openRequestModal()
    {
        $this->resetValidation();
        $this->reset(['username_winbox', 'password_winbox', 'username_cpanel', 'password_cpanel']);
        $this->dispatchBrowserEvent('openRequestModal');
    }

    public function submitRequest()
    {
        $this->validate([
            'username_winbox' => 'required|string|min:3|max:50',
            'password_winbox' => 'required|string|min:6|max:50',
            'username_cpanel' => 'required|string|min:3|max:50',
            'password_cpanel' => 'required|string|min:6|max:50',
        ], [
            'username_winbox.required' => 'Username Winbox wajib diisi',
            'password_winbox.required' => 'Password Winbox wajib diisi',
            'password_winbox.min' => 'Password Winbox minimal 6 karakter',
            'username_cpanel.required' => 'Username cPanel wajib diisi',
            'password_cpanel.required' => 'Password cPanel wajib diisi',
            'password_cpanel.min' => 'Password cPanel minimal 6 karakter',
        ]);

        try {
            // Set Midtrans Config
            \Midtrans\Config::$serverKey = config('midtrans.serverKey');
            \Midtrans\Config::$isProduction = config('midtrans.isProduction', false);
            \Midtrans\Config::$isSanitized = config('midtrans.isSanitized', true);
            \Midtrans\Config::$is3ds = config('midtrans.is3ds', true);

            $order_id = 'VPS-' . date('YmdHis') . '-' . rand(1000, 9999);

            $params = [
                'transaction_details' => [
                    'order_id' => $order_id,
                    'gross_amount' => 3000000,
                ],
                'item_details' => [
                    [
                        'id' => 'VPS-LAYANAN',
                        'price' => 3000000,
                        'quantity' => 1,
                        'name' => 'Layanan VPS Yaski (1 Tahun)',
                    ]
                ],
                'customer_details' => [
                    'first_name' => Str::upper(auth()->user()->name),
                    'email' => auth()->user()->email,
                    'phone' => auth()->user()->fasyankes->telp ?? '-',
                ],
            ];

            $snapToken = \Midtrans\Snap::createTransaction($params);

            VpsRequest::create([
                'user_id' => auth()->id(),
                'order_id' => $order_id,
                'snap_token' => $snapToken->redirect_url,
                'username_winbox' => $this->username_winbox,
                'password_winbox' => $this->password_winbox,
                'username_cpanel' => $this->username_cpanel,
                'password_cpanel' => $this->password_cpanel,
                'stts' => 'pending',
            ]);

            $this->dispatchBrowserEvent('closeRequestModal');
            $this->alert('success', 'Permintaan VPS berhasil dibuat! Silakan lakukan pembayaran.');
            $this->emit('refreshVpsTable');
        } catch (\Exception $e) {
            $this->alert('error', 'Gagal membuat transaksi pembayaran VPS: ' . $e->getMessage());
        }
    }

    public function bypassPayment($id)
    {
        if (!app()->environment('local') && config('app.env') !== 'local') {
            $this->alert('error', 'Bypass pembayaran hanya dapat dilakukan di lingkungan development.');
            return;
        }

        try {
            $vps = VpsRequest::with('user.fasyankes')->findOrFail($id);

            if ($vps->stts !== 'pending') {
                $this->alert('warning', 'Transaksi ini tidak berstatus pending.');
                return;
            }

            $vps->update([
                'stts' => 'dibayar',
            ]);

            // Generate PDF Invoice locally
            $invoice = new InvoiceTransaction();
            $customer = $vps->user;
            $fasyankes = $customer->fasyankes;

            $invoiceData = [
                'order_id' => $vps->order_id,
                'file_name' => $vps->order_id,
                'costumer' => [
                    'name' => Str::upper($fasyankes->nama ?? $customer->name),
                    'email' => Str::lower($fasyankes->email ?? $customer->email),
                    'phone' => $fasyankes->telp ?? '-',
                ],
                'product' => [
                    'name' => 'Layanan VPS Yaski (1 Tahun)',
                    'description' => 'Paket VPS Tahunan',
                    'price' => 3000000,
                    'quantity' => 1,
                ],
            ];
            $invoice->generateInvoice($invoiceData);

            $this->alert('success', 'Pembayaran berhasil di-bypass secara lokal.');
            $this->emit('refreshVpsTable');
        } catch (\Exception $e) {
            $this->alert('error', 'Gagal memproses bypass pembayaran: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $query = VpsRequest::where('user_id', auth()->id())
            ->where(function ($q) {
                $q->where('username_winbox', 'like', '%' . $this->search . '%')
                  ->orWhere('username_cpanel', 'like', '%' . $this->search . '%')
                  ->orWhere('order_id', 'like', '%' . $this->search . '%');
            });

        if ($this->jenis !== 'all') {
            $query->where('stts', $this->jenis);
        }

        $vpsRequests = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('livewire.vps.table', [
            'vpsRequests' => $vpsRequests,
        ]);
    }
}
