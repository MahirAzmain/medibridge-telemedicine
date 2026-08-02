<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\GoogleIntegrationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('/doctors/{doctor}', [DoctorController::class, 'show'])->name('doctors.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/doctors/{doctor}/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/appointments/{appointment}/complete', [AppointmentController::class, 'complete'])->name('appointments.complete');
    Route::post('/appointments/{appointment}/pay', [PaymentController::class, 'start'])->name('payments.start');
    Route::get('/appointments/{appointment}/demo-payment', [PaymentController::class, 'demo'])->name('payments.demo');
    Route::post('/appointments/{appointment}/demo-payment', [PaymentController::class, 'demoComplete'])->name('payments.demo.complete');
    Route::get('/appointments/{appointment}/meeting', [MeetingController::class, 'show'])->name('meetings.show');
    Route::post('/payouts', [PayoutController::class, 'store'])->name('payouts.store');
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::patch('/admin/doctors/{profile}/verify', [AdminController::class, 'verifyDoctor'])->name('admin.doctors.verify');
    Route::patch('/admin/payouts/{payout}/paid', [AdminController::class, 'markPayoutPaid'])->name('admin.payouts.paid');
    Route::get('/admin/integrations/google/connect', [GoogleIntegrationController::class, 'connect'])->name('integrations.google.connect');
    Route::get('/admin/integrations/google/callback', [GoogleIntegrationController::class, 'callback'])->name('integrations.google.callback');
    Route::delete('/admin/integrations/google', [GoogleIntegrationController::class, 'disconnect'])->name('integrations.google.disconnect');
    Route::post('/admin/appointments/{appointment}/google-meet', [GoogleIntegrationController::class, 'createMeeting'])->name('admin.appointments.google-meet');
});

Route::post('/payments/sslcommerz/success', [PaymentController::class, 'success'])->name('payments.sslcommerz.success');
Route::post('/payments/sslcommerz/fail', [PaymentController::class, 'fail'])->name('payments.sslcommerz.fail');
Route::post('/payments/sslcommerz/cancel', [PaymentController::class, 'cancel'])->name('payments.sslcommerz.cancel');
Route::post('/payments/sslcommerz/ipn', [PaymentController::class, 'ipn'])->name('payments.sslcommerz.ipn');
