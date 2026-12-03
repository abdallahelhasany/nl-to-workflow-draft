<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\SpanController;
use App\Http\Controllers\StepController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/drafts', [DraftController::class, 'index'])->name('drafts.index');
    Route::post('/drafts', [DraftController::class, 'store'])->name('drafts.store');

    Route::get('/workflows', [WorkflowController::class, 'index'])->name('workflows.index');
    Route::get('/workflows/{workflow}', [WorkflowController::class, 'show'])->name('workflows.show');
    Route::get('/workflows/{workflow}/edit', [WorkflowController::class, 'edit'])->name('workflows.edit');
    Route::patch('/workflows/{workflow}', [WorkflowController::class, 'update'])->name('workflows.update');
    Route::delete('/workflows/{workflow}', [WorkflowController::class, 'destroy'])->name('workflows.destroy');
    Route::post('/workflows/{workflow}/activate', [WorkflowController::class, 'activate'])->name('workflows.activate');
    Route::post('/workflows/{workflow}/archive', [WorkflowController::class, 'archive'])->name('workflows.archive');
    Route::post('/workflows/{workflow}/restore', [WorkflowController::class, 'restore'])->name('workflows.restore');
    Route::post('/workflows/{workflow}/preview', [WorkflowController::class, 'preview'])->name('workflows.preview');

    Route::post('/workflows/{workflow}/steps', [StepController::class, 'store'])->name('steps.store');
    Route::patch('/workflows/{workflow}/steps/{step}', [StepController::class, 'update'])->name('steps.update');
    Route::delete('/workflows/{workflow}/steps/{step}', [StepController::class, 'destroy'])->name('steps.destroy');
    Route::post('/workflows/{workflow}/steps/{step}/move', [StepController::class, 'move'])->name('steps.move');

    Route::post('/workflows/{workflow}/spans/{span}/resolve', [SpanController::class, 'resolve'])->name('spans.resolve');
});
