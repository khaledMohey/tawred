<?php

namespace Database\Seeders;

use App\Domain\Purchases\Services\PurchaseService;
use App\Domain\Sales\Services\SaleService;
use App\Domain\Shared\Services\CashboxService;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@tawred.test'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $warehouse = Warehouse::query()->updateOrCreate(
            ['name' => 'المخزن الرئيسي'],
            ['is_default' => true, 'is_active' => true]
        );

        app(CashboxService::class)->ensureOpeningBalance(50000, $admin->id);

        $supplier = Supplier::query()->updateOrCreate(
            ['name' => 'مورد النور'],
            ['phone' => '01000000001', 'opening_balance' => 0, 'is_active' => true]
        );

        $customer = Customer::query()->updateOrCreate(
            ['name' => 'تاجر الأمانة'],
            ['phone' => '01000000002', 'opening_balance' => 0, 'is_active' => true]
        );

        $rice = Product::query()->updateOrCreate(
            ['sku' => 'RICE-01'],
            ['name' => 'أرز بسمتي', 'unit' => 'كيس', 'min_stock' => 5, 'is_active' => true]
        );

        $oil = Product::query()->updateOrCreate(
            ['sku' => 'OIL-01'],
            ['name' => 'زيت طعام', 'unit' => 'تنكة', 'min_stock' => 3, 'is_active' => true]
        );

        $sugar = Product::query()->updateOrCreate(
            ['sku' => 'SUG-01'],
            ['name' => 'سكر', 'unit' => 'كيس', 'min_stock' => 4, 'is_active' => true]
        );

        $purchases = app(PurchaseService::class);

        $purchases->create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => now()->subDays(20)->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
            'paid_amount' => 3000,
            'post' => true,
            'notes' => 'دفعة قديمة',
            'items' => [
                ['product_id' => $rice->id, 'quantity' => 20, 'unit_cost' => 250, 'sale_price' => 300],
                ['product_id' => $oil->id, 'quantity' => 10, 'unit_cost' => 180, 'sale_price' => 220],
            ],
        ], $admin->id);

        $purchases->create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'paid_amount' => 0,
            'post' => true,
            'notes' => 'دفعة أحدث بأسعار مختلفة',
            'items' => [
                ['product_id' => $rice->id, 'quantity' => 15, 'unit_cost' => 270, 'sale_price' => 330],
                ['product_id' => $sugar->id, 'quantity' => 12, 'unit_cost' => 120, 'sale_price' => 150],
            ],
        ], $admin->id);

        app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'paid_amount' => 1000,
            'post' => true,
            'notes' => 'بيع FIFO من أقدم دفعة',
            'items' => [
                ['product_id' => $rice->id, 'quantity' => 8],
                ['product_id' => $oil->id, 'quantity' => 3],
            ],
        ], $admin->id);
    }
}
