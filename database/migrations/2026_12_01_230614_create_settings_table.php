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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            // ---------- Magasin ----------
            $table->string('store_name')->nullable();
            $table->string('store_logo')->nullable();
            $table->string('favicon')->nullable();
            $table->string('store_email')->nullable();
            $table->string('store_phone', 30)->nullable();
            $table->string('store_address')->nullable();
            $table->string('store_city', 100)->nullable();
            $table->string('store_country', 100)->default('Maroc');
            $table->string('currency', 10)->default('MAD');
            $table->string('currency_symbol', 10)->default('DH');
            $table->text('opening_hours')->nullable();

            // ---------- Commande ----------
            $table->boolean('order_form_enabled')->default(true);
            $table->string('whatsapp_number', 30)->nullable();
            $table->text('whatsapp_order_message')->nullable();

            // ---------- Bannière ----------
            $table->string('banner_image')->nullable();
            $table->string('banner_title')->nullable();
            $table->string('banner_subtitle')->nullable();
            $table->string('banner_button_text', 100)->nullable();
            $table->string('banner_button_link')->nullable();
            $table->boolean('announcement_bar_active')->default(false);
            $table->string('announcement_bar_text')->nullable();

            // ---------- Réseaux sociaux ----------
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('tiktok_url')->nullable();

            // ---------- SEO ----------
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('google_analytics_id', 50)->nullable();

            // ---------- Pages légales ----------
            $table->longText('about_text')->nullable();
            $table->longText('terms_conditions')->nullable();
            $table->longText('privacy_policy')->nullable();
            $table->longText('return_policy')->nullable();

            // ---------- Pied de page ----------
            $table->text('footer_text')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
