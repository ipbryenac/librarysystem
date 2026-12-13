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
     * Seed the application's database with the demo library dataset.
     *
     * Existing users keep their current password hashes. On a fresh database
     * (for example Render's ephemeral demo filesystem) passwords come from the
     * SEED_*_PASSWORD_HASH environment variables, with a local fallback.
     */
    public function run(): void
    {
        $admin = $this->seedUser([
            'email' => 'admin@keatslibrary.test',
            'student_id' => null,
            'firstname' => 'John',
            'middlename' => null,
            'lastname' => 'Keats',
            'course' => null,
            'year_level' => null,
            'role' => 'admin',
        ], 'admin');

        $studentRecords = [
            [
                'student_id' => '24-57197',
                'firstname' => 'Fretchelyn',
                'middlename' => null,
                'lastname' => 'Espartero',
                'email' => 'esparterofretchelyn@gmail.com',
                'course' => 'BPAD',
                'year_level' => 3,
                'password_env' => 'student_1',
            ],
            [
                'student_id' => '24-94677',
                'firstname' => 'Prince Bryan',
                'middlename' => null,
                'lastname' => 'Dandin',
                'email' => 'dandinprince@gmail.com',
                'course' => 'BSCS',
                'year_level' => 3,
                'password_env' => 'student_2',
            ],
        ];

        $students = [];
        foreach ($studentRecords as $data) {
            $passwordKey = $data['password_env'];
            unset($data['password_env']);

            $user = $this->seedUser($data + ['role' => 'student'], $passwordKey);

            $students[$data['student_id']] = Student::updateOrCreate(
                ['student_id' => $data['student_id']],
                [
                    'user_id' => $user->id,
                    'firstname' => $data['firstname'],
                    'middlename' => $data['middlename'],
                    'lastname' => $data['lastname'],
                    'email' => $data['email'],
                    'course' => $data['course'],
                    'year_level' => $data['year_level'],
                    'verification_status' => 'verified',
                    'verified_at' => now(),
                    'verified_by' => $admin->id,
                    'verification_note' => null,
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
            ['name' => 'The Eve of St. Agnes', 'author' => 'John Keats', 'isbn' => 'ISBN-KEATS00001', 'category' => 'Classic Literature', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Pride and Prejudice', 'author' => 'Jane Austen', 'isbn' => 'ISBN-AUSTEN0002', 'category' => 'Classic Literature', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Candide', 'author' => 'Voltaire', 'isbn' => 'ISBN-VOLT000003', 'category' => 'Philosophy', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Dracula', 'author' => 'Bram Stoker', 'isbn' => 'ISBN-STOKER0004', 'category' => 'Classic Literature', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Clean Code', 'author' => 'Robert C. Martin', 'isbn' => 'ISBN-CLEAN00005', 'category' => 'Computer Science', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Design Patterns', 'author' => 'Erich Gamma et al.', 'isbn' => 'ISBN-GOF0000006', 'category' => 'Computer Science', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'The Iliad', 'author' => 'Homer', 'isbn' => 'ISBN-HOMER00007', 'category' => 'History', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'Introduction to Algorithms', 'author' => 'Thomas H. Cormen', 'isbn' => 'ISBN-CLRS000008', 'category' => 'Science & Mathematics', 'copies' => 1, 'date_added' => '2026-12-11 13:33:00'],
            ['name' => 'The Odyssey', 'author' => 'Homer', 'isbn' => 'ISBN-HITJESGEDJIS', 'category' => 'History', 'copies' => 1, 'date_added' => '2026-12-12 08:11:01'],
            ['name' => 'El Filibusterismo', 'author' => 'Jose Rizal', 'isbn' => 'ISBN-OGLIY3FJ3MQK', 'category' => 'Classic Literature', 'copies' => 6, 'date_added' => '2026-12-13 10:01:58'],
            ['name' => 'Hamlet', 'author' => 'William Shakespeare', 'isbn' => 'ISBN-X3KL3JAQV1GN', 'category' => 'Classic Literature', 'copies' => 12, 'date_added' => '2026-12-13 10:59:13'],
            ['name' => 'Frankenstein', 'author' => 'Mary Shelly', 'isbn' => 'ISBN-1SYQ2AD82ZRC', 'category' => 'Classic Literature', 'copies' => 5, 'date_added' => '2026-12-13 13:08:07'],
        ];

        $books = [];
        foreach ($bookRecords as $record) {
            $book = Book::updateOrCreate(
                ['isbn' => $record['isbn']],
                [
                    'name' => $record['name'],
                    'author' => $record['author'],
                    'category_id' => $categories[$record['category']]->id,
                    'copies' => $record['copies'],
                    'is_active' => 1,
                ]
            );

            if ($book->wasRecentlyCreated) {
                $this->setCreatedDate($book, 'date_added', $record['date_added']);
            }

            $books[$record['isbn']] = $book;
        }

        $transactionRecords = [
            [
                'txn_no' => 'TXN-FD6VEHIS',
                'student_id' => '24-57197',
                'isbn' => 'ISBN-AUSTEN0002',
                'by' => 'student: Fretchelyn Espartero',
                'date_borrowed' => '2026-12-13 04:08:14',
                'due_date' => '2026-12-27',
                'date_added' => '2026-12-13 04:08:14',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-NSLNHHNB',
                'student_id' => '24-94677',
                'isbn' => 'ISBN-OGLIY3FJ3MQK',
                'by' => 'student: Prince Bryan Dandin',
                'date_borrowed' => '2026-12-13 10:18:15',
                'due_date' => '2027-03-13',
                'date_added' => '2026-12-13 10:18:15',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-NBWK97C1',
                'student_id' => '24-94677',
                'isbn' => 'ISBN-HOMER00007',
                'by' => 'student: Prince Bryan Dandin',
                'date_borrowed' => '2026-12-13 10:18:28',
                'due_date' => '2026-12-14',
                'date_added' => '2026-12-13 10:18:28',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-P5BETONN',
                'student_id' => '24-57197',
                'isbn' => 'ISBN-X3KL3JAQV1GN',
                'by' => 'student: Fretchelyn Espartero',
                'date_borrowed' => '2026-12-13 11:00:48',
                'due_date' => '2027-01-07',
                'date_added' => '2026-12-13 11:00:48',
                'return_date' => null,
            ],
        ];

        foreach ($transactionRecords as $record) {
            $transaction = Transaction::firstOrCreate(
                ['txn_no' => $record['txn_no']],
                [
                    'student_id' => $students[$record['student_id']]->id,
                    'book_id' => $books[$record['isbn']]->id,
                    'by' => $record['by'],
                    'date_borrowed' => $record['date_borrowed'],
                    'due_date' => $record['due_date'],
                    'return_date' => $record['return_date'],
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $this->setCreatedDate($transaction, 'date_added', $record['date_added']);
            }
        }
    }

    /**
     * Create the account on first run, then keep its profile details current
     * without ever replacing an existing password hash.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function seedUser(array $attributes, string $passwordKey): User
    {
        $user = User::firstOrCreate(
            ['email' => $attributes['email']],
            $attributes + ['password' => $this->passwordHash($passwordKey)]
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            $user->fill($attributes)->save();
        }

        return $user;
    }

    private function passwordHash(string $configKey): string
    {
        $hash = config('seeding.password_hashes.' . $configKey);

        if (is_string($hash) && str_starts_with($hash, '$2')) {
            return $hash;
        }

        return Hash::make(config('seeding.default_password', 'password'));
    }

    /**
     * Backdate a timestamp column that Eloquent manages automatically.
     */
    private function setCreatedDate(Book|Transaction $model, string $column, string $value): void
    {
        $model->timestamps = false;
        $model->forceFill([$column => $value])->save();
        $model->timestamps = true;
    }
}
