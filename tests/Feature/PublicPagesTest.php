<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_care_pages_render(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Your health deserves');
        $this->get(route('doctors.index'))->assertOk()->assertSee('Available clinicians');
        $this->get(route('login'))->assertOk()->assertSee('Sign in to MediBridge');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
    }
}
