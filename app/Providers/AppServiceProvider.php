<?php

namespace App\Providers;

use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\KnowledgePostInterface;
use App\Contracts\KnowledgeTagInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\permissionInterface;
use App\Contracts\UserInterface;
use App\Contracts\ProcurementInterface;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\KnowledgePostRepository;
use App\Repositories\KnowledgeTagRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\permissionRepository;
use App\Repositories\UserRepository;
use App\Repositories\ProcurementRepository;
use App\Contracts\FactoryCanePriceInterface;
use App\Repositories\FactoryCanePriceRepository;
use App\Contracts\FactoryProcurementAreaInterface;
use App\Repositories\FactoryProcurementAreaRepository;
use App\Contracts\SupplyRequestInterface;
use App\Repositories\SupplyRequestRepository;
use App\Contracts\SugarMarketPriceInterface;
use App\Repositories\SugarMarketPriceRepository;
use App\Contracts\SystemReportInterface;
use App\Repositories\SystemReportRepository;
use App\Contracts\TransportTeamInterface;
use App\Repositories\TransportTeamRepository;
use App\Contracts\TransportTeamAreaInterface;
use App\Repositories\TransportTeamAreaRepository;
use App\Contracts\TransportTeamMemberInterface;
use App\Repositories\TransportTeamMemberRepository;
use App\Contracts\VehicleInterface;
use App\Repositories\VehicleRepository;
use App\Contracts\TripAssignmentInterface;
use App\Repositories\TripAssignmentRepository;
use App\Contracts\DeliveryRecordInterface;
use App\Repositories\DeliveryRecordRepository;
use App\Contracts\ActivityLogInterface;
use App\Repositories\ActivityLogRepository;
use App\Contracts\FactoryCostSettingInterface;
use App\Repositories\FactoryCostSettingRepository;
use App\Contracts\PaymentInterface;
use App\Repositories\PaymentRepository;
use App\Contracts\PlatformSettingInterface;
use App\Repositories\PlatformSettingRepository;
use App\Models\PlatformSetting;
use App\Observers\PlatformSettingObserver;
use App\Services\configFiles;
use Illuminate\Support\ServiceProvider;

// Role
use App\Contracts\RoleInterface;
use App\Repositories\roleRepository;

// Factory
use App\Contracts\FactoryInterface;
use App\Repositories\FactoryRepository;

/* FactoryJoinRequest */
use App\Contracts\FactoryJoinRequestInterface;
use App\Repositories\FactoryJoinRequestRepository;

/* FactoryMembership */
use App\Contracts\FactoryMembershipInterface;
use App\Repositories\FactoryMembershipRepository;

/* Farm */
use App\Contracts\FarmInterface;
use App\Repositories\FarmRepository;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoleInterface::class, roleRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(KnowledgePostInterface::class, KnowledgePostRepository::class);
        $this->app->bind(KnowledgeTagInterface::class, KnowledgeTagRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);

        /* Factory */
        $this->app->bind(FactoryInterface::class, FactoryRepository::class);

        /* Factory Join Requests */
        $this->app->bind(FactoryJoinRequestInterface::class, FactoryJoinRequestRepository::class);

        /* Farm */
        $this->app->bind(FarmInterface::class, FarmRepository::class);

        /* Factory Membership */
        $this->app->bind(
            FactoryMembershipInterface::class,
            FactoryMembershipRepository::class
        );

        /* Procurement */
        $this->app->bind(
            ProcurementInterface::class,
            ProcurementRepository::class
        );
        $this->app->bind(
            FactoryCanePriceInterface::class,
            FactoryCanePriceRepository::class
        );
        $this->app->bind(
            FactoryProcurementAreaInterface::class,
            FactoryProcurementAreaRepository::class
        );
        $this->app->bind(SupplyRequestInterface::class, SupplyRequestRepository::class);
        $this->app->bind(
            SugarMarketPriceInterface::class,
            SugarMarketPriceRepository::class
        );
        $this->app->bind(SystemReportInterface::class, SystemReportRepository::class);
        $this->app->bind(TransportTeamInterface::class, TransportTeamRepository::class);
        $this->app->bind(TransportTeamAreaInterface::class, TransportTeamAreaRepository::class);
        $this->app->bind(TransportTeamMemberInterface::class, TransportTeamMemberRepository::class);
        $this->app->bind(VehicleInterface::class, VehicleRepository::class);
        $this->app->bind(TripAssignmentInterface::class, TripAssignmentRepository::class);
        $this->app->bind(DeliveryRecordInterface::class, DeliveryRecordRepository::class);
        $this->app->bind(FactoryCostSettingInterface::class, FactoryCostSettingRepository::class);
        $this->app->bind(PaymentInterface::class, PaymentRepository::class);
        $this->app->bind(ActivityLogInterface::class, ActivityLogRepository::class);
        $this->app->bind(PlatformSettingInterface::class, PlatformSettingRepository::class);
    }

    public function boot(): void
    {
        PlatformSetting::observe(PlatformSettingObserver::class);

        require_once app_path('Support/helpers.php');
    }
}
