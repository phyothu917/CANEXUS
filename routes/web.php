<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\KnowledgePostController;
use App\Http\Controllers\Web\KnowledgeTagController;
use App\Http\Controllers\Web\PublicKnowledgePostController;
use App\Http\Controllers\Web\PublicSugarMarketPriceController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\Web\PublicFactoryController;
use App\Http\Controllers\Web\FactorySupplyRequestController;
use App\Http\Controllers\Web\SupplyRequestController;

// Factory
use App\Http\Controllers\Web\FactoryController;

// Factory Join Requests
use App\Http\Controllers\Web\FactoryJoinRequestController;
use App\Http\Controllers\Web\FactoryMembershipController;
use App\Http\Controllers\Web\ProcurementController;
use App\Http\Controllers\Web\FactoryCanePriceController;
use App\Http\Controllers\Web\FactoryProcurementAreaController;
use App\Http\Controllers\Web\TransportTeamController;
use App\Http\Controllers\Web\TransportTeamAreaController;
use App\Http\Controllers\Web\TransportTeamMemberController;
use App\Http\Controllers\Web\VehicleController;
use App\Http\Controllers\Web\TripAssignmentController;
use App\Http\Controllers\Web\DeliveryRecordController;
use App\Http\Controllers\Web\FactoryCostSettingController;
use App\Http\Controllers\Web\FactoryReportController;
use App\Http\Controllers\Web\FarmerNotificationController;
use App\Http\Controllers\Web\FactoryNotificationController;
use App\Http\Controllers\Web\SystemAdminNotificationController;
use App\Http\Controllers\Web\SystemReportController;
use App\Http\Controllers\Web\ActivityLogController;
use App\Http\Controllers\Web\PlatformSettingController;
use App\Http\Middleware\RecordActivityLog;

// Farm 
use App\Http\Controllers\Web\FarmController;

Route::get('/', [PublicKnowledgePostController::class, 'home'])->name('home');

Route::view('/about', 'about')->name('about');

Route::get('/market-prices', [PublicSugarMarketPriceController::class, 'index'])
    ->name('market-prices.index');

Route::get('/knowledge', [PublicKnowledgePostController::class, 'index'])
    ->name('knowledge.index');
Route::get('/knowledge-images/{id}', [PublicKnowledgePostController::class, 'image'])
    ->whereNumber('id')
    ->name('knowledge.image');
Route::get('/knowledge/{slug}', [PublicKnowledgePostController::class, 'show'])
    ->where('slug', '.*')
    ->name('knowledge.show');

Route::get('/factories', [PublicFactoryController::class, 'directory'])
    ->name('factories.index');

Route::get('/factories/{factory}/profile-image', [PublicFactoryController::class, 'profileImage'])
    ->name('factories.profile-image');

Route::get('/factories/{slug}', [PublicFactoryController::class, 'details'])
    ->name('factories.show');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => ['required', 'integer'],
    ]);
    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware('auth')->name('active-role.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/my-payments', [PaymentController::class, 'myPayments'])
        ->name('my-payments.index');

    Route::get('/my-payments/supply-requests/{supplyRequestId}', [
        PaymentController::class,
        'myPendingPaymentDetails',
    ])->whereNumber('supplyRequestId')->name('my-payments.supply-requests.show');

    Route::get('/my-payments/payments/{payment}', [
        PaymentController::class,
        'myPaymentDetails',
    ])->whereNumber('payment')->name('my-payments.payments.show');
});

Route::middleware(['auth', 'resolve.role.dashboard', 'share.active.role', RecordActivityLog::class])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)
            ->middleware(['verified', 'role.dashboard.permission'])
            ->name('dashboard');

        Route::get('/notifications', [FactoryNotificationController::class, 'inbox'])
            ->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [
            FactoryNotificationController::class,
            'markRead',
        ])->whereUuid('notification')->name('notifications.read');
        Route::patch('/notifications/read-all', [
            FactoryNotificationController::class,
            'markAllRead',
        ])->name('notifications.read-all');

        Route::prefix('system-notifications')
            ->name('system-notifications.')
            ->middleware('can:manage notifications')
            ->group(function () {
                Route::get('/', [SystemAdminNotificationController::class, 'inbox'])
                    ->name('index');
                Route::patch('/{notification}/read', [
                    SystemAdminNotificationController::class,
                    'markRead',
                ])->whereUuid('notification')->name('read');
                Route::patch('/read-all', [
                    SystemAdminNotificationController::class,
                    'markAllRead',
                ])->name('read-all');
            });

        Route::get('/system-reports', [SystemReportController::class, 'index'])
            ->middleware('can:view reports analytics')
            ->name('system-reports.index');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->middleware('can:view activity logs')
            ->name('activity-logs.index');

        Route::prefix('platform-settings')
            ->name('platform-settings.')
            ->middleware('can:manage platform settings')
            ->group(function () {
                Route::get('/', [PlatformSettingController::class, 'index'])->name('index');
                Route::get('/create', [PlatformSettingController::class, 'createPage'])->name('create');
                Route::post('/', [PlatformSettingController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [PlatformSettingController::class, 'editPage'])->name('edit');
                Route::put('/{id}', [PlatformSettingController::class, 'update'])->name('update');
                Route::delete('/{id}', [PlatformSettingController::class, 'destroy'])->name('destroy');
            });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::patch('/profile/factory', [ProfileController::class, 'updateFactory'])
            ->name('profile.factory.update');

        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
                Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
                Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
            });

        // Roles and Access
        Route::prefix('roles')
            ->name('roles.')
            ->middleware('super.admin')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])
                    ->name('index');

                Route::get('/create', [RoleController::class, 'createPage'])
                    ->name('create');

                Route::post('/', [RoleController::class, 'store'])
                    ->name('store');

                Route::get('/{id}/edit', [RoleController::class, 'editPage'])
                    ->name('edit');

                Route::put('/{id}', [RoleController::class, 'update'])
                    ->name('update');

                Route::delete('/{id}', [RoleController::class, 'destroy'])
                    ->name('destroy');
            });


        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage users')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');

                Route::post('/{user}/activate', [UserController::class, 'activate'])
                    ->name('activate');

                Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])
                    ->name('deactivate');

                Route::get('/{user}', [UserController::class, 'show'])->name('show');

                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('super.admin')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });

        // Knowledge Sharing
        Route::prefix('knowledge-posts')
            ->name('knowledge-posts.')
            ->middleware('can:manage knowledge sharing')
            ->group(function () {
                Route::get('/', [KnowledgePostController::class, 'index'])->name('index');
                Route::get('/create', [KnowledgePostController::class, 'createPage'])->name('create');
                Route::post('/', [KnowledgePostController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [KnowledgePostController::class, 'editPage'])->name('edit');
                Route::get('/{id}/image', [KnowledgePostController::class, 'image'])->name('image');
                Route::get('/{id}', [KnowledgePostController::class, 'show'])->name('show');
                Route::put('/{id}', [KnowledgePostController::class, 'update'])->name('update');
                Route::delete('/{id}', [KnowledgePostController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('knowledge-tags')
            ->name('knowledge-tags.')
            ->middleware('can:manage knowledge sharing')
            ->group(function () {
                Route::get('/', [KnowledgeTagController::class, 'index'])->name('index');
                Route::get('/create', [KnowledgeTagController::class, 'createPage'])->name('create');
                Route::post('/', [KnowledgeTagController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [KnowledgeTagController::class, 'editPage'])->name('edit');
                Route::get('/{id}', [KnowledgeTagController::class, 'show'])->name('show');
                Route::put('/{id}', [KnowledgeTagController::class, 'update'])->name('update');
                Route::delete('/{id}', [KnowledgeTagController::class, 'destroy'])->name('destroy');
            });


        // Factory Management
        Route::prefix('factories')
            ->name('factories.')
            ->middleware('can:manage factory directory')
            ->group(function () {
                Route::get('/', [FactoryController::class, 'index'])->name('index');
                Route::get('/create', [FactoryController::class, 'createPage'])->name('create');
                Route::post('/', [FactoryController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [FactoryController::class, 'editPage'])->name('edit');
                Route::get('/{id}', [FactoryController::class, 'show'])->name('show');
                Route::put('/{id}', [FactoryController::class, 'update'])->name('update');
            });


        // Factory Staff Applications and Membership
        Route::prefix('factory-join-requests')
            ->name('factory-join-requests.')
            ->middleware('can:manage factory applications')
            ->group(function () {
                // Monitor applications.
                Route::get('/', [FactoryJoinRequestController::class, 'index'])
                    ->name('index');

                Route::get('/{joinRequest}/applicant-profile-image', [
                    FactoryJoinRequestController::class,
                    'applicantProfileImage',
                ])->name('applicant-profile-image');

                Route::get('/{id}', [FactoryJoinRequestController::class, 'show'])
                    ->name('show');

                // Staff submit an application.
                Route::post('/', [FactoryJoinRequestController::class, 'store'])
                    ->name('store');

                Route::delete('/{id}/cancel', [FactoryJoinRequestController::class, 'destroy'])
                    ->name('cancel');
            });

        Route::get('/factory-memberships', [FactoryMembershipController::class, 'index'])
            ->middleware('can:manage factory memberships')
            ->name('factory-memberships.index');
        Route::get('/factory-memberships/{user}/profile-image', [FactoryMembershipController::class, 'profileImage'])
            ->middleware('can:manage factory memberships')
            ->name('factory-memberships.profile-image');
        Route::get('/factory-memberships/{membership}', [FactoryMembershipController::class, 'membershipDetails'])
            ->middleware('can:manage factory memberships')
            ->name('factory-memberships.show');

        Route::get('/my-vehicle/{id}', [VehicleController::class, 'show'])
            ->middleware('can:manage vehicles')
            ->name('my-vehicle.show');

        Route::prefix('factory/supply-requests')
            ->name('factory.supply-requests.')
            ->middleware('can:manage supply requests')
            ->group(function () {
                Route::get('/', [FactorySupplyRequestController::class, 'index'])
                    ->name('index');
                Route::get('/{supplyRequest}/farmer-profile-image', [
                    FactorySupplyRequestController::class,
                    'farmerProfileImage',
                ])->name('farmer-profile-image');
                Route::get('/{supplyRequest}', [FactorySupplyRequestController::class, 'show'])
                    ->name('show');
                Route::put('/{supplyRequest}/accept', [FactorySupplyRequestController::class, 'accept'])
                    ->name('accept');
                Route::put('/{supplyRequest}/reject', [FactorySupplyRequestController::class, 'reject'])
                    ->name('reject');
                Route::post('/{supplyRequest}/cancel-remaining', [FactorySupplyRequestController::class, 'cancelRemaining'])
                    ->name('cancel-remaining');
            });

        Route::prefix('trip-assignments')
            ->name('trip-assignments.')
            ->middleware('can:manage trip assignments')
            ->group(function () {
                Route::get('/', [TripAssignmentController::class, 'index'])->name('index');
                Route::post('/assign', [TripAssignmentController::class, 'store'])->name('assign');
            Route::get('/{id}', [TripAssignmentController::class, 'show'])
                ->whereNumber('id')
                ->name('show');
                Route::put('/{id}/status', [TripAssignmentController::class, 'update'])
                    ->name('status.update');
            });

        Route::get('/assigned-supply-requests', [DashboardController::class, 'assignedSupplyRequests'])
            ->name('assigned-supply-requests.index');

        Route::get('/incoming-deliveries', [DeliveryRecordController::class, 'incoming'])
            ->middleware('can:manage delivery records')
            ->name('incoming-deliveries.index');
        Route::post('/incoming-deliveries/{tripAssignmentId}/arrive', [DeliveryRecordController::class, 'markArrived'])
            ->middleware('can:manage delivery records')
            ->whereNumber('tripAssignmentId')
            ->name('incoming-deliveries.arrive');
        Route::get('/weighing/pending', [DeliveryRecordController::class, 'pending'])
            ->middleware('can:manage delivery records')
            ->name('weighing.pending');
        Route::post('/weighing/record', [DeliveryRecordController::class, 'record'])
            ->middleware('can:manage delivery records')
            ->name('weighing.record');
        Route::post('/weighing/{tripAssignmentId}/cancel', [DeliveryRecordController::class, 'cancelWeighing'])
            ->middleware('can:manage delivery records')
            ->whereNumber('tripAssignmentId')
            ->name('weighing.cancel');
        Route::get('/stock-in', [DeliveryRecordController::class, 'stockIn'])
            ->middleware('can:manage delivery records')
            ->name('stock-in.index');
        Route::get('/delivery-records', [DeliveryRecordController::class, 'index'])
            ->middleware('can:manage delivery records')
            ->name('delivery-records.index');
        Route::get('/factory/delivery-records', [DeliveryRecordController::class, 'factoryDeliveryRecords'])
            ->middleware('can:manage delivery records')
            ->name('factory-delivery-records.index');
        Route::get('/factory/weighing-records', [DeliveryRecordController::class, 'factoryWeighingRecords'])
            ->middleware('can:manage delivery records')
            ->name('factory-weighing-records.index');

        Route::prefix('transport-teams')
            ->name('transport-teams.')
            ->middleware('can:manage transport teams')
            ->group(function () {
                Route::get('/', [TransportTeamController::class, 'index'])->name('index');
                Route::get('/create', [TransportTeamController::class, 'createPage'])->name('create');
                Route::post('/', [TransportTeamController::class, 'store'])->name('store');
                Route::get('/{id}', [TransportTeamController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [TransportTeamController::class, 'editPage'])->name('edit');
                Route::put('/{id}', [TransportTeamController::class, 'update'])->name('update');
                Route::delete('/{id}', [TransportTeamController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('transport-team-areas')
            ->name('transport-team-areas.')
            ->middleware('can:manage transport team areas')
            ->group(function () {
                Route::get('/', [TransportTeamAreaController::class, 'index'])->name('index');
                Route::get('/create', [TransportTeamAreaController::class, 'createPage'])->name('create');
                Route::post('/', [TransportTeamAreaController::class, 'store'])->name('store');
                Route::get('/{id}', [TransportTeamAreaController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [TransportTeamAreaController::class, 'editPage'])->name('edit');
                Route::put('/{id}', [TransportTeamAreaController::class, 'update'])->name('update');
                Route::delete('/{id}', [TransportTeamAreaController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('transport-team-members')
            ->name('transport-team-members.')
            ->middleware('can:manage transport team members')
            ->group(function () {
                Route::get('/', [TransportTeamMemberController::class, 'index'])->name('index');
                Route::get('/create', [TransportTeamMemberController::class, 'createPage'])->name('create');
                Route::post('/', [TransportTeamMemberController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [TransportTeamMemberController::class, 'editPage'])->name('edit');
                Route::put('/{id}', [TransportTeamMemberController::class, 'update'])->name('update');
                Route::delete('/{id}', [TransportTeamMemberController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('vehicles')
            ->name('vehicles.')
            ->middleware('can:manage vehicles')
            ->group(function () {
                Route::get('/', [VehicleController::class, 'index'])->name('index');
                Route::get('/create', [VehicleController::class, 'createPage'])->name('create');
                Route::post('/', [VehicleController::class, 'store'])->name('store');
                Route::get('/{id}', [VehicleController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [VehicleController::class, 'editPage'])->name('edit');
                Route::put('/{id}', [VehicleController::class, 'update'])->name('update');
                Route::delete('/{id}', [VehicleController::class, 'destroy'])->name('destroy');
            });

        // Procurement Management
        Route::get('/procurement', [ProcurementController::class, 'index'])
            ->middleware('can:manage procurement')
            ->name('procurement.index');
        Route::get('/procurement/create', [ProcurementController::class, 'createPage'])
            ->middleware('can:manage procurement')
            ->name('procurement.create');
        Route::post('/procurement', [ProcurementController::class, 'store'])
            ->middleware('can:manage procurement')
            ->name('procurement.store');
        Route::get('/procurement/{id}/edit', [ProcurementController::class, 'editPage'])
            ->middleware('can:manage procurement')
            ->name('procurement.edit');
        Route::put('/procurement/{id}', [ProcurementController::class, 'update'])
            ->middleware('can:manage procurement')
            ->name('procurement.update');
        Route::delete('/procurement/{id}', [ProcurementController::class, 'destroy'])
            ->middleware('can:manage procurement')
            ->name('procurement.destroy');
        Route::get('/procurement-cane-prices', function () {
            return redirect()->route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'prices',
            ]);
        })->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.index');

        Route::get('/procurement-areas', [FactoryProcurementAreaController::class, 'index'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.index');
        Route::get('/procurement-areas/create', [FactoryProcurementAreaController::class, 'createPage'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.create');
        Route::post('/procurement-areas', [FactoryProcurementAreaController::class, 'store'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.store');
        Route::get('/procurement-areas/{id}/edit', [FactoryProcurementAreaController::class, 'editPage'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.edit');
        Route::put('/procurement-areas/{id}', [FactoryProcurementAreaController::class, 'update'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.update');
        Route::delete('/procurement-areas/{id}', [FactoryProcurementAreaController::class, 'destroy'])
            ->middleware('can:manage procurement areas')
            ->name('procurement-areas.destroy');
        Route::get('/procurement-cane-prices/create', [FactoryCanePriceController::class, 'createPage'])
            ->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.create');
        Route::post('/procurement-cane-prices', [FactoryCanePriceController::class, 'store'])
            ->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.store');
        Route::get('/procurement-cane-prices/{id}/edit', [FactoryCanePriceController::class, 'editPage'])
            ->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.edit');
        Route::put('/procurement-cane-prices/{id}', [FactoryCanePriceController::class, 'update'])
            ->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.update');
        Route::delete('/procurement-cane-prices/{id}', [FactoryCanePriceController::class, 'destroy'])
            ->middleware('can:manage cane prices')
            ->name('procurement-cane-prices.destroy');
        Route::get('/cost-management', [FactoryCostSettingController::class, 'index'])
            ->middleware('can:manage factory cost settings')
            ->name('cost-management.index');
        Route::get('/cost-management/create', [FactoryCostSettingController::class, 'createPage'])
            ->middleware('can:manage factory cost settings')
            ->name('cost-management.create');
        Route::post('/cost-management', [FactoryCostSettingController::class, 'store'])
            ->middleware('can:manage factory cost settings')
            ->name('cost-management.store');
        Route::get('/cost-management/{id}/edit', [FactoryCostSettingController::class, 'editPage'])
            ->middleware('can:manage factory cost settings')
            ->whereNumber('id')
            ->name('cost-management.edit');
        Route::put('/cost-management/{id}', [FactoryCostSettingController::class, 'update'])
            ->middleware('can:manage factory cost settings')
            ->whereNumber('id')
            ->name('cost-management.update');
        Route::delete('/cost-management/{id}', [FactoryCostSettingController::class, 'destroy'])
            ->middleware('can:manage factory cost settings')
            ->whereNumber('id')
            ->name('cost-management.destroy');

        Route::get('/reports', [FactoryReportController::class, 'index'])
            ->middleware('can:view factory reports')
            ->name('factory-reports.index');
        Route::get('/reports/export', [FactoryReportController::class, 'export'])
            ->middleware('can:view factory reports')
            ->name('factory-reports.export');

        Route::prefix('payments')
            ->name('payments.')
            ->middleware('can:manage payments')
            ->group(function () {
                Route::get('/', [PaymentController::class, 'index'])->name('index');
                Route::get('/create', [PaymentController::class, 'createPage'])->name('create');
                Route::post('/prepare', [PaymentController::class, 'preparePayables'])->name('prepare');
                Route::post('/', [PaymentController::class, 'recordPayment'])->name('store');
                Route::patch('/{id}/mark-paid', [PaymentController::class, 'markPaid'])
                    ->whereNumber('id')
                    ->name('mark-paid');
                Route::patch('/{id}/cancel', [PaymentController::class, 'cancelPending'])
                    ->whereNumber('id')
                    ->name('cancel');
                Route::get('/{id}', [PaymentController::class, 'show'])
                    ->whereNumber('id')
                    ->name('show');
            });

        // Factory Account: Review Staff Applications
        Route::put(
            '/factories/{factory}/join-requests/{id}/review',
            [FactoryJoinRequestController::class, 'update']
        )->middleware('can:manage factory applications')
            ->name('factory-join-requests.review');
    });

// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::middleware(['auth', 'share.active.role', 'can:manage master data'])->group(function () {
    Route::prefix('master-data-categories')
        ->name('master-data-categories.')
        ->group(function () {
            Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('master-data-items')
        ->name('master-data-items.')
        ->group(function () {
            Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
        });
});

Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware('auth')
    ->name('profile.image');

Route::middleware(['auth', 'share.active.role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
    Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

foreach (
    [
        'users' => 'manage users',
        'roles' => 'manage roles',
        'permissions' => 'manage permissions',
    ] as $resource => $permission
) {
    Route::any("/{$resource}/{path?}", function (Request $request, ?string $path = null) use ($resource) {
        $role = AdminDashboardAccess::activeRole($request->user());
        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/' . implode('/', array_map('rawurlencode', explode('/', trim($path, '/'))));
        $target = '/' . AdminDashboardAccess::slugFor($role) . "/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$target}?{$query}" : $target, 307);
    })
        ->where('path', '.*')
        ->middleware([
            'auth',
            'share.active.role',
            ...($resource === 'roles' || $resource === 'permissions'
                ? ['super.admin']
                : ["can:{$permission}"]),
        ])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

Route::middleware('auth')->group(function () {
    Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])
        ->whereNumber('payment')
        ->name('payments.proof');

    Route::resource('addresses', AddressController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::prefix('address-locations')->name('address-locations.')->group(function () {
        Route::get('/countries/{country}/regions', [AddressLocationController::class, 'regions'])
            ->name('regions');

        Route::get('/regions/{region}/townships', [AddressLocationController::class, 'townships'])
            ->name('townships');

        Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
            ->name('wards');

        Route::get('/wards/{ward}/streets', [AddressLocationController::class, 'streets'])
            ->name('streets');
    });
});
/*
|--------------------------------------------------------------------------
| Farmer Supply Requests
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/factories/{factory}/supply-request', [
        SupplyRequestController::class,
        'createPage',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.create');

    Route::post('/factories/{factory}/supply-request/estimate', [
        SupplyRequestController::class,
        'estimate',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.estimate');

    Route::post('/factories/{factory}/supply-request', [
        SupplyRequestController::class,
        'submit',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.store');

    Route::get('/my-deliveries', [
        SupplyRequestController::class,
        'myDeliveries',
    ])->middleware('can:view own deliveries')
        ->name('my-deliveries.index');

    Route::get('/my-supply-requests', [
        SupplyRequestController::class,
        'index',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.index');

    Route::get('/my-supply-requests/{supplyRequest}', [
        SupplyRequestController::class,
        'show',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.show');

    Route::post('/my-supply-requests/{supplyRequest}/cancel', [
        SupplyRequestController::class,
        'cancelRequest',
    ])->middleware('can:manage own supply requests')
        ->name('supply-requests.cancel');

    Route::get('/my-notifications', [FarmerNotificationController::class, 'inbox'])
        ->name('farmer.notifications.index');
    Route::post('/my-notifications/read-all', [FarmerNotificationController::class, 'markAllRead'])
        ->name('farmer.notifications.read-all');
    Route::patch('/my-notifications/{notification}/read', [
        FarmerNotificationController::class,
        'markRead',
    ])->whereUuid('notification')->name('farmer.notifications.read');
});

Route::middleware(['auth', 'verified'])
    ->prefix('farms')
    ->name('farms.')
    ->middleware('can:manage farms')
    ->group(function () {
        Route::get('/', [FarmController::class, 'index'])->name('index');
        Route::get('/create', [FarmController::class, 'createPage'])->name('create');
        Route::post('/', [FarmController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [FarmController::class, 'editPage'])->name('edit');
        Route::get('/{id}', [FarmController::class, 'show'])->name('show');
        Route::put('/{id}', [FarmController::class, 'update'])->name('update');
        Route::delete('/{id}', [FarmController::class, 'destroy'])->name('destroy');
    });

require __DIR__ . '/auth.php';
