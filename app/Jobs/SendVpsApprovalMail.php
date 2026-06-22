<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\VpsApprovalMail;
use App\Models\VpsRequest;

class SendVpsApprovalMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $vps;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(VpsRequest $vps)
    {
        $this->vps = $vps;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $recipient = $this->vps->user->email;
        Mail::to($recipient)->send(new VpsApprovalMail($this->vps));
    }
}
