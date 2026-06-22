<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\VpsRequest;

class VpsApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public $vps;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(VpsRequest $vps)
    {
        $this->vps = $vps;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope()
    {
        return new Envelope(
            subject: 'Persetujuan & Aktivasi Layanan VPS Yaski',
            from: 'noreply.khanzaindonesia@gmail.com',
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content()
    {
        return new Content(
            view: 'emails.vps_approval',
            with: [
                'vps' => $this->vps,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array
     */
    public function attachments()
    {
        $attachments = [];
        $pdfPath = storage_path('app/public/invoices/' . $this->vps->order_id . '.pdf');

        if (file_exists($pdfPath)) {
            $attachments[] = Attachment::fromPath($pdfPath)
                ->as('Invoice-' . $this->vps->order_id . '.pdf')
                ->withMime('application/pdf');
        }

        return $attachments;
    }
}
