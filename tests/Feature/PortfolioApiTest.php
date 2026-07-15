<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortfolioApiTest extends TestCase
{
    public function test_health_endpoint()
    {
        $response = $this->getJson('/api/health');
        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'data' => ['status', 'timestamp', 'version']]);
    }

    public function test_about_endpoint()
    {
        $response = $this->getJson('/api/about');
        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'data']);
    }

    public function test_projects_endpoint()
    {
        $response = $this->getJson('/api/projects');
        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'data']);
    }

    public function test_skills_endpoint()
    {
        $response = $this->getJson('/api/skills');
        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'data']);
    }

    public function test_experience_endpoint()
    {
        $response = $this->getJson('/api/experience');
        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'data']);
    }
    
    public function test_not_found_endpoint()
    {
        $response = $this->getJson('/api/unknown-endpoint-test');
        $response->assertStatus(404)
                 ->assertJsonStructure(['success', 'message']);
    }
}
