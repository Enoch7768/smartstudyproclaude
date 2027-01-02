<?php

use App\Controllers\Admin\AssessmentController;
use App\Controllers\Admin\BuilderController;
use App\Controllers\Admin\CourseController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DiagnosticsController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PageController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\ResumableUploadController;
use App\Controllers\Admin\SessionController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\StorefrontController;
use App\Controllers\Admin\SupportController;
use App\Controllers\Admin\UserController;
use App\Core\Router;

return function (Router $r): void {
    $r->group(['prefix' => '/admin', 'middleware' => ['admin']], function (Router $r) {
        $r->get('', [DashboardController::class, 'index']);

        $r->get('/courses', [CourseController::class, 'index']);
        $r->get('/courses/new', [CourseController::class, 'create']);
        $r->post('/courses', [CourseController::class, 'store']);
        $r->get('/courses/{id}', [CourseController::class, 'edit']);
        $r->post('/courses/{id}', [CourseController::class, 'update']);
        $r->post('/courses/{id}/pricing', [CourseController::class, 'pricing']);
        $r->post('/courses/{id}/status', [CourseController::class, 'status']);
        $r->post('/courses/{id}/delete', [CourseController::class, 'delete']);
        $r->post('/courses/{id}/sections', [CourseController::class, 'addSection']);
        $r->post('/courses/{id}/enrol', [CourseController::class, 'enrol']);
        $r->post('/enrollments/{id}/status', [CourseController::class, 'enrollmentStatus']);
        $r->post('/sections/{id}/update', [CourseController::class, 'updateSection']);
        $r->post('/sections/{id}/delete', [CourseController::class, 'deleteSection']);
        $r->post('/sections/{id}/move', [CourseController::class, 'moveSection']);
        $r->get('/sections/{id}/lessons/new', [CourseController::class, 'newLesson']);
        $r->post('/sections/{id}/lessons', [CourseController::class, 'storeLesson']);
        $r->get('/lessons/{id}', [CourseController::class, 'editLesson']);
        $r->post('/lessons/{id}', [CourseController::class, 'updateLesson']);
        $r->post('/lessons/{id}/delete', [CourseController::class, 'deleteLesson']);
        $r->post('/lessons/{id}/move', [CourseController::class, 'moveLesson']);

        $r->post('/courses/{id}/assessments', [AssessmentController::class, 'store']);
        $r->get('/assessments/{id}', [AssessmentController::class, 'edit']);
        $r->post('/assessments/{id}', [AssessmentController::class, 'update']);
        $r->post('/assessments/{id}/status', [AssessmentController::class, 'status']);
        $r->post('/assessments/{id}/delete', [AssessmentController::class, 'delete']);
        $r->post('/assessments/{id}/questions', [AssessmentController::class, 'saveQuestion']);
        $r->post('/assessments/{id}/questions/{qid}/delete', [AssessmentController::class, 'deleteQuestion']);

        $r->get('/products', [ProductController::class, 'index']);
        $r->get('/products/new', [ProductController::class, 'create']);
        $r->post('/products', [ProductController::class, 'store']);
        $r->get('/products/{id}', [ProductController::class, 'edit']);
        $r->post('/products/{id}', [ProductController::class, 'update']);
        $r->post('/products/{id}/pricing', [ProductController::class, 'pricing']);
        $r->post('/products/{id}/inventory', [ProductController::class, 'inventory']);
        $r->post('/products/{id}/files', [ProductController::class, 'addFile']);
        $r->post('/products/{id}/files/{fileId}/delete', [ProductController::class, 'removeFile']);
        $r->post('/products/{id}/status', [ProductController::class, 'status']);
        $r->post('/products/{id}/delete', [ProductController::class, 'delete']);

        $r->get('/orders', [OrderController::class, 'index']);
        $r->get('/orders/{id}', [OrderController::class, 'show']);
        $r->post('/orders/{id}/shipment', [OrderController::class, 'shipment']);
        $r->post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
        $r->post('/orders/{id}/reimbursements', [OrderController::class, 'createReimbursement']);
        $r->get('/payments', [OrderController::class, 'payments']);
        $r->post('/payments/reconcile', [OrderController::class, 'reconcile']);
        $r->get('/reimbursements', [OrderController::class, 'reimbursements']);
        $r->post('/reimbursements/{id}/transition', [OrderController::class, 'transitionReimbursement']);

        $r->get('/support', [SupportController::class, 'index']);
        $r->get('/support/{id}', [SupportController::class, 'show']);
        $r->post('/support/{id}/status', [SupportController::class, 'status']);
        $r->post('/support/{id}/priority', [SupportController::class, 'priority']);
        $r->post('/support/{id}/reply', [SupportController::class, 'reply'], ['throttle:support,60,600']);
        $r->post('/support/{id}/quote', [SupportController::class, 'quote']);
        $r->get('/support/{id}/attachments/{attachmentId}', [SupportController::class, 'attachment']);

        $r->get('/sessions', [SessionController::class, 'index']);
        $r->get('/sessions/new', [SessionController::class, 'create']);
        $r->post('/sessions', [SessionController::class, 'store']);
        $r->get('/sessions/{id}', [SessionController::class, 'edit']);
        $r->post('/sessions/{id}', [SessionController::class, 'update']);
        $r->post('/sessions/{id}/cancel', [SessionController::class, 'cancel']);
        $r->post('/sessions/{id}/attendance', [SessionController::class, 'attendance']);

        $r->get('/users', [UserController::class, 'index']);
        $r->get('/users/{id}', [UserController::class, 'show']);
        $r->post('/users/{id}/status', [UserController::class, 'status']);
        $r->post('/certificates/{id}/revoke', [UserController::class, 'revokeCertificate']);

        $r->get('/builder/site/{part}', [BuilderController::class, 'siteChrome']);
        $r->get('/builder/pages/{id}', [BuilderController::class, 'editor']);
        $r->get('/builder/pages/{id}/document', [BuilderController::class, 'document']);
        $r->post('/builder/pages/{id}/canvas', [BuilderController::class, 'canvas']);
        $r->get('/builder/theme', [BuilderController::class, 'theme']);
        $r->post('/builder/theme', [BuilderController::class, 'saveTheme']);
        $r->get('/builder/media', [BuilderController::class, 'media']);
        $r->get('/builder/components', [BuilderController::class, 'components']);
        $r->post('/builder/components', [BuilderController::class, 'saveComponent']);
        $r->post('/builder/components/{componentId}', [BuilderController::class, 'updateComponent']);
        $r->get('/builder/components/{componentId}/revisions', [BuilderController::class, 'componentHistory']);
        $r->post('/builder/components/{componentId}/restore/{revision}', [BuilderController::class, 'restoreComponent']);
        $r->post('/builder/components/{componentId}/delete', [BuilderController::class, 'deleteComponent']);
        $r->post('/builder/pages/{id}/document', [BuilderController::class, 'saveDocument']);
        $r->get('/builder/pages/{id}/import-legacy-preview', [BuilderController::class, 'previewLegacyImport']);
        $r->post('/builder/pages/{id}/import-legacy', [BuilderController::class, 'importLegacy']);
        $r->get('/builder/pages/{id}/revisions', [BuilderController::class, 'history']);
        $r->post('/builder/pages/{id}/restore/{revision}', [BuilderController::class, 'restoreRevision']);

        $r->get('/pages', [PageController::class, 'index']);
        $r->post('/pages', [PageController::class, 'store']);
        $r->get('/pages/{id}', [PageController::class, 'edit']);
        $r->get('/pages/{id}/preview', [PageController::class, 'preview']);
        $r->post('/pages/{id}', [PageController::class, 'updateMeta']);
        $r->post('/pages/{id}/blocks', [PageController::class, 'addBlock']);
        $r->post('/pages/{id}/blocks/reorder', [PageController::class, 'reorderBlocks']);
        $r->post('/pages/{id}/undo', [PageController::class, 'undoDraft']);
        $r->post('/pages/{id}/redo', [PageController::class, 'redoDraft']);
        $r->post('/pages/{id}/blocks/{blockId}', [PageController::class, 'saveBlock']);
        $r->post('/pages/{id}/blocks/{blockId}/duplicate', [PageController::class, 'duplicateBlock']);
        $r->post('/pages/{id}/blocks/{blockId}/move', [PageController::class, 'moveBlock']);
        $r->post('/pages/{id}/blocks/{blockId}/delete', [PageController::class, 'deleteBlock']);
        $r->post('/pages/{id}/blocks/{blockId}/reuse', [PageController::class, 'saveReusable']);
        $r->post('/pages/{id}/reusable-blocks/{reusableId}', [PageController::class, 'addReusable']);
        $r->post('/pages/{id}/reusable-blocks/{reusableId}/delete', [PageController::class, 'deleteReusable']);
        $r->post('/pages/{id}/publish', [PageController::class, 'publish']);
        $r->post('/pages/{id}/unpublish', [PageController::class, 'unpublish']);
        $r->post('/pages/{id}/restore/{revisionId}', [PageController::class, 'restore']);
        $r->post('/pages/{id}/delete', [PageController::class, 'delete']);

        $r->post('/uploads/resumable/init', [ResumableUploadController::class, 'initialize'], ['throttle:resumable-session,30,600']);
        $r->post('/uploads/resumable/chunk', [ResumableUploadController::class, 'chunk'], ['throttle:resumable-chunk,300,600']);
        $r->get('/uploads/resumable/{id}', [ResumableUploadController::class, 'status']);
        $r->post('/uploads/resumable/{id}/complete', [ResumableUploadController::class, 'complete'], ['throttle:resumable-session,30,600']);
        $r->post('/uploads/resumable/{id}/cancel', [ResumableUploadController::class, 'cancel']);

        $r->get('/media', [MediaController::class, 'index']);
        $r->get('/media/search', [MediaController::class, 'searchImages']);
        $r->post('/media', [MediaController::class, 'upload'], ['throttle:upload,60,600']);
        $r->post('/media/{id}/replace', [MediaController::class, 'replace'], ['throttle:upload,60,600']);
        $r->get('/media/{id}/view', [MediaController::class, 'preview']);
        $r->get('/media/{id}/file', [MediaController::class, 'file']);
        $r->post('/media/{id}/rename', [MediaController::class, 'rename']);
        $r->post('/media/bulk-delete', [MediaController::class, 'bulkDelete']);
        $r->post('/media/{id}/alt', [MediaController::class, 'updateAltText']);
        $r->post('/media/{id}/delete', [MediaController::class, 'delete']);

        $r->get('/reports', [ReportController::class, 'index']);
        $r->get('/storefront', [StorefrontController::class, 'edit']);
        $r->post('/storefront', [StorefrontController::class, 'save']);
        $r->get('/settings', [SettingsController::class, 'edit']);
        $r->post('/settings', [SettingsController::class, 'update']);
    });
    $r->group(['prefix' => '/admin', 'middleware' => ['developer']], function (Router $r) {
        $r->get('/diagnostics', [DiagnosticsController::class, 'index']);
        $r->get('/diagnostics/export', [DiagnosticsController::class, 'export']);
        $r->post('/diagnostics/outbox/{id}/retry', [DiagnosticsController::class, 'retryOutbox']);
    });
};
