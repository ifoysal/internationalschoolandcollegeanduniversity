<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookReservationRequest;
use App\Models\BookReservation;
use App\Models\Institution;
use App\Models\LibraryMembership;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookReservationController extends Controller
{
    public function index(): View
    {
        $reservations = BookReservation::with(['book', 'membership.student.user.profile', 'membership.user.profile', 'copy'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('requested_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.book-reservations.index', [
            'reservations' => $reservations,
            'memberships' => LibraryMembership::with(['student.user.profile', 'user.profile'])
                ->where('status', 'active')->orderBy('membership_no')->get(),
            'books' => \App\Models\Book::where('status', 'active')->orderBy('title_en')->get(['id', 'title_en', 'title_bn']),
        ]);
    }

    public function store(BookReservationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $reservation = BookReservation::create($data + [
            'institution_id' => Institution::value('id'),
            'requested_at' => now(),
            'status' => 'pending',
        ]);

        Audit::record('book_reservation.create', $reservation, null, $reservation->only(['book_id', 'library_membership_id']), $reservation->id);

        return redirect()->route('admin.book-reservations.index')->with('status', 'Reservation created.');
    }

    public function cancel(BookReservation $reservation): RedirectResponse
    {
        abort_unless(in_array($reservation->status, ['pending', 'ready'], true), 422, 'This reservation cannot be cancelled.');

        $reservation->update(['status' => 'cancelled']);

        Audit::record('book_reservation.cancel', $reservation, null, ['status' => 'cancelled'], $reservation->id);

        return redirect()->route('admin.book-reservations.index')->with('status', 'Reservation cancelled.');
    }
}
