<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@keatslibrary.test'],
            [
                'student_id' => null,
                'firstname' => 'John',
                'middlename' => null,
                'lastname' => 'Keats',
                'course' => null,
                'year_level' => null,
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $studentRecords = [
            [
                'student_id' => '2024-0001',
                'firstname' => 'Prince Bryan',
                'middlename' => null,
                'lastname' => 'Dandin',
                'email' => 'student@usm.edu.ph',
                'course' => 'BSCS',
                'year_level' => 3,
            ],
            [
                'student_id' => '2024-0002',
                'firstname' => 'Fretchelyn',
                'middlename' => null,
                'lastname' => 'Espatero',
                'email' => 'fespatero@usm.edu.ph',
                'course' => 'BSIT',
                'year_level' => 2,
            ],
            [
                'student_id' => '2024-0003',
                'firstname' => 'Renzo',
                'middlename' => null,
                'lastname' => 'Ballesteros',
                'email' => 'rballesteros@usm.edu.ph',
                'course' => 'BSCS',
                'year_level' => 4,
            ],
        ];

        $students = [];
        foreach ($studentRecords as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'student_id' => $data['student_id'],
                    'firstname' => $data['firstname'],
                    'middlename' => $data['middlename'],
                    'lastname' => $data['lastname'],
                    'course' => $data['course'],
                    'year_level' => $data['year_level'],
                    'role' => 'student',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            $students[] = Student::updateOrCreate(
                ['student_id' => $data['student_id']],
                [
                    'user_id' => $user->id,
                    'firstname' => $data['firstname'],
                    'middlename' => $data['middlename'],
                    'lastname' => $data['lastname'],
                    'email' => $data['email'],
                    'course' => $data['course'],
                    'year_level' => $data['year_level'],
                ]
            );
        }

        $categoryNames = [
            'Classic Literature',
            'Computer Science',
            'Philosophy',
            'History',
            'Science & Mathematics',
        ];

        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[$name] = Category::firstOrCreate(
                ['name' => $name],
                ['is_active' => 1]
            );
        }

        $bookRecords = [
            ['name' => 'The Eve of St. Agnes', 'author' => 'John Keats', 'isbn' => 'ISBN-KEATS00001', 'category' => 'Classic Literature'],
            ['name' => 'Pride and Prejudice', 'author' => 'Jane Austen', 'isbn' => 'ISBN-AUSTEN0002', 'category' => 'Classic Literature', 'copies' => 2],
            ['name' => 'Candide', 'author' => 'Voltaire', 'isbn' => 'ISBN-VOLT000003', 'category' => 'Philosophy'],
            ['name' => 'Dracula', 'author' => 'Bram Stoker', 'isbn' => 'ISBN-STOKER0004', 'category' => 'Classic Literature'],
            ['name' => 'Clean Code', 'author' => 'Robert C. Martin', 'isbn' => 'ISBN-CLEAN00005', 'category' => 'Computer Science', 'copies' => 3],
            ['name' => 'Design Patterns', 'author' => 'Erich Gamma et al.', 'isbn' => 'ISBN-GOF0000006', 'category' => 'Computer Science'],
            ['name' => 'The Iliad', 'author' => 'Homer', 'isbn' => 'ISBN-HOMER00007', 'category' => 'History', 'copies' => 2],
            ['name' => 'Introduction to Algorithms', 'author' => 'Thomas H. Cormen', 'isbn' => 'ISBN-CLRS000008', 'category' => 'Science & Mathematics', 'copies' => 4],
        ];

        $books = [];
        foreach ($bookRecords as $record) {
            $books[] = Book::firstOrCreate(
                ['isbn' => $record['isbn']],
                [
                    'name' => $record['name'],
                    'author' => $record['author'],
                    'category_id' => $categories[$record['category']]->id,
                    'copies' => $record['copies'] ?? 1,
                    'is_active' => 1,
                ]
            );
        }

        if (Transaction::count() === 0) {
            // Returned transaction
            Transaction::create([
                'txn_no' => 'TXN-DEMO0001',
                'student_id' => $students[0]->id,
                'book_id' => $books[2]->id,
                'by' => 'admin: ' . $admin->name,
                'date_added' => now()->subDays(20),
                'date_borrowed' => now()->subDays(20),
                'due_date' => now()->subDays(6)->toDateString(),
                'return_date' => now()->subDays(8),
            ]);

            // Active borrowed transaction (due in 10 days)
            Transaction::create([
                'txn_no' => 'TXN-DEMO0002',
                'student_id' => $students[0]->id,
                'book_id' => $books[4]->id,
                'by' => 'admin: ' . $admin->name,
                'date_added' => now()->subDays(4),
                'date_borrowed' => now()->subDays(4),
                'due_date' => now()->addDays(10)->toDateString(),
                'return_date' => null,
            ]);

            // Overdue transaction
            Transaction::create([
                'txn_no' => 'TXN-DEMO0003',
                'student_id' => $students[1]->id,
                'book_id' => $books[1]->id,
                'by' => 'admin: ' . $admin->name,
                'date_added' => now()->subDays(21),
                'date_borrowed' => now()->subDays(21),
                'due_date' => now()->subDays(7)->toDateString(),
                'return_date' => null,
            ]);
        }
    }
}
