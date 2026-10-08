<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A API não tem página inicial: a raiz responde 404 de propósito
     * (routes/web.php). As páginas públicas ficam em /privacidade etc.
     */
    public function test_the_root_url_is_not_exposed(): void
    {
        $this->get('/')->assertNotFound();
    }
}
