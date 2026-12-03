<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();

            $table->string('product_name');                        // copie du nom
            $table->unsignedInteger('quantity');                   // quantité achetée
            $table->decimal('purchase_price', 10, 2);              // prix d'achat unitaire
            $table->decimal('selling_price', 10, 2);               // prix de vente unitaire prévu
            $table->decimal('profit', 12, 2)->default(0);          // (selling_price - purchase_price) x quantity
            $table->date('purchase_date');                         // date_achat

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('purchase_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_purchases');
    }
};
