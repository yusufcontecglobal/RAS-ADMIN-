<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class EditorTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $taxpayerType;
    private $industrySector;
    private $taxOffice;
    private $economicActivity;
    private $application;
    private $role;

    private $corporateData;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

       

        $this->industrySector = factory(IndustrySector::class)->create();
        $this->taxOffice = factory(TaxOffice::class)->create();
        $this->economicActivity = factory(EconomicActivity::class)->create();
        
        $this->application = factory(Application::class)->create([
            'unique_name' => Application::UNIQUE_NAME_ADMIN
        ]);

        $this->role = factory(Role::class)->create([
            'name' => 'revenue_editor',
        ]);

        $this->user = factory(User::class)->create([
            'changed_default_password' => 1,
            'active' => 1
        ]);
        Artisan::call('passport:install');
        Passport::actingAs($this->user);


        $this->corporateData = [
            "cac_number" => "1223",
            "taxpayer_type_id" => 1,
            "application_id" => 1,
            "role_id" => 5,
            "company_name" => "Mike Micky Ltd.",
            "tin" => "3221",
            "phone" => "+2347000000000",
            "phone_2" => "",
            "email" => "corp1@gmail.com",
            "email_2" => "",
            "industry_sector_id" => 1,
            "tax_office_id" => 1,
            "contact_address" => "123 Main Street"
        ];
    }

    /**
     * 
     * @test
     * 
     */
    public function registerCompany_success_corporateCreated() {

        // act
        $response = $this->post('api/corporates', $this->corporateData);

        // assert
        $response->assertStatus(Response::HTTP_OK)
                ->assertJson([

                ]);

    }
}
