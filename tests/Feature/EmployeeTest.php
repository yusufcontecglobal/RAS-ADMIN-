<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    private $corporate;

    private $industrySector;
    private $taxOffice;
    private $economicActivity;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('passport:install');

        $this->industrySector = factory(IndustrySector::class)->create();
        $this->taxOffice = factory(TaxOffice::class)->create();
        $this->economicActivity = factory(EconomicActivity::class)->create();

        $this->application = factory(Application::class)->create([
            'unique_name' => Application::UNIQUE_NAME_CORPORATE
        ]);

        $this->role = factory(Role::class)->create([
            'name' => 'corporate_manager',
        ]);
        
        $this->corporate = factory(Corporate::class)->create();
        $this->user = factory(User::class)->create([
            'corporate_id' => $this->corporate->id,
            'changed_default_password' => 1,
            'active' => 1
        ]);

        Passport::actingAs($this->user);

        $this->bvn = "123abc";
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
        $employee = factory(Employee::class)->create([
            'bvn' => $this->bvn,
            'corporate_id' => $this->corporate->id
        ]);

        // act        
        $response = $this->actingAs($this->user)->post('api/employees-list', [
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
                            'bvn' => $this->bvn,
                        ],
                    ],
                ],
            ]);
    }

}
