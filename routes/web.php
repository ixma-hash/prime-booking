<?php

use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\BarberController as AdminBarberController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IncomeController as AdminIncomeController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Barber\AgendaController as BarberAgendaController;
use App\Http\Controllers\Barber\AppointmentController as BarberAppointmentController;
use App\Http\Controllers\Barber\AvailabilityController as BarberAvailabilityController;
use App\Http\Controllers\Barber\ClientController as BarberClientController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Client\AppointmentController as ClientAppointmentController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\ProfileController as ClientProfileController;
use App\Http\Controllers\DeploymentSetupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WhatsAppReminderCronController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/api/cron/whatsapp-reminders', WhatsAppReminderCronController::class)
    ->middleware('throttle:10,1')
    ->name('cron.whatsapp-reminders');
Route::get('/api/deploy/initialize', DeploymentSetupController::class)
    ->name('deploy.initialize');

Route::get('/reservar', [BookingController::class, 'create'])->name('booking.create');
Route::get('/reservar/disponibilidad', [BookingController::class, 'availability'])->name('booking.availability');
Route::post('/reservar', [BookingController::class, 'store'])->name('booking.store');
Route::get('/reserva/{code}', [BookingController::class, 'confirmation'])->name('booking.confirmation');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');

    Route::get('/acceso', [AuthController::class, 'showStaffLogin'])->name('staff.login');
    Route::post('/acceso', [AuthController::class, 'staffLogin'])->middleware('throttle:10,1')->name('staff.login.store');

    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Notifications (any authenticated user)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/notificaciones/leer', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notificaciones/{id}/leer', [NotificationController::class, 'markRead'])->name('notifications.read');
});

/*
|--------------------------------------------------------------------------
| Client area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:client'])->prefix('mi-cuenta')->name('client.')->group(function () {
    Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::patch('/perfil', [ClientProfileController::class, 'update'])->name('profile.update');
    Route::post('/citas/{appointment}/cancelar', [ClientAppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/citas/{appointment}/cambio', [ClientAppointmentController::class, 'requestChange'])->name('appointments.change');
});

/*
|--------------------------------------------------------------------------
| Barber area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:barber'])->prefix('barbero')->name('barber.')->group(function () {
    Route::get('/', [BarberAgendaController::class, 'index'])->name('agenda');
    Route::patch('/citas/{appointment}/estado', [BarberAppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('/citas/{appointment}/ingreso', [BarberAppointmentController::class, 'recordIncome'])->name('appointments.income');

    Route::get('/disponibilidad', [BarberAvailabilityController::class, 'index'])->name('availability');
    Route::post('/horarios', [BarberAvailabilityController::class, 'storeSchedule'])->name('schedule.store');
    Route::delete('/horarios/{schedule}', [BarberAvailabilityController::class, 'destroySchedule'])->name('schedule.destroy');
    Route::post('/descansos', [BarberAvailabilityController::class, 'storeTimeOff'])->name('timeoff.store');
    Route::delete('/descansos/{timeOff}', [BarberAvailabilityController::class, 'destroyTimeOff'])->name('timeoff.destroy');

    Route::get('/clientes', [BarberClientController::class, 'index'])->name('clients');
});

/*
|--------------------------------------------------------------------------
| Admin area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/calendario', [AdminCalendarController::class, 'index'])->name('calendar');

    Route::get('/citas', [AdminAppointmentController::class, 'index'])->name('appointments');
    Route::post('/citas', [AdminAppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/citas/{appointment}/estado', [AdminAppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('/citas/{appointment}/ingreso', [AdminAppointmentController::class, 'recordIncome'])->name('appointments.income');
    Route::patch('/citas/{appointment}/reagendar', [AdminAppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::delete('/citas/{appointment}', [AdminAppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::get('/solicitudes', [AdminAppointmentController::class, 'changeRequests'])->name('change-requests');
    Route::patch('/solicitudes/{changeRequest}', [AdminAppointmentController::class, 'resolveRequest'])->name('change-requests.resolve');

    Route::get('/barberos', [AdminBarberController::class, 'index'])->name('barbers');
    Route::post('/barberos', [AdminBarberController::class, 'store'])->name('barbers.store');
    Route::patch('/barberos/{barber}', [AdminBarberController::class, 'update'])->name('barbers.update');
    Route::delete('/barberos/{barber}', [AdminBarberController::class, 'destroy'])->name('barbers.destroy');

    Route::get('/servicios', [AdminServiceController::class, 'index'])->name('services');
    Route::post('/servicios', [AdminServiceController::class, 'store'])->name('services.store');
    Route::patch('/servicios/{service}', [AdminServiceController::class, 'update'])->name('services.update');
    Route::delete('/servicios/{service}', [AdminServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/clientes', [AdminClientController::class, 'index'])->name('clients');
    Route::patch('/clientes/{client}', [AdminClientController::class, 'update'])->name('clients.update');
    Route::delete('/clientes/{client}', [AdminClientController::class, 'destroy'])->name('clients.destroy');
    Route::get('/clientes/{client}', [AdminClientController::class, 'show'])->name('clients.show');

    Route::get('/ingresos', [AdminIncomeController::class, 'index'])->name('income');

    Route::get('/configuracion', [AdminSettingsController::class, 'index'])->name('settings');
    Route::post('/configuracion', [AdminSettingsController::class, 'update'])->name('settings.update');
});
