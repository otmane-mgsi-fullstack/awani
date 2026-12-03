<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jeu de données de démonstration : 7 catégories, 20 produits,
 * des promotions, des produits mis en avant et des avis clients.
 *
 * Utilisation : php artisan db:seed --class=DemoProductsSeeder
 */
class DemoProductsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $categories = $this->seedCategories();
            $brands = $this->seedBrands();

            foreach ($this->products() as $data) {
                $this->seedProduct($data, $categories, $brands);
            }

            $this->seedReviews();
        });
    }

    /**
     * Construit une URL de placeholder (aucune image externe requise).
     */
    protected function image(string $text, string $background = 'F3EEE5', string $foreground = 'C9A24B'): string
    {
        return 'https://placehold.co/600x600/'.$background.'/'.$foreground.'?text='.urlencode($text);
    }

    /**
     * @return array<string, int> slug => id
     */
    protected function seedCategories(): array
    {
        $categories = [
            ['name' => 'Casseroles', 'slug' => 'casseroles', 'position' => 1, 'text' => 'Casseroles'],
            ['name' => 'Vaisselle', 'slug' => 'vaisselle', 'position' => 2, 'text' => 'Vaisselle'],
            ['name' => 'Théières', 'slug' => 'theieres', 'position' => 3, 'text' => 'Theieres'],
            ['name' => 'Mixeurs', 'slug' => 'mixeurs', 'position' => 4, 'text' => 'Mixeurs'],
            ['name' => 'Robots', 'slug' => 'robots', 'position' => 5, 'text' => 'Robots'],
            ['name' => 'Bouilloires', 'slug' => 'bouilloires', 'position' => 6, 'text' => 'Bouilloires'],
            ['name' => 'Réfrigérateurs', 'slug' => 'refrigerateurs', 'position' => 7, 'text' => 'Refrigerateurs'],
        ];

        $ids = [];

        foreach ($categories as $category) {
            $model = Category::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => 'Une sélection '.mb_strtolower($category['name']).' pensée pour la maison.',
                    'image' => $this->image($category['text'], 'EFE6D6'),
                    'position' => $category['position'],
                    'is_active' => true,
                ]
            );

            $ids[$category['slug']] = $model->id;
        }

        return $ids;
    }

    /**
     * @return array<string, int> slug => id
     */
    protected function seedBrands(): array
    {
        $brands = [
            ['name' => 'Tefal', 'slug' => 'tefal'],
            ['name' => 'Pyrex', 'slug' => 'pyrex'],
            ['name' => 'Arcopal', 'slug' => 'arcopal'],
            ['name' => 'Philips', 'slug' => 'philips'],
            ['name' => 'Moulinex', 'slug' => 'moulinex'],
            ['name' => 'Bosch', 'slug' => 'bosch'],
            ['name' => 'LG', 'slug' => 'lg'],
            ['name' => 'Awani Maison', 'slug' => 'awani-maison'],
        ];

        $ids = [];

        foreach ($brands as $brand) {
            $model = Brand::updateOrCreate(
                ['slug' => $brand['slug']],
                ['name' => $brand['name'], 'is_active' => true]
            );

            $ids[$brand['slug']] = $model->id;
        }

        return $ids;
    }

    /**
     * @param  array<string, int>  $categories
     * @param  array<string, int>  $brands
     */
    protected function seedProduct(array $data, array $categories, array $brands): void
    {
        $product = Product::updateOrCreate(
            ['slug' => $data['slug']],
            [
                'category_id' => $categories[$data['category']],
                'brand_id' => $brands[$data['brand']] ?? null,
                'name' => $data['name'],
                'sku' => $data['sku'],
                'short_description' => $data['short'],
                'description' => $data['description'],
                'price' => $data['price'],
                'compare_price' => $data['compare_price'] ?? null,
                'stock_quantity' => $data['stock'],
                'low_stock_threshold' => 5,
                'is_active' => true,
                'is_featured' => $data['featured'] ?? false,
            ]
        );

        // Repart d'une galerie propre pour rester idempotent.
        $product->images()->delete();

        $product->images()->create([
            'path' => $this->image($data['image_text'] ?? $data['name']),
            'alt_text' => $data['name'],
            'is_primary' => true,
            'position' => 0,
        ]);

        if ($data['featured'] ?? false) {
            $product->images()->create([
                'path' => $this->image($data['image_text'] ?? $data['name'], '1A1A1A', 'C9A24B'),
                'alt_text' => $data['name'].' — détail',
                'is_primary' => false,
                'position' => 1,
            ]);
        }
    }

    /**
     * 20 produits de démonstration.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function products(): array
    {
        return [
            // --- Casseroles ---
            [
                'name' => 'Casserole inox 24 cm', 'slug' => 'casserole-inox-24-cm', 'sku' => 'CAS-001',
                'category' => 'casseroles', 'brand' => 'tefal', 'image_text' => 'Casserole 24 cm',
                'short' => 'Casserole en inox et fond épais pour une cuisson homogène.',
                'description' => 'Fabriquée en inox de qualité, cette casserole de 24 cm offre une cuisson régulière et un entretien facile. Compatible avec tous les feux, y compris l’induction.',
                'price' => 249, 'compare_price' => 329, 'stock' => 24, 'featured' => true,
            ],
            [
                'name' => 'Marmite inox 28 cm', 'slug' => 'marmite-inox-28-cm', 'sku' => 'CAS-002',
                'category' => 'casseroles', 'brand' => 'tefal', 'image_text' => 'Marmite 28 cm',
                'short' => 'Grande marmite pour les plats familiaux et la cuisine du quotidien.',
                'description' => 'Une marmite généreuse de 28 cm, idéale pour les tajines, soupes et plats mijotés. Verre trempé et poignées résistantes à la chaleur.',
                'price' => 319, 'stock' => 15,
            ],
            [
                'name' => 'Poêle antiadhésive 28 cm', 'slug' => 'poele-antiadhesive-28-cm', 'sku' => 'CAS-003',
                'category' => 'casseroles', 'brand' => 'tefal', 'image_text' => 'Poele 28 cm',
                'short' => 'Revêtement antiadhésif durable, sans matière grasse excessive.',
                'description' => 'Cette poêle de 28 cm dispose d’un revêtement antiadhésif haute performance. Parfaite pour les œufs, poissons et légumes sautés.',
                'price' => 189, 'compare_price' => 259, 'stock' => 30, 'featured' => true,
            ],

            // --- Vaisselle ---
            [
                'name' => 'Service 24 pièces en porcelaine', 'slug' => 'service-24-pieces-porcelaine', 'sku' => 'VAI-001',
                'category' => 'vaisselle', 'brand' => 'arcopal', 'image_text' => 'Service 24 pieces',
                'short' => 'Un service élégant pour 6 personnes, l’esprit des grandes tables.',
                'description' => 'Assiettes, tasses et bols en porcelaine délicate mais résistante. Un service de 24 pièces qui sublime les repas de famille et les occasions spéciales.',
                'price' => 899, 'compare_price' => 1190, 'stock' => 8, 'featured' => true,
            ],
            [
                'name' => 'Assiettes plates 6 pièces', 'slug' => 'assiettes-plates-6-pieces', 'sku' => 'VAI-002',
                'category' => 'vaisselle', 'brand' => 'pyrex', 'image_text' => 'Assiettes x6',
                'short' => 'Assiettes en verre trempé, légères et incassables au quotidien.',
                'description' => 'Six assiettes plates en verre trempé, passe au lave-vaisselle et au micro-ondes. Un basique solide et raffiné.',
                'price' => 159, 'compare_price' => 199, 'stock' => 40,
            ],
            [
                'name' => 'Verres à eau 6 pièces', 'slug' => 'verres-a-eau-6-pieces', 'sku' => 'VAI-003',
                'category' => 'vaisselle', 'brand' => 'pyrex', 'image_text' => 'Verres x6',
                'short' => 'Des verres fins et lumineux pour la table de tous les jours.',
                'description' => 'Un lot de six verres à eau au galbe discret, qui s’accordent à toutes les tables. Verre trempé, résistant aux chocs.',
                'price' => 89, 'compare_price' => 119, 'stock' => 60,
            ],
            [
                'name' => 'Saladier cristal 3 L', 'slug' => 'saladier-cristal-3-l', 'sku' => 'VAI-004',
                'category' => 'vaisselle', 'brand' => 'pyrex', 'image_text' => 'Saladier 3 L',
                'short' => 'Grand saladier transparent pour les salades et desserts généreux.',
                'description' => 'Un saladier de 3 litres en cristal transparent, aussi beau sur la table qu’utile en cuisine. Résistant au froid comme au chaud.',
                'price' => 129, 'compare_price' => 169, 'stock' => 18,
            ],

            // --- Théières ---
            [
                'name' => 'Théière marocaine 1 L', 'slug' => 'theiere-marocaine-1-l', 'sku' => 'THE-001',
                'category' => 'theieres', 'brand' => 'awani-maison', 'image_text' => 'Theiere 1 L',
                'short' => 'La théière traditionnelle, dessinée pour un service élégant.',
                'description' => 'Une théière marocaine de 1 litre au col fin, qui assure un service précis et une belle tenue en main. Un indispensable de l’hospitalité.',
                'price' => 199, 'compare_price' => 269, 'stock' => 22, 'featured' => true,
            ],
            [
                'name' => 'Théière inox dorée 1,2 L', 'slug' => 'theiere-inox-doree-1-2-l', 'sku' => 'THE-002',
                'category' => 'theieres', 'brand' => 'awani-maison', 'image_text' => 'Theiere doree',
                'short' => 'Finition dorée et inox brossé pour les grandes occasions.',
                'description' => 'Une théière de 1,2 litre en inox avec finition dorée. Son design intemporel en fait une pièce maîtresse pour recevoir.',
                'price' => 279, 'stock' => 9, 'featured' => true,
            ],
            [
                'name' => 'Verres à thé 6 pièces', 'slug' => 'verres-a-the-6-pieces', 'sku' => 'THE-003',
                'category' => 'theieres', 'brand' => 'awani-maison', 'image_text' => 'Verres a the x6',
                'short' => 'Six verres à thé au décor doré, pour un rituel raffiné.',
                'description' => 'Un lot de six verres à thé au galbe traditionnel, rehaussés d’un liseré doré. Parfaits pour accompagner la théière Awani.',
                'price' => 79, 'compare_price' => 109, 'stock' => 50,
            ],

            // --- Mixeurs ---
            [
                'name' => 'Mixeur plongeant 800 W', 'slug' => 'mixeur-plongeant-800-w', 'sku' => 'MIX-001',
                'category' => 'mixeurs', 'brand' => 'philips', 'image_text' => 'Mixeur 800 W',
                'short' => 'Puissant et compact, pour soupes, purées et smoothies.',
                'description' => 'Un mixeur plongeant de 800 watts avec accessoire fouet et bol doseur. Sa prise en main ergonomique facilite toutes les préparations.',
                'price' => 349, 'compare_price' => 449, 'stock' => 14, 'featured' => true,
            ],
            [
                'name' => 'Blender 1,5 L', 'slug' => 'blender-1-5-l', 'sku' => 'MIX-002',
                'category' => 'mixeurs', 'brand' => 'moulinex', 'image_text' => 'Blender 1,5 L',
                'short' => 'Bol en verre et lames en inox pour des textures parfaites.',
                'description' => 'Un blender de 1,5 litre avec plusieurs vitesses et fonction glace pilée. Le bol en verre résiste aux chocs thermiques.',
                'price' => 499, 'compare_price' => 699, 'stock' => 6, 'featured' => true,
            ],
            [
                'name' => 'Batteur à main 300 W', 'slug' => 'batteur-a-main-300-w', 'sku' => 'MIX-003',
                'category' => 'mixeurs', 'brand' => 'moulinex', 'image_text' => 'Batteur 300 W',
                'short' => 'Léger et maniable, pour monter les blancs et pétrir les pâtes.',
                'description' => 'Un batteur à main de 300 watts livré avec fouets et crochets pétrisseurs. Idéal pour les gâteaux du week-end.',
                'price' => 249, 'compare_price' => 329, 'stock' => 20,
            ],

            // --- Robots ---
            [
                'name' => 'Robot pâtissier 1200 W', 'slug' => 'robot-patissier-1200-w', 'sku' => 'ROB-001',
                'category' => 'robots', 'brand' => 'bosch', 'image_text' => 'Robot patissier',
                'short' => 'Le compagnon des pâtisseries maison, robuste et silencieux.',
                'description' => 'Un robot pâtissier de 1200 watts avec bol en inox de 5 litres. Pétrissage, battage et mélange : tout est pensé pour durer.',
                'price' => 1899, 'compare_price' => 2390, 'stock' => 5, 'featured' => true,
            ],
            [
                'name' => 'Robot multifonction 8 en 1', 'slug' => 'robot-multifonction-8-en-1', 'sku' => 'ROB-002',
                'category' => 'robots', 'brand' => 'moulinex', 'image_text' => 'Robot 8 en 1',
                'short' => 'Hacher, mélanger, râper : un seul appareil pour tout faire.',
                'description' => 'Un robot multifonction avec huit accessoires interchangeables. Il remplace plusieurs appareils et libère de la place sur le plan de travail.',
                'price' => 1290, 'compare_price' => 1590, 'stock' => 7, 'featured' => true,
            ],

            // --- Bouilloires ---
            [
                'name' => 'Bouilloire inox 1,7 L', 'slug' => 'bouilloire-inox-1-7-l', 'sku' => 'BOU-001',
                'category' => 'bouilloires', 'brand' => 'philips', 'image_text' => 'Bouilloire inox',
                'short' => 'Chauffe rapidement et s’éteint automatiquement.',
                'description' => 'Une bouilloire en inox de 1,7 litre avec arrêt automatique et base rotative sans fil. Un geste simple pour le thé et le café.',
                'price' => 229, 'compare_price' => 299, 'stock' => 26, 'featured' => true,
            ],
            [
                'name' => 'Bouilloire en verre 1,7 L', 'slug' => 'bouilloire-en-verre-1-7-l', 'sku' => 'BOU-002',
                'category' => 'bouilloires', 'brand' => 'awani-maison', 'image_text' => 'Bouilloire verre',
                'short' => 'Le verre borosilicate laisse voir l’eau frémir.',
                'description' => 'Une bouilloire en verre borosilicate avec éclairage intérieur bleu. Design contemporain et sécurité intégrée.',
                'price' => 179, 'compare_price' => 229, 'stock' => 12,
            ],

            // --- Réfrigérateurs ---
            [
                'name' => 'Réfrigérateur combiné 300 L', 'slug' => 'refrigerateur-combine-300-l', 'sku' => 'REF-001',
                'category' => 'refrigerateurs', 'brand' => 'lg', 'image_text' => 'Refrigerateur 300 L',
                'short' => 'Un combiné spacieux et économe pour toute la famille.',
                'description' => 'Réfrigérateur combiné de 300 litres avec compartiment congélateur. Classe énergétique performante et éclairage LED intérieur.',
                'price' => 4299, 'compare_price' => 4999, 'stock' => 4, 'featured' => true,
            ],
            [
                'name' => 'Réfrigérateur no-frost 400 L', 'slug' => 'refrigerateur-no-frost-400-l', 'sku' => 'REF-002',
                'category' => 'refrigerateurs', 'brand' => 'bosch', 'image_text' => 'Refrigerateur 400 L',
                'short' => 'Froid ventilé, sans givre, et un espace généreux.',
                'description' => 'Un réfrigérateur no-frost de 400 litres avec distributeur d’eau et compartiments modulables. Le confort d’un grand froid au quotidien.',
                'price' => 6499, 'compare_price' => 7499, 'stock' => 3,
            ],

            // --- Compléments ---
            [
                'name' => 'Service à café 12 pièces', 'slug' => 'service-a-cafe-12-pieces', 'sku' => 'VAI-005',
                'category' => 'vaisselle', 'brand' => 'arcopal', 'image_text' => 'Service a cafe',
                'short' => 'Tasses et sous-tasses en porcelaine pour les pauses précieuses.',
                'description' => 'Un service à café de 12 pièces en porcelaine, avec un décor sobre rehaussé d’or. Pour recevoir autour d’un café, à toute heure.',
                'price' => 349, 'compare_price' => 429, 'stock' => 11,
            ],
        ];
    }

    /**
     * Avis clients (approuvés pour l’affichage vitrine).
     */
    protected function seedReviews(): void
    {
        $reviews = [
            [
                'product' => 'casserole-inox-24-cm', 'author' => 'Salma B.', 'rating' => 5,
                'title' => 'Une casserole qui change tout',
                'comment' => 'Chauffe très vite et se nettoie en un instant. La qualité est vraiment au rendez-vous.',
            ],
            [
                'product' => 'service-24-pieces-porcelaine', 'author' => 'Youssef E.', 'rating' => 5,
                'title' => 'Magnifique service',
                'comment' => 'Offert à ma mère pour l’Aïd, elle a adoré. La porcelaine est fine et très élégante.',
            ],
            [
                'product' => 'theiere-marocaine-1-l', 'author' => 'Imane K.', 'rating' => 5,
                'title' => 'Le vrai geste marocain',
                'comment' => 'Le thé coule parfaitement, sans goutte. Le design est superbe et la prise en main agréable.',
            ],
            [
                'product' => 'mixeur-plongeant-800-w', 'author' => 'Mehdi A.', 'rating' => 4,
                'title' => 'Très bon rapport qualité-prix',
                'comment' => 'Puissant et pratique pour les soupes. Livraison rapide à Rabat, emballage soigné.',
            ],
            [
                'product' => 'robot-patissier-1200-w', 'author' => 'Khadija R.', 'rating' => 5,
                'title' => 'Mon allié pâtisserie',
                'comment' => 'Silencieux et robuste. J’ai enfin réussi mes pâtes à brioche sans effort.',
            ],
            [
                'product' => 'bouilloire-inox-1-7-l', 'author' => 'Omar T.', 'rating' => 5,
                'title' => 'Simple et efficace',
                'comment' => 'Bouilloire solide, chauffe en quelques secondes. Rien de superflu, tout est bien pensé.',
            ],
            [
                'product' => 'verres-a-the-6-pieces', 'author' => 'Nadia F.', 'rating' => 5,
                'title' => 'Très jolis verres',
                'comment' => 'Le liseré doré est discret et raffiné. Ils sont arrivés bien protégés.',
            ],
            [
                'product' => 'blender-1-5-l', 'author' => 'Hicham L.', 'rating' => 4,
                'title' => 'Parfait pour les smoothies',
                'comment' => 'Le bol en verre est robuste et facile à laver. Un peu bruyant à pleine vitesse, mais efficace.',
            ],
        ];

        foreach ($reviews as $review) {
            $product = Product::where('slug', $review['product'])->first();

            if (! $product) {
                continue;
            }

            Review::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'author_name' => $review['author'],
                    'comment' => $review['comment'],
                ],
                [
                    'rating' => $review['rating'],
                    'title' => $review['title'],
                    'is_approved' => true,
                    'is_verified_purchase' => true,
                ]
            );
        }
    }
}
