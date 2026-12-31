<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingOverviewController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FirmOverviewController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LawyerController;
use App\Http\Controllers\LawyerRateController;
use App\Http\Controllers\MatterController;
use App\Http\Controllers\MatterListController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpecialBillingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimeEntryController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public landing page
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Authenticated user routes (email verification not strictly required for profile)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Core application routes (all require authenticated & verified user)
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard/{user?}', [DashboardController::class, 'index'])->name('dashboard');

    // Clients
    Route::get('/clients', [ClientListController::class, 'index'])->name('clients');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::get('/clients/{id}/edit', [ClientListController::class, 'edit'])->name('clients.edit');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    // Matters
    Route::get('/matters', [MatterListController::class, 'index'])->name('matters');
    Route::post('/matters', [MatterController::class, 'store'])->name('matters.store');
    Route::get('/matters/{id}', [MatterController::class, 'show'])->name('matters.show');
    Route::put('/matters/{matter}', [MatterController::class, 'update'])->name('matters.update');
    Route::get('/matters/{matter}/statement', [MatterController::class, 'statement'])->name('matters.statement');
    Route::get('/matters/{matter}/statement/download', [MatterController::class, 'downloadStatementPdf'])->name('matters.statement.download');

    // Matter assignments & nested resources
    Route::post('/matters/{matter}/lawyers', [MatterController::class, 'assignLawyer'])->name('matters.lawyers.store');
    Route::delete('/matters/{matter}/lawyers/{user}', [MatterController::class, 'removeLawyer'])->name('matters.lawyers.destroy');
    Route::post('/matters/{matter}/tasks', [TaskController::class, 'store'])->name('matters.tasks.store');
    Route::post('/matters/{matter}/events', [EventController::class, 'store'])->name('matters.events.store');
    Route::post('/matters/{matter}/time-entries', [TimeEntryController::class, 'store'])->name('matters.time-entries.store');
    Route::post('/matters/{matter}/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

    // Tasks & Events
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    // Time Entries
    Route::put('/time-entries/{time_entry}', [TimeEntryController::class, 'update'])->name('time-entries.update');
    Route::delete('/time-entries/{time_entry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');

    // Invoices & Payments
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/download', [InvoiceController::class, 'downloadPdf'])->name('download');
        Route::get('/{invoice}/ledes', [InvoiceController::class, 'downloadLedes'])->name('ledes');
        Route::post('/{invoice}/dispute', [InvoiceController::class, 'markDisputed'])->name('dispute');
        Route::patch('/{invoice}/adjust', [InvoiceController::class, 'adjust'])->name('adjust');
        Route::post('/{invoice}/revise', [InvoiceController::class, 'revise'])->name('revise');
        Route::patch('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('update');
        Route::patch('/invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('status');
    });

    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Lawyers & Rates (read/manage; add Policy checks or move write routes to 'partner'/'admin' as needed)
    Route::get('/lawyers', [LawyerController::class, 'index'])->name('lawyers');
    Route::post('/lawyers', [LawyerController::class, 'store'])->name('lawyers.store');
    Route::put('/lawyers/{user}', [LawyerController::class, 'update'])->name('lawyers.update');
    Route::patch('/lawyers/{user}/toggle-active', [LawyerController::class, 'toggleActive'])->name('lawyers.toggle-active');

    Route::get('/users/{user}/rates', [LawyerRateController::class, 'index'])->name('users.rates.index');
    Route::post('/users/{user}/rates', [LawyerRateController::class, 'store'])->name('users.rates.store');
    Route::delete('/lawyer-rates/{lawyerRate}', [LawyerRateController::class, 'destroy'])->name('lawyer-rates.destroy');

    // Billing Overview & Special Billing
    Route::get('/billing-overview', [BillingOverviewController::class, 'index'])->name('billing.overview');

    Route::prefix('special-billing')->name('special-billing.')->group(function () {
        Route::get('/', [SpecialBillingController::class, 'index'])->name('index');
        Route::post('/arrangements', [SpecialBillingController::class, 'store'])->name('store');
        Route::put('/arrangements/{arrangement}', [SpecialBillingController::class, 'update'])->name('update');
        Route::delete('/arrangements/{arrangement}', [SpecialBillingController::class, 'destroy'])->name('destroy');
        Route::post('/generate-queue', [SpecialBillingController::class, 'generateQueue'])->name('generate');
        Route::patch('/invoices/{invoice}/send', [SpecialBillingController::class, 'approveAndSend'])->name('send');
        Route::patch('/items/{item}/remit', [SpecialBillingController::class, 'remitBeneficiary'])->name('remit');
        Route::delete('/invoices/{invoice}', [SpecialBillingController::class, 'destroyInvoice'])->name('invoices.destroy');
    });

    // Partner-only routes
    Route::middleware(['partner'])->group(function () {
        Route::get('/firm-overview', [FirmOverviewController::class, 'index'])->name('dashboard.overview');
        Route::delete('/matters/{matter}', [MatterController::class, 'destroy'])->name('matters.destroy');
        Route::patch('/time-entries/{time_entry}/approve', [TimeEntryController::class, 'approve'])->name('time-entries.approve');
    });

    // Admin-only routes
    Route::middleware(['admin'])->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    });
});

require __DIR__.'/auth.php';
