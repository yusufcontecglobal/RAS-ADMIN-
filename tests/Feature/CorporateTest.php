<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Corporate;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Tests\TestCase;

class CorporateTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    private $corporateName;

    private $industrySector;
    private $taxOffice;
    private $economicActivity;
    private $application;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->application = factory(Application::class)->create([
            'unique_name' => Application::UNIQUE_NAME_ADMIN
        ]);

        $this->role = factory(Role::class)->create([
            'name' => 'revenue_manager',
        ]);
        
        $this->cac_number = "123abc";
        $this->industrySector = factory(IndustrySector::class)->create();
        $this->taxOffice = factory(TaxOffice::class)->create();
        $this->economicActivity = factory(EconomicActivity::class)->create();

        $this->user = factory(User::class)->create([
            'changed_default_password' => 1,
            'active' => 1
        ]);
        
        Artisan::call('passport:install');
        Passport::actingAs($this->user);

    }

    /**
     * get all industry sectors
     * 
     * @test
     *
     * @return void
     */
    public function index_success_corporatesReturned()
    {
        // arrange
        $corporate = factory(Corporate::class)->create([
            'cac_number' => $this->cac_number
        ]);

        // act        
        $response = $this->actingAs($this->user)->post('api/corporates-list', [
            'accept' => 'application/json'
        ]);

        // assert
        $response->assertStatus(200)
            ->assertJson([
                "status" => true,
                "response" => [
                    'current_page' => 1,
                    "data" => [
                        [
                            "id" => 1,
                            'cac_number' => $this->cac_number,
                        ],
                    ],
                ],
            ]);
    }
}
