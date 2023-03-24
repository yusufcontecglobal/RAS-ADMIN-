<?php

namespace Tests\Feature;

use App\Models\EconomicActivity;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class EconomicActivityTest extends TestCase
{
    use RefreshDatabase;

    private $eonomicActivityName;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->name = "Activity A";

        Artisan::call('passport:install');
    }
    
    /**
     * get all industry sectors
     * 
     * @test
     *
     * @return void
     */
    public function index_success_eonomicActivitiesReturned()
    {
        
        $this->withoutExceptionHandling();

        // arrange
        factory(EconomicActivity::class)->create(['name' => $this->name]);

        // act        
        $response = $this->get('api/economic-activities');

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
