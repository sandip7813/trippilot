<?php

use App\Http\Controllers\Assistant\AssistantConversationController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\Credits\CreditController;
use App\Http\Controllers\Credits\CreditOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\LocationSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpenTripController;
use App\Http\Controllers\OpenTripSettingsController;
use App\Http\Controllers\RoadTripController;
use App\Http\Controllers\SharedTripController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TravelerProfileController;
use App\Http\Controllers\TripClosureController;
use App\Http\Controllers\TripCollaboratorController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripCopyController;
use App\Http\Controllers\TripExpenseController;
use App\Http\Controllers\TripInquiryController;
use App\Http\Controllers\TripItineraryExportController;
use App\Http\Controllers\TripJoinRequestController;
use App\Http\Controllers\TripMembershipController;
use App\Http\Controllers\TripPackingController;
use App\Http\Controllers\TripReportController;
use App\Http\Controllers\TripReviewController;
use App\Http\Controllers\TripShareLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('sitemap.xml', SitemapController::class)
    ->middleware('throttle:30,1')
    ->name('sitemap');

Route::get('contact', [ContactController::class, 'show'])->name('contact');

Route::get('pricing', [LegalPageController::class, 'pricing'])->name('pricing');
Route::get('terms', [LegalPageController::class, 'terms'])->name('terms');
Route::get('privacy', [LegalPageController::class, 'privacy'])->name('privacy');
Route::get('refund-policy', [LegalPageController::class, 'refundPolicy'])->name('refund-policy');
Route::get('pages/{contentPage:slug}', [LegalPageController::class, 'show'])->name('pages.show');
Route::post('contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Public "Discover" listing and open-trip overview. Reachable by guests, so
// every response here must go through OpenTripPresenter's whitelist.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('open-trips', [OpenTripController::class, 'index'])->name('open-trips.index');
    Route::get('open-trips/suggestions', [OpenTripController::class, 'suggestions'])->name('open-trips.suggestions');
    Route::get('open-trips/{trip}', [OpenTripController::class, 'show'])->name('open-trips.show');
});

// Organizers' profiles are open to guests; UserPolicy keeps the rest private.
Route::get('travelers/{user}', [TravelerProfileController::class, 'show'])
    ->whereNumber('user')
    ->middleware('throttle:60,1')
    ->name('travelers.show');

// View-only page of a trip whose owner turned on its share link. Reachable
// by guests, so it must go through SharedTripPresenter's whitelist.
Route::get('shared/{token}', SharedTripController::class)
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('shared-trips.show');

Route::middleware('auth')->group(function () {
    Route::get('contact/messages', [ContactMessageController::class, 'index'])->name('contact.messages.index');
    Route::get('contact/messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact.messages.show');

    Route::get('password/change', [ForcePasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('password/change', [ForcePasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.change.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('locations/search', LocationSearchController::class)
        ->middleware('throttle:30,1')
        ->name('locations.search');

    Route::patch('trips/{trip}/favorite', [TripController::class, 'toggleFavorite'])
        ->name('trips.favorite');
    Route::post('trips/{trip}/generate', [TripController::class, 'generateItinerary'])
        ->middleware('throttle:5,1')
        ->name('trips.generate');
    Route::post('trips/{trip}/chat', [TripController::class, 'chat'])
        ->middleware('throttle:10,1')
        ->name('trips.chat');
    Route::post('trips/{trip}/cover', [TripController::class, 'syncCover'])
        ->middleware('throttle:5,1')
        ->name('trips.cover');
    Route::post('trips/{trip}/cover/upload', [TripController::class, 'uploadCover'])
        ->middleware('throttle:10,1')
        ->name('trips.cover.upload');
    Route::get('trips/{trip}/hotels', [TripController::class, 'hotels'])
        ->middleware('throttle:60,1')
        ->name('trips.hotels');
    Route::get('trips/{trip}/airports/transfer', [TripController::class, 'airportTransfer'])
        ->middleware('throttle:60,1')
        ->name('trips.airports.transfer');
    Route::get('trips/{trip}/public-transport', [TripController::class, 'publicTransport'])
        ->middleware('throttle:60,1')
        ->name('trips.public-transport');
    Route::get('trips/{trip}/trains/{trainNumber}/halts', [TripController::class, 'trainHalts'])
        ->middleware('throttle:30,1')
        ->name('trips.trains.halts');
    Route::get('trips/{trip}/trains/live', [TripController::class, 'trainLiveStatus'])
        ->middleware('throttle:20,1')
        ->name('trips.trains.live');
    Route::get('trips/group-tours', [TripController::class, 'groupTours'])
        ->name('trips.group-tours');
    Route::resource('trips', TripController::class);
    Route::post('trips/{trip}/collaborators', [TripCollaboratorController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('trips.collaborators.store');
    Route::patch('trips/{trip}/collaborators/{email}', [TripCollaboratorController::class, 'update'])
        ->where('email', '.*')
        ->name('trips.collaborators.update');
    Route::delete('trips/{trip}/collaborators/{email}', [TripCollaboratorController::class, 'destroy'])
        ->where('email', '.*')
        ->name('trips.collaborators.destroy');

    Route::post('trips/{trip}/close', [TripClosureController::class, 'close'])->name('trips.close');
    Route::post('trips/{trip}/reopen', [TripClosureController::class, 'reopen'])->name('trips.reopen');

    Route::get('trips/{trip}/itinerary/pdf', [TripItineraryExportController::class, 'pdf'])
        ->middleware('throttle:20,1')
        ->name('trips.itinerary.pdf');
    Route::get('trips/{trip}/itinerary/calendar', [TripItineraryExportController::class, 'calendar'])
        ->middleware('throttle:20,1')
        ->name('trips.itinerary.calendar');

    Route::prefix('trips/{trip}/packing')->name('trips.packing.')->controller(TripPackingController::class)->group(function () {
        Route::post('/', 'store')->middleware('throttle:60,1')->name('store');
        Route::patch('{item}', 'update')->middleware('throttle:240,1')->name('update');
        Route::delete('{item}', 'destroy')->middleware('throttle:60,1')->name('destroy');
    });

    Route::post('trips/{trip}/copy', [TripCopyController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('trips.copy');
    Route::get('open-trips/{trip}/copy', [TripCopyController::class, 'startFromOpenTrip'])->name('open-trips.copy');
    Route::get('shared/{token}/copy', [TripCopyController::class, 'startFromShareLink'])
        ->where('token', '[A-Za-z0-9]{40}')
        ->name('shared-trips.copy');
    Route::post('shared/{token}/copy', [TripCopyController::class, 'storeFromShareLink'])
        ->where('token', '[A-Za-z0-9]{40}')
        ->middleware('throttle:10,1')
        ->name('shared-trips.copy.store');

    Route::post('trips/{trip}/share-link', [TripShareLinkController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('trips.share-link.store');
    Route::delete('trips/{trip}/share-link', [TripShareLinkController::class, 'destroy'])
        ->name('trips.share-link.destroy');

    Route::post('trips/{trip}/publish', [OpenTripSettingsController::class, 'publish'])
        ->middleware('throttle:10,1')
        ->name('trips.publish');
    Route::post('trips/{trip}/unpublish', [OpenTripSettingsController::class, 'unpublish'])
        ->name('trips.unpublish');
    Route::put('trips/{trip}/open-trip', [OpenTripSettingsController::class, 'updateDetails'])
        ->name('trips.open-trip.update');
    Route::put('trips/{trip}/expense-sheet-visibility', [OpenTripSettingsController::class, 'updateExpenseSheetVisibility'])
        ->name('trips.expense-sheet-visibility.update');

    Route::get('trips/{trip}/inquiries', [TripInquiryController::class, 'index'])->name('trips.inquiries.index');
    Route::post('trips/{trip}/inquiries', [TripInquiryController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('trips.inquiries.store');
    Route::post('trips/{trip}/inquiries/{inquiry}/reply', [TripInquiryController::class, 'reply'])
        ->middleware('throttle:20,1')
        ->name('trips.inquiries.reply');

    Route::get('join-requests', [TripJoinRequestController::class, 'pending'])->name('join-requests.index');
    Route::get('trips/{trip}/join-requests', [TripJoinRequestController::class, 'index'])->name('trips.join-requests.index');
    Route::post('trips/{trip}/join-requests', [TripJoinRequestController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('trips.join-requests.store');
    Route::delete('trips/{trip}/join-requests/{joinRequest}', [TripJoinRequestController::class, 'destroy'])
        ->name('trips.join-requests.destroy');
    Route::post('trips/{trip}/join-requests/{joinRequest}/accept', [TripJoinRequestController::class, 'accept'])
        ->name('trips.join-requests.accept');
    Route::post('trips/{trip}/join-requests/{joinRequest}/decline', [TripJoinRequestController::class, 'decline'])
        ->name('trips.join-requests.decline');

    Route::delete('trips/{trip}/leave', [TripMembershipController::class, 'leave'])->name('trips.leave');

    Route::post('trips/{trip}/report', [TripReportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('trips.report');

    Route::get('trips/{trip}/reviews', [TripReviewController::class, 'index'])->name('trips.reviews.index');
    Route::put('trips/{trip}/reviews/{reviewee}', [TripReviewController::class, 'store'])
        ->whereNumber('reviewee')
        ->middleware('throttle:20,1')
        ->name('trips.reviews.store');
    Route::delete('reviews/{review}', [TripReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::put('reviews/{review}/reply', [TripReviewController::class, 'reply'])
        ->middleware('throttle:20,1')
        ->name('reviews.reply');
    Route::post('reviews/{review}/report', [TripReviewController::class, 'report'])
        ->middleware('throttle:10,1')
        ->name('reviews.report');

    Route::prefix('trips/{trip}/expenses')->name('trips.expenses.')->controller(TripExpenseController::class)->group(function () {
        Route::post('sheet', 'storeSheet')->name('sheet.store');
        Route::post('participants', 'storeParticipant')->name('participants.store');
        Route::patch('participants/{participantId}', 'updateParticipant')->name('participants.update');
        Route::delete('participants/{participantId}', 'destroyParticipant')->name('participants.destroy');
        Route::post('entries', 'storeEntry')->name('entries.store');
        Route::patch('entries/{entry}', 'updateEntry')->name('entries.update');
        Route::delete('entries/{entry}', 'destroyEntry')->name('entries.destroy');
        Route::post('settle', 'settle')->name('settle');
        Route::post('reopen', 'reopen')->middleware('throttle:5,60')->name('reopen');
        Route::get('export/csv', 'exportCsv')->middleware('throttle:20,1')->name('export.csv');
        Route::get('export/pdf', 'exportPdf')->middleware('throttle:10,1')->name('export.pdf');
        Route::post('email', 'emailReport')->middleware('throttle:10,60')->name('email');
    });

    Route::post('road-trips/{trip}/route', [RoadTripController::class, 'computeRoute'])
        ->name('road-trips.route');
    Route::post('road-trips/{trip}/suggest-breaks', [RoadTripController::class, 'suggestBreaks'])
        ->middleware('throttle:5,1')
        ->name('road-trips.suggest-breaks');
    Route::post('road-trips/{trip}/amenities', [RoadTripController::class, 'amenities'])
        ->name('road-trips.amenities');
    Route::post('road-trips/{trip}/accept-break', [RoadTripController::class, 'acceptBreak'])
        ->name('road-trips.accept-break');
    Route::delete('road-trips/{trip}/stops', [RoadTripController::class, 'removeStop'])
        ->name('road-trips.remove-stop');
    Route::post('road-trips/{trip}/cover', [RoadTripController::class, 'syncCover'])
        ->middleware('throttle:5,1')
        ->name('road-trips.cover');
    Route::post('road-trips/{trip}/cover/upload', [RoadTripController::class, 'uploadCover'])
        ->middleware('throttle:10,1')
        ->name('road-trips.cover.upload');
    Route::resource('road-trips', RoadTripController::class)->except(['destroy']);

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('notifications/{notification}', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::prefix('assistant')->name('assistant.')->group(function () {
        Route::get('/', [AssistantConversationController::class, 'index'])->name('index');
        Route::post('conversations', [AssistantConversationController::class, 'store'])->name('conversations.store');
        Route::get('conversations/{conversation}', [AssistantConversationController::class, 'show'])->name('show');
        Route::post('conversations/{conversation}/messages', [AssistantConversationController::class, 'storeMessage'])
            ->middleware('throttle:15,1')
            ->name('conversations.messages.store');
        Route::delete('conversations/{conversation}', [AssistantConversationController::class, 'destroy'])->name('conversations.destroy');
    });

    Route::prefix('credits')->name('credits.')->group(function () {
        Route::get('costs', [CreditController::class, 'costs'])->name('costs');
        Route::get('buy', [CreditController::class, 'buy'])->name('buy');
        Route::get('history', [CreditController::class, 'history'])->name('history');
        Route::post('orders', [CreditOrderController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('orders.store');
        Route::post('orders/{order}/verify', [CreditOrderController::class, 'verify'])
            ->middleware('throttle:20,1')
            ->name('orders.verify');
    });
});

require __DIR__.'/settings.php';
