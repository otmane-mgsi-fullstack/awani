# Revue des contrôleurs — Awani

> Analyse statique de `app/Http/Controllers/` (Front et Admin), des routes, des modèles, du `AppServiceProvider` et des vues qui consomment les contrôleurs. Aucun fichier de code n’a été modifié.

## 1. Résumé

**Note globale : 6,5 / 10.**

Le code est propre, lisible et fonctionnel. Les conventions Laravel de base sont respectées, les relations sont souvent chargées en amont et les pages sont protégées par les mécanismes standards (CSRF, validation, binding). Les points faibles ne sont pas des bugs visibles en usage normal, mais des problèmes de maintenabilité et de sécurité qui vont s’aggraver dès que l’administration aura du CRUD et de la donnée réelle.

### Trois points forts

1. **Pas de N+1 détecté dans les vues.** Les relations utilisées sont chargées avec `with()` ou `withCount()` : `Front\ProductController@index` (`ProductController.php:27`), `Front\HomeController@index` (`HomeController.php:30,39,47`), `Admin\ProductController@index` (`ProductController.php:26`), `Admin\ReviewController@index` (`ReviewController.php:24`), `Admin\AccountingController@index` (`AccountingController.php:79,100`).
2. **Pagination et filtres cohérents.** Toutes les listes utilisent `withQueryString()` : `Front\ProductController.php:38`, `Admin\ProductController.php:57`, `Admin\BrandController.php:27`, `Admin\OrderController.php:39`, `Admin\ReviewController.php:38`. Les filtres suivent le même schéma `q` / statut / tri avec `when()` et `match`.
3. **Écritures sécurisées sur les points critiques.** La commande publique valide les entrées et utilise une transaction (`Front\OrderController.php:32-68`), les formulaires d’avis et de réglages ont le CSRF, les actions destructives utilisent `PATCH` / `DELETE` (`routes/web.php:54-56`), et les messages flash sont homogènes (`ReviewController.php:74,81,88`, `SettingController.php:69`). Les tests couvrent d’ailleurs ces parcours.

---

## 2. Habitudes récurrentes

### 2.1 Ce que tu fais bien

- **Filtres homogènes et défensifs.** `trim((string) $request->input(...))` est systématique dans `Admin\ProductController.php:19-23`, `Admin\OrderController.php:17-19`, `Admin\ReviewController.php:19-21`. C’est simple et lisible.
- **Recherche multi-colonnes correctement groupée.** Les `orWhere` sont bien enfermés dans une closure pour ne pas casser les autres filtres : `Admin\OrderController.php:22-29`, `Admin\ReviewController.php:25-32`, `Admin\ProductController.php:28-33`.
- **Requêtes paramétrées.** Aucune injection SQL détectée : les seuls `DB::raw` sont des agrégats statiques (`Admin\DashboardController.php:84-85`, `Admin\AccountingController.php:126-127,135`).
- **Typos de retour présents sur les actions publiques.** `index()`, `show()`, `store()`, `thanks()`, `approve()`, `destroy()` retournent `View`, `RedirectResponse` ou `float` quand c’est applicable. Une seule exception ci-dessous.
- **Gestion d’erreur globalement homogène.** `abort_unless()` pour les ressources publiques indisponibles (`Front\ProductController.php:48`, `Front\OrderController.php:23-24`), `firstOrFail()` pour la confirmation (`Front\OrderController.php:78-81`), binding implicite pour les avis.
- **Commentaires utiles sur les règles métier délicates.** Le commentaire sur la décrémentation du stock (`Front\OrderController.php:50`) et la doc de `ordersBetween()` (`Admin\DashboardController.php:178-180`) sont exactement au bon endroit.

### 2.2 Ce qui te coûte

- **Validation d’écriture dans le contrôleur.** Il n’existe aucun FormRequest dans `app/Http/Requests/` (dossier absent). Les deux écritures réelles valident en ligne : `Front\OrderController.php:32-47` et `Admin\SettingController.php:26-59`.
- **Statistiques calculées par une succession de `count()`.** Exemples nets : `Admin\OrderController.php:41-49` (7 requêtes), `Admin\ReviewController.php:40-62` (5 requêtes), `Admin\ProductController.php:59-67` (4 requêtes), `Admin\BrandController.php:29-33` (3 requêtes).
- **Rapports et calculs métier dans le contrôleur.** `Admin\DashboardController@index` fait 159 lignes (`DashboardController.php:18-176`) et `Admin\AccountingController@index` en fait 141 (`AccountingController.php:20-160`). Les deux mélangent sélection de période, agrégats, séries, mise en forme et données de vue.
- **Chaînes magiques pour les statuts.** `['cancelled', 'returned']` est répété dans `Admin\DashboardController.php:81,185` et `Admin\AccountingController.php:32,56` ; `'pending'` apparaît dans `Front\OrderController.php:66` et `Admin\OrderController.php:43`. La migration définit pourtant un enum (`2026_12_01_225637_create_orders_table.php:37-40`).
- **Formules métier dupliquées.** `purchase_price * quantity` est écrit dans `Admin\AccountingController.php:41,61,89,108` alors que `StockPurchase::totalCost()` existe déjà (`StockPurchase.php:33-36`). De même, le total d’une facture est recalculé à partir des achats (`AccountingController.php:106-110`) alors que `Invoice.total_amount` est prévu pour ça (`Invoice.php:16-20`).
- **Réassignation d’une variable avec un type différent.** `$products` est un `Builder`, puis un `Paginator` (`Admin\ProductController.php:25,49,57`). Même chose pour `$orders` (`Admin\OrderController.php:21,32,39`).
- **`$guarded = []` sur presque tous les modèles.** `Product.php:18`, `Order.php:10`, `Review.php:10`, `Invoice.php:10`, `StockPurchase.php:10`, `Category.php:13`, `Brand.php:13`, `ProductImage.php:11`. Aujourd’hui les contrôleurs passent des tableaux explicites, mais la protection disparaît dès qu’un `store()` fera `Model::create($request->all())`.
- **Aucune autorisation.** Le groupe admin n’a pas de middleware (`routes/web.php:42-44`) et aucune Policy/Gate n’existe dans `app/`. Les actions `ReviewController@approve/unapprove/destroy` sont donc publiques.
- **Nommage FR/EN mélangé.** Les paramètres d’URL sont français (`categorie`, `marque`, `statut`, `tri`, `periode` dans `routes/web.php` et les vues), les variables et méthodes sont majoritairement anglaises (`$q`, `$status`, `$sort`, `@thanks`). Ce n’est pas bloquant, mais c’est une source d’incohérence.
- **Commentaires parfois redondants, parfois absents.** `HomeController.php:18,26,35,44,52` reformule le code ; à l’inverse, la formule de marge (`AccountingController.php:44-46`) et le choix `COALESCE(cost_price, price * 0.6)` (`AccountingController.php:134-136`) mériteraient une explication métier.

### 2.3 Longueur des méthodes (seuil demandé : 25 lignes)

| Fichier | Méthode | Lignes |
|---|---|---:|
| `Admin\DashboardController` | `index` | 159 (`18-176`) |
| `Admin\AccountingController` | `index` | 141 (`20-160`) |
| `Admin\ProductController` | `index` | 59 (`17-75`) |
| `Front\HomeController` | `index` | 52 (`16-67`) |
| `Front\OrderController` | `store` | 52 (`20-71`) |
| `Admin\ReviewController` | `index` | 52 (`17-68`) |
| `Admin\SettingController` | `update` | 47 (`24-70`) |
| `Admin\OrderController` | `index` | 38 (`15-52`) |
| `Admin\DashboardController` | `weeklySeries` | 27 (`232-258`) |
| `Front\ProductController` | `index` | 26 (`16-41`) |

Les autres méthodes sont sous le seuil. `HomeController` et `SettingController` sont longues mais linéaires ; `DashboardController` et `AccountingController` sont les vraies exceptions à traiter.

---

## 3. Remarques par contrôleur

### 3.1 Contrôleurs Front

| Fichier | Méthode | Problème | Gravité | Correction proposée |
|---|---|---|---|---|
| `Front\HomeController.php` | `index` (`16-67`) | 52 lignes, cinq blocs de requêtes successifs. | Basse | Extraire chaque section dans une méthode privée (`categories()`, `topProducts()`, etc.) ou dans des scopes de modèle. |
| `Front\HomeController.php` | `index` (`30,39,47`) | Le même eager-load `['images','brand','category']` est répété trois fois. | Basse | Constante de classe ou scope `withCardRelations()` sur `Product`. |
| `Front\HomeController.php` | `index` (`40`) | Formule de remise en SQL brut dans le contrôleur. | Basse | Déplacer dans un scope `Product::orderByDiscount()` ou un accesseur dédié. |
| `Front\ProductController.php` | `index` (`28-35`) | `whereHas('category')` pour un simple filtre sur une colonne. | Basse | `whereRelation('category', 'slug', $slug)`, plus lisible et plus direct. |
| `Front\ProductController.php` | `index` (`25-38`) | Aucune validation des filtres `category` et `q` ; un tableau dans l’URL peut produire un cast d’array en string. | Basse | Valider avec `in:` / `string|max:...` ou un FormRequest de filtre. |
| `Front\ProductController.php` | `index` (`37`) | `paginate(12)` en dur. | Basse | Constante `PER_PAGE` ou configuration. |
| `Front\ProductController.php` | `index` (`16-41`) | 26 lignes, juste au-dessus du seuil. | Basse | Acceptable ; à surveiller si les filtres augmentent. |
| `Front\OrderController.php` | `store` (`32-47`) | Validation métier dans le contrôleur, avec messages personnalisés. | Haute | Créer `StoreOrderRequest` : `rules()`, `messages()`, `authorize()`. |
| `Front\OrderController.php` | `store` (`49-68`) | Le stock est vérifié hors transaction puis décrémenté sans verrou ; deux commandes simultanées peuvent passer et rendre le stock négatif. | Haute | Dans la transaction : `Product::whereKey($product->id)->lockForUpdate()->first()`, revérifier la quantité, puis décrémenter. |
| `Front\OrderController.php` | `store` (`55`) + `generateOrderNumber` (`89-96`) | Génération par boucle `exists()` puis `create()` : course possible sur la contrainte unique. | Moyenne | Utiliser `Str::ulid()` / `Str::uuid()` comme numéro technique, ou conserver le format lisible en gérant `QueryException` et en réessayant. |
| `Front\OrderController.php` | `store` (`23`) | Règle « formulaire activé » dans le contrôleur. | Basse | Déplacer dans un middleware dédié ou une Policy de formulaire, ou au minimum dans une méthode privée nommée. |
| `Front\OrderController.php` | `store` (`66`) | Statut `'pending'` en chaîne magique. | Moyenne | Enum `OrderStatus` avec `OrderStatus::Pending->value`. |
| `Front\OrderController.php` | `store` (`20-71`) | 52 lignes : validation, contrôle de stock, transaction, création et redirection. | Moyenne | Garder l’action courte après extraction du FormRequest et d’une méthode `createOrder()`. |
| `Front\OrderController.php` | `thanks` (`76-84`) | Une commande est accessible avec son seul numéro, sans session ni limitation. | Basse | Mémoriser l’identifiant de la commande en session après `store()`, puis vérifier en session dans `thanks()`. |
| `Front\ProductController.php` | `show` (`48`) | `abort_unless($product->is_active, 404)` est une règle d’accès dans l’action. | Basse | Utiliser un scope `active()` au moment du binding ou une Policy de visibilité. |

### 3.2 Contrôleurs Admin

| Fichier | Méthode | Problème | Gravité | Correction proposée |
|---|---|---|---|---|
| `Admin\DashboardController.php` | `index` (`18-176`) | 159 lignes ; sélection de période, KPI, graphiques, activité récente et mise en forme dans une seule méthode. | Haute | Découper en méthodes privées ou en une classe de lecture `DashboardMetrics`. Ne pas créer de Repository. |
| `Admin\DashboardController.php` | `index` (`109-119`) | Le graphique « croissance clients » lance une requête par mois (6 requêtes). | Haute | Une seule requête groupée par mois (`selectRaw('strftime(...) as month, count(distinct customer_phone)')` ou équivalent portable), puis mapper les mois manquants à 0. |
| `Admin\DashboardController.php` | `index` (`168-173`) | Les quatre séries (7 jours, 30 jours, 3 mois, 12 mois) sont calculées à chaque chargement, alors qu’une seule est affichée : environ 54 requêtes inutiles. | Haute | Ne calculer que la période sélectionnée, ou exposer un endpoint JSON par période. |
| `Admin\DashboardController.php` | `index` (`79-90`) | Les meilleures ventes sont groupées uniquement par `product_name`, ce qui fusionne deux produits homonymes. | Moyenne | Grouper par `product_sku` (ou `product_id`) et afficher le nom. |
| `Admin\DashboardController.php` | `index` (`92-97`) | La requête « stock faible » inclut les produits à 0, alors que `Product::isLowStock()` (`Product.php:133-137`) et le filtre admin `faible` (`Admin\ProductController.php:44-46`) excluent les ruptures. | Moyenne | Ajouter `where('stock_quantity', '>', 0)` et gérer les ruptures séparément, ou assumer explicitement le libellé « stock faible ou rupture ». |
| `Admin\DashboardController.php` | `index` (`60-62`, `99-107`) + vue `admin/index.blade.php:94,236` | Le KPI « Nouveaux clients » compte en réalité tous les clients distincts de la période ; `$newCustomers` compte les clients n’ayant jamais repassé commande, pas les nouveaux de la période. | Moyenne | Soit renommer en « Clients actifs » / « Clients occasionnels », soit calculer les clients dont la première commande tombe dans la période. |
| `Admin\DashboardController.php` | `index` (`121-145`) | La mise en forme monétaire est faite dans le contrôleur, alors que la vue refait la même closure (`admin/index.blade.php:7-9`) et que `Product::formatPrice()` existe. | Moyenne | Retourner des valeurs numériques et formater dans la vue, ou centraliser dans un helper unique. |
| `Admin\DashboardController.php` | `ordersBetween` (`181-186`) | Aucun type de retour ; `['cancelled','returned']` répété. | Moyenne | Typer `Builder` et remplacer la liste par `Order::revenue()` / un enum. |
| `Admin\DashboardController.php` | `index` (`24,29,34,39`) | La clé `key` du tableau `$ranges` n’est jamais utilisée. | Basse | Supprimer cette clé morte. |
| `Admin\DashboardController.php` | `currencySymbol` (`279`) | Utilisation du FQCN `\App\Models\Setting` alors que le reste du fichier importe les classes. | Basse | Ajouter `use App\Models\Setting;`. |
| `Admin\DashboardController.php` | `dailySeries`, `weeklySeries`, `monthlySeries` (`214-275`) | Trois méthodes qui répètent la même structure et multiplient les requêtes. | Moyenne | Les unifier derrière une spécification de période et des agrégats SQL groupés. |
| `Admin\AccountingController.php` | `index` (`20-160`) | 141 lignes ; période, entrées, sorties, bilan, fournisseurs, marges et stock dans une seule méthode. | Haute | Extraire des méthodes privées ou une classe de lecture `AccountingReport` ; garder l’action comme orchestrateur. |
| `Admin\AccountingController.php` | `index` (`48-63`) | Deux requêtes par mois pour la série : 24 requêtes sur 12 mois. | Haute | Grouper par mois en SQL, puis compléter les mois sans mouvement côté PHP. |
| `Admin\AccountingController.php` | `index` (`41,61,89,108`) | La formule `purchase_price * quantity` est écrite quatre fois. | Moyenne | Utiliser `StockPurchase::totalCost()` (`StockPurchase.php:33-36`) ou un scope `sumCost()`. |
| `Admin\AccountingController.php` | `index` (`98-120`) | Les dépenses sont filtrées sur `purchase_date` (`38-41`), mais les fournisseurs sur `invoice_date` (`98-99`) : les deux totaux peuvent diverger. Les achats sans facture sont dans les dépenses mais absents des fournisseurs. | Moyenne | Choisir une seule date de référence pour le rapport, ou afficher explicitement les achats directs dans une ligne « Sans fournisseur ». |
| `Admin\AccountingController.php` | `index` (`106-110`) | Le total fournisseur est recalculé ligne par ligne au lieu d’utiliser `Invoice.total_amount` (`Invoice.php:16-20`). | Moyenne | Utiliser `total_amount`, ou supprimer cette colonne si le calcul fait foi. |
| `Admin\AccountingController.php` | `index` (`134-136`) | `COALESCE(cost_price, price * 0.6)` : le coefficient `0.6` est une règle métier magique dans une requête. | Moyenne | Constante ou méthode `Product::estimatedCost()`, et libellé explicite dans le rapport. |
| `Admin\AccountingController.php` | `index` (`54`) | `Carbon::parse($month)` alors que `$month` est déjà un objet Carbon. | Basse | `$month->locale('fr')->translatedFormat('M Y')`. |
| `Admin\AccountingController.php` | `index` (`22-26`, `138-142`) | Les libellés de période sont définis une deuxième fois dans un `match` en fin de méthode. | Basse | Mettre le libellé dans le tableau `$periods` pour une seule source de vérité. |
| `Admin\ProductController.php` | `index` (`25,49,57`) | `$products` passe de `Builder` à `Paginator` par réassignation. | Moyenne | Utiliser `$query` pour le builder, puis `$products = $query->paginate(...)`. |
| `Admin\ProductController.php` | `index` (`59-67`) | Quatre `count()` séparés pour total, actifs, stock faible, rupture. | Moyenne | Une requête avec `selectRaw('count(*) as total, sum(is_active = 1) as active, ...')` ou deux requêtes maximum. |
| `Admin\ProductController.php` | `index` (`27`) | `withSum('orders as sales_count', 'quantity')` compte aussi les commandes annulées et retournées, contrairement au chiffre d’affaires du dashboard. | Moyenne | Contraindre la relation ou le `withSum` aux statuts valorisés (`Order::revenue()`). |
| `Admin\ProductController.php` | `index` (`34-41`) | `whereHas` pour filtrer par slug de catégorie ou de marque. | Basse | `whereRelation('category', 'slug', $category)` et idem pour la marque. |
| `Admin\ProductController.php` | `index` (`19-23`) | `categorie`, `marque`, `statut` et `tri` ne sont pas validés. | Basse | Règles `in:` sur les statuts et tris autorisés. |
| `Admin\ProductController.php` | `index` (`17-75`) | 59 lignes ; contrôleur de lecture uniquement, sans `create/store/edit/update/destroy`. | Basse | Acceptable si le périmètre est l’index ; sinon compléter le resource de façon standard. |
| `Admin\CategoryController.php` | `index` (`26`) | `categorized` compte les produits avec `category_id`, mais cette colonne est non nullable (`2026_12_01_225232_create_products_table.php:17`) : le ratio est donc toujours 100 %. | Moyenne | Supprimer ce KPI ou le remplacer par un vrai indicateur (catégories sans produit, par exemple). |
| `Admin\CategoryController.php` | `index` (`23-28`) | Trois requêtes de statistiques, dont deux redondantes. | Basse | Réutiliser la collection `$categories` et une seule requête `Product::count()`. |
| `Admin\BrandController.php` | `index` (`29-33`) | Pour obtenir le total de produits, tout le catalogue de marques est chargé (`withCount(...)->get()->sum(...)`), en plus de deux autres `count()`. | Moyenne | `Product::query()->whereNotNull('brand_id')->count()` ou une seule requête agrégée. |
| `Admin\BrandController.php` | `index` (`20-27`) | `q` et `statut` ne sont pas validés. | Basse | Règles `string|max:...` et `in:actives,masquees`. |
| `Admin\OrderController.php` | `index` (`41-49`) | Sept `count()` successifs pour les statuts. | Haute | Une requête `selectRaw('status, count(*) as total')->groupBy('status')`, puis compléter les statuts absents à 0. |
| `Admin\OrderController.php` | `index` (`21,32,39`) | `$orders` passe de `Builder` à `Paginator` par réassignation. | Moyenne | Utiliser `$query` puis `$orders = $query->paginate(15)`. |
| `Admin\OrderController.php` | `index` (`30`) | `$status` est passé directement à `where('status', $status)`. | Basse | Valider avec `in:` les six statuts de l’enum. |
| `Admin\OrderController.php` | `index` (`15-52`) | 38 lignes et seulement `index` ; pas d’action de mise à jour du statut. | Basse | À compléter si le back-office doit gérer les commandes ; sinon documenter le périmètre lecture seule. |
| `Admin\ReviewController.php` | `index` (`40-62`) | Cinq requêtes de statistiques : total, moyenne, répartition, en attente, ce mois. | Moyenne | Regrouper les compteurs dans une ou deux requêtes agrégées. |
| `Admin\ReviewController.php` | `approve`, `unapprove`, `destroy` (`70-89`) | Aucune autorisation ni Policy sur des actions de modération et de suppression. | Haute | Ajouter `->middleware('auth')` sur le groupe admin et une Policy `ReviewPolicy` (ou un Gate `moderate-reviews`). |
| `Admin\ReviewController.php` | `index` (`17-68`) | 52 lignes mêlant filtres, pagination, distribution et statistiques. | Moyenne | Extraire les statistiques dans des méthodes privées ou un petit `ReviewStats`. |
| `Admin\ReviewController.php` | `index` (`33-35`) | `statut` et `note` ne sont pas validés. | Basse | `in:en_attente,publies` et `integer|between:1,5`. |
| `Admin\SettingController.php` | `update` (`26-59`) | 33 champs validés en ligne dans le contrôleur. | Haute | Créer `UpdateSettingsRequest` avec toutes les règles et messages. |
| `Admin\SettingController.php` | `update` (`46-48`) | `facebook_url`, `instagram_url`, `tiktok_url` et `banner_button_link` sont validés comme de simples chaînes, pas comme des URLs. | Basse | `url` ou `nullable|url` selon le besoin ; garder `string` uniquement pour les chemins relatifs. |
| `Admin\SettingController.php` | `update` (`64-65`) | `Setting::query()->first() ?? new Setting` duplique la logique de `Setting::current()` et de `firstOrNew()`. | Basse | `Setting::query()->firstOrNew([])` ou `Setting::current()` puis `save()` avec invalidation du cache. |
| `Admin\SettingController.php` | `index` (`16-19`) | La vue dépend implicitement du composer global `$settings`. | Basse | Acceptable, mais à documenter dans le provider ou à passer explicitement à la vue. |

### 3.3 Transversal : routes, modèles, provider

| Fichier | Élément | Problème | Gravité | Correction proposée |
|---|---|---|---|---|
| `routes/web.php` | groupe admin (`42-44`) | Toutes les routes admin sont publiques ; le `TODO` confirme que le middleware `auth` est désactivé. | Haute | Ajouter `->middleware('auth')` dès la disponibilité de l’écran de connexion, puis une Policy/Gate `admin`. |
| `routes/web.php` | `POST /commande/{product:slug}` (`35`) | Aucun `throttle` sur la création publique de commande. | Moyenne | `->middleware('throttle:5,1')` ou une limitation adaptée. |
| `App\Models\Product.php`, `Order.php`, `Review.php`, `Invoice.php`, `StockPurchase.php` | `$guarded = []` | Tous les champs sont mass-assignables (`Product.php:18`, `Order.php:10`, `Review.php:10`, `Invoice.php:10`, `StockPurchase.php:10`). | Moyenne | Passer à `$fillable` pour les modèles métier ; garder `$guarded = []` uniquement pour `Setting`, avec un tableau validé explicitement. |
| `App\Models\Order.php` | modèle complet (`8-29`) | Aucun scope ni constante pour les statuts valorisés, alors que la règle « hors annulée/retournée » est répétée dans deux contrôleurs. | Moyenne | Enum `OrderStatus` + scope `Order::revenue()` et `Order::pending()`. |
| `App\Models\Review.php` | modèle complet (`8-32`) | Aucun scope `approved()` / `pending()`, alors que le filtre est répété dans `ReviewController.php:33-34,60` et `AppServiceProvider.php:35`. | Basse | Ajouter `scopeApproved()` et `scopePending()`. |
| `App\Models\StockPurchase.php` | `totalCost()` (`33-36`) | La méthode existe mais n’est jamais utilisée ; le calcul est refait dans `AccountingController`. | Moyenne | Réutiliser `totalCost()` ou un scope d’agrégation. |
| `app/Providers/AppServiceProvider.php` | composer admin (`32-37`) | Deux `count()` sont exécutés à chaque rendu du layout admin. | Basse | Acceptable à cette échelle ; envisager un cache court ou un partage paresseux si la charge augmente. |
| `routes/web.php` | noms et paramètres (`27-61`) | Noms de routes en anglais (`products.index`, `order.thanks`, `reviews.approve`) et segments d’URL en français (`/produits`, `/commande`, `/avis`). | Basse | Choisir une convention et la documenter ; l’important est de ne pas mélanger à l’intérieur d’un même flux. |

---

## 4. Règles de travail à adopter

1. **Un contrôleur orchestre, il ne calcule pas.** Une action publique reste sous 25-30 lignes. Les calculs de `DashboardController@index` et `AccountingController@index` doivent sortir dans des méthodes privées ou une classe de lecture dédiée. Pas de Repository ni de DDD pour ce projet.
2. **Toute écriture passe par un FormRequest.** `StoreOrderRequest` et `UpdateSettingsRequest` sont les deux premiers à créer ; les règles, messages et `authorize()` y vivent, pas dans l’action.
3. **Les statuts deviennent un enum.** Créer `OrderStatus` (`Pending`, `Confirmed`, `Shipped`, `Delivered`, `Cancelled`, `Returned`) avec `label()`, `badge()` et `isRevenue()`, puis remplacer les tableaux `['cancelled', 'returned']` et les `'pending'`.
4. **Une statistique = une requête groupée.** Pour les compteurs de statuts, utiliser `selectRaw('status, count(*) as total')->groupBy('status')` et compléter les absents en PHP, au lieu de 4 à 7 `count()`.
5. **Les séries temporelles se calculent en SQL, pas en boucle PHP.** Une requête groupée par jour/mois, puis un mapping des périodes vides à zéro. Ne jamais calculer les quatre périodes du dashboard si une seule est affichée.
6. **Centraliser les formules métier dans les modèles.** `StockPurchase::totalCost()`, `Invoice.total_amount`, `Product::estimatedCost()` et `Order::revenue()` doivent être les seules sources de vérité. Aucun `purchase_price * quantity` dans un contrôleur.
7. **Ne jamais réassigner une variable avec un autre type.** Utiliser `$query` pour le `Builder`, puis `$products = $query->paginate(...)`, `$orders = $query->paginate(...)`.
8. **Utiliser `whereRelation()` pour les filtres simples.** `whereHas('category', fn ($q) => $q->where('slug', $slug))` devient `whereRelation('category', 'slug', $slug)`.
9. **Protéger l’administration et les écritures publiques.** `auth` + Policy sur le groupe admin ; `throttle` sur `POST /commande` ; `lockForUpdate()` et re-vérification du stock dans la transaction de commande.
10. **Conventions et robustesse.** Retourner un type sur chaque méthode (y compris `ordersBetween(): Builder`), valider les filtres GET avec des listes `in:`, utiliser `$fillable` plutôt que `$guarded = []` sur les modèles métier, et garder les messages flash au format `back()->with('success', ...)`.

---

## 5. Plan d’action

Classement par impact décroissant. Les deux premiers points sont à traiter avant toute mise en production.

1. **Sécuriser l’administration.** Ajouter `->middleware('auth')` au groupe `admin` (`routes/web.php:44`), créer une Policy/Gate admin et l’appliquer aux actions de `ReviewController` (`70-89`). Aujourd’hui n’importe qui peut publier, dépublier ou supprimer un avis.
2. **Fiabiliser la commande publique.** Extraire `StoreOrderRequest`, verrouiller le produit dans la transaction et re-vérifier le stock (`Front\OrderController.php:32-68`), remplacer la boucle `generateOrderNumber()` par un identifiant sans collision (`89-96`), et ajouter un `throttle` sur la route (`routes/web.php:35`).
3. **Découper et alléger les rapports.** Sortir les calculs de `DashboardController@index` (159 lignes) et `AccountingController@index` (141 lignes) ; surtout, supprimer les requêtes par mois (`DashboardController.php:109-119`, `168-173` ; `AccountingController.php:48-63`) au profit d’agrégats SQL. C’est le gain de performance le plus visible.
4. **Créer les deux FormRequests.** `StoreOrderRequest` et `UpdateSettingsRequest`, avec les messages actuels déplacés tels quels. Cela allège immédiatement `Front\OrderController@store` et `Admin\SettingController@update`.
5. **Unifier les statistiques et les statuts.** Enum `OrderStatus`, scopes `Order::revenue()` / `Review::approved()`, puis remplacer les 7 `count()` de `Admin\OrderController.php:41-49`, les 5 de `Admin\ReviewController.php:40-62` et les 4 de `Admin\ProductController.php:59-67` par des requêtes groupées.

### Points vérifiés sans problème

- **Pagination** : `withQueryString()` est présent partout où il faut.
- **N+1** : aucun cas détecté dans les vues admin ou front ; les relations utilisées sont préchargées.
- **Soft deletes** : `Product` utilise bien `SoftDeletes` (`Product.php:16`) et les requêtes Eloquent (y compris `Product::query()->sum(...)`) respectent le scope global. Aucun oubli détecté dans les statistiques ou les requêtes brutes.
- **Injection SQL** : aucun paramètre utilisateur interpolé dans les `DB::raw` ou `orderByRaw`.
- **CSRF** : présent sur tous les formulaires d’écriture.
- **API Resources** : non nécessaires ici ; les vues Blade consomment directement les modèles. Ne pas en ajouter pour la forme.
