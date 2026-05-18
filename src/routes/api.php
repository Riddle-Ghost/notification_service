<?php

declare(strict_types=1);

use App\Http\Controllers\NotificationBatchController;
use App\Http\Controllers\SubscriberNotificationHistoryController;
use Illuminate\Support\Facades\Route;

Route::post('notification-batches', [NotificationBatchController::class, 'store']);
Route::get('notification-batches/{batch}', [NotificationBatchController::class, 'show']);
Route::get('subscribers/{subscriberId}/notifications', SubscriberNotificationHistoryController::class);
