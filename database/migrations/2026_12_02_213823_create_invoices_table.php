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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();   // n° de la facture
            $table->string('supplier', 150)->nullable();      // fournisseur
            $table->date('invoice_date');
            $table->decimal('total_amount', 12, 2)->default(0); // somme des achats de la facture
            $table->string('file')->nullable();               // scan/PDF de la facture (optionnel)
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('invoice_date');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
