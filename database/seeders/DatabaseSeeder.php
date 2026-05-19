<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Book;
use App\Models\Category;
use App\Models\Borrow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@pageturner.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Librarian
        User::create([
            'name' => 'Librarian User',
            'email' => 'librarian@pageturner.com',
            'password' => Hash::make('password'),
            'role' => 'librarian',
            'status' => 'active',
        ]);

        // Student
        User::create([
            'name' => 'Student User',
            'email' => 'student@pageturner.com',
            'password' => Hash::make('password'),
            'role' => 'student',
            'status' => 'active',
        ]);

        // Categories
        $categories = [
            ['name' => 'Computer Science', 'description' => 'Programming, AI, and Software Engineering'],
            ['name' => 'Fiction', 'description' => 'Novels and storybooks'],
            ['name' => 'Mathematics', 'description' => 'Calculus, Algebra, and Statistics'],
            ['name' => 'History', 'description' => 'World and local history'],
        ];

        foreach ($categories as $cat) {
            Category::create($cat);
        }

        // Books
        $books = [
            [
                'category_id' => 1,
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '978-0132350884',
                'total_copies' => 10,
                'available_copies' => 8,
            ],
            [
                'category_id' => 1,
                'title' => 'The Pragmatic Programmer',
                'author' => 'Andrew Hunt',
                'isbn' => '978-0135957059',
                'total_copies' => 5,
                'available_copies' => 5,
            ],
            [
                'category_id' => 2,
                'title' => 'The Great Gatsby',
                'author' => 'F. Scott Fitzgerald',
                'isbn' => '978-0743273565',
                'total_copies' => 15,
                'available_copies' => 12,
            ],
        ];

        foreach ($books as $book) {
            Book::create($book);
        }

        // Dummy Borrows
        Borrow::create([
            'user_id' => 3,
            'book_id' => 1,
            'borrowed_at' => now()->subDays(5),
            'due_at' => now()->addDays(9),
            'status' => 'active',
        ]);

        Borrow::create([
            'user_id' => 3,
            'book_id' => 3,
            'borrowed_at' => now()->subDays(10),
            'due_at' => now()->subDays(3),
            'status' => 'overdue',
            'penalty' => 50.00,
        ]);
    }
}
