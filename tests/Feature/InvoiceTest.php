<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Application $application;
    private Corporate $corporate;
    private Assessment $assessment;

    private array $invoiceCreateData;
    private array $invoiceCreateHeader;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->application = factory(Application::class)->create([
            'unique_name' => Application::UNIQUE_NAME_CORPORATE
        ]);
        $this->industrySector = factory(IndustrySector::class)->create();
        $this->taxOffice = factory(TaxOffice::class)->create();
        $this->economicActivity = factory(EconomicActivity::class)->create();
        $this->corporate = factory(Corporate::class)->create([
            'created_by_app_id' => $this->application->id
        ]);  
        $this->role = factory(Role::class)->create([
            'name' => 'corporate_manager',
            'reference_id' => 5,
            'application_id' => $this->application->id,
        ]);

        $user = factory(User::class)->create([
            'active' => true,
            'changed_default_password' => true,
            'corporate_id' =>  $this->corporate->id,
            'application_id' => $this->application->id,
        ]);
        $this->user = $user->fresh();  

        $this->assessment = factory(Assessment::class)->create([
            'user_id' => $this->user->id,
            'corporate_id' =>  $this->corporate->id,
            'payment_status' => 0,
        ]);

        $this->invoiceCreateHeader = [
            'Accept' => 'application/json',
        ];

        $this->invoiceCreateData = [
            'assessment_id' => $this->assessment->id,
        ];

        Artisan::call('passport:install');
        Passport::actingAs($this->user);
    }
    
    /**
     * @test
     *
     * @return void
     */
    public function generateInvoice_success_invoiceGenerated()
    {
        $this->withoutExceptionHandling();

        $response = $this->post('/api/invoices', $this->invoiceCreateData, $this->invoiceCreateHeader);
        
        // assert
        $response->assertStatus(200)
            ->assertJson([
                "status" => true,
                "response" => [
                   'assessment_id' => $this->assessment->id,
                   'corporate_id' => $this->corporate->id,
                ],
                'message' => 'Invoice generated successfully.'
            ]);
    }
}
