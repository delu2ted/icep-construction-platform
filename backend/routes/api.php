<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\ProjectController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ContextController;
use App\Http\Controllers\Api\V1\CompanyMemberController;
use App\Http\Controllers\Api\V1\ModuleController;
use App\Http\Controllers\Api\V1\PublicCompanyController;
use App\Http\Controllers\Api\V1\PublicProjectInitiationController;


Route::prefix('v1')->group(function () {

    // Public authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:6,1')
            ->name('api.v1.auth.register');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:6,1')
            ->name('api.v1.auth.login');
    });

    // Protected API routes
    Route::middleware('auth:sanctum')->group(function () {

        // Authentication
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');

        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');


            // Company management
        Route::get('/companies', [CompanyController::class, 'index'])
            ->name('api.v1.companies.index');
        
        Route::post('/companies', [CompanyController::class, 'store'])
            ->name('api.v1.companies.store');

        Route::get('/companies/{company}', [CompanyController::class, 'show'])
            ->name('api.v1.companies.show');

        Route::put('/companies/{company}', [CompanyController::class, 'update'])
            ->name('api.v1.companies.update');

        Route::patch('/companies/{company}', [CompanyController::class, 'update'])
            ->name('api.v1.companies.patch');


        // Project management
        Route::get(
            '/companies/{company}/projects',
            [ProjectController::class, 'index']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.index');

        Route::post(
            '/companies/{company}/projects',
            [ProjectController::class, 'store']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.store');

        Route::patch(
            '/companies/{company}/projects/{project}',
            [ProjectController::class, 'update']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.update');

        Route::patch(
            '/companies/{company}/projects/{project}/status',
            [ProjectController::class, 'changeStatus']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.status.update');

        Route::patch(
            '/companies/{company}/projects/{project}/archive',
            [ProjectController::class, 'archive']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.archive');

        Route::patch(
            '/companies/{company}/projects/{project}/restore',
            [ProjectController::class, 'restore']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.restore');

        Route::get(
            '/companies/{company}/projects/{project}/members',
            [ProjectController::class, 'members']
        )
            ->middleware('company.member')
            ->name('api.v1.companies.projects.members.index');

        Route::post(
            '/companies/{company}/projects/{project}/members',
            [ProjectController::class, 'inviteMember']
        );

        Route::post(
            '/companies/{company}/projects/{project}/members/{membership}/accept',
            [ProjectController::class, 'acceptInvitation']
        )->name('api.v1.companies.projects.members.accept');

        Route::delete(
            '/companies/{company}/projects/{project}/members/{membership}/invitation',
            [ProjectController::class, 'revokeInvitation']
        )->name('api.v1.companies.projects.members.revoke-invitation');

        Route::put(
            '/companies/{company}/projects/{project}/members/{membership}/roles',
            [ProjectController::class, 'updateMemberRoles']
        )->name('api.v1.companies.projects.members.roles.update');

        Route::patch(
            '/companies/{company}/projects/{project}/members/{membership}/suspend',
            [ProjectController::class, 'suspendMember']
        )->name('api.v1.companies.projects.members.suspend');

        Route::patch(
            '/companies/{company}/projects/{project}/members/{membership}/reactivate',
            [ProjectController::class, 'reactivateMember']
        )->name('api.v1.companies.projects.members.reactivate');


        // Context
        Route::get('/context', [ContextController::class, 'show'])
            ->middleware('icep.context')
            ->name('api.v1.context.show');

        Route::put('/context/company', [ContextController::class, 'selectCompany'])
            ->name('api.v1.context.company.select');

        Route::put('/context/project', [ContextController::class, 'selectProject'])
            ->name('api.v1.context.project.select');
        
        // Module access
        Route::get('/modules', [ModuleController::class, 'index'])
            ->middleware('icep.context')
            ->name('api.v1.modules.index');

        

        // Company member management
        Route::get(
            '/companies/{company}/members',
            [CompanyMemberController::class, 'index']
        )->name('api.v1.companies.members.index');

        Route::post(
            '/companies/{company}/members',
            [CompanyMemberController::class, 'store']
        )->name('api.v1.companies.members.store');
    
        Route::post(
            '/companies/{company}/members/{membership}/accept',
            [CompanyMemberController::class, 'accept']
        )->name('api.v1.companies.members.accept');

        Route::delete(
            '/companies/{company}/members/{membership}/invitation',
            [CompanyMemberController::class, 'revokeInvitation']
        )->name('api.v1.companies.members.invitation.revoke');


        Route::put(
            '/companies/{company}/members/{membership}/roles',
            [CompanyMemberController::class, 'updateRoles']
        )->name('api.v1.companies.members.roles.update');


        // Suspend a company member
        Route::patch(
            '/companies/{company}/members/{membership}/suspend',
            [CompanyMemberController::class, 'suspend']
        )->name('api.v1.companies.members.suspend');


        // Reactivate a suspended company member
        Route::patch(
            '/companies/{company}/members/{membership}/reactivate',
            [CompanyMemberController::class, 'reactivate']
        )->name('api.v1.companies.members.reactivate');


        // Permanently remove a company member
        Route::delete(
            '/companies/{company}/members/{membership}',
            [CompanyMemberController::class, 'destroy']
        )->name('api.v1.companies.members.destroy');

    });

    // Public company discovery
        Route::get('/public/companies', [PublicCompanyController::class, 'index'])
            ->middleware('throttle:30,1')
            ->name('api.v1.public.companies.index');

    // Public project initiation submission
        Route::post(
            '/public/project-initiations',
            [PublicProjectInitiationController::class, 'store']
        )
            ->middleware('throttle:5,1')
            ->name('api.v1.public.project-initiations.store');

});