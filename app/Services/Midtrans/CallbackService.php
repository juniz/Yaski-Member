<?php

namespace App\Services\Midtrans;

use App\Models\Transaction;
use App\Services\Midtrans\Midtrans;
use Midtrans\Notification;

class CallbackService extends Midtrans
{
    protected $notification;
    protected $order;
    protected $grossAmount;
    protected $serverKey;

    public function __construct()
    {
        parent::__construct();

        $this->serverKey = config('midtrans.serverKey');
        $this->_handleNotification();
    }

    public function isSignatureKeyVerified()
    {
        return ($this->_createLocalSignatureKey() == $this->notification->signature_key);
    }

    public function isSuccess()
    {
        $statusCode = $this->notification->status_code;
        $transactionStatus = $this->notification->transaction_status;
        $fraudStatus = !empty($this->notification->fraud_status) ? ($this->notification->fraud_status == 'accept') : true;

        return ($statusCode == 200 && $fraudStatus && ($transactionStatus == 'capture' || $transactionStatus == 'settlement'));
    }

    public function isExpire()
    {
        return ($this->notification->transaction_status == 'expire');
    }

    public function isCancelled()
    {
        return ($this->notification->transaction_status == 'cancel');
    }

    public function getNotification()
    {
        return $this->notification;
    }

    public function getOrder()
    {
        return $this->order;
    }

    protected function _createLocalSignatureKey()
    {
        $orderId = $this->notification->order_id;
        $statusCode = $this->notification->status_code;
        $grossAmount = $this->grossAmount . '.00';
        $serverKey = $this->serverKey;
        $input = $orderId . $statusCode . $grossAmount . $serverKey;
        $signature = openssl_digest($input, 'sha512');

        return strtolower($signature);
    }

    protected function _handleNotification()
    {
        if (app()->environment('testing')) {
            $data = json_decode(request()->getContent(), true) ?? [];
            $notification = new class((object)$data) {
                private $response;
                public function __construct($response) {
                    $this->response = $response;
                }
                public function __get($name) {
                    return $this->response->$name ?? null;
                }
                public function getResponse() {
                    return $this->response;
                }
            };
        } else {
            $notification = new Notification();
        }
        $orderNumber = $notification->order_id;

        // Set default notification property first so _createLocalSignatureKey can read it safely
        $this->notification = $notification;

        if (strpos($orderNumber, 'VPS-PAY-') === 0) {
            $order = \App\Models\VpsRequest::where('payment_order_id', $orderNumber)->first();
            $this->grossAmount = 3000000;
        } elseif (strpos($orderNumber, 'VPS-') === 0) {
            $order = \App\Models\VpsRequest::where('order_id', $orderNumber)->first();
            $this->grossAmount = 3000000;
        } else {
            $order = Transaction::where('order_id', $orderNumber)->first();
            $peserta = $order ? $order->peserta : [];
            $this->grossAmount = 0;
            foreach ($peserta as $key => $value) {
                $this->grossAmount += $value->harga;
            }
        }
        strval($this->grossAmount);
        $this->order = $order;
    }
}
