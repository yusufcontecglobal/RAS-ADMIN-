<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\RegisteredUserOtp;
use App\Models\RegistrationProcess;
use App\Models\Role;
use App\Models\TaxOffice;
use App\Models\TaxpayerType;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $taxpayerType;
    private $industrySector;
    private $taxOffice;
    private $economicActivity;
    private $application;
    private $role;

    private $userSignupStepOneDataTd;
    private $userSignupDataTd;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('passport:install');

        $this->taxpayerType = factory(TaxpayerType::class)->make([
            'name' => 'Corporate',
        ]);

        $this->industrySector = factory(IndustrySector::class)->make();
        $this->taxOffice = factory(TaxOffice::class)->make();
        $this->economicActivity = factory(EconomicActivity::class)->make();
        $this->application = factory(Application::class)->make([
            'unique_name' => Application::UNIQUE_NAME_CORPORATE
        ]);

        $this->role = factory(Role::class)->make([
            'name' => 'corporate_manager',
            'reference_id' => 5,
            'application_id' => $this->application->id,
        ]);

        // signup data test doubles

        $this->userSignupStepOneDataTd = [
            'taxpayer_type_id' => 1,
            'cac_number' => '123abc',
        ];

        $this->userSignupDataTd = [
            "cac_number" => "123abc",
            "company_name" => "Mike Micky Ltd.",
            "tin" => "aaaaaa",
            "phone" => "+2347000000000",
            "phone_2" => "",
            "email" => "r1@gmail.com",
            "email_2" => "",
            "contact_address" => "123 Main Street",
        ];
    }

    /**
     * test user registration via API
     *
     * @test
     * 
     * @return void 
     */
    public function registrationStepOne_success_stepOneSaved()
    {
        // arrange
        $this->withoutExceptionHandling();
        
        // act
        $response = $this->post('api/auth/signup/step1', $this->userSignupStepOneDataTd);
       
        // assert
        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                "status" => true,
                'response' => [
                    "taxpayer_type_id" => 1,
                    "cac_number" => "123abc",            
                ]
            ]);
    }

    /**
     * test user registration via API
     *
     * @test
     * 
     * @return void 
     */
    public function signup_success_userCreated()
    {
        // arrange
        // $this->withoutExceptionHandling();
        
        // act
        $stepOneResponse = $this->post('api/auth/signup/step1', $this->userSignupStepOneDataTd);

        $data = array_merge($this->userSignupDataTd, [
            'taxpayer_type_id' => $this->taxpayerType->id,
            'industry_sector_id' => $this->industrySector->id,
            'tax_office_id' => $this->taxOffice->id,
            'cac_number' => $stepOneResponse['response']['cac_number'],
            "created_by_app_id" => $this->application->id,
        ]);

        $response = $this->post('api/auth/signup', $data);

        // get the just created user
        $user = User::first();

        // verify user
        $this->assertEquals($this->userSignupDataTd['email'], $user->email);

        // verify response
        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                "status" => true,
                "message" => "Account created. Failed to send sign up email.",
                "response" =>  [
                    "corporate" => [
                        "email" => $this->userSignupDataTd['email'],
                    ],
                    "user" => [
                        "email" => $this->userSignupDataTd['email'],
                    ],
                ],
            ]);
    }

    /**
     * 
     * @test
     * 
     * @return void
     */
    public function signup_failure_mustSupplyRequiredFields() {

        $stepOneResponse = $this->post('api/auth/signup/step1', $this->userSignupStepOneDataTd);
        $stepOneResponse->assertStatus(Response::HTTP_OK)
            ->assertJson([
                "status" => true,
                'response' => [
                    "taxpayer_type_id" => 1,
                    "cac_number" => "123abc",            
                ]
            ]);

        
        $data = array_merge($this->userSignupDataTd, [
            'taxpayer_type_id' => $this->taxpayerType->id,
            'role_id' => $this->role->reference_id,
            'industry_sector_id' => $this->industrySector->id,
            'tax_office_id' => $this->taxOffice->id,
            'application_id' => $this->application->id,
        ]);

        // arrange
        collect([
            'company_name', 'tin', 'contact_address', 
            'industry_sector_id', 
        ])->each(function($field) use ($data) {
            
            // arrange
            $payload = array_merge($data, [$field => ""]);

            // act
            $response = $this->post('/api/auth/signup', $payload);

            // assert
            $response->assertStatus(Response::HTTP_OK)
                ->assertJson([
                    "status" => false,
                    'response' => [
                        [
                            'field' => $field,
                            'message' => 'The ' . str_replace("_", " ", $field) . ' field is required.'
                        ]
                    ],
                    "message" => "validation not passed"
                ]);
        });
    }

    /**
     * Test user login via API
     *
     * @test
     * 
     * @return void
     */
    public function login_success_firstTimeLoginSuccessResponse()
    {
        // arrange
        $this->withoutExceptionHandling();

        $password = '12345678';

        $user = factory(User::class)->make([
            'email' => 'someone@gmail.com',
            'password' => bcrypt($password),
            'active' => 1,
        ]);

        $user->fresh();

        // act
        $response = $this->post('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
            'otp' => 1233
        ]);

       // assert
       $response->assertStatus(Response::HTTP_OK)
        ->assertJson([
            "status" => false,
            'message' => 'Login credentials valid. You need to change your default password to proceed further'
        ]);
    }

    /**
     * Test user login via API
     *
     * @test
     * 
     * @return void
     */
    public function login_success_userLoggedIn()
    {
        // arrange
        $this->withoutExceptionHandling();

        $password = '12345678';

        $user = factory(User::class)->make([
            'email' => 'someone@gmail.com',
            'password' => bcrypt($password),
            'active' => true,
            'changed_default_password' => true,
        ]);

        $user->fresh();

        // act

        // create otp
        $otp = 123;
        $expiredTime = Carbon::now()->addMinutes(10);
        $otpdata['email'] = $user->email;
        $otpdata['expired_at'] = $expiredTime;
        $otpdata['otp'] = $otp;

        RegisteredUserOtp::create($otpdata);

        // login
        $response = $this->post('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
            'otp' => $otp,
        ]);

       // assert
       $response->assertStatus(Response::HTTP_OK)
        ->assertJson([
            "status" => true,
            'message' => 'login successful'
        ]);
    }

    /**
     * 
     * @test
     * 
     * @return void
     */
    public function login_failure_emailMustBeValid() {
        // Act
        $response = $this->post('api/auth/login', 
            array_merge(
                $this->userSignupDataTd, 
                ['email' => 'not a valid email']
            )
        );

        // Assert
        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                "status" => false,
                "response" => [
                    [
                        "field" => "email",
                        "message" => "The email must be a valid email address."
                    ],
                ]
            ]);
    }
}
