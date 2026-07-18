<?php

namespace Tests\Feature;

use App\Domain\Inventory\Services\FifoAllocator;
use App\Domain\Purchases\Services\PurchaseService;
use App\Domain\Sales\Services\SaleService;
use App\Domain\Shared\Services\CashboxService;
use App\Models\Customer;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpFifoFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_creates_batches_and_sale_uses_fifo_prices(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $warehouse = Warehouse::create(['name' => 'رئيسي', 'is_default' => true, 'is_active' => true]);
        $supplier = Supplier::create(['name' => 'مورد', 'opening_balance' => 0, 'is_active' => true]);
        $customer = Customer::create(['name' => 'تاجر', 'opening_balance' => 0, 'is_active' => true]);
        $product = Product::create(['sku' => 'P1', 'name' => 'منتج', 'unit' => 'قطعة', 'min_stock' => 0, 'is_active' => true]);

        app(CashboxService::class)->ensureOpeningBalance(10000, $user->id);

        $purchases = app(PurchaseService::class);

        $purchases->create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => '2026-01-01',
            'paid_amount' => 500,
            'post' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 100, 'sale_price' => 150],
            ],
        ], $user->id);

        $purchases->create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => '2026-02-01',
            'paid_amount' => 0,
            'post' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 120, 'sale_price' => 180],
            ],
        ], $user->id);

        $this->assertEquals(20, InventoryBatch::sum('quantity_remaining'));
        $this->assertEquals(1700, round($supplier->fresh()->balance(), 2)); // 1000+1200-500

        $sale = app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => '2026-03-01',
            'paid_amount' => 300,
            'post' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 12],
            ],
        ], $user->id);

        // 10 from first batch @150 + 2 from second @180 = 1500 + 360 = 1860
        $this->assertEquals(1860.0, (float) $sale->subtotal);
        // cost: 10*100 + 2*120 = 1240
        $this->assertEquals(1240.0, (float) $sale->cost_total);
        $this->assertEquals(620.0, (float) $sale->profit_total);
        $this->assertEquals('partial', $sale->payment_status);
        $this->assertEquals(8.0, (float) InventoryBatch::sum('quantity_remaining'));

        $preview = app(FifoAllocator::class)->preview($product->id, $warehouse->id, 8);
        $this->assertEquals(180.0, $preview['unit_price']);
    }

    public function test_cannot_sell_more_than_available_stock(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $warehouse = Warehouse::create(['name' => 'رئيسي', 'is_default' => true, 'is_active' => true]);
        $supplier = Supplier::create(['name' => 'مورد', 'opening_balance' => 0, 'is_active' => true]);
        $customer = Customer::create(['name' => 'تاجر', 'opening_balance' => 0, 'is_active' => true]);
        $product = Product::create(['sku' => 'P2', 'name' => 'منتج 2', 'unit' => 'قطعة', 'min_stock' => 0, 'is_active' => true]);
        app(CashboxService::class)->ensureOpeningBalance(1000, $user->id);

        app(PurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => now()->toDateString(),
            'paid_amount' => 0,
            'post' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 50, 'sale_price' => 80],
            ],
        ], $user->id);

        $this->expectException(\RuntimeException::class);

        app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => now()->toDateString(),
            'paid_amount' => 0,
            'post' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 6],
            ],
        ], $user->id);
    }
}
