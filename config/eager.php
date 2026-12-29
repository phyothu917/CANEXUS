<?php

return [
    'models' => [
        App\Models\FactoryReport::class => [
            'role_scope' => [
                'cacheable' => false,
            ],
        ],
        App\Models\SystemReport::class => [
            'role_scope' => [
                'cacheable' => false,
            ],
        ],

        App\Models\User::class => [
            'role' => ['label' => 'name'],
            'permissions' => ['label' => 'name'],
            'media' => ['label' => 'url'],
            'addresses' => ['label' => 'address_line'],
            'factory' => ['label' => 'name'],
            'factoryMemberships' => ['label' => 'id'],
            'factoryJoinRequests' => ['label' => 'id'],
            'farms' => ['label' => 'farm_name'],
            'supplyRequests' => ['label' => 'request_number'],
            'payments' => ['label' => 'transaction_reference'],
            'activityLogs' => ['label' => 'action'],
            'eager_load' => [
                'role:id,name,guard_name',
                'role.permissions:id,name,guard_name',
                'permissions:id,name,guard_name',
                'media:id,mediable_id,mediable_type,url',
                'addresses:id,addressable_id,addressable_type,township_id,ward_id,street_id,address_line,postal_code,latitude,longitude',
                'factory:id,user_id,name',
                'factoryMemberships:id,factory_id,user_id,status',
                'factoryJoinRequests:id,factory_id,user_id,requested_role_id,status',
                'farms:id,user_id,farm_name,farm_size,farm_size_unit',
                'supplyRequests:id,farmer_id,factory_id,procurement_season_id,farm_id,township_id,request_number,status_id',
                'payments:id,factory_id,farmer_id,amount,currency,transaction_reference,payment_status_id',
                'activityLogs:id,user_id,action,subject_type,subject_id,description',
            ],
        ],

        \App\Models\Role::class => [
            'permissions' => ['label' => 'name'],
            'assignedUsers' => ['label' => 'email'],
            'eager_load' => [
                'permissions:id,name,guard_name',
                'assignedUsers:id,role_id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\Permission::class => [
            'roles' => ['label' => 'name'],
            'eager_load' => [
                'roles:id,name,guard_name',
            ],
        ],

        App\Models\Organization::class => [
            'clientProfiles' => ['label' => 'user.name'],
            'eager_load' => [
                'clientProfiles:id,user_id,organization_id',
                'clientProfiles.user:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\ClientProfile::class => [
            'user' => ['label' => 'name'],
            'organization' => ['label' => 'name'],
            'eager_load' => [
                'user:id,first_name,middle_name,last_name,email',
                'organization:id,name',
            ],
        ],

        App\Models\Media::class => [
            'mediable' => ['label' => 'id'],
            'eager_load' => ['mediable:id'],
        ],

        App\Models\Message::class => [
            'eager_load' => [],
        ],

        App\Models\CommonTable::class => [
            'eager_load' => [],
        ],

        App\Models\MasterDataCategory::class => [
            'items' => ['label' => 'value'],
            'eager_load' => [
                'items:id,master_data_category_id,key,value,label,is_active,sort_order',
            ],
        ],

        App\Models\MasterDataItem::class => [
            'category' => ['label' => 'name'],
            'eager_load' => [
                'category:id,key,name',
            ],
        ],

        App\Models\KnowledgePost::class => [
            'role_scope' => [
                'cacheable' => false,
            ],
            'tags' => ['label' => 'name'],
            'media' => ['label' => 'url'],
            'eager_load' => [
                'tags:id,name',
                'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
            ],
        ],

        App\Models\Farm::class => [
            'addresses' => ['label' => 'address_line'],
            'user' => ['label' => 'name'],
            'supplyRequests' => ['label' => 'request_number'],
            'eager_load' => [
                'addresses:id,addressable_id,addressable_type,township_id,ward_id,street_id,address_line,postal_code,latitude,longitude',
                'addresses.township:id,district_id,name,name_local',
                'addresses.township.district:id,region_id,name,name_local',
                'addresses.township.district.region:id,country_id,name,name_local',
                'addresses.township.district.region.country:id,iso2,iso3,name,name_local',
                'addresses.ward:id,township_id,name,name_local,postal_code',
                'addresses.ward.township:id,district_id,name,name_local',
                'addresses.ward.township.district:id,region_id,name,name_local',
                'addresses.ward.township.district.region:id,country_id,name,name_local',
                'addresses.ward.township.district.region.country:id,iso2,iso3,name,name_local',
                'addresses.street:id,ward_id,name,name_local',
                'addresses.street.ward:id,township_id,name,name_local,postal_code',
                'addresses.street.ward.township:id,district_id,name,name_local',
                'addresses.street.ward.township.district:id,region_id,name,name_local',
                'addresses.street.ward.township.district.region:id,country_id,name,name_local',
                'addresses.street.ward.township.district.region.country:id,iso2,iso3,name,name_local',
                'user:id,first_name,middle_name,last_name,email',
                'supplyRequests:id,farmer_id,factory_id,procurement_season_id,farm_id,township_id,request_number,status_id',
            ],
            'role_scope' => [
                'column' => 'user_id',
                'account_role' => 'user',
                'owner' => 'user',
            ],
        ],

        App\Models\ActivityLog::class => [
            'user' => ['label' => 'name'],
            'subject' => ['label' => 'id'],
            'eager_load' => [
                'user:id,first_name,middle_name,last_name,email',
                'subject',
            ],
        ],

        App\Models\Address::class => [
            'addressable' => ['label' => 'id'],
            'township' => ['label' => 'name'],
            'ward' => ['label' => 'name'],
            'street' => ['label' => 'name'],
            'eager_load' => [
                'addressable:id',
                'township:id,district_id,name,name_local,latitude,longitude',
                'ward:id,township_id,name,name_local,postal_code',
                'street:id,ward_id,name,name_local',
            ],
        ],

        App\Models\CapacityChangeHistory::class => [
            'procurementSeason' => ['label' => 'id'],
            'changer' => ['label' => 'name'],
            'eager_load' => [
                'procurementSeason:id,factory_id,season_number,starting_date,ending_date',
                'changer:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\Country::class => [
            'regions' => ['label' => 'name'],
            'eager_load' => ['regions:id,country_id,name,name_local,latitude,longitude'],
        ],

        App\Models\DeliveryPayable::class => [
            'deliveryRecord' => ['label' => 'weighbridge_ticket_number'],
            'factoryCanePrice' => ['label' => 'id'],
            'calculator' => ['label' => 'name'],
            'costs' => ['label' => 'cost_type'],
            'paymentAllocations' => ['label' => 'allocated_amount'],
            'eager_load' => [
                'deliveryRecord:id,trip_assignment_id,gross_weight_tons,tare_weight_tons,weighbridge_ticket_number',
                'factoryCanePrice:id,procurement_season_id,price_per_ton,effective_from,effective_until',
                'calculator:id,first_name,middle_name,last_name,email',
                'costs:id,delivery_payable_id,factory_cost_setting_id,cost_type,amount,currency',
                'paymentAllocations:id,payment_id,delivery_payable_id,allocated_amount',
            ],
        ],

        App\Models\DeliveryPayableCost::class => [
            'deliveryPayable' => ['label' => 'id'],
            'factoryCostSetting' => ['label' => 'cost_type'],
            'eager_load' => [
                'deliveryPayable:id,delivery_record_id,factory_cane_price_id,net_payable,currency',
                'factoryCostSetting:id,factory_id,cost_type,calculation_method,rate,currency',
            ],
        ],

        App\Models\DeliveryRecord::class => [
            'tripAssignment' => ['label' => 'trip_number'],
            'recorder' => ['label' => 'name'],
            'payable' => ['label' => 'id'],
            'stockTransaction' => ['label' => 'id'],
            'eager_load' => [
                'tripAssignment:id,supply_request_id,transport_team_id,trip_number,status_id',
                'recorder:id,first_name,middle_name,last_name,email',
                'payable:id,delivery_record_id,cane_price_per_ton,net_payable,currency',
                'stockTransaction:id,delivery_record_id,factory_id,quantity_tons,transaction_type_id',
            ],
            'role_scope' => [
                'cacheable' => false,
                'column' => 'factory_id',
                'relation' => 'tripAssignment.supplyRequest',
                'owner_relation' => 'factory',
                'membership_relation' => 'factoryMemberships',
                'membership_status' => 'active',
            ],
        ],

        App\Models\District::class => [
            'region' => ['label' => 'name'],
            'townships' => ['label' => 'name'],
            'eager_load' => [
                'region:id,country_id,name,name_local',
                'townships:id,district_id,name,name_local,latitude,longitude',
            ],
        ],

        App\Models\Factory::class => [
            'user' => ['label' => 'name'],
            'address' => ['label' => 'address_line'],
            'memberships' => ['label' => 'id'],
            'activeMembers' => ['label' => 'id'],
            'approvedMembers' => ['label' => 'id'],
            'joinRequests' => ['label' => 'id'],
            'pendingJoinRequests' => ['label' => 'id'],
            'costSettings' => ['label' => 'cost_type'],
            'procurementAreas' => ['label' => 'id'],
            'procurementDistances' => ['label' => 'distance_miles'],
            'procurementSeasons' => ['label' => 'id'],
            'supplyRequests' => ['label' => 'request_number'],
            'payments' => ['label' => 'transaction_reference'],
            'vehicles' => ['label' => 'registration_number'],
            'transportTeams' => ['label' => 'name'],
            'stockTransactions' => ['label' => 'id'],
            'eager_load' => [
                'user:id,first_name,middle_name,last_name,email',
                'address:id,addressable_id,addressable_type,township_id,ward_id,street_id,address_line',
                'address.township:id,district_id,name,name_local',
                'address.township.district:id,region_id,name,name_local',
                'address.township.district.region:id,country_id,name,name_local',
                'address.ward:id,township_id,name,name_local',
                'address.ward.township:id,district_id,name,name_local',
                'address.ward.township.district:id,region_id,name,name_local',
                'address.ward.township.district.region:id,country_id,name,name_local',
                'address.street:id,ward_id,name,name_local',
                'address.street.ward:id,township_id,name,name_local',
                'address.street.ward.township:id,district_id,name,name_local',
                'address.street.ward.township.district:id,region_id,name,name_local',
                'address.street.ward.township.district.region:id,country_id,name,name_local',
                'memberships:id,factory_id,user_id,status',
                'joinRequests:id,factory_id,user_id,requested_role_id,status',
                'costSettings:id,factory_id,cost_type,calculation_method,rate,currency,is_active',
                'procurementAreas:id,factory_id,region_id,is_active',
                'procurementAreas.region:id,country_id,name,name_local',
                'procurementDistances:id,factory_id,township_id,distance_miles,is_active',
                'procurementSeasons:id,factory_id,season_number,starting_date,ending_date,total_capacity_tons',
                'procurementSeasons.canePrices:id,procurement_season_id,price_per_ton,effective_from,effective_until',
                'procurementSeasons.supplyRequests:id,farmer_id,factory_id,procurement_season_id,request_number,status_id,accepted_quantity,cancelled_quantity',
                'supplyRequests:id,farmer_id,factory_id,procurement_season_id,request_number,status_id,accepted_quantity,cancelled_quantity',
                'payments:id,factory_id,farmer_id,amount,currency,transaction_reference',
                'vehicles:id,factory_id,registration_number,vehicle_type,capacity_tons,status_id',
                'transportTeams:id,factory_id,name,status_id',
                'stockTransactions:id,delivery_record_id,factory_id,quantity_tons,transaction_type_id',
            ],
        ],

        App\Models\FactoryCanePrice::class => [
            'procurementSeason' => ['label' => 'id'],
            'creator' => ['label' => 'name'],
            'deliveryPayables' => ['label' => 'id'],
            'eager_load' => [
                'procurementSeason:id,factory_id,season_number,starting_date,ending_date',
                'creator:id,first_name,middle_name,last_name,email',
                'deliveryPayables:id,factory_cane_price_id,net_payable,currency',
            ],
        ],

        App\Models\FactoryCostSetting::class => [
            'factory' => ['label' => 'name'],
            'township' => ['label' => 'name'],
            'creator' => ['label' => 'name'],
            'eager_load' => [
                'factory:id,user_id,name',
                'township:id,district_id,name',
                'creator:id,first_name,middle_name,last_name,email',
            ],
            'role_scope' => [
                'cacheable' => false,
                'column' => 'factory_id',
                'account_role' => 'factory_account',
                'owner_relation' => 'factory',
                'membership_relation' => 'factoryMemberships',
                'membership_status' => 'active',
            ],
        ],

        App\Models\FactoryJoinRequest::class => [
            'factory' => ['label' => 'name'],
            'user' => ['label' => 'name'],
            'requestedRole' => ['label' => 'name'],
            'reviewer' => ['label' => 'name'],
            'role_scope' => [
                'cacheable' => false,
                'column' => 'factory_id',
                'account_role' => 'factory_account',
                'owner_relation' => 'factory',
                'membership_relation' => 'factoryMemberships',
                'membership_status' => 'active',
            ],
            'eager_load' => [
                'factory:id,user_id,name',
                'user:id,first_name,middle_name,last_name,email',
                'requestedRole:id,name,guard_name',
                'reviewer:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\FactoryMembership::class => [
            'factory' => ['label' => 'name'],
            'user' => ['label' => 'name'],
            'role_scope' => [
                'cacheable' => false,
            ],
            'eager_load' => [
                'factory:id,user_id,name',
                'user:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\FactoryProcurementArea::class => [
            'factory' => ['label' => 'name'],
            'region' => ['label' => 'name'],
            'eager_load' => [
                'factory:id,user_id,name',
                'region:id,country_id,name,name_local',
            ],
        ],

        App\Models\FactoryProcurementDistance::class => [
            'factory' => ['label' => 'name'],
            'township' => ['label' => 'name'],
            'eager_load' => [
                'factory:id,user_id,name',
                'township:id,district_id,name,name_local',
            ],
        ],

        App\Models\KnowledgePost::class => [
            'tags' => ['label' => 'name'],
            'eager_load' => ['tags:id,name,description'],
        ],

        App\Models\KnowledgeTag::class => [
            'posts' => ['label' => 'title'],
            'eager_load' => ['posts:id,title,slug,status,published_at'],
        ],

        App\Models\Payment::class => [
            'factory' => ['label' => 'name'],
            'farmer' => ['label' => 'name'],
            'paymentMethod' => ['label' => 'label'],
            'paymentStatus' => ['label' => 'label'],
            'recorder' => ['label' => 'name'],
            'allocations' => ['label' => 'allocated_amount'],
            'eager_load' => [
                'factory:id,user_id,name',
                'farmer:id,first_name,middle_name,last_name,email',
                'paymentMethod:id,key,value,label',
                'paymentStatus:id,key,value,label',
                'recorder:id,first_name,middle_name,last_name,email',
                'allocations:id,payment_id,delivery_payable_id,allocated_amount',
                'allocations.deliveryPayable.deliveryRecord.tripAssignment.supplyRequest',
            ],
            'role_scope' => [
                'column' => 'factory_id',
                'account_role' => 'factory_account',
                'owner_relation' => 'factory',
                'membership_relation' => 'factoryMemberships',
                'membership_status' => App\Models\FactoryMembership::STATUS_ACTIVE,
                'order_column' => 'created_at',
                'order_direction' => 'desc',
                'per_page' => 15,
                'cacheable' => false,
            ],
        ],

        App\Models\PaymentAllocation::class => [
            'payment' => ['label' => 'transaction_reference'],
            'deliveryPayable' => ['label' => 'id'],
            'eager_load' => [
                'payment:id,factory_id,farmer_id,amount,currency,transaction_reference',
                'deliveryPayable:id,delivery_record_id,net_payable,currency',
            ],
        ],

        App\Models\PlatformSetting::class => [
            'updater' => ['label' => 'name'],
            'eager_load' => ['updater:id,first_name,middle_name,last_name,email'],
        ],

        App\Models\ProcurementSeason::class => [
            'factory' => ['label' => 'name'],
            'supplyRequests' => ['label' => 'request_number'],
            'capacityChanges' => ['label' => 'id'],
            'canePrices' => ['label' => 'price_per_ton'],
            'eager_load' => [
                'factory:id,user_id,name',
                'supplyRequests:id,farmer_id,factory_id,request_number,status_id',
                'capacityChanges:id,procurement_season_id,previous_capacity_tons,new_capacity_tons',
                'canePrices:id,procurement_season_id,price_per_ton,effective_from,effective_until',
            ],
        ],

        App\Models\Region::class => [
            'country' => ['label' => 'name'],
            'districts' => ['label' => 'name'],
            'townships' => ['label' => 'name'],
            'eager_load' => [
                'country:id,iso2,iso3,name,name_local',
                'districts:id,region_id,name,name_local',
                'townships:id,district_id,name,name_local',
            ],
        ],

        App\Models\StockTransaction::class => [
            'deliveryRecord' => ['label' => 'weighbridge_ticket_number'],
            'factory' => ['label' => 'name'],
            'transactionType' => ['label' => 'label'],
            'recorder' => ['label' => 'name'],
            'eager_load' => [
                'deliveryRecord:id,trip_assignment_id,weighbridge_ticket_number,gross_weight_tons',
                'factory:id,user_id,name',
                'transactionType:id,key,value,label',
                'recorder:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\Street::class => [
            'ward' => ['label' => 'name'],
            'eager_load' => ['ward:id,township_id,name,name_local,postal_code'],
        ],

        App\Models\SupplyRequest::class => [
            'farmer' => ['label' => 'name'],
            'factory' => ['label' => 'name'],
            'procurementSeason' => ['label' => 'id'],
            'farm' => ['label' => 'farm_name'],
            'township' => ['label' => 'name'],
            'reviewer' => ['label' => 'name'],
            'cancelledBy' => ['label' => 'name'],
            'transportTeam' => ['label' => 'name'],
            'transportAssignedBy' => ['label' => 'name'],
            'tripAssignments' => ['label' => 'trip_number'],
            'paymentDetails' => ['label' => 'method_type'],
            'statusItem' => ['label' => 'label'],
            'statusHistory' => ['label' => 'newStatus.label'],
            'eager_load' => [
                'farmer:id,first_name,middle_name,last_name,email',
                'factory:id,user_id,name',
                'procurementSeason:id,factory_id,season_number,starting_date,ending_date',
                'farm:id,user_id,farm_name,farm_size,farm_size_unit',
                'township:id,district_id,name,name_local',
                'reviewer:id,first_name,middle_name,last_name,email',
                'cancelledBy:id,first_name,middle_name,last_name,email',
                'transportTeam:id,factory_id,name,status_id',
                'transportAssignedBy:id,first_name,middle_name,last_name,email',
                'tripAssignments:id,supply_request_id,transport_team_id,driver_team_member_id,vehicle_id,trip_number,scheduled_at,planned_tonnage,status_id,notes',
                'tripAssignments.status:id,key,value,label',
                'tripAssignments.vehicle:id,registration_number,vehicle_type,capacity_tons',
                'paymentDetails:id,supply_request_id,method_type,provider_name,account_number',
                'statusItem:id,master_data_category_id,key,value,label',
                'statusHistory:id,supply_request_id,previous_status_id,new_status_id,changed_by',
                'statusHistory.previousStatus:id,key,value,label',
                'statusHistory.newStatus:id,key,value,label',
            ],
            'role_scope' => [
                'column' => 'farmer_id',
                'account_role' => 'user',
                'owner' => 'user',
                'order_column' => 'created_at',
                'order_direction' => 'desc',
                'per_page' => 5,
            ],
        ],

        App\Models\SupplyRequestPaymentDetail::class => [
            'supplyRequest' => ['label' => 'request_number'],
            'eager_load' => ['supplyRequest:id,farmer_id,factory_id,request_number,status_id'],
        ],

        App\Models\SupplyRequestStatusHistory::class => [
            'supplyRequest' => ['label' => 'request_number'],
            'changer' => ['label' => 'name'],
            'eager_load' => [
                'supplyRequest:id,farmer_id,factory_id,request_number,status_id',
                'changer:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\SystemMessage::class => [
            'creator' => ['label' => 'name'],
            'eager_load' => ['creator:id,first_name,middle_name,last_name,email'],
        ],

        App\Models\Township::class => [
            'district' => ['label' => 'name'],
            'wards' => ['label' => 'name'],
            'factoryProcurementDistances' => ['label' => 'distance_miles'],
            'eager_load' => [
                'district:id,region_id,name,name_local',
                'district.region:id,country_id,name,name_local',
                'district.region.country:id,iso2,iso3,name,name_local',
                'wards:id,township_id,name,name_local,postal_code',
                'factoryProcurementDistances:id,factory_id,township_id,distance_miles,is_active',
            ],
        ],

        App\Models\TransportTeam::class => [
            'factory' => ['label' => 'name'],
            'leaderMembership' => ['label' => 'id'],
            'status' => ['label' => 'label'],
            'members' => ['label' => 'id'],
            'areas' => ['label' => 'id'],
            'tripAssignments' => ['label' => 'trip_number'],
            'eager_load' => [
                'factory:id,user_id,name',
                'leaderMembership:id,factory_id,user_id,status',
                'status:id,key,value,label',
                'members:id,transport_team_id,factory_membership_id,vehicle_id,status_id',
                'areas:id,transport_team_id,township_id,status_id,notes',
                'tripAssignments:id,supply_request_id,transport_team_id,trip_number,status_id',
            ],
        ],

        App\Models\TransportTeamArea::class => [
            'transportTeam' => ['label' => 'name'],
            'township' => ['label' => 'name'],
            'status' => ['label' => 'label'],
            'eager_load' => [
                'transportTeam:id,factory_id,name,leader_membership_id,status_id',
                'transportTeam.leaderMembership.user:id,first_name,middle_name,last_name,email',
                'township:id,district_id,name,name_local',
                'status:id,key,value,label',
            ],
        ],

        App\Models\TransportTeamMember::class => [
            'transportTeam' => ['label' => 'name'],
            'factoryMembership' => ['label' => 'id'],
            'vehicle' => ['label' => 'registration_number'],
            'status' => ['label' => 'label'],
            'tripAssignments' => ['label' => 'trip_number'],
            'eager_load' => [
                'transportTeam:id,factory_id,name,status_id',
                'factoryMembership:id,factory_id,user_id,status',
                'vehicle:id,factory_id,registration_number,vehicle_type,capacity_tons,status_id',
                'status:id,key,value,label',
                'tripAssignments:id,supply_request_id,transport_team_id,trip_number,status_id',
            ],
        ],

        App\Models\TripAssignment::class => [
            'supplyRequest' => ['label' => 'request_number'],
            'transportTeam' => ['label' => 'name'],
            'driverTeamMember' => ['label' => 'id'],
            'vehicle' => ['label' => 'registration_number'],
            'status' => ['label' => 'label'],
            'assigner' => ['label' => 'name'],
            'deliveryRecord' => ['label' => 'id'],
            'statusHistory' => ['label' => 'reason'],
            'eager_load' => [
                'supplyRequest:id,farmer_id,factory_id,request_number,status_id',
                'transportTeam:id,factory_id,name,status_id',
                'driverTeamMember:id,transport_team_id,factory_membership_id,vehicle_id,status_id,name,phone',
                'driverTeamMember.factoryMembership.user:id,first_name,middle_name,last_name,email,phone',
                'vehicle:id,factory_id,registration_number,vehicle_type,capacity_tons,status_id',
                'status:id,key,value,label',
                'assigner:id,first_name,middle_name,last_name,email',
                'deliveryRecord:id,trip_assignment_id,gross_weight_tons,tare_weight_tons,weighbridge_ticket_number',
                'statusHistory:id,trip_assignment_id,previous_status_id,new_status_id,changed_by,reason',
            ],
            'role_scope' => [
                'cacheable' => false,
                'column' => 'factory_id',
                'relation' => 'supplyRequest',
                'owner_relation' => 'factory',
                'membership_relation' => 'factoryMemberships',
                'membership_status' => 'active',
            ],
        ],

        App\Models\TripStatusHistory::class => [
            'tripAssignment' => ['label' => 'trip_number'],
            'previousStatus' => ['label' => 'label'],
            'newStatus' => ['label' => 'label'],
            'changer' => ['label' => 'name'],
            'eager_load' => [
                'tripAssignment:id,supply_request_id,transport_team_id,trip_number,status_id',
                'previousStatus:id,key,value,label',
                'newStatus:id,key,value,label',
                'changer:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\Vehicle::class => [
            'factory' => ['label' => 'name'],
            'status' => ['label' => 'label'],
            'transportTeamMembers' => ['label' => 'id'],
            'tripAssignments' => ['label' => 'trip_number'],
            'eager_load' => [
                'factory:id,user_id,name',
                'status:id,key,value,label',
                'transportTeamMembers:id,transport_team_id,factory_membership_id,vehicle_id,status_id',
                'tripAssignments:id,supply_request_id,transport_team_id,trip_number,status_id',
            ],
        ],

        App\Models\Village::class => [
            'township' => ['label' => 'name'],
            'eager_load' => ['township:id,district_id,name,name_local,latitude,longitude'],
        ],

        App\Models\Ward::class => [
            'township' => ['label' => 'name'],
            'streets' => ['label' => 'name'],
            'eager_load' => [
                'township:id,district_id,name,name_local,latitude,longitude',
                'streets:id,ward_id,name,name_local',
            ],
        ],
    ],
];
