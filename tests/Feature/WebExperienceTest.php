<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebExperienceTest extends TestCase
{
    public function test_root_redirects_to_the_standalone_frontend(): void
    {
        $this->get('/')
            ->assertRedirect('/frontend/');
    }

    public function test_account_shortcuts_redirect_to_the_matching_frontend_page(): void
    {
        $this->get('/login')->assertRedirect('/frontend/#/login');
        $this->get('/register')->assertRedirect('/frontend/#/register');
        $this->get('/shelf')->assertRedirect('/frontend/#/shelf');
        $this->get('/creator')->assertRedirect('/frontend/#/creator');
    }

    public function test_frontend_html_javascript_and_css_are_available_as_static_files(): void
    {
        $this->assertFileExists(public_path('frontend/index.html'));
        $this->assertFileExists(public_path('frontend/app.js'));
        $this->assertFileExists(public_path('frontend/style.css'));
    }

    public function test_live_server_can_make_cross_origin_api_requests_from_localhost(): void
    {
        $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5500',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/auth/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5500');
    }
}
