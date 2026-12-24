<?php

use App\Http\Controllers\Api\AbsenzenController;
use App\Http\Controllers\Api\OpenApiController;
use App\Http\Controllers\Api\SchuldatenController;
use App\Http\Controllers\Api\StammdatenController;
use Illuminate\Support\Facades\Route;

Route::get('openapi.json', OpenApiController::class)->middleware('throttle:api')->name('api.openapi');

// Beschreibung: openapi/portal-v1.json (Vertrag zuerst; tests/Feature/KonformitaetTest). Nur für Dienstkonten.
Route::prefix('v1')->where(['ref' => '[A-Za-z0-9._:-]{1,120}', 'absence' => '[0-9a-fA-F-]{36}'])->group(function (): void {
    Route::middleware('eduksx.service-token:portal:master_data.write')->controller(StammdatenController::class)->group(function (): void {
        Route::put('classes/{ref}', 'schoolClass');
        Route::delete('classes/{ref}', 'destroy')->defaults('typ', 'class');
        Route::put('students/{ref}', 'student');
        Route::delete('students/{ref}', 'destroy')->defaults('typ', 'student');
        Route::put('guardianships/{ref}', 'guardianship');
        Route::delete('guardianships/{ref}', 'destroy')->defaults('typ', 'guardianship');
    });
    Route::middleware('eduksx.service-token:portal:school_records.write')->controller(SchuldatenController::class)->group(function (): void {
        Route::put('assessments/{ref}', 'assessment');
        Route::delete('assessments/{ref}', 'destroy')->defaults('typ', 'assessment');
        Route::put('journal-entries/{ref}', 'journalEntry');
        Route::delete('journal-entries/{ref}', 'destroy')->defaults('typ', 'journal');
        Route::put('assignments/{ref}', 'assignment');
        Route::delete('assignments/{ref}', 'destroy')->defaults('typ', 'assignment');
    });
    Route::get('absences', [AbsenzenController::class, 'index'])->middleware('eduksx.service-token:portal:absences.read');
    Route::put('absences/by-ref/{ref}', [AbsenzenController::class, 'put'])->middleware('eduksx.service-token:portal:absences.write');
    Route::patch('absences/{absence}', [AbsenzenController::class, 'decide'])->middleware('eduksx.service-token:portal:absences.write');
    Route::get('signature-requests', [AbsenzenController::class, 'signatureRequests'])->middleware('eduksx.service-token:portal:signature_requests.read');
});
