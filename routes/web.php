<?php

use App\Filament\Career\CareerJob;
use App\Filament\Career\CareerJobs;
use App\Filament\Career\ReferCandidate;
use App\Filament\Guest\GuestPortal;
use App\Filament\Interview\AnswerInterview;
use App\Filament\Vendor\VendorPortal;
use App\Http\Controllers\FeedController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::redirect('/admin/login', '/login');

// Public: anyone may look at open jobs and apply.
Route::get('/careers/{slug}', CareerJobs::class)->name('careers.index');
Route::get('/careers/{slug}/{job}', CareerJob::class)->whereNumber('job')->name('careers.job');
Route::get('/careers/{slug}/{job}/refer', ReferCandidate::class)->whereNumber('job')->name('careers.refer');

Route::get('/careers/{slug}/feed.xml', [FeedController::class, 'jobs'])->name('feeds.jobs');
// The long random token is the key: calendar apps cannot sign in.
Route::get('/calendar/{user}/{token}.ics', [FeedController::class, 'calendar'])->whereNumber('user')->name('feeds.calendar');

// Only reachable with the signed link from the invitation.
Route::get('/guest/{contact}', GuestPortal::class)->whereNumber('contact')->middleware('signed')->name('guest.portal');
Route::get('/interview/{interview}', AnswerInterview::class)->whereNumber('interview')->middleware('signed')->name('interview.answer');
Route::get('/vendor/{vendor}/{key}', VendorPortal::class)->whereNumber('vendor')->whereAlphaNumeric('key')->name('vendor.portal');
