<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_root_to_filho_when_unauthenticated(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/filho');
    }
}
