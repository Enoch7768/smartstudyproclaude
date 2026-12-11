<?php

use App\Controllers\Student\AiController;
use App\Controllers\Student\AiPrivacyController;
use App\Controllers\Student\AssessmentController;
use App\Controllers\Student\CertificateController;
use App\Controllers\Student\SupportController;
use App\Controllers\Student\DashboardController;
use App\Controllers\Student\LearnController;
use App\Controllers\Student\LibraryController;
use App\Core\Router;

return function (Router $r): void {
    $r->group(['middleware' => ['auth']], function (Router $r) {
        $r->group(['prefix' => '/dashboard'], function (Router $r) {
            $r->get('', [DashboardController::class, 'index']);
            $r->get('/courses', [DashboardController::class, 'courses']);
            $r->get('/bookmarks', [DashboardController::class, 'bookmarks']);
            $r->get('/sessions', [DashboardController::class, 'sessions']);
            $r->post('/sessions/{id}/register', [DashboardController::class, 'registerSession']);
            $r->post('/sessions/{id}/cancel', [DashboardController::class, 'unregisterSession']);
            $r->get('/assessments', [DashboardController::class, 'assessments']);
            $r->post('/assessments/{id}/start', [AssessmentController::class, 'start'], ['throttle:assess,30,600']);
            $r->get('/attempts/{id}', [AssessmentController::class, 'attempt']);
            $r->post('/attempts/{id}/submit', [AssessmentController::class, 'submit']);
            $r->get('/attempts/{id}/result', [AssessmentController::class, 'result']);
            $r->get('/notifications', [DashboardController::class, 'notifications']);
            $r->post('/notifications/read-all', [DashboardController::class, 'readAllNotifications']);
            $r->post('/notifications/{id}/open', [DashboardController::class, 'readNotification']);
            $r->get('/library', [DashboardController::class, 'library']);
            $r->get('/library/{slug}/read', [LibraryController::class, 'read']);
            $r->get('/library/{slug}/file/{fileId}', [LibraryController::class, 'stream']);
            $r->get('/library/{slug}/download/{fileId}', [LibraryController::class, 'download']);
            $r->get('/support', [SupportController::class, 'index']);
            $r->get('/support/new', [SupportController::class, 'create']);
            $r->post('/support', [SupportController::class, 'store'], ['throttle:support,10,3600']);
            $r->get('/support/{id}', [SupportController::class, 'show']);
            $r->post('/support/{id}/reply', [SupportController::class, 'reply'], ['throttle:support,30,600']);
            $r->post('/support/{id}/quote/{quoteId}', [SupportController::class, 'quoteDecision']);
            $r->get('/support/{id}/attachments/{attachmentId}', [SupportController::class, 'attachment']);
            $r->get('/orders', [DashboardController::class, 'orders']);
            $r->get('/orders/{id}', [DashboardController::class, 'order']);
            $r->get('/certificates', [CertificateController::class, 'index']);
            $r->get('/certificates/{id}', [CertificateController::class, 'show']);
            $r->get('/account', [DashboardController::class, 'account']);
            $r->post('/account/profile', [DashboardController::class, 'updateProfile']);
            $r->post('/account/password', [DashboardController::class, 'updatePassword'], ['throttle:password,10,900']);
            $r->post('/account/preferences', [DashboardController::class, 'updatePreferences']);
            $r->post('/account/goal', [DashboardController::class, 'updateGoal']);
            $r->get('/ai', [AiController::class, 'index']);
            $r->get('/ai/{conversation}', [AiController::class, 'show']);
            $r->post('/ai/{conversation}/delete', [AiController::class, 'delete']);
            $r->post('/ai/conversations/clear', [AiController::class, 'clear']);
            $r->post('/ai/message', [AiController::class, 'message']);
            $r->post('/ai/privacy', [AiPrivacyController::class, 'update']);
            $r->post('/ai/memory', [AiPrivacyController::class, 'save']);
            $r->post('/ai/memory/{id}', [AiPrivacyController::class, 'edit']);
            $r->post('/ai/memory/{id}/delete', [AiPrivacyController::class, 'delete']);
            $r->post('/ai/memory/clear', [AiPrivacyController::class, 'clear']);
        });
        $r->get('/learn/{slug}', [LearnController::class, 'course']);
        $r->get('/learn/{slug}/{lesson}', [LearnController::class, 'lesson']);
        $r->get('/learn/{slug}/{lesson}/media', [LearnController::class, 'media']);
        $r->post('/learn/{slug}/{lesson}/complete', [LearnController::class, 'complete']);
        $r->post('/learn/{slug}/{lesson}/bookmark', [LearnController::class, 'bookmark']);
    });
};
