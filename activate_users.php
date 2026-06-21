<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\User;
use Illuminate\Support\Facades\DB;

// Activate all users and mark them as having changed password
$count = DB::table('users')->update([
    'active' => 1,
    'changed_default_password' => 1
]);

echo "✓ Updated $count users to be active\n";

// Also create a specific test user if needed
if (!User::where('email', 'admin@test.com')->exists()) {
    User::create([
        'name' => 'Test Admin',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
        'phone' => '08000000000',
        'active' => 1,
        'email_verified_at' => now(),
        'changed_default_password' => 1,
        'application_id' => 2,
        'role_id' => 1,
        'tax_office_id' => 1,
        'taxpayer_type_id' => 1,
    ]);
    echo "✓ Created test user: admin@test.com / password\n";
}
?>
