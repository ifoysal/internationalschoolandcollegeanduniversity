<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookCopyRequest;
use App\Http\Requests\Admin\BookRequest;
use App\Models\Book;
use App\Models\BookAuthor;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\BookPublisher;
use App\Models\CmsMedia;
use App\Models\Institution;
use App\Models\LibraryBranch;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(): View
    {
        $books = Book::with(['category', 'publisher', 'authors', 'copies'])
            ->withCount(['copies as available_copies_count' => fn ($q) => $q->where('status', 'available')])
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title_en', 'like', "%{$term}%")
                ->orWhere('title_bn', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%")))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('title_en')
            ->paginate(25)
            ->withQueryString();

        return view('admin.books.index', compact('books'));
    }

    public function create(): View
    {
        return view('admin.books.form', $this->formData(null));
    }

    public function store(BookRequest $request): RedirectResponse
    {
        $book = Book::create($request->safe()->except('author_ids') + [
            'institution_id' => Institution::value('id'),
        ]);
        $book->authors()->sync($request->input('author_ids', []));

        Audit::record('book.create', $book, null, $book->only(['title_en', 'isbn', 'status']), $book->id);

        return redirect()->route('admin.books.edit', $book)->with('status', 'Book created. Add copies to make it available for issue.');
    }

    public function edit(Book $book): View
    {
        $book->load(['authors', 'copies.branch']);

        return view('admin.books.form', $this->formData($book));
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $old = $book->only(['title_en', 'title_bn', 'isbn', 'category_id', 'publisher_id', 'status']);
        $book->update($request->safe()->except('author_ids'));
        $book->authors()->sync($request->input('author_ids', []));

        Audit::record('book.update', $book, $old, $book->only(array_keys($old)), $book->id);

        return redirect()->route('admin.books.edit', $book)->with('status', 'Book updated.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        abort_if($book->copies()->where('status', 'issued')->exists(), 422, 'Cannot delete a book with copies currently issued.');

        $book->delete();

        Audit::record('book.delete', $book, $book->only(['title_en']), null, $book->id);

        return redirect()->route('admin.books.index')->with('status', 'Book deleted.');
    }

    public function storeCopy(BookCopyRequest $request, Book $book): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] ??= 'available';
        $copy = $book->copies()->create($data + ['institution_id' => Institution::value('id')]);

        Audit::record('book_copy.create', $copy, null, $copy->only(['accession_no', 'barcode', 'status']), $copy->id);

        return redirect()->route('admin.books.edit', $book)->with('status', 'Copy added.');
    }

    public function updateCopy(BookCopyRequest $request, Book $book, BookCopy $copy): RedirectResponse
    {
        abort_unless($copy->book_id === $book->id, 404);

        $old = $copy->only(['accession_no', 'barcode', 'status', 'condition']);
        $data = $request->validated();
        $copy->update(array_filter($data, fn ($v) => $v !== null) ?: $data);

        Audit::record('book_copy.update', $copy, $old, $copy->only(array_keys($old)), $copy->id);

        return redirect()->route('admin.books.edit', $book)->with('status', 'Copy updated.');
    }

    public function destroyCopy(Book $book, BookCopy $copy): RedirectResponse
    {
        abort_unless($copy->book_id === $book->id, 404);
        abort_if($copy->status === 'issued', 422, 'Cannot delete a copy that is currently issued.');

        $copy->delete();

        Audit::record('book_copy.delete', $copy, $copy->only(['accession_no']), null, $copy->id);

        return redirect()->route('admin.books.edit', $book)->with('status', 'Copy removed.');
    }

    private function formData(?Book $book): array
    {
        return [
            'book' => $book,
            'branches' => LibraryBranch::where('status', 'active')->orderBy('name_en')->get(),
            'categories' => BookCategory::whereNull('parent_id')->orderBy('name_en')->get(),
            'publishers' => BookPublisher::orderBy('name')->get(),
            'authors' => BookAuthor::orderBy('name')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
            'selectedAuthorIds' => $book ? $book->authors->pluck('id')->all() : [],
        ];
    }
}
