<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRootRedirectTest extends TestCase
{
    /**
     * The "Dashboard" breadcrumb links to /admin, which has no page of its own.
     */
    public function test_admin_root_redirects_to_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/dashboard');
    }

    public function test_admin_pages_are_served_by_the_spa(): void
    {
        $this->get('/admin/settings')->assertOk();
    }
}
