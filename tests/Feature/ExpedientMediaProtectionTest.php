<?php

use Illuminate\Support\Facades\Route;

it('requires the matching expediente permission to display protected photos and signatures', function () {
    $routePermissions = [
        'socioeconomic-benefits.insureds.photo' => 'socioeconomic-benefits.insureds.show',
        'socioeconomic-benefits.insureds.signature' => 'socioeconomic-benefits.insureds.show',
        'socioeconomic-benefits.beneficiaries.photo' => 'socioeconomic-benefits.beneficiaries.show',
        'socioeconomic-benefits.pensioners.photo' => 'socioeconomic-benefits.pensioners.show',
        'socioeconomic-benefits.pensioners.signature' => 'socioeconomic-benefits.pensioners.show',
        'socioeconomic-benefits.pensioner-beneficiaries.photo' => 'socioeconomic-benefits.pensioner-beneficiaries.show',
    ];

    foreach ($routePermissions as $routeName => $permission) {
        $route = Route::getRoutes()->getByName($routeName);

        expect($route)->not->toBeNull()
            ->and($route->gatherMiddleware())->toContain('permission:'.$permission);
    }
});

it('does not register the retired legacy API endpoints', function () {
    $this->getJson('/api/users')->assertNotFound();
    $this->postJson('/api/login')->assertNotFound();
    $this->getJson('/api/socioeconomic_benefits/insureds')->assertNotFound();
});

it('keeps the authority signature outside the public document root', function () {
    $privatePath = config('credential_media.authority_signature_path');

    expect($privatePath)->toBe(resource_path('private/coordinador_firma.png'))
        ->and(is_file($privatePath))->toBeTrue()
        ->and(is_file(public_path('images/coordinador_firma.png')))->toBeFalse();
});
