<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookIssueController;
use App\Http\Controllers\Admin\BookReservationController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\HostelAllocationController;
use App\Http\Controllers\Admin\HostelController;
use App\Http\Controllers\Admin\HostelOpsController;
use App\Http\Controllers\Admin\LibraryFineController;
use App\Http\Controllers\Admin\LibraryMastersController;
use App\Http\Controllers\Admin\LibraryMembershipController;
use App\Http\Controllers\Admin\TransportAllocationController;
use App\Http\Controllers\Admin\TransportRouteController;
use App\Http\Controllers\Admin\VehicleController;
        // Library (Phase 9).
        Route::middleware('permission:library.view')->group(function () {
            Route::get('/books', [BookController::class, 'index'])->name('books.index');
            Route::get('/library-members', [LibraryMembershipController::class, 'index'])->name('library-members.index');
            Route::get('/book-issues', [BookIssueController::class, 'index'])->name('book-issues.index');
            Route::get('/book-reservations', [BookReservationController::class, 'index'])->name('book-reservations.index');
        });
        Route::middleware('permission:library.manage')->group(function () {
            Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
            Route::post('/books', [BookController::class, 'store'])->name('books.store');
            Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
            Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
            Route::post('/books/{book}/copies', [BookController::class, 'storeCopy'])->name('books.copies.store');
            Route::put('/books/{book}/copies/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
            Route::delete('/books/{book}/copies/{copy}', [BookController::class, 'destroyCopy'])->name('books.copies.destroy');
            Route::get('/library-members/create', [LibraryMembershipController::class, 'create'])->name('library-members.create');
            Route::post('/library-members', [LibraryMembershipController::class, 'store'])->name('library-members.store');
            Route::get('/library-members/{membership}/edit', [LibraryMembershipController::class, 'edit'])->name('library-members.edit');
            Route::put('/library-members/{membership}', [LibraryMembershipController::class, 'update'])->name('library-members.update');
            Route::get('/library-masters', [LibraryMastersController::class, 'index'])->name('library-masters.index');
            Route::post('/library-masters/branches', [LibraryMastersController::class, 'storeBranch'])->name('library-masters.branches.store');
            Route::delete('/library-branches/{branch}', [LibraryMastersController::class, 'destroyBranch'])->name('library-branches.destroy');
            Route::post('/library-masters/categories', [LibraryMastersController::class, 'storeCategory'])->name('library-masters.categories.store');
            Route::delete('/book-categories/{category}', [LibraryMastersController::class, 'destroyCategory'])->name('book-categories.destroy');
            Route::post('/library-masters/authors', [LibraryMastersController::class, 'storeAuthor'])->name('library-masters.authors.store');
            Route::delete('/book-authors/{author}', [LibraryMastersController::class, 'destroyAuthor'])->name('book-authors.destroy');
            Route::post('/library-masters/publishers', [LibraryMastersController::class, 'storePublisher'])->name('library-masters.publishers.store');
            Route::delete('/book-publishers/{publisher}', [LibraryMastersController::class, 'destroyPublisher'])->name('book-publishers.destroy');
        });
        Route::middleware('permission:library.circulate')->group(function () {
            Route::get('/book-issues/create', [BookIssueController::class, 'create'])->name('book-issues.create');
            Route::post('/book-issues', [BookIssueController::class, 'store'])->name('book-issues.store');
            Route::post('/book-issues/{issue}/return', [BookIssueController::class, 'returnBook'])->name('book-issues.return');
            Route::post('/book-reservations', [BookReservationController::class, 'store'])->name('book-reservations.store');
            Route::post('/book-reservations/{reservation}/cancel', [BookReservationController::class, 'cancel'])->name('book-reservations.cancel');
        });
        Route::middleware('permission:library.fines.manage')->group(function () {
            Route::get('/library-fines', [LibraryFineController::class, 'index'])->name('library-fines.index');
            Route::post('/library-fines', [LibraryFineController::class, 'store'])->name('library-fines.store');
            Route::put('/library-fines/{fine}', [LibraryFineController::class, 'update'])->name('library-fines.update');
        });

        // Transport (Phase 9).
        Route::middleware('permission:transport.view')->group(function () {
            Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
            Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
            Route::get('/transport-routes', [TransportRouteController::class, 'index'])->name('transport-routes.index');
            Route::get('/transport-allocations', [TransportAllocationController::class, 'index'])->name('transport-allocations.index');
        });
        Route::middleware('permission:transport.manage')->group(function () {
            Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
            Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
            Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
            Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
            Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
            Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
            Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
            Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
            Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
            Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');
            Route::get('/transport-routes/create', [TransportRouteController::class, 'create'])->name('transport-routes.create');
            Route::post('/transport-routes', [TransportRouteController::class, 'store'])->name('transport-routes.store');
            Route::get('/transport-routes/{transportRoute}/edit', [TransportRouteController::class, 'edit'])->name('transport-routes.edit');
            Route::put('/transport-routes/{transportRoute}', [TransportRouteController::class, 'update'])->name('transport-routes.update');
            Route::delete('/transport-routes/{transportRoute}', [TransportRouteController::class, 'destroy'])->name('transport-routes.destroy');
            Route::post('/transport-routes/{transportRoute}/stops', [TransportRouteController::class, 'storeStop'])->name('transport-routes.stops.store');
            Route::put('/transport-routes/{transportRoute}/stops/{routeStop}', [TransportRouteController::class, 'updateStop'])->name('transport-routes.stops.update');
            Route::delete('/transport-routes/{transportRoute}/stops/{routeStop}', [TransportRouteController::class, 'destroyStop'])->name('transport-routes.stops.destroy');
        });
        Route::middleware('permission:transport.assign')->group(function () {
            Route::post('/transport-allocations', [TransportAllocationController::class, 'store'])->name('transport-allocations.store');
            Route::put('/transport-allocations/{allocation}', [TransportAllocationController::class, 'update'])->name('transport-allocations.update');
            Route::delete('/transport-allocations/{allocation}', [TransportAllocationController::class, 'destroy'])->name('transport-allocations.destroy');
        });

        Route::middleware('permission:hostel.view')->group(function () {
            Route::get('/hostels', [HostelController::class, 'index'])->name('hostels.index');
            Route::get('/hostels/create', [HostelController::class, 'create'])->name('hostels.create');
            Route::get('/hostels/{hostel}', [HostelController::class, 'show'])->name('hostels.show');
            Route::get('/hostel-allocations', [HostelAllocationController::class, 'index'])->name('hostel-allocations.index');
            Route::get('/hostel-services/visitors', [HostelOpsController::class, 'visitors'])->name('hostel-ops.visitors');
            Route::get('/hostel-services/attendance', [HostelOpsController::class, 'attendance'])->name('hostel-ops.attendance');
            Route::get('/hostel-services/complaints', [HostelOpsController::class, 'complaints'])->name('hostel-ops.complaints');
        });
        Route::middleware('permission:hostel.manage')->group(function () {
            Route::post('/hostels', [HostelController::class, 'store'])->name('hostels.store');
            Route::get('/hostels/{hostel}/edit', [HostelController::class, 'edit'])->name('hostels.edit');
            Route::put('/hostels/{hostel}', [HostelController::class, 'update'])->name('hostels.update');
            Route::delete('/hostels/{hostel}', [HostelController::class, 'destroy'])->name('hostels.destroy');
            Route::post('/hostels/{hostel}/buildings', [HostelController::class, 'storeBuilding'])->name('hostels.buildings.store');
            Route::post('/hostels/{hostel}/rooms', [HostelController::class, 'storeRoom'])->name('hostels.rooms.store');
            Route::post('/hostels/{hostel}/beds', [HostelController::class, 'storeBed'])->name('hostels.beds.store');
        });
        Route::middleware('permission:hostel.allocate')->group(function () {
            Route::post('/hostel-allocations', [HostelAllocationController::class, 'store'])->name('hostel-allocations.store');
            Route::put('/hostel-allocations/{allocation}', [HostelAllocationController::class, 'update'])->name('hostel-allocations.update');
            Route::delete('/hostel-allocations/{allocation}', [HostelAllocationController::class, 'destroy'])->name('hostel-allocations.destroy');
        });
        Route::middleware('permission:hostel.services')->group(function () {
            Route::post('/hostel-services/visitors', [HostelOpsController::class, 'storeVisitor'])->name('hostel-ops.visitors.store');
            Route::post('/hostel-services/visitors/{visitor}/checkout', [HostelOpsController::class, 'checkoutVisitor'])->name('hostel-ops.visitors.checkout');
            Route::post('/hostel-services/attendance', [HostelOpsController::class, 'storeAttendance'])->name('hostel-ops.attendance.store');
            Route::post('/hostel-services/complaints', [HostelOpsController::class, 'storeComplaint'])->name('hostel-ops.complaints.store');
            Route::post('/hostel-services/complaints/{complaint}/decide', [HostelOpsController::class, 'decideComplaint'])->name('hostel-ops.complaints.decide');
        });
