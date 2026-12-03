<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Réglages du magasin.
     */
    public function index(): View
    {
        return view('admin.settings.index');
    }

    /**
     * Mise à jour des réglages.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name' => ['nullable', 'string', 'max:255'],
            'store_logo' => ['nullable', 'string', 'max:255'],
            'favicon' => ['nullable', 'string', 'max:255'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_city' => ['nullable', 'string', 'max:100'],
            'store_country' => ['nullable', 'string', 'max:100'],
            'opening_hours' => ['nullable', 'string', 'max:1000'],
            'currency' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'whatsapp_order_message' => ['nullable', 'string', 'max:2000'],
            'banner_image' => ['nullable', 'string', 'max:255'],
            'banner_title' => ['nullable', 'string', 'max:255'],
            'banner_subtitle' => ['nullable', 'string', 'max:255'],
            'banner_button_text' => ['nullable', 'string', 'max:100'],
            'banner_button_link' => ['nullable', 'string', 'max:255'],
            'announcement_bar_text' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'tiktok_url' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'google_analytics_id' => ['nullable', 'string', 'max:50'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'about_text' => ['nullable', 'string', 'max:10000'],
            'terms_conditions' => ['nullable', 'string', 'max:20000'],
            'privacy_policy' => ['nullable', 'string', 'max:20000'],
            'return_policy' => ['nullable', 'string', 'max:20000'],
            'order_form_enabled' => ['nullable', 'boolean'],
            'announcement_bar_active' => ['nullable', 'boolean'],
        ]);

        $data['order_form_enabled'] = $request->boolean('order_form_enabled');
        $data['announcement_bar_active'] = $request->boolean('announcement_bar_active');

        $settings = Setting::query()->first() ?? new Setting;
        $settings->fill($data)->save();

        Setting::forgetCurrent();

        return back()->with('success', 'Réglages enregistrés.');
    }
}
