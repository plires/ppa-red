<?php

use App\Jobs\SendPartnerWelcomeEmail;
use App\Mail\PartnerWelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => $this->withoutVite());

function sendWelcomeAndGetUrl(User $partner): string
{
    $url = null;

    Mail::fake();
    (new SendPartnerWelcomeEmail($partner))->handle();
    Mail::assertSent(PartnerWelcomeMail::class, function ($mail) use (&$url) {
        $url = $mail->setPasswordUrl;

        return true;
    });

    return $url;
}

function pendingPartner(): User
{
    return User::factory()->partner()->pendingActivation()->create();
}

it('sends the same welcome link on every resend', function () {
    $partner = pendingPartner();

    $first = sendWelcomeAndGetUrl($partner);
    $this->travel(3)->days();
    $second = sendWelcomeAndGetUrl($partner->fresh());

    expect($second)->toBe($first);
});

it('keeps the welcome link valid for 48 hours', function () {
    $partner = pendingPartner();
    $url = sendWelcomeAndGetUrl($partner);

    $this->travel(47)->hours();

    $this->get($url)->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/ActivateAccount')->where('expired', false));
});

it('expires the welcome link after 48 hours', function () {
    $partner = pendingPartner();
    $url = sendWelcomeAndGetUrl($partner);

    $this->travel(49)->hours();

    $this->get($url)->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/ActivateAccount')->where('expired', true));

    $this->post($url, ['password' => 'Secreta123!', 'password_confirmation' => 'Secreta123!'])
        ->assertSessionHasErrors('password');

    expect($partner->fresh()->isActivated())->toBeFalse();
});

it('renews 48 hours on resend and revives links from older emails', function () {
    $partner = pendingPartner();
    $oldUrl = sendWelcomeAndGetUrl($partner);

    $this->travel(49)->hours();
    sendWelcomeAndGetUrl($partner->fresh());
    $this->travel(47)->hours();

    $this->get($oldUrl)->assertInertia(fn ($page) => $page->where('expired', false));
});

it('activates the partner and sets the password through the welcome link', function () {
    $partner = pendingPartner();
    $url = sendWelcomeAndGetUrl($partner);

    $this->post($url, ['password' => 'Secreta123!', 'password_confirmation' => 'Secreta123!'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $partner->refresh();
    expect($partner->isActivated())->toBeTrue()
        ->and($partner->email_verified_at)->not->toBeNull()
        ->and($partner->welcome_expires_at)->toBeNull()
        ->and(Hash::check('Secreta123!', $partner->password))->toBeTrue();
});

it('rejects the welcome link once the partner is activated', function () {
    $partner = pendingPartner();
    $url = sendWelcomeAndGetUrl($partner);

    $this->post($url, ['password' => 'Secreta123!', 'password_confirmation' => 'Secreta123!']);
    $this->post($url, ['password' => 'Otra12345!', 'password_confirmation' => 'Otra12345!'])
        ->assertSessionHasErrors('password');

    expect(Hash::check('Secreta123!', $partner->fresh()->password))->toBeTrue();
});

it('rejects a tampered welcome link', function () {
    $partner = pendingPartner();
    $other = pendingPartner();
    sendWelcomeAndGetUrl($other);
    $url = sendWelcomeAndGetUrl($partner);

    $tampered = str_replace('/activate/'.$partner->id, '/activate/'.$other->id, $url);

    $this->get($tampered)->assertForbidden();
    $this->post($tampered, ['password' => 'Secreta123!', 'password_confirmation' => 'Secreta123!'])
        ->assertForbidden();

    expect($other->fresh()->isActivated())->toBeFalse();
});

it('requires a confirmed password to activate', function () {
    $partner = pendingPartner();
    $url = sendWelcomeAndGetUrl($partner);

    $this->post($url, ['password' => 'Secreta123!', 'password_confirmation' => 'otra'])
        ->assertSessionHasErrors('password');

    expect($partner->fresh()->isActivated())->toBeFalse();
});

it('keeps the forgot-password token expiring after 60 minutes', function () {
    expect(config('auth.passwords.users.expire'))->toBe(60);
});
