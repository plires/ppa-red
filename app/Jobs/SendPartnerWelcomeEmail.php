<?php

namespace App\Jobs;

use App\Mail\PartnerWelcomeMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendPartnerWelcomeEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const LINK_VALID_HOURS = 48;

    protected $partner;

    public function __construct(User $partner)
    {
        $this->partner = $partner;
    }

    public function handle(): void
    {
        // Every (re)send renews the 48h window. The signed URL only depends on the
        // partner id, so it is identical across resends and older emails keep
        // working while the window is open; expiry is enforced server-side.
        $this->partner->forceFill([
            'welcome_expires_at' => now()->addHours(self::LINK_VALID_HOURS),
        ])->save();

        $setPasswordUrl = URL::signedRoute('partner.activation.show', ['user' => $this->partner->id]);

        Mail::to($this->partner->email)->send(new PartnerWelcomeMail($this->partner, $setPasswordUrl));
    }
}
