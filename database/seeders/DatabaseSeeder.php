<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create demo school
        $school = School::create([
            'name' => 'Greenfield High School',
            'address' => '123 Main Street, Johannesburg, 2001',
            'email' => 'admin@greenfield.edu.za',
            'phone' => '+27115551234',
            'code' => 'GHS-001',
            'is_active' => true,
        ]);

        // 2. Create school admin
        User::create([
            'name' => 'School Admin',
            'email' => 'admin@greenfield.edu.za',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'school_id' => $school->id,
            'email_verified_at' => now(),
        ]);

        // 3. Create demo students
        $studentsData = [
            [
                'name' => 'Thabo Mokoena',
                'email' => 'thabo@student.greenfield.edu.za',
                'grade' => 'Grade 11',
                'class' => '11B',
                'phone' => '+27821234567',
                'seller_level' => 'silver',
                'total_sales' => 47,
                'seller_rating' => 4.80,
                'events_participated' => 3,
            ],
            [
                'name' => 'Lerato Nkosi',
                'email' => 'lerato@student.greenfield.edu.za',
                'grade' => 'Grade 12',
                'class' => '12A',
                'phone' => '+27839876543',
                'seller_level' => 'gold',
                'total_sales' => 63,
                'seller_rating' => 4.90,
                'events_participated' => 6,
            ],
            [
                'name' => 'Sipho Dlamini',
                'email' => 'sipho@student.greenfield.edu.za',
                'grade' => 'Grade 10',
                'class' => '10C',
                'phone' => '+27765432198',
                'seller_level' => 'bronze',
                'total_sales' => 5,
                'seller_rating' => 4.20,
                'events_participated' => 1,
            ],
        ];

        foreach ($studentsData as $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'role' => 'student',
                'school_id' => $school->id,
                'email_verified_at' => now(),
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'school_id' => $school->id,
                'student_number' => Student::generateStudentNumber(),
                'grade' => $data['grade'],
                'class' => $data['class'],
                'phone' => $data['phone'],
                'seller_level' => $data['seller_level'],
                'is_verified' => true,
                'total_sales' => $data['total_sales'],
                'seller_rating' => $data['seller_rating'],
                'events_participated' => $data['events_participated'],
            ]);

            Wallet::create([
                'student_id' => $student->id,
                'balance' => fake()->randomFloat(2, 100, 2000),
                'total_earned' => fake()->randomFloat(2, 500, 5000),
                'total_spent' => fake()->randomFloat(2, 100, 1000),
            ]);
        }

        // 4. Create sample products for Thabo
        $thabo = Student::where('grade', 'Grade 11')->first();
        if ($thabo) {
            $products = [
                ['name' => 'Maths Study Notes (Gr11)', 'description' => 'Handwritten + typed PDF', 'price' => 35, 'stock' => 999, 'sold_count' => 18, 'category' => 'digital', 'status' => 'active'],
                ['name' => 'Crocheted Keyring', 'description' => 'Handmade, custom colors', 'price' => 30, 'stock' => 4, 'sold_count' => 12, 'category' => 'crafts', 'status' => 'low_stock'],
                ['name' => 'Type-C Phone Charger', 'description' => '1m braided cable', 'price' => 120, 'stock' => 0, 'sold_count' => 8, 'category' => 'tech', 'status' => 'sold_out'],
                ['name' => 'Lunch Bundles (Fri only)', 'description' => 'Sandwich + juice + snack', 'price' => 25, 'stock' => 20, 'sold_count' => 9, 'category' => 'food', 'status' => 'active'],
                ['name' => 'Science Revision Pack', 'description' => 'Printed notes + past papers', 'price' => 50, 'stock' => 3, 'sold_count' => 0, 'category' => 'stationery', 'status' => 'low_stock'],
            ];

            foreach ($products as $product) {
                Product::create(['student_id' => $thabo->id, ...$product]);
            }
        }

        // 5. Create school events for March 2026
        $events = [
            ['title' => 'Tuck Shop / Market Day', 'description' => 'Open to all student sellers', 'event_date' => '2026-03-03', 'start_time' => '08:00', 'end_time' => '14:00', 'location' => 'School Grounds', 'type' => 'sale'],
            ['title' => 'Term Test – Maths & Science', 'description' => 'Grade 11 & 12 only', 'event_date' => '2026-03-10', 'start_time' => '09:00', 'end_time' => '12:00', 'location' => 'Hall B', 'type' => 'exam'],
            ['title' => 'Human Rights Day', 'description' => 'Public Holiday – School Closed', 'event_date' => '2026-03-21', 'start_time' => null, 'end_time' => null, 'location' => null, 'type' => 'holiday'],
            ['title' => 'SGB Parent Meeting', 'description' => 'Attendance encouraged', 'event_date' => '2026-03-23', 'start_time' => '14:00', 'end_time' => '16:00', 'location' => 'Hall A', 'type' => 'meeting'],
            ['title' => 'End of Term Sale', 'description' => 'Register by Mar 25', 'event_date' => '2026-03-28', 'start_time' => '08:00', 'end_time' => '16:00', 'location' => 'Courtyard', 'type' => 'sale'],
        ];

        foreach ($events as $event) {
            SchoolEvent::create(['school_id' => $school->id, ...$event]);
        }

        $this->command->info('');
        $this->command->info('SchoolHub demo data seeded!');
        $this->command->info('Admin:   admin@greenfield.edu.za  /  password');
        $this->command->info('Student: thabo@student.greenfield.edu.za  /  password');
    }
}
