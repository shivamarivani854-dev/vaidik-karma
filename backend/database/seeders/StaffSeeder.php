<?php

namespace Database\Seeders;

use App\Domain\Identity\Staff;
use App\Domain\Shared\Rules;
use App\Models\Admin;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(Staff::ROLES) as $r) {
            Role::findOrCreate($r, 'admin');
        }
        Rules::version();
        if (app()->isProduction()) {
            return; // in production create the first login with: php artisan vkk:make-admin
        }
        foreach (['super_admin' => 'Owner', 'ops_manager' => 'Neha Verma', 'catalog_manager' => 'Amit Saxena', 'quote_executive' => 'Pooja Rawat', 'packer' => 'Suresh Yadav', 'delivery_manager' => 'Imran Khan', 'support_agent' => 'Kavita Singh', 'finance' => 'Rajat Gupta', 'pandit_relations' => 'Alok Dubey', 'jyotish_handler' => 'Meera Joshi'] as $role => $name) {
            $email = ($role === 'super_admin' ? 'admin' : explode('_', $role)[0]).'@vaidikkarma.test';
            Admin::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password'])->syncRoles([$role]);
        }
        foreach (['rider' => 'Ravi Kumar', 'rider2' => 'Deepak Pal'] as $mail => $name) {
            Admin::firstOrCreate(['email' => "{$mail}@vaidikkarma.test"], ['name' => $name, 'phone' => '+919800000001', 'password' => 'password'])->syncRoles(['rider']);
        }
    }
}
