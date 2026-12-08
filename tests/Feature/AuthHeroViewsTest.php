<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('login and register pages render curated editorial split shell without theme toggle or quick demo buttons', function () {
    foreach (['/login', '/register'] as $uri) {
        $response = $this->get($uri);

        $response->assertStatus(200)
            ->assertSee('images/hero-sunset-terminal.jpg', false)
            ->assertSee('bg-[#F3F1EC]', false)
            ->assertSee('bg-[#141413]', false)
            ->assertSee('font-display', false)
            ->assertSee('Nusa Freight &bull; Global multimodal freight by sea, air and road', false)
            ->assertDontSee('id="login-theme-toggle"', false)
            ->assertDontSee('id="register-theme-toggle"', false)
            ->assertDontSee('Quick Demo Access', false)
            ->assertDontSee('data-demo-login', false)
            ->assertDontSee('animate-pulse', false)
            ->assertDontSee('—');
    }
});

test('login and register pages respect configured hero image overrides', function () {
    config([
        'cargotrace.hero_images.dark' => 'images/backgrounds/bg-dark.webp',
    ]);

    foreach (['/login', '/register'] as $uri) {
        $this->get($uri)
            ->assertStatus(200)
            ->assertSee('images/backgrounds/bg-dark.webp', false);
    }
});

test('login and register pages render cleanly in Indonesian locale with curated editorial markup', function () {
    $this->from('/login')->get(route('locale.switch', 'id'))->assertRedirect('/login');

    $this->get('/login')
        ->assertStatus(200)
        ->assertSee('<html lang="id"', false)
        ->assertSee('Masuk Operasional')
        ->assertDontSee('Akses Demo Cepat')
        ->assertSee('images/hero-sunset-terminal.jpg', false)
        ->assertDontSee('—');

    $this->get('/register')
        ->assertStatus(200)
        ->assertSee('<html lang="id"', false)
        ->assertSee('Buat Akun Pengirim')
        ->assertSee('Selesaikan Pendaftaran')
        ->assertSee('images/hero-sunset-terminal.jpg', false)
        ->assertDontSee('—');
});
