<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_privacy_page_renders_with_privacy_doc(): void
    {
        $this->get('/privacidad')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Legal')
                ->where('doc', 'privacy'));
    }

    public function test_terms_page_renders_with_terms_doc(): void
    {
        $this->get('/terminos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Legal')
                ->where('doc', 'terms'));
    }
}
