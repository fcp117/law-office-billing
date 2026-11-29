<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MatterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\FirmOverviewController;
use App\Http\Controllers\MatterListController;
use App\Http\Controllers\ClientListController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LawyerController;
use App\Http\Controllers\LawyerRateController;
use App\Http\Controllers\BillingOverviewController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SpecialBillingController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard/{user?}', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// The partner-only overview route
Route::get('/firm-overview', [FirmOverviewController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.overview');

Route::get('/matters/{id}', [MatterController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('matters.show');

Route::get('/matters', [MatterListController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('matters');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/matters', [MatterController::class, 'store'])->name('matters.store');
    Route::put('/matters/{matter}', [MatterController::class, 'update'])->name('matters.update');
    Route::get('/lawyers', [LawyerController::class, 'index'])->name('lawyers');
    Route::put('/lawyers/{user}', [LawyerController::class, 'update'])->name('lawyers.update');
    Route::post('/lawyers', [LawyerController::class, 'store'])->name('lawyers.store');
    Route::patch('/lawyers/{user}/toggle-active', [LawyerController::class, 'toggleActive'])
    ->name('lawyers.toggle-active');
    Route::post('/matters/{matter}/lawyers', [MatterController::class, 'assignLawyer'])
        ->name('matters.lawyers.store');
    Route::delete('/matters/{matter}/lawyers/{user}', [MatterController::class, 'removeLawyer'])
        ->name('matters.lawyers.destroy');
    Route::get('/special-billing', [SpecialBillingController::class, 'index'])->name('special-billing.index');
    Route::post('/special-billing/arrangements', [SpecialBillingController::class, 'store'])->name('special-billing.store');
    Route::put('/special-billing/arrangements/{arrangement}', [SpecialBillingController::class, 'update'])->name('special-billing.update');
    Route::delete('/special-billing/arrangements/{arrangement}', [SpecialBillingController::class, 'destroy'])->name('special-billing.destroy');
    Route::post('/special-billing/generate-queue', [SpecialBillingController::class, 'generateQueue'])->name('special-billing.generate');
    Route::patch('/special-billing/invoices/{invoice}/send', [SpecialBillingController::class, 'approveAndSend'])->name('special-billing.send');
    Route::patch('/special-billing/items/{item}/remit', [SpecialBillingController::class, 'remitBeneficiary'])->name('special-billing.remit');
    Route::delete('/special-billing/invoices/{invoice}', [SpecialBillingController::class, 'destroyInvoice'])
    ->name('special-billing.invoices.destroy');
});

Route::delete('/matters/{matter}', [MatterController::class, 'destroy'])
    ->middleware(['auth', 'verified', 'partner'])
    ->name('matters.destroy');

Route::get('/clients', [ClientListController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('clients');

Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');

Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');

Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

Route::get('/clients/{id}/edit', [ClientListController::class, 'edit'])->name('clients.edit');

Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');

Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])
    ->name('payments.store');

// Creating them requires the Matter ID so the backend knows where to attach them
Route::post('/matters/{matter}/tasks', [App\Http\Controllers\TaskController::class, 'store'])->name('matters.tasks.store');
Route::post('/matters/{matter}/events', [App\Http\Controllers\EventController::class, 'store'])->name('matters.events.store');

// Updating and Deleting them only requires the ID of the specific Task/Event
Route::put('/tasks/{task}', [App\Http\Controllers\TaskController::class, 'update'])->name('tasks.update');
Route::delete('/tasks/{task}', [App\Http\Controllers\TaskController::class, 'destroy'])->name('tasks.destroy');

Route::put('/events/{event}', [App\Http\Controllers\EventController::class, 'update'])->name('events.update');
Route::delete('/events/{event}', [App\Http\Controllers\EventController::class, 'destroy'])->name('events.destroy');

Route::post('/matters/{matter}/time-entries', [TimeEntryController::class, 'store'])->name('matters.time-entries.store');
Route::put('/time-entries/{time_entry}', [TimeEntryController::class, 'update'])->name('time-entries.update');
Route::patch('/time-entries/{time_entry}/approve', [TimeEntryController::class, 'approve'])->name('time-entries.approve');
Route::delete('/time-entries/{time_entry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    /* Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy'); */
    Route::get('/users/{user}/rates', [LawyerRateController::class, 'index'])->name('users.rates.index');
    Route::post('/users/{user}/rates', [LawyerRateController::class, 'store'])->name('users.rates.store');
    Route::delete('/lawyer-rates/{lawyerRate}', [LawyerRateController::class, 'destroy'])->name('lawyer-rates.destroy');
    Route::get('/billing-overview', [BillingOverviewController::class, 'index'])
    ->name('billing.overview');
    Route::post('/invoices/{invoice}/dispute', [InvoiceController::class, 'markDisputed'])->name('invoices.dispute');
    Route::patch('/invoices/{invoice}/adjust', [InvoiceController::class, 'adjust'])->name('invoices.adjust');
    Route::post('/invoices/{invoice}/revise', [InvoiceController::class, 'revise'])->name('invoices.revise');
});

Route::post('/matters/{matter}/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'downloadPdf'])->name('invoices.download');
Route::get('/invoices/{invoice}/ledes', [InvoiceController::class, 'downloadLedes'])->name('invoices.ledes');

Route::get('/matters/{matter}/statement', [MatterController::class, 'statement'])->name('matters.statement');
Route::get('/matters/{matter}/statement/download', [MatterController::class, 'downloadStatementPdf'])->name('matters.statement.download');

Route::get('/admin', [AdminController::class, 'index'])
    ->middleware(['auth', 'verified', 'admin'])
    ->name('admin');

require __DIR__.'/auth.php';
