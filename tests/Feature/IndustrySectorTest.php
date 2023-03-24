<?php

namespace Tests\Feature;

use App\Models\IndustrySector;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class IndustrySectorTest extends TestCase
{
    use RefreshDatabase;

    private $industrySectorName;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->name = "Health";

        Artisan::call('passport:install');
    }
    
    /**
     * get all industry sectors
     * 
     * @test
     *
     * @return void
     */
    public function index_success_industrySectorsReturned()
    {
        $this->withoutExceptionHandling();

        // arrange
        factory(IndustrySector::class)->create(['name' => $this->name]);

        // act        
        $response = $this->get('api/industry-sectors');

        // assert
        $response->assertStatus(200)
            ->assertJson([
                "status" => true,
                "response" => [
                    [
                        "name" => $this->name,
                    ]
                ]
            ]);
    }
}
