<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des entrées/sorties de stock, par produit.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()
                ->constrained('products')->nullOnDelete();
            $table->string('product_name');

            $table->enum('direction', ['in', 'out']);
            $table->enum('reason', [
                'initial', 'purchase', 'purchase_adjustment', 'purchase_reversal',
                'sale', 'sale_cancel', 'sale_return', 'sale_reopen',
                'adjustment', 'adjustment_correction', 'adjustment_reversal',
                'damage', 'loss', 'return',
            ]);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->integer('balance_after');

            // Traçabilité : commande, achat, ajustement, ...
            $table->string('reference', 120)->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();

            $table->text('note')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['product_id', 'occurred_at']);
            $table->index(['direction', 'occurred_at']);
            $table->index(['reason', 'occurred_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        // Le stock déjà présent dans la base devient le premier mouvement
        // « initial » : l'historique commence toujours par un solde connu.
        $now = now();

        DB::table('products')
            ->whereNull('deleted_at')
            ->where('stock_quantity', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($now) {
                $rows = collect($products)->map(fn ($product) => [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'direction' => 'in',
                    'reason' => 'initial',
                    'quantity' => $product->stock_quantity,
                    'unit_cost' => $product->cost_price,
                    'balance_after' => $product->stock_quantity,
                    'reference' => 'Stock initial',
                    'note' => 'Solde repris lors de la mise en place du journal de stock.',
                    'occurred_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('stock_movements')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
