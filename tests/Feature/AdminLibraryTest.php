<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookAuthor;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\BookIssue;
use App\Models\BookPublisher;
use App\Models\BookReservation;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\LibraryBranch;
use App\Models\LibraryFine;
use App\Models\LibraryMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLibraryTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    private LibraryBranch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);
        $this->branch = LibraryBranch::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'code' => 'LIB1', 'name_en' => 'Main Library',
            'fine_per_day_poisha' => 5000, 'is_main' => true, 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function librarian(): User
    {
        return $this->userWithPermissions(['library.view', 'library.manage', 'library.circulate', 'library.fines.manage']);
    }

    private function makeBookWithCopy(): array
    {
        $category = BookCategory::create([
            'institution_id' => $this->institution->id, 'name_en' => 'Fiction',
        ]);
        $publisher = BookPublisher::create([
            'institution_id' => $this->institution->id, 'name' => 'Test Pub',
        ]);
        $author = BookAuthor::create([
            'institution_id' => $this->institution->id, 'name' => 'A. Writer',
        ]);
        $book = Book::create([
            'institution_id' => $this->institution->id,
            'library_branch_id' => $this->branch->id,
            'category_id' => $category->id,
            'publisher_id' => $publisher->id,
            'title_en' => 'Test Book', 'isbn' => '9780000000001',
            'status' => 'active',
        ]);
        $book->authors()->attach($author->id);
        $copy = BookCopy::create([
            'institution_id' => $this->institution->id,
            'book_id' => $book->id,
            'library_branch_id' => $this->branch->id,
            'accession_no' => 'ACC-001', 'barcode' => 'BC-001',
            'status' => 'available', 'condition' => 'good',
        ]);

        return [$book, $copy];
    }

    private function makeMembership(): LibraryMembership
    {
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);

        return LibraryMembership::create([
            'institution_id' => $this->institution->id,
            'library_branch_id' => $this->branch->id,
            'member_type' => 'student', 'student_id' => $student->id,
            'membership_no' => 'MB-'.uniqid(), 'status' => 'active',
        ]);
    }

    public function test_book_crud_with_copies_and_authors(): void
    {
        $user = $this->librarian();
        $author = BookAuthor::create(['institution_id' => $this->institution->id, 'name' => 'Auth One']);

        $this->actingAs($user)->post('/admin/books', [
            'title_en' => 'Algebra', 'title_bn' => 'বীজগণিত',
            'isbn' => '123', 'status' => 'active',
            'author_ids' => [$author->id],
        ])->assertRedirect();

        $book = Book::firstOrFail();
        $this->assertSame('Algebra', $book->title_en);
        $this->assertTrue($book->authors->contains($author->id));

        $this->actingAs($user)->post("/admin/books/{$book->id}/copies", [
            'library_branch_id' => $this->branch->id,
            'accession_no' => 'ACC-100', 'barcode' => 'BC-100',
            'condition' => 'new', 'acquired_on' => '2026-01-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('book_copies', [
            'book_id' => $book->id, 'accession_no' => 'ACC-100', 'status' => 'available',
        ]);
    }

    public function test_masters_create_and_delete(): void
    {
        $user = $this->librarian();

        $this->actingAs($user)->post('/admin/library-masters/categories', [
            'name_en' => 'Science', 'name_bn' => 'বিজ্ঞান',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_categories', ['name_en' => 'Science']);

        $this->actingAs($user)->post('/admin/library-masters/authors', [
            'name' => 'Writer Two',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_authors', ['name' => 'Writer Two']);

        $this->actingAs($user)->post('/admin/library-masters/publishers', [
            'name' => 'Pub House',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_publishers', ['name' => 'Pub House']);

        $this->actingAs($user)->post('/admin/library-masters/branches', [
            'code' => 'LIB2', 'name_en' => 'Branch Two',
            'fine_per_day' => '10.00', 'is_main' => '1',
        ])->assertRedirect();

        $branch2 = LibraryBranch::where('code', 'LIB2')->firstOrFail();
        $this->assertSame(1000, $branch2->fine_per_day_poisha);
        $this->assertFalse($this->branch->fresh()->is_main);
    }

    public function test_membership_create_for_student(): void
    {
        $user = $this->librarian();
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-1', 'status' => 'active',
        ]);

        $this->actingAs($user)->post('/admin/library-members', [
            'library_branch_id' => $this->branch->id,
            'member_type' => 'student',
            'student_id' => $student->id,
            'membership_no' => 'MB-001',
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('library_memberships', [
            'membership_no' => 'MB-001', 'member_type' => 'student',
        ]);
    }

    public function test_issue_and_return_flow(): void
    {
        $user = $this->librarian();
        [$book, $copy] = $this->makeBookWithCopy();
        $membership = $this->makeMembership();

        $this->actingAs($user)->post('/admin/book-issues', [
            'library_membership_id' => $membership->id,
            'book_copy_id' => $copy->id,
            'due_at' => now()->addDays(14)->format('Y-m-d H:i'),
        ])->assertRedirect();

        $this->assertDatabaseHas('book_issues', ['status' => 'issued', 'book_copy_id' => $copy->id]);
        $this->assertSame('issued', $copy->fresh()->status);

        $issue = BookIssue::firstOrFail();
        $this->actingAs($user)->post("/admin/book-issues/{$issue->id}/return", [
            'condition_on_return' => 'good',
        ])->assertRedirect();

        $this->assertSame('returned', $issue->fresh()->status);
        $this->assertSame('available', $copy->fresh()->status);
        $this->assertDatabaseHas('book_returns', ['book_issue_id' => $issue->id, 'fine_poisha' => 0]);
    }

    public function test_overdue_return_creates_fine(): void
    {
        $user = $this->librarian();
        [$book, $copy] = $this->makeBookWithCopy();
        $membership = $this->makeMembership();

        $issue = BookIssue::create([
            'institution_id' => $this->institution->id,
            'book_copy_id' => $copy->id,
            'library_membership_id' => $membership->id,
            'issued_by' => $user->id,
            'issued_at' => now()->subDays(20),
            'due_at' => now()->subDays(6)->startOfDay(),
            'status' => 'issued',
        ]);
        $copy->update(['status' => 'issued']);

        $this->actingAs($user)->post("/admin/book-issues/{$issue->id}/return", [
            'condition_on_return' => 'good',
        ])->assertRedirect();

        $fine = LibraryFine::firstOrFail();
        $this->assertSame('overdue', $fine->fine_type);
        $this->assertSame('pending', $fine->status);
        $this->assertSame(6 * 5000, $fine->amount_poisha);
    }

    public function test_issue_rejects_unavailable_copy(): void
    {
        $user = $this->librarian();
        [$book, $copy] = $this->makeBookWithCopy();
        $membership = $this->makeMembership();
        $copy->update(['status' => 'lost']);

        $this->actingAs($user)->post('/admin/book-issues', [
            'library_membership_id' => $membership->id,
            'book_copy_id' => $copy->id,
            'due_at' => now()->addDays(7)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('book_copy_id');
    }

    public function test_reservation_create_and_cancel(): void
    {
        $user = $this->librarian();
        [$book] = $this->makeBookWithCopy();
        $membership = $this->makeMembership();

        $this->actingAs($user)->post('/admin/book-reservations', [
            'book_id' => $book->id,
            'library_membership_id' => $membership->id,
        ])->assertRedirect();

        $reservation = BookReservation::firstOrFail();
        $this->assertSame('pending', $reservation->status);

        $this->actingAs($user)->post("/admin/book-reservations/{$reservation->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_fine_manual_create_and_resolve(): void
    {
        $user = $this->librarian();
        $membership = $this->makeMembership();

        $this->actingAs($user)->post('/admin/library-fines', [
            'library_membership_id' => $membership->id,
            'fine_type' => 'damage',
            'amount' => '250.00',
            'reason' => 'Torn page',
        ])->assertRedirect();

        $fine = LibraryFine::firstOrFail();
        $this->assertSame(25000, $fine->amount_poisha);

        $this->actingAs($user)->put("/admin/library-fines/{$fine->id}", [
            'status' => 'paid', 'resolution_note' => 'Paid cash',
        ])->assertRedirect();

        $this->assertSame('paid', $fine->fresh()->status);
    }

    public function test_library_requires_permission(): void
    {
        $user = $this->userWithPermissions(['announcements.view']);

        $this->actingAs($user)->get('/admin/books')->assertForbidden();
        $this->actingAs($user)->get('/admin/library-fines')->assertForbidden();
    }
}
