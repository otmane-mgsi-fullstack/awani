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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()
                ->constrained('products')->nullOnDelete();

            $table->string('order_number', 30)->unique();

            // Produit commandé (copie au moment de l'achat)

            $table->string('product_name');
            $table->string('product_sku', 100)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('total', 10, 2);

            // Infos client (pas de compte)
            $table->string('customer_name', 150);
            $table->string('customer_phone', 30);
            $table->string('customer_email', 150)->nullable();
            $table->string('city', 100);
            $table->string('address');

            // Suivi
            $table->enum('status', [
                'pending', 'confirmed', 'shipped',
                'delivered', 'cancelled', 'returned',
            ])->default('pending');
            $table->text('notes')->nullable();        // note du client
            $table->text('admin_notes')->nullable();  // note interne
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
