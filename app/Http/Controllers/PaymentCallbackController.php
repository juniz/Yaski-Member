<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Services\Midtrans\CallbackService;
use App\Jobs\SendMailTransaction;
use Illuminate\Support\Str;
use App\Invoice\Transaction as InvoiceTransaction;

class PaymentCallbackController extends Controller
{
    public function receive()
    {
        try {
            $callback = new CallbackService;

            if ($callback->isSignatureKeyVerified()) {
                $notification = $callback->getNotification();
                $order = $callback->getOrder();

                if ($callback->isSuccess()) {
                    if (strpos($notification->order_id, 'VPS-') === 0) {
                        $vps = $order;
                        $vps->load('user.fasyankes');

                        if (strpos($notification->order_id, 'VPS-PAY-') === 0) {
                            $vps->update([
                                'stts' => 'aktif',
                                'expired_at' => now()->addYear(),
                            ]);
                        } else {
                            $vps->update([
                                'stts' => 'dibayar',
                            ]);
                        }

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
                    } else {
                        $transaction = Transaction::where('order_id', $order->order_id)->first();
                        $transaction->update([
                            'stts' => 'dibayar',
                        ]);

                        $workshop = $transaction->workshop;
                        $invoice = new InvoiceTransaction();

                        foreach ($transaction->peserta as $peserta) {
                            $data = [
                                'order_id' => $order->order_id,
                                'file_name' => $order->order_id,
                                'costumer' => [
                                    'name' => Str::upper($peserta->nama),
                                    'email' => Str::lower($peserta->email),
                                    'phone' => $peserta->telp,
                                ],
                                'product' => [
                                    'name' => $workshop->nama,
                                    'description' =>  $peserta->paket,
                                    'price' =>  $peserta->harga,
                                    'quantity' => 1,
                                ],
                            ];
                            $invoice->generateInvoice($data);

                            $params = [
                                'order_id' => $order->order_id,
                                'email' => Str::lower($peserta->email),
                                'workshop' => $transaction->workshop->nama,
                                'nama' => Str::upper($peserta->nama),
                                'pesanan' => $peserta->paket,
                                'total' => $peserta->harga,
                                'jml' => 1,
                                'harga' => $peserta->harga,
                                'invoice' => $order->order_id . '.pdf',
                            ];

                            SendMailTransaction::dispatchSync($params);
                        }
                    }
                }

                if ($callback->isExpire()) {
                    if (strpos($notification->order_id, 'VPS-') === 0) {
                        if (strpos($notification->order_id, 'VPS-PAY-') !== 0) {
                            $order->update([
                                'stts' => 'kadaluarsa',
                            ]);
                        }
                    } else {
                        Transaction::where('order_id', $order->order_id)->update([
                            'stts' => 'kadaluarsa',
                        ]);
                    }
                }

                if ($callback->isCancelled()) {
                    if (strpos($notification->order_id, 'VPS-') === 0) {
                        if (strpos($notification->order_id, 'VPS-PAY-') !== 0) {
                            $order->update([
                                'stts' => 'batal',
                            ]);
                        }
                    } else {
                        Transaction::where('order_id', $order->order_id)->update([
                            'stts' => 'batal',
                        ]);
                    }
                }

                return response()
                    ->json([
                        'success' => true,
                        'message' => 'Notification successfully processed',
                    ]);
            } else {
                return response()
                    ->json([
                        'error' => true,
                        'message' => 'Signature key not verified',
                    ], 403);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
