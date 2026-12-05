<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder { public function run(): void { foreach(['customer','technician','staff','manager'] as $role){ $password=env('DEMO_PASSWORD'); if($password && app()->environment('local','testing')) DB::table('users')->updateOrInsert(['email'=>$role.'@example.test'],['name'=>ucfirst($role),'role'=>$role,'password_hash'=>Hash::make($password),'is_active'=>true,'email_verified_at'=>now()]); } DB::table('settings')->insertOrIgnore([['key'=>'inspection_fee','value'=>'0'],['key'=>'booking_expiry_days','value'=>'3']]); DB::table('spare_parts')->insertOrIgnore(['name'=>'Demo SSD','quantity'=>10,'unit_price'=>50]); DB::table('services')->insertOrIgnore(['name'=>'Diagnosis','approx_price'=>20]); } }
