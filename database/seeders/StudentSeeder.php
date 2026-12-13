<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * 47 sample students = 5 pages of 10, so pagination can be tested.
     */
    public function run(): void
    {
        Student::factory()->count(47)->create();
    }
}
