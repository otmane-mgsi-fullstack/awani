<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Réglages du magasin.
 *
 * La table `settings` ne contient qu'une seule ligne : chaque colonne
 * correspond à un paramètre. On y accède partout via Setting::current().
 */
class Setting extends Model
{
    /**
     * Tous les champs sont remplissables (table de configuration).
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Instance mise en cache pour la durée de la requête.
     */
    protected static ?self $current = null;

    protected function casts(): array
    {
        return [
            'announcement_bar_active' => 'boolean',
            'order_form_enabled' => 'boolean',
        ];
    }

    /**
     * Retourne l'unique ligne de réglages (ou une instance vide).
     * Tolérant : si la table n'existe pas encore, aucun crash.
     */
    public static function current(): self
    {
        if (static::$current instanceof self) {
            return static::$current;
        }

        try {
            return static::$current = static::query()->first() ?? new self;
        } catch (\Throwable) {
            return new self;
        }
    }

    /**
     * Vide le cache statique (utile après une mise à jour des réglages).
     */
    public static function forgetCurrent(): void
    {
        static::$current = null;
    }

    public function displayName(): string
    {
        return $this->store_name ?: 'Awani';
    }

    public function currencySymbol(): string
    {
        return $this->currency_symbol ?: 'DH';
    }

    /**
     * Construit une URL utilisable à partir d'un chemin stocké en base.
     * Accepte les URLs absolues et les chemins du dossier public.
     */
    public function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        // Les uploads sont rangés sur le disque public (storage:link).
        if (Str::startsWith($path, ['storage/', '/storage/'])) {
            return asset(ltrim($path, '/'));
        }

        return asset(ltrim($path, '/'));
    }

    public function logoUrl(): ?string
    {
        return $this->mediaUrl($this->store_logo);
    }

    public function faviconUrl(): ?string
    {
        return $this->mediaUrl($this->favicon);
    }

    public function bannerUrl(): ?string
    {
        return $this->mediaUrl($this->banner_image);
    }

    /**
     * Lien WhatsApp du magasin (bouton de la navbar / footer).
     */
    public function whatsappUrl(): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $this->whatsapp_number);

        return $number ? 'https://wa.me/'.$number : null;
    }

    /**
     * Adresse complète utilisée pour Google Maps.
     */
    public function fullAddress(): string
    {
        return trim(implode(' ', array_filter([
            $this->store_address,
            $this->store_city,
            $this->store_country,
        ])));
    }
}
