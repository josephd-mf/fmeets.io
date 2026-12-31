<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_pages_show_coming_soon_without_a_bypass(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->get('/')->assertStatus(503)->assertSeeText('Furmeets.io is coming soon');
            $this->get('/?bypass=YES')->assertStatus(503);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_bypass_query_grants_access_for_the_rest_of_the_session(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->get('/?bypass=yes')->assertOk()->assertSeeText('Events this week');
            $this->get('/privacy')->assertOk()->assertSeeText('Privacy policy');
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
