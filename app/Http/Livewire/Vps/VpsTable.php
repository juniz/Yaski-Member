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
        
        $email = strtolower(auth()->user()->email);

        $this->username_winbox = $email;
        $this->username_cpanel = $email;

        $this->password_winbox = Str::random(12);
        $this->password_cpanel = Str::random(12);

        $this->dispatchBrowserEvent('openRequestModal');
    }

    public function submitRequest()
    {
        $this->username_cpanel = strtolower(auth()->user()->email);

        $this->validate([
            'username_winbox' => 'required|string|min:3|max:100',
            'password_winbox' => 'required|string|min:6|max:50',
            'username_cpanel' => 'required|string|min:3|max:100',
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
            $order_id = 'VPS-' . date('YmdHis') . '-' . rand(1000, 9999);

            // Check if user has already used their trial
            $eligibleForTrial = !VpsRequest::where('user_id', auth()->id())
                ->whereNotNull('trial_ends_at')
                ->exists();

            if ($eligibleForTrial) {
                // Free 7-day trial request, no Midtrans transaction upfront
                VpsRequest::create([
                    'user_id' => auth()->id(),
                    'order_id' => $order_id,
                    'snap_token' => null,
                    'username_winbox' => $this->username_winbox,
                    'password_winbox' => $this->password_winbox,
                    'username_cpanel' => $this->username_cpanel,
                    'password_cpanel' => $this->password_cpanel,
                    'stts' => 'pending',
                ]);

                $this->dispatchBrowserEvent('closeRequestModal');
                $this->alert('success', 'Permintaan VPS Trial 7 Hari berhasil dibuat! Menunggu persetujuan Admin.');
                $this->emit('refreshVpsTable');
            } else {
                // Already used trial. Must pay upfront.
                // Set Midtrans Config
                \Midtrans\Config::$serverKey = config('midtrans.serverKey');
                \Midtrans\Config::$isProduction = config('midtrans.isProduction', false);
                \Midtrans\Config::$isSanitized = config('midtrans.isSanitized', true);
                \Midtrans\Config::$is3ds = config('midtrans.is3ds', true);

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

                if (app()->environment('testing')) {
                    $snapToken = (object) ['redirect_url' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token'];
                } else {
                    $snapToken = \Midtrans\Snap::createTransaction($params);
                }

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
                $this->alert('success', 'Permintaan VPS berhasil dibuat! Silakan lakukan pembayaran karena Anda sudah pernah menggunakan masa trial.');
                $this->emit('refreshVpsTable');
            }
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

            if ($vps->stts === 'pending') {
                $vps->update([
                    'stts' => 'dibayar',
                ]);
            } elseif ($vps->stts === 'aktif' || $vps->stts === 'kadaluarsa') {
                $vps->update([
                    'stts' => 'aktif',
                    'expired_at' => now()->addYear(),
                ]);
            } else {
                $this->alert('warning', 'Status transaksi tidak valid untuk bypass pembayaran.');
                return;
            }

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

    public function payExtension($id)
    {
        try {
            $vps = VpsRequest::findOrFail($id);

            // Set Midtrans Config
            \Midtrans\Config::$serverKey = config('midtrans.serverKey');
            \Midtrans\Config::$isProduction = config('midtrans.isProduction', false);
            \Midtrans\Config::$isSanitized = config('midtrans.isSanitized', true);
            \Midtrans\Config::$is3ds = config('midtrans.is3ds', true);

            $payment_order_id = 'VPS-PAY-' . date('YmdHis') . '-' . rand(1000, 9999);

            $params = [
                'transaction_details' => [
                    'order_id' => $payment_order_id,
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

            if (app()->environment('testing')) {
                $snapToken = (object) ['redirect_url' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token'];
            } else {
                $snapToken = \Midtrans\Snap::createTransaction($params);
            }

            $vps->update([
                'payment_order_id' => $payment_order_id,
                'snap_token' => $snapToken->redirect_url,
            ]);

            $this->alert('success', 'Transaksi perpanjangan berhasil dibuat! Anda akan dialihkan ke halaman pembayaran.');
            return redirect()->away($snapToken->redirect_url);
        } catch (\Exception $e) {
            $this->alert('error', 'Gagal membuat transaksi pembayaran perpanjangan: ' . $e->getMessage());
        }
    }

    public function render()
    {
        VpsRequest::autoExpire();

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
