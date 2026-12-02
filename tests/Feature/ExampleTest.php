<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Root CRM route redirects unauthenticated visitors to login and login page renders cleanly.
     */
    public function test_root_redirects_to_login_and_login_screen_returns_ok(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Đăng Nhập Hệ Thống');
    }
}
