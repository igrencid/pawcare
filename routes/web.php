<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\ActivityController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\GoogleCalendarController;
use App\Http\Controllers\Customer\GroomingReminderController;
use App\Http\Controllers\Customer\PetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/resend', \App\Http\Controllers\ResendWebhookController::class)->name('webhooks.resend');
Route::get('/internal/pawcare-reminders', \App\Http\Controllers\ReminderCronController::class)->name('internal.pawcare-reminders');
Route::get('/internal/pawcare-notifications', [\App\Http\Controllers\ReminderCronController::class, 'deliver'])->name('internal.pawcare-notifications');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/informasi/{page}', [\App\Http\Controllers\InfoController::class, 'show'])->name('info.show');
Route::get('/layanan', [HomeController::class, 'services'])->name('services.index');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');

    Route::get('/daftar', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('/masuk', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    Route::get('/lupa-kata-sandi', [PasswordController::class, 'requestForm'])
        ->name('password.request');

    Route::post('/lupa-kata-sandi', [PasswordController::class, 'sendLink'])
        ->middleware('throttle:3,1')
        ->name('password.email');

    Route::get('/atur-kata-sandi/{token}', [PasswordController::class, 'resetForm'])
        ->name('password.reset');

    Route::post('/atur-kata-sandi', [PasswordController::class, 'reset'])
        ->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('guest')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/masuk', [AdminAuthController::class, 'showLogin'])
            ->name('masuk');

        Route::post('/masuk', [AdminAuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('masuk.proses');
    });

/*
|--------------------------------------------------------------------------
| Webhook Midtrans
|--------------------------------------------------------------------------
| Endpoint ini menerima notifikasi pembayaran dari Midtrans.
| Pengecualian CSRF-nya ditambahkan di bootstrap/app.php.
*/
Route::post('/payment/midtrans/notification', [
    PaymentController::class,
    'notification',
])->name('payment.midtrans.notification');

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/monitoring/{update}/foto', [
    AdminBookingController::class,
    'monitoringPhoto',
])->middleware('auth')->name('monitoring.photo');

Route::get('/pelanggan/email/verifikasi/{id}/{hash}',[\App\Http\Controllers\Customer\EmailVerificationController::class,'verify'])->middleware(['auth','role:customer','signed','throttle:6,1'])->name('verification.verify');

Route::prefix('pelanggan')
    ->name('customer.')
    ->middleware(['auth', 'role:customer'])
    ->group(function () {
        Route::post('/email/verifikasi',[\App\Http\Controllers\Customer\EmailVerificationController::class,'send'])->middleware('throttle:3,10')->name('verification.send');
        Route::get('/dashboard', CustomerDashboardController::class)
            ->name('dashboard');

        Route::resource('hewan', PetController::class)
            ->except(['show'])
            ->parameters(['hewan' => 'pet'])
            ->names('pets');

        Route::get('/booking', [CustomerBookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/booking/buat', [CustomerBookingController::class, 'create'])
            ->middleware(\App\Http\Middleware\RequireVerifiedCustomer::class)
            ->name('bookings.create');

        Route::post('/booking', [CustomerBookingController::class, 'store'])
            ->middleware([\App\Http\Middleware\RequireVerifiedCustomer::class, 'throttle:10,1'])
            ->name('bookings.store');

        Route::get('/booking/slots', [CustomerBookingController::class, 'slots'])->middleware([\App\Http\Middleware\RequireVerifiedCustomer::class, 'throttle:60,1'])->name('bookings.slots');

        Route::get('/booking/{booking}/pembayaran', [
            PaymentController::class,
            'checkout',
        ])->name('bookings.payment');
        Route::post('/booking/{booking}/pembayaran/konfirmasi', [PaymentController::class,'authorizePayment'])->middleware('throttle:10,1')->name('bookings.payment.authorize');
        Route::post('/booking/{booking}/pembayaran/status', [PaymentController::class,'checkStatus'])->middleware('throttle:6,1')->name('bookings.payment.status');

        Route::post('/booking/{booking}/refund', [\App\Http\Controllers\RefundIntakeController::class,'submit'])->middleware([\App\Http\Middleware\RequireVerifiedCustomer::class, 'throttle:5,1'])->name('refunds.submit');
        Route::post('/booking/{booking}/refund/rekening', [\App\Http\Controllers\RefundIntakeController::class,'destination'])->middleware([\App\Http\Middleware\RequireVerifiedCustomer::class,'throttle:5,1'])->name('refunds.destination');
        Route::get('/booking/{booking}/invoice', [\App\Http\Controllers\BookingInvoiceController::class, 'customer'])->name('bookings.invoice');

        Route::get('/booking/{booking}', [CustomerBookingController::class, 'show'])
            ->name('bookings.show');

        Route::patch('/booking/{booking}/batal', [
            CustomerBookingController::class,
            'cancel',
        ])->name('bookings.cancel');

        Route::patch('/booking/{booking}/jadwal', [\App\Http\Controllers\Customer\RescheduleController::class,'update'])->middleware('throttle:10,1')->name('bookings.reschedule');
        Route::post('/booking/{booking}/ulasan',[\App\Http\Controllers\Customer\ReviewController::class,'store'])->middleware('throttle:10,1')->name('bookings.review');
        Route::get('/riwayat-layanan', [ActivityController::class, 'history'])->name('history.index');
        Route::get('/riwayat-grooming', [ActivityController::class, 'history']);
        Route::get('/notifikasi', [ActivityController::class, 'notifications'])->name('notifications.index');
        Route::patch('/notifikasi/{notification}', [ActivityController::class, 'markRead'])->name('notifications.read');

        Route::post('/pengingat/pribadi', [\App\Http\Controllers\Customer\PersonalReminderController::class,'store'])->middleware('throttle:20,1')->name('reminders.personal.store');
        Route::patch('/pengingat/pribadi/{id}', [\App\Http\Controllers\Customer\PersonalReminderController::class,'update'])->middleware('throttle:20,1')->name('reminders.personal.update');
        Route::delete('/pengingat/pribadi/{id}', [\App\Http\Controllers\Customer\PersonalReminderController::class,'cancel'])->name('reminders.personal.cancel');
        Route::patch('/pengingat/{reminder}/nonaktifkan', [GroomingReminderController::class, 'cancel'])->name('reminders.cancel');
        Route::patch('/pengingat/preferensi', [GroomingReminderController::class, 'preferences'])->name('reminders.preferences');
        Route::patch('/pengingat/{reminder}/jadwal', [GroomingReminderController::class, 'reschedule'])->name('reminders.reschedule');

        Route::get('/pengingat', [GroomingReminderController::class, 'index'])
            ->name('reminders.index');

        Route::get('/google-calendar/connect', [
            GoogleCalendarController::class,
            'connect',
        ])->name('calendar.connect');

        Route::get('/google-calendar/callback', [
            GoogleCalendarController::class,
            'callback',
        ])->name('calendar.callback');

        Route::post('/google-calendar/sync', [
            GoogleCalendarController::class,
            'sync',
        ])->name('calendar.sync');

        Route::delete('/google-calendar/disconnect', [
            GoogleCalendarController::class,
            'disconnect',
        ])->name('calendar.disconnect');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))
            ->name('home');

        Route::get('/fasilitas',[\App\Http\Controllers\Admin\FacilityController::class,'index'])->middleware('can:manage-staff')->name('facilities.index');
        Route::post('/fasilitas',[\App\Http\Controllers\Admin\FacilityController::class,'store'])->middleware('can:manage-staff')->name('facilities.store');
        Route::patch('/fasilitas/{facility}',[\App\Http\Controllers\Admin\FacilityController::class,'update'])->middleware('can:manage-staff')->name('facilities.update');
        Route::get('/fasilitas/{facility}/edit',[\App\Http\Controllers\Admin\FacilityController::class,'edit'])->middleware('can:manage-staff')->name('facilities.edit');
        Route::delete('/fasilitas/{facility}',[\App\Http\Controllers\Admin\FacilityController::class,'destroy'])->middleware('can:manage-staff')->name('facilities.destroy');
        Route::patch('/fasilitas/{facility}/nonaktifkan',[\App\Http\Controllers\Admin\FacilityController::class,'deactivate'])->middleware('can:manage-staff')->name('facilities.deactivate');
        Route::get('/kalender',[\App\Http\Controllers\Admin\OperationsController::class,'calendar'])->name('operations.calendar');
        Route::get('/audit-bisnis',[\App\Http\Controllers\Admin\OperationsController::class,'audit'])->middleware('can:manage-staff')->name('operations.audit');
        Route::get('/laporan', [\App\Http\Controllers\Admin\ReportController::class,'index'])->name('reports');
        Route::get('/pengaturan-bisnis',[\App\Http\Controllers\Admin\BusinessSettingsController::class,'index'])->middleware('can:manage-staff')->name('business.index');
        Route::patch('/pengaturan-bisnis',[\App\Http\Controllers\Admin\BusinessSettingsController::class,'update'])->middleware('can:manage-staff')->name('business.update');
        Route::get('/pengiriman-email', \App\Http\Controllers\Admin\EmailDeliveryController::class)->name('email-delivery.index');
        Route::get('/refund', [\App\Http\Controllers\RefundIntakeController::class,'index'])->middleware('can:manage-refunds')->name('refunds.index');
        Route::post('/refund/{id}/review', [\App\Http\Controllers\RefundIntakeController::class,'review'])->whereNumber('id')->middleware(['can:manage-refunds','throttle:10,1,refund-admin-review:'])->name('refunds.review');
        Route::get('/refund/{id}', [\App\Http\Controllers\RefundIntakeController::class,'show'])->whereNumber('id')->middleware('can:manage-refunds')->name('refunds.show');
        Route::post('/booking/{booking}/refund', [\App\Http\Controllers\RefundIntakeController::class,'submitAdmin'])->middleware(['can:manage-refunds','throttle:10,1,refund-admin-submit:'])->name('refunds.submit');
        Route::post('/refund/{id}/process', [\App\Http\Controllers\RefundIntakeController::class,'start'])->whereNumber('id')->middleware(['can:manage-refunds','throttle:5,1,refund-admin-start:'])->name('refunds.start');
        Route::post('/refund/{id}/complete', [\App\Http\Controllers\RefundIntakeController::class,'complete'])->whereNumber('id')->middleware(['can:manage-refunds','throttle:5,1,refund-admin-complete:'])->name('refunds.complete');
        Route::post('/refund/{id}/sync', [\App\Http\Controllers\RefundIntakeController::class,'sync'])->whereNumber('id')->middleware(['can:manage-refunds','throttle:5,1,refund-admin-sync:'])->name('refunds.sync');
        Route::get('/refund/{id}/proof', [\App\Http\Controllers\RefundIntakeController::class,'proof'])->whereNumber('id')->middleware('can:manage-refunds')->name('refunds.proof');
        Route::get('/pembayaran', [\App\Http\Controllers\Admin\PaymentOperationsController::class,'index'])->name('payments.index');
        Route::post('/pembayaran/{id}/periksa', [\App\Http\Controllers\Admin\PaymentOperationsController::class,'reconcile'])->whereNumber('id')->middleware('throttle:10,1')->name('payments.reconcile');
        Route::get('/health-alert', [\App\Http\Controllers\Admin\HealthAlertController::class, 'index'])->name('health.index');
        Route::patch('/health-alert/{update}/resolve', [\App\Http\Controllers\Admin\HealthAlertController::class, 'resolve'])->name('health.resolve');

        Route::get('/dashboard', AdminDashboardController::class)
            ->name('dashboard');

        Route::get('/booking', [AdminBookingController::class, 'index'])
            ->name('bookings.index');

        Route::delete('/booking/bulk', [
            AdminBookingController::class,
            'bulkDestroy',
        ])->name('bookings.bulk-destroy');

        Route::patch('/booking/{booking}/pembayaran-tunai', [
            AdminBookingController::class,
            'markCashPaid',
        ])->name('bookings.payment.cash');

        Route::get('/booking/arsip', [\App\Http\Controllers\Admin\BookingArchiveController::class, 'index'])->name('bookings.archive');
        Route::patch('/booking/arsip/{id}/restore', [\App\Http\Controllers\Admin\BookingArchiveController::class, 'restore'])->whereNumber('id')->name('bookings.restore');

        Route::get('/booking/{booking}/invoice', [\App\Http\Controllers\BookingInvoiceController::class, 'admin'])->name('bookings.invoice');

        Route::get('/booking/{booking}', [AdminBookingController::class, 'show'])
            ->name('bookings.show');

        Route::delete('/booking/{booking}', [
            AdminBookingController::class,
            'destroy',
        ])->name('bookings.destroy');

        Route::patch('/booking/{booking}', [
            AdminBookingController::class,
            'update',
        ])->name('bookings.update');

        Route::post('/booking/{booking}/checklist', [\App\Http\Controllers\Admin\BookingTaskController::class,'generate'])->middleware('throttle:30,1')->name('bookings.tasks.generate');
        Route::patch('/booking/{booking}/checklist/{id}', [\App\Http\Controllers\Admin\BookingTaskController::class,'resolve'])->whereNumber('id')->middleware('throttle:60,1')->name('bookings.tasks.resolve');
        Route::post('/booking/{booking}/siap-dijemput', [\App\Http\Controllers\Admin\PickupController::class, 'store'])->middleware('throttle:30,1')->name('bookings.pickup');
        Route::post('/booking/{booking}/monitoring', [
            AdminBookingController::class,
            'storeMonitoring',
        ])->middleware('throttle:30,1')->name('bookings.monitoring.store');

        Route::resource('layanan', ServiceController::class)
            ->except(['show'])
            ->middleware('can:manage-staff')
            ->parameters(['layanan' => 'service'])
            ->names('services');

        Route::post('/layanan/{service}/duplikat',[ServiceController::class,'duplicate'])->middleware(['can:manage-staff','throttle:10,1'])->name('services.duplicate');

        Route::patch('/layanan/{service}/deactivate', [
            ServiceController::class,
            'deactivate',
        ])->middleware('can:manage-staff')->name('services.deactivate');

        Route::get('/jadwal', fn () => redirect()->route('admin.bookings.index'))->name('schedules.index');

        Route::get('/pelanggan', [CustomerController::class, 'index'])
            ->name('customers.index');

        Route::get('/pelanggan/{customer}', [
            CustomerController::class,
            'show',
        ])->name('customers.show');

        Route::get('/pengelola', [StaffController::class, 'index'])
            ->middleware('can:manage-staff')->name('staff.index');

        Route::post('/pengelola', [StaffController::class, 'store'])
            ->middleware('throttle:10,1')
            ->middleware('can:manage-staff')->name('staff.store');

        Route::patch('/pengelola/{staff}', [
            StaffController::class,
            'update',
        ])->middleware('can:manage-staff')->name('staff.update');

        Route::delete('/pengelola/{staff}', [
            StaffController::class,
            'destroy',
        ])->middleware('can:manage-staff')->name('staff.destroy');
    });
