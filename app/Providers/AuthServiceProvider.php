<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\TripAssignment;
use App\Models\SupplyRequest;
use App\Models\DeliveryRecord;
use App\Models\FactoryCostSetting;
use App\Models\FactoryReport;
use App\Models\KnowledgePost;
use App\Models\KnowledgeTag;
use App\Models\Payment;
use App\Models\SystemReport;
use App\Models\PlatformSetting;
use App\Policies\ActivityLogPolicy;
use App\Policies\ClientProfilePolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Policies\TripAssignmentPolicy;
use App\Policies\SupplyRequestPolicy;
use App\Policies\DeliveryRecordPolicy;
use App\Policies\FactoryCostSettingPolicy;
use App\Policies\FactoryReportPolicy;
use App\Policies\KnowledgePostPolicy;
use App\Policies\KnowledgeTagPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\SystemReportPolicy;
use App\Policies\PlatformSettingPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        ActivityLog::class => ActivityLogPolicy::class,
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Permission::class => PermissionPolicy::class,
        Organization::class => OrganizationPolicy::class,
        ClientProfile::class => ClientProfilePolicy::class,
        CommonTable::class => CommonTablePolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class => MasterDataItemPolicy::class,
        TripAssignment::class => TripAssignmentPolicy::class,
        SupplyRequest::class => SupplyRequestPolicy::class,
        DeliveryRecord::class => DeliveryRecordPolicy::class,
        FactoryCostSetting::class => FactoryCostSettingPolicy::class,
        FactoryReport::class => FactoryReportPolicy::class,
        KnowledgePost::class => KnowledgePostPolicy::class,
        KnowledgeTag::class => KnowledgeTagPolicy::class,
        Payment::class => PaymentPolicy::class,
        SystemReport::class => SystemReportPolicy::class,
        PlatformSetting::class => PlatformSettingPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        /*
         * Scope permission checks inside role-prefixed dashboards to the
         * selected role plus direct user permissions. This prevents a
         * permission inherited from another assigned role from leaking
         * into the active role's dashboard.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            if (! request()->routeIs('role.*')) {
                return null;
            }

            $activeRole = request()->attributes->get('activeRole');

            if (! $activeRole instanceof Role) {
                return null;
            }

            $isWebPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', $ability)
                ->exists();

            if (! $isWebPermission) {
                return null;
            }

            return $activeRole->hasPermissionTo($ability, 'web')
                || $user->hasDirectPermission($ability);
        });

        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
