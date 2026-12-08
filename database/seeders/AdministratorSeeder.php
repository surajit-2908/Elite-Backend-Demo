<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdministratorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $administrator_role_id = Role::where(["title" => "Administrator"])->first()->id;

        $administrators = [
            [
                'id' => Str::uuid(),
                'role_id' => $administrator_role_id,
                'first_name' => 'Jeet',
                'last_name' => 'Chowdhury',
                'email_address' => 'jeet.chowdhury@ogmaconceptions.com',
                'email_verified_at' => Carbon::now(),
                'password' => Hash::make("mySecretPassword"),
                'status' => 'approved',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => Str::uuid(),
                'role_id' => $administrator_role_id,
                'first_name' => 'Jerald',
                'last_name' => 'Laury',
                'email_address' => 'jerald.laury@yopmail.com',
                'email_verified_at' => Carbon::now(),
                'password' => Hash::make("dF9wXyEe28PrMcNcnebNp"),
                'status' => 'approved',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        User::insert($administrators);
    }
}
