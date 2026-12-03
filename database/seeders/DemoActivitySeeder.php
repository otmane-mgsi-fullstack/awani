<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockPurchase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Activité de démonstration : commandes, factures fournisseurs et achats
 * de stock répartis sur les douze derniers mois.
 *
 * Utilisation : php artisan db:seed --class=DemoActivitySeeder
 */
class DemoActivitySeeder extends Seeder
{
    public function run(): void
    {
        if (Order::query()->where('order_number', 'like', 'AW-DEMO-%')->exists()) {
            $this->command?->info('Les données de démonstration existent déjà, rien à faire.');

            return;
        }

        DB::transaction(function () {
            $products = Product::query()->orderBy('id')->get();

            if ($products->isEmpty()) {
                $this->command?->warn('Aucun produit trouvé : lancez DemoProductsSeeder avant DemoActivitySeeder.');

                return;
            }

            $this->seedOrders($products);
            $this->seedPurchases($products);
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function seedOrders($products): void
    {
        $customers = [
            ['Salma Bennani', '0612345678', 'Casablanca', '12, rue des Écoles'],
            ['Youssef El Amrani', '0623456789', 'Rabat', '8, avenue Hassan II'],
            ['Imane Kadiri', '0634567890', 'Marrakech', '45, boulevard Zerktouni'],
            ['Mehdi Alaoui', '0645678901', 'Fès', '3, rue de la Liberté'],
            ['Nadia Fassi', '0656789012', 'Tanger', '27, place des Arts'],
            ['Omar Tazi', '0667890123', 'Agadir', '16, rue du Marché'],
            ['Leila Chraibi', '0678901234', 'Meknès', '5, avenue Mohammed V'],
            ['Karim Berrada', '0689012345', 'Oujda', '21, rue Al Andalous'],
        ];

        $statuses = [
            'delivered', 'delivered', 'shipped', 'confirmed', 'pending',
            'delivered', 'cancelled', 'delivered', 'returned', 'delivered',
            'shipped', 'confirmed',
        ];

        $productCount = $products->count();
        $customerCount = count($customers);
        $statusCount = count($statuses);

        for ($index = 0; $index < 60; $index++) {
            $product = $products[$index % $productCount];
            [$name, $phone, $city, $address] = $customers[$index % $customerCount];
            $quantity = ($index % 3) + 1;
            $status = $statuses[$index % $statusCount];
            $createdAt = now()->subDays($index * 6)->setTime(9 + ($index % 8), 15, 0);

            $order = Order::create([
                'product_id' => $product->id,
                'order_number' => sprintf('AW-DEMO-%03d', $index + 1),
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'total' => $product->price * $quantity,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => null,
                'city' => $city,
                'address' => $address,
                'status' => $status,
            ]);

            $order->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function seedPurchases($products): void
    {
        $suppliers = ['Atlas Distribution', 'Maison Céramique', 'Import Andalou'];
        $productCount = $products->count();

        foreach (range(11, 0) as $monthsAgo) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $invoiceDate = $month->copy()->addDays(7);
            $purchaseDate = $month->copy()->addDays(10);
            $supplier = $suppliers[$monthsAgo % count($suppliers)];

            $invoice = Invoice::create([
                'invoice_number' => sprintf('FAC-DEMO-%s-%02d', $month->format('Y'), $monthsAgo + 1),
                'supplier' => $supplier,
                'invoice_date' => $invoiceDate->toDateString(),
                'total_amount' => 0,
            ]);

            $total = 0.0;

            foreach (range(0, 2) as $line) {
                $product = $products[($monthsAgo * 3 + $line) % $productCount];
                $quantity = 2 + (($monthsAgo + $line) % 3);
                $purchasePrice = (float) ($product->cost_price ?: $product->price * 0.6);
                $sellingPrice = (float) $product->price;
                $total += $purchasePrice * $quantity;

                StockPurchase::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'purchase_price' => $purchasePrice,
                    'selling_price' => $sellingPrice,
                    'profit' => ($sellingPrice - $purchasePrice) * $quantity,
                    'purchase_date' => $purchaseDate->toDateString(),
                ]);
            }

            $invoice->update(['total_amount' => $total]);
        }
    }
}
