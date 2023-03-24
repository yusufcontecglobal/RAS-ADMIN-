<?php

use App\Models\Application;
use App\Models\Individual;
use App\Models\Role;
use App\User;

use Illuminate\Database\Seeder;

class IndividualTableSeeder extends Seeder
{
    private $failures = 0;
 
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run() 
    {
        try {

            $testIndTaxpayerId = 'IND12345678';
            $individual = Individual::where('taxpayer_id', $testIndTaxpayerId)->first();

            if(!$individual) {
                $individual = factory(Individual::class)->create([
                    'taxpayer_id' => $testIndTaxpayerId,
                ]);
            }

            if($individual) {
                $user = User::where('email', 'someone@example.com')->first();
                if(!$user) {
                    $user = factory(User::class)->create([
                        'email' => 'someone@example.com',
                        'password' => bcrypt(11111111),
                        'individual_id' => $individual->id,
                        'role_id' => Role::where('reference_id', 8)->first()->id,
                        'name' => 'John Doe',
                        'active' => true,
                        'changed_default_password' => true,
                        'application_id' => Application::where('name', 'Individual Assessment')->first()->id,
                    ]);
                }
            }

            if(Individual::count() >= 20) {
                dump(['Individual Count' => Individual::count()]);
            } else {
                for($i = 0; $i < 10; $i++) {
                    $individual = factory(Individual::class)->create();
                    
                    factory(User::class)->create([
                        'individual_id' => $individual->id,
                        'role_id' => Role::where('reference_id', 8)->first()->id,
                    ]);
                }
            }
        }
        catch(Throwable $e) {

            if($this->failures > 5) {
                print_r("error: " . $e->getMessage() . " Seeder Error. Failure count for current entity: " . $this->failures);
                return;
            }
            
            $this->failures++;
            $this->run();
        }
    }
}
