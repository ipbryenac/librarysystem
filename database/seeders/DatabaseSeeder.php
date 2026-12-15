<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Isbn;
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
            [
                'name' => 'The Eve of St. Agnes',
                'author' => 'John Keats',
                'isbn' => '9780141398303',
                'publisher' => 'Penguin Books',
                'published_year' => 2015,
                'pages' => null,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => null,
                'ebook_slug' => 'the-eve-of-st-agnes',
                'category' => 'Classic Literature',
                'copies' => 1,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Pride and Prejudice',
                'author' => 'Jane Austen',
                'isbn' => '9781645176237',
                'publisher' => 'Printers Row Publishing Group',
                'published_year' => 2024,
                'pages' => null,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => null,
                'ebook_slug' => 'pride-and-prejudice',
                'category' => 'Classic Literature',
                'copies' => 3,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Candide',
                'author' => 'Voltaire',
                'isbn' => '9780486266893',
                'publisher' => 'Dover Publications',
                'published_year' => 1991,
                'pages' => 94,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => 'https://covers.openlibrary.org/b/id/12736047-M.jpg',
                'ebook_slug' => 'candide',
                'category' => 'Philosophy',
                'copies' => 1,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Dracula',
                'author' => 'Bram Stoker',
                'isbn' => '9781529954319',
                'publisher' => 'Penguin Random House',
                'published_year' => 2025,
                'pages' => 432,
                'language' => 'English',
                'book_type' => null,
                'cover_url' => null,
                'ebook_slug' => 'dracula',
                'category' => 'Classic Literature',
                'copies' => 1,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '9780135398579',
                'publisher' => 'Pearson Education',
                'published_year' => 2025,
                'pages' => 672,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => null,
                'ebook_slug' => null,
                'category' => 'Computer Science',
                'copies' => 1,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Design Patterns',
                'author' => 'Erich Gamma et al.',
                'isbn' => '9780201633610',
                'publisher' => 'Addison-Wesley Professional',
                'published_year' => 1995,
                'pages' => 395,
                'language' => 'English',
                'book_type' => null,
                'cover_url' => 'https://covers.openlibrary.org/b/id/10827044-M.jpg',
                'ebook_slug' => null,
                'category' => 'Computer Science',
                'copies' => 2,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'The Iliad',
                'author' => 'Homer',
                'isbn' => '9780140275360',
                'publisher' => 'Penguin Books',
                'published_year' => 1998,
                'pages' => 704,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => 'https://covers.openlibrary.org/b/id/15166208-M.jpg',
                'ebook_slug' => 'the-iliad',
                'category' => 'History',
                'copies' => 1,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'Introduction to Algorithms',
                'author' => 'Thomas H. Cormen',
                'isbn' => '9780262530910',
                'publisher' => 'MIT Press',
                'published_year' => 1990,
                'pages' => 1048,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => 'https://covers.openlibrary.org/b/id/9933964-M.jpg',
                'ebook_slug' => null,
                'category' => 'Science & Mathematics',
                'copies' => 6,
                'date_added' => '2026-12-11 13:33:00',
            ],
            [
                'name' => 'The Odyssey',
                'author' => 'Homer',
                'isbn' => '0140268863',
                'publisher' => 'Viking',
                'published_year' => 1996,
                'pages' => 541,
                'language' => 'English',
                'book_type' => 'hardbound',
                'cover_url' => 'https://covers.openlibrary.org/b/id/13081298-M.jpg',
                'ebook_slug' => 'the-odyssey',
                'category' => 'History',
                'copies' => 5,
                'date_added' => '2026-12-12 08:11:01',
            ],
            [
                'name' => 'El Filibusterismo',
                'author' => 'José Rizal',
                'isbn' => '9780143106395',
                'publisher' => 'Penguin Books',
                'published_year' => 2011,
                'pages' => 339,
                'language' => 'English',
                'book_type' => 'paperback',
                'cover_url' => null,
                'ebook_slug' => 'el-filibusterismo',
                'category' => 'Classic Literature',
                'copies' => 6,
                'date_added' => '2026-12-13 10:01:58',
            ],
            [
                'name' => 'Hamlet',
                'author' => 'William Shakespeare',
                'isbn' => '9781909621862',
                'publisher' => 'Pan Macmillan',
                'published_year' => 2016,
                'pages' => 232,
                'language' => 'English',
                'book_type' => 'hardbound',
                'cover_url' => 'https://covers.openlibrary.org/b/id/13582840-M.jpg',
                'ebook_slug' => 'hamlet',
                'category' => 'Classic Literature',
                'copies' => 15,
                'date_added' => '2026-12-13 10:59:13',
            ],
            [
                'name' => 'Frankenstein',
                'author' => 'Mary Shelley',
                'isbn' => '9780141439471',
                'publisher' => 'Penguin Books',
                'published_year' => 2003,
                'pages' => 273,
                'language' => 'English',
                'book_type' => null,
                'cover_url' => 'https://covers.openlibrary.org/b/id/109033-M.jpg',
                'ebook_slug' => 'frankenstein',
                'category' => 'Classic Literature',
                'copies' => 5,
                'date_added' => '2026-12-13 13:08:07',
            ],
        ];

        $books = [];
        foreach ($bookRecords as $record) {
            $attributes = [
                'name' => $record['name'],
                'author' => $record['author'],
                'isbn' => $record['isbn'],
                'isbn_country' => Isbn::country($record['isbn']),
                'publisher' => $record['publisher'],
                'published_year' => $record['published_year'],
                'pages' => $record['pages'],
                'language' => $record['language'],
                'book_type' => $record['book_type'],
                'cover_url' => $record['cover_url'],
                'category_id' => $categories[$record['category']]->id,
                'ebook_slug' => $record['ebook_slug'] ?? null,
                'is_active' => 1,
            ];

            $book = Book::query()->where('isbn', $record['isbn'])->first();

            if ($book !== null) {
                // Bibliographic details are refreshed; the copy count belongs
                // to the library and is left alone once the book exists.
                $book->update($attributes);
            } else {
                // A librarian may already have catalogued this title with a
                // different ISBN. Link the online edition to that record
                // instead of growing a second copy of the same book.
                $book = Book::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($record['name']))])
                    ->first();

                if ($book !== null && str_starts_with((string) $book->isbn, 'ISBN-')) {
                    // Upgrade a legacy demo row that used a placeholder code.
                    $book->update($attributes);
                } elseif ($book !== null) {
                    if ($record['ebook_slug'] ?? null) {
                        $book->update(['ebook_slug' => $record['ebook_slug']]);
                    }
                } else {
                    $book = Book::create($attributes + ['copies' => $record['copies']]);

                    $this->setCreatedDate($book, 'date_added', $record['date_added']);
                }
            }

            $books[$record['isbn']] = $book;
        }

        $transactionRecords = [
            [
                'txn_no' => 'TXN-FD6VEHIS',
                'student_id' => '24-57197',
                'isbn' => '9781645176237',
                'by' => 'student: Fretchelyn Espartero',
                'date_borrowed' => '2026-12-13 04:08:14',
                'due_date' => '2026-12-27',
                'date_added' => '2026-12-13 04:08:14',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-NSLNHHNB',
                'student_id' => '24-94677',
                'isbn' => '9780143106395',
                'by' => 'student: Prince Bryan Dandin',
                'date_borrowed' => '2026-12-13 10:18:15',
                'due_date' => '2027-03-13',
                'date_added' => '2026-12-13 10:18:15',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-NBWK97C1',
                'student_id' => '24-94677',
                'isbn' => '9780140275360',
                'by' => 'student: Prince Bryan Dandin',
                'date_borrowed' => '2026-12-13 10:18:28',
                'due_date' => '2026-12-14',
                'date_added' => '2026-12-13 10:18:28',
                'return_date' => null,
            ],
            [
                'txn_no' => 'TXN-P5BETONN',
                'student_id' => '24-57197',
                'isbn' => '9781909621862',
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
        $hash = config('seeding.password_hashes.'.$configKey);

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
