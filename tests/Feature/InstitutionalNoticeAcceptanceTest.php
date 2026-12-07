<?php

use App\Models\InstitutionalNoticeAcceptance;
use App\Models\User;
use App\Support\InstitutionalNotice;

beforeEach(function () {
    config(['institutional_notice.enabled' => true]);
});

test('users without an acceptance are redirected to the institutional notice', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('institutional-notice.show'));
});

test('the institutional notice is shown as a non-dismissible modal page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('institutional-notice.show'))
        ->assertOk()
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Cerrar sesión');
});

test('users cannot record acceptance without checking the agreement', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('institutional-notice.show'))
        ->post(route('institutional-notice.accept'))
        ->assertRedirect(route('institutional-notice.show'))
        ->assertSessionHasErrors('accepted');

    expect(InstitutionalNoticeAcceptance::query()->count())->toBe(0);
});

test('users can accept the notice and then access the system', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('institutional-notice.accept'), ['accepted' => '1'])
        ->assertRedirect(route('dashboard'));

    $acceptance = InstitutionalNoticeAcceptance::query()
        ->where('user_id', $user->id)
        ->firstOrFail();

    expect($acceptance->notice_hash)->toBe(InstitutionalNotice::contentHash())
        ->and($acceptance->accepted_at)->not->toBeNull();

    $this->get(route('dashboard'))->assertOk();
});

test('changing the notice content requires a new acceptance', function () {
    $user = User::factory()->create();

    $user->institutionalNoticeAcceptance()->create([
        'notice_hash' => hash('sha256', 'previous notice'),
        'accepted_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('institutional-notice.show'));
});

test('web access is not gated while the feature is disabled', function () {
    config(['institutional_notice.enabled' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk();
});
