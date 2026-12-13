<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/', function () {
    return view('welcome');
});

// Guests only: login & register
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated users only: courses, students & logout
Route::middleware('auth')->group(function () {
    // Search/data routes must come before the resource routes, otherwise
    // /courses/search and /students/data would match /courses/{course} and /students/{student}.
    Route::get('/students/data', [StudentController::class, 'data'])->name('students.data');
    Route::resource('students', StudentController::class);

    Route::get('/courses/search', [CourseController::class, 'search'])->name('courses.search');
    Route::resource('courses', CourseController::class);

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
