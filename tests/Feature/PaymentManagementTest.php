<?php

namespace Tests\Feature;

use App\Models\Factory;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_payment_history_only_shows_the_authenticated_farmers_payments(): void
    {
        $factoryOwner = User::factory()->create();
        $firstFarmer = User::factory()->create();
        $secondFarmer = User::factory()->create();
        $factory = Factory::query()->create([
            'user_id' => $factoryOwner->id,
            'name' => 'Payment Test Factory',
        ]);

        $methodCategory = MasterDataCategory::query()->create([
            'key' => 'payment-method',
            'name' => 'Payment Method',
        ]);
        $method = MasterDataItem::query()->create([
            'master_data_category_id' => $methodCategory->id,
            'key' => 'bank-transfer',
            'value' => 'Bank Transfer',
            'label' => 'Bank Transfer',
        ]);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
        ]);
        $paidStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'paid',
            'value' => 'Paid',
            'label' => 'Paid',
        ]);

        $firstPayment = Payment::query()->create([
            'factory_id' => $factory->id,
            'farmer_id' => $firstFarmer->id,
            'payment_method_id' => $method->id,
            'payment_status_id' => $paidStatus->id,
            'payment_method_snapshot' => 'Bank Transfer',
            'amount' => '12500.00',
            'currency' => 'MMK',
            'transaction_reference' => 'PAYMENT-FIRST-FARMER',
            'paid_at' => now(),
            'recorded_by' => $factoryOwner->id,
        ]);

        $secondPayment = Payment::query()->create([
            'factory_id' => $factory->id,
            'farmer_id' => $secondFarmer->id,
            'payment_method_id' => $method->id,
            'payment_status_id' => $paidStatus->id,
            'payment_method_snapshot' => 'Bank Transfer',
            'amount' => '9750.00',
            'currency' => 'MMK',
            'transaction_reference' => 'PAYMENT-OTHER-FARMER',
            'paid_at' => now(),
            'recorded_by' => $factoryOwner->id,
        ]);

        $this->actingAs($firstFarmer)
            ->get(route('my-payments.index'))
            ->assertOk()
            ->assertSee('PAYMENT-FIRST-FARMER')
            ->assertDontSee('PAYMENT-OTHER-FARMER');

        $this->get(route('my-payments.payments.show', ['payment' => $firstPayment->id]))
            ->assertOk()
            ->assertSee('PAYMENT-FIRST-FARMER');

        $this->get(route('my-payments.payments.show', ['payment' => $secondPayment->id]))
            ->assertNotFound();
    }
}
