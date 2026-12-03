<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Réglages de démonstration pour la vitrine (une seule ligne).
 *
 * Utilisation : php artisan db:seed --class=StoreSettingsSeeder
 */
class StoreSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = Setting::query()->first() ?? new Setting;

        $settings->fill([
            'store_name' => 'Awani',
            'store_email' => 'contact@awani.ma',
            'store_phone' => '+212 661 23 45 67',
            'store_address' => '45, boulevard Zerktouni',
            'store_city' => 'Casablanca',
            'store_country' => 'Maroc',
            'currency' => 'MAD',
            'currency_symbol' => 'DH',
            'opening_hours' => "Lundi – Samedi : 9h00 – 20h00\nDimanche : 10h00 – 14h00",

            'order_form_enabled' => true,
            'whatsapp_number' => '212661234567',
            'whatsapp_order_message' => "Bonjour Awani, je souhaite commander :\n- {product}\n- Prix : {price}\n{url}",

            'banner_title' => 'L’art de recevoir, à la marocaine',
            'banner_subtitle' => 'Ustensiles de cuisine, vaisselle et électroménager sélectionnés avec exigence. Commandez en quelques clics, nous livrons partout au Maroc.',
            'banner_button_text' => 'Découvrir la collection',
            'banner_button_link' => '/produits',

            'announcement_bar_active' => true,
            'announcement_bar_text' => 'Livraison offerte à Casablanca dès 500 DH · Paiement à la livraison',

            'facebook_url' => 'https://www.facebook.com/',
            'instagram_url' => 'https://www.instagram.com/',
            'tiktok_url' => 'https://www.tiktok.com/',

            'meta_title' => 'Awani — Ustensiles, vaisselle & électroménager au Maroc',
            'meta_description' => 'Découvrez les ustensiles, la vaisselle et l’électroménager Awani : une sélection premium pour la maison, livrée partout au Maroc. Commande simple, paiement à la livraison.',

            'about_text' => "Chez Awani, nous croyons qu’une belle table commence par de beaux objets. Depuis notre atelier à Casablanca, nous sélectionnons des ustensiles, de la vaisselle et de l’électroménager qui allient savoir-faire, élégance et durabilité.\n\nChaque pièce est pensée pour le quotidien des familles marocaines : robuste, pratique et intemporelle. Notre promesse est simple : vous accompagner avec des produits justes, à un prix honnête, et un service à votre écoute.",

            'footer_text' => 'Des ustensiles et de l’électroménager choisis avec soin pour sublimer votre quotidien, à la marocaine.',
            'google_analytics_id' => null,
        ]);

        $settings->save();
        Setting::forgetCurrent();
    }
}
