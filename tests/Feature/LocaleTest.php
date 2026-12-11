<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pilihan_bahasa_disimpan_di_cookie(): void
    {
        $this->from('/login')->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect('/login')
            ->assertCookie('locale', 'en');
    }

    public function test_halaman_masuk_mengikuti_cookie(): void
    {
        $this->withCookie('locale', 'en')->get(route('login'))->assertOk()->assertSee('Sign up');
        $this->withCookie('locale', 'id')->get(route('login'))->assertOk()->assertSee('Daftar');
    }

    public function test_bahasa_lain_ditolak(): void
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }
}
