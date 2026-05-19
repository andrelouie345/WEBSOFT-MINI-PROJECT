<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Borrow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class StudentBorrowingTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected User $librarian;
    protected Category $category;
    protected Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        // Create standard roles
        $this->student = User::factory()->create([
            'role' => 'student',
            'name' => 'Jane Student',
            'email' => 'jane@student.com',
            'status' => 'active',
        ]);

        $this->librarian = User::factory()->create([
            'role' => 'librarian',
            'name' => 'John Librarian',
            'email' => 'john@librarian.com',
            'status' => 'active',
        ]);

        $this->category = Category::create([
            'name' => 'Computer Science',
            'slug' => 'computer-science',
        ]);

        $this->book = Book::create([
            'category_id' => $this->category->id,
            'title' => 'Introduction to Algorithms',
            'author' => 'CLRS',
            'isbn' => '9780262033848',
            'total_copies' => 5,
            'available_copies' => 5,
        ]);
    }

    /**
     * Test student can view book catalog.
     */
    public function test_student_can_view_book_catalog(): void
    {
        $response = $this->actingAs($this->student)->get('/student/catalog');
        $response->assertStatus(200);
    }

    /**
     * Test student can submit a borrow request successfully.
     */
    public function test_student_can_request_to_borrow_book(): void
    {
        $this->actingAs($this->student);

        Volt::test('student.catalog')
            ->call('requestBorrow', $this->book->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('borrows', [
            'user_id' => $this->student->id,
            'book_id' => $this->book->id,
            'status' => 'pending',
        ]);

        // Inventory should not decrement yet during pending request
        $this->assertEquals(5, $this->book->fresh()->available_copies);
    }

    /**
     * Test student cannot request out of stock book.
     */
    public function test_student_cannot_borrow_out_of_stock_book(): void
    {
        $outOfStockBook = Book::create([
            'category_id' => $this->category->id,
            'title' => 'Design Patterns',
            'author' => 'Gang of Four',
            'isbn' => '9780201633610',
            'total_copies' => 1,
            'available_copies' => 0,
        ]);

        $this->actingAs($this->student);

        Volt::test('student.catalog')
            ->call('requestBorrow', $outOfStockBook->id);

        $this->assertDatabaseMissing('borrows', [
            'user_id' => $this->student->id,
            'book_id' => $outOfStockBook->id,
        ]);
    }

    /**
     * Test student cannot submit a borrow request while they have outstanding overdue books.
     */
    public function test_student_cannot_borrow_with_overdue_books(): void
    {
        // Setup an overdue book loan
        Borrow::create([
            'user_id' => $this->student->id,
            'book_id' => $this->book->id,
            'borrowed_at' => now()->subDays(10),
            'due_at' => now()->subDays(3),
            'status' => 'overdue',
        ]);

        $anotherBook = Book::create([
            'category_id' => $this->category->id,
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'isbn' => '9780132350884',
            'total_copies' => 3,
            'available_copies' => 3,
        ]);

        $this->actingAs($this->student);

        Volt::test('student.catalog')
            ->call('requestBorrow', $anotherBook->id);

        $this->assertDatabaseMissing('borrows', [
            'user_id' => $this->student->id,
            'book_id' => $anotherBook->id,
        ]);
    }

    /**
     * Test librarian can approve a student's pending borrow request.
     */
    public function test_librarian_can_approve_borrow_request(): void
    {
        // Setup pending borrow
        $borrow = Borrow::create([
            'user_id' => $this->student->id,
            'book_id' => $this->book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
            'status' => 'pending',
        ]);

        $this->actingAs($this->librarian);

        Volt::test('borrows.index')
            ->call('approveRequest', $borrow->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('borrows', [
            'id' => $borrow->id,
            'status' => 'active',
        ]);

        // Inventory should decrement upon librarian approval
        $this->assertEquals(4, $this->book->fresh()->available_copies);
    }

    /**
     * Test librarian can reject a student's pending borrow request.
     */
    public function test_librarian_can_reject_borrow_request(): void
    {
        // Setup pending borrow
        $borrow = Borrow::create([
            'user_id' => $this->student->id,
            'book_id' => $this->book->id,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
            'status' => 'pending',
        ]);

        $this->actingAs($this->librarian);

        Volt::test('borrows.index')
            ->call('rejectRequest', $borrow->id)
            ->assertHasNoErrors();

        // Pending borrow request should be soft deleted or removed
        $this->assertSoftDeleted('borrows', [
            'id' => $borrow->id,
        ]);

        // Inventory must remain intact
        $this->assertEquals(5, $this->book->fresh()->available_copies);
    }
}
