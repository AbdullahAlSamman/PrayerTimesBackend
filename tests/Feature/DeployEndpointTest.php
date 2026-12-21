<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployEndpointTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'a-very-long-random-deploy-token-0123456789';

    public function test_disabled_without_a_configured_token(): void
    {
        config(['deploy.token' => null]);

        $this->postJson('/_deploy/migrate')->assertNotFound();
        $this->postJson('/_deploy/migrate', [], ['Authorization' => 'Bearer '])->assertNotFound();
    }

    public function test_disabled_when_token_is_too_short(): void
    {
        config(['deploy.token' => 'short']);

        $this->postJson('/_deploy/migrate', [], ['Authorization' => 'Bearer short'])->assertNotFound();
    }

    public function test_wrong_token_is_404(): void
    {
        config(['deploy.token' => self::TOKEN]);

        $this->postJson('/_deploy/migrate', [], ['Authorization' => 'Bearer nope'])->assertNotFound();
        $this->postJson('/_deploy/migrate')->assertNotFound();
    }

    public function test_get_is_not_allowed(): void
    {
        config(['deploy.token' => self::TOKEN]);

        $this->getJson('/_deploy/migrate', ['Authorization' => 'Bearer '.self::TOKEN])->assertStatus(405);
    }

    public function test_correct_token_runs_migrations(): void
    {
        config(['deploy.token' => self::TOKEN]);

        $this->postJson('/_deploy/migrate', [], ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'migrate']);
    }
}
