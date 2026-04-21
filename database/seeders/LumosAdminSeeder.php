<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Lumos\LumosUser;
use Illuminate\Support\Facades\Hash;

class LumosAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminIds = [1, 2];
        $adminPassword = '123456';

        foreach ($adminIds as $adminId) {
            $user = LumosUser::find($adminId);
            
            if ($user) {
                $user->lumos_role_id = 1; // Admin role
                // Password will be automatically hashed due to the 'hashed' cast in the model
                $user->password = $adminPassword;
                $user->save();
                
                $this->command->info("Updated Lumos User ID {$adminId}: Set role to admin (1) and password to '{$adminPassword}'");
            } else {
                $this->command->warn("Lumos User with ID {$adminId} not found.");
            }
        }
        
        $this->command->info('Lumos Admin accounts updated successfully!');
    }
}
