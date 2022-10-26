<?php

namespace Tests\Feature;

use App\Models\TaxOffice;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TaxOfficeTest extends TestCase
{
    use RefreshDatabase;

    private $taxOfficeName;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->name = "Tax Office A";

        Artisan::call('passport:install');
    }

    /**
     * get all industry sectors
     * 
     * @test
     *
     * @return void
     */
    public function index_success_taxOfficesReturned()
    {
        $this->withoutExceptionHandling();

        // arrange
        factory(TaxOffice::class)->create([
            'name' => $this->name
        ]);

        // act        
        $response = $this->get('api/tax-offices');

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
