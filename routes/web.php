<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\PanierController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\FinancementController;
use App\Http\Controllers\MarketplaceController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Page d'accueil
Route::get('/', function () {
    return view('welcome');
});

// ========================================
// AUTHENTIFICATION
// ========================================
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store']);

// ========================================
// ROUTES ADMIN
// ========================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/role', [AdminController::class, 'updateRole'])->name('users.update-role');
    Route::patch('/users/{user}/verify-email', [AdminController::class, 'verifyEmail'])->name('users.verify-email');
    Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::delete('/users/{user}', [AdminController::class, 'destroy'])->name('users.destroy');
});

// ========================================
// PROFIL (tous les utilisateurs connectés)
// ========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/mon-profil', [ProfileController::class, 'show'])->name('profile.show');
});

// ========================================
// ROUTES ACHETEUR
// (le catalogue n'est PLUS ici : il est public, voir plus bas)
// ========================================
Route::middleware(['auth', 'role:acheteur'])->group(function () {
    Route::get('/dashboard-acheteur', [DashboardController::class, 'acheteur'])->name('dashboard.acheteur');
});

// ========================================
// ROUTES PRODUCTEUR
// ========================================
Route::middleware(['auth', 'role:producteur'])->group(function () {
    // Dashboard
    Route::get('/dashboard-producteur', [DashboardController::class, 'producteur'])->name('dashboard.producteur');

    // Mes produits
    Route::get('/mes-produits', [ProduitController::class, 'indexView'])->name('mes.produits');

    // Produits CRUD
    Route::get('/produits', [ProduitController::class, 'index'])->name('produits.index');
    Route::get('/produits/create', [ProduitController::class, 'create'])->name('produits.create');
    Route::post('/produits', [ProduitController::class, 'store'])->name('produits.store');
    Route::get('/produits/{produit}', [ProduitController::class, 'show'])->name('produits.show');
    Route::get('/produits/{produit}/edit', [ProduitController::class, 'edit'])->name('produits.edit');
    Route::put('/produits/{produit}', [ProduitController::class, 'update'])->name('produits.update');
    Route::delete('/produits/{produit}', [ProduitController::class, 'destroy'])->name('produits.destroy');

    // API stats produits
    Route::get('/api/produits-stats', [ProduitController::class, 'getStats'])->name('produits.stats');
});

// ========================================
// CATALOGUE PUBLIC
// ========================================
Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('/catalogue/produit/{id}', [CatalogueController::class, 'show'])->name('catalogue.show');

// API Catalogue
Route::prefix('api/catalogue')->group(function () {
    Route::get('/search', [CatalogueController::class, 'search'])->name('api.catalogue.search');
    Route::get('/filter', [CatalogueController::class, 'filter'])->name('api.catalogue.filter');
});

// ========================================
// MARKETPLACE PUBLIC
// ========================================
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/marketplace/produit/{id}', [MarketplaceController::class, 'show'])->name('marketplace.show');

// ========================================
// PANIER (session)
// ========================================
Route::prefix('panier')->name('panier.')->group(function () {
    Route::get('/', [PanierController::class, 'index'])->name('index');
    Route::get('/get', [PanierController::class, 'afficher'])->name('get');
    Route::get('/recapitulatif', [PanierController::class, 'afficher'])->name('recapitulatif');

    Route::post('/ajouter/{id}', [PanierController::class, 'ajouter'])->name('ajouter');
    Route::put('/mettre-a-jour/{id}', [PanierController::class, 'mettreAJour'])->name('mettre-a-jour');
    Route::delete('/supprimer/{id}', [PanierController::class, 'supprimer'])->name('supprimer');
    Route::post('/vider', [PanierController::class, 'vider'])->name('vider');
    Route::post('/synchroniser', [PanierController::class, 'synchroniser'])->name('synchroniser');

    // Passage en caisse : connexion obligatoire
    Route::post('/checkout', [PanierController::class, 'checkout'])
        ->middleware('auth')
        ->name('checkout');
});

// ========================================
// COMMANDES
// ========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/commandes', [CommandeController::class, 'index'])->name('commandes.index');

    // Routes spécifiques (AVANT les routes dynamiques)
    Route::get('/commandes/nouvelle', [CommandeController::class, 'showOrderForm'])->name('commandes.nouvelle');
    Route::get('/commandes/historique', [CommandeController::class, 'showUserOrders'])->name('commandes.history');
    Route::post('/commandes/traiter', [CommandeController::class, 'processOrder'])->name('commandes.traiter');

    // Routes dynamiques (EN DERNIER)
    Route::get('/commandes/{commande}/confirmation', [CommandeController::class, 'showOrderConfirmation'])->name('commandes.confirmation');
    Route::get('/commandes/{commande}', [CommandeController::class, 'showOrderDetails'])->name('commandes.show');
});

// ========================================
// PAIEMENT (PayTech)
// ========================================
Route::middleware(['auth'])->group(function () {
    // GET : checkout() fait un redirect, et un redirect est toujours un GET
    Route::post('/paiement/paytech/process', [PaiementController::class, 'process'])->name('paiement.paytech.process');
    Route::get('/paiement/checkout', [PaiementController::class, 'showCheckout'])->name('paiement.checkout');
    Route::get('/paiement/paytech/process', fn () => redirect()->route('paiement.checkout'));
});

// Pages de retour PayTech
Route::get('/paiement/success', [PaiementController::class, 'success'])->name('paiement.success');
Route::get('/paiement/cancel', [PaiementController::class, 'cancel'])->name('paiement.cancel');

// Webhook (IPN) PayTech : public, à exclure du CSRF
Route::post('/webhook/paytech', [PaiementController::class, 'callback'])->name('paiement.callback');

// ========================================
// STATISTIQUES
// ========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/statistics', [DashboardController::class, 'statistics'])->name('statistics');
    Route::get('/api/advanced-stats', [DashboardController::class, 'getAdvancedStats'])->name('api.advanced-stats');
});

// ========================================
// FINANCEMENT
// ========================================

// Accueil : producteurs et acheteurs uniquement (pas les admins)
Route::middleware(['auth', 'role:producteur,acheteur'])->group(function () {
    Route::get('/financement', [FinancementController::class, 'index'])->name('financement.index');
});

Route::middleware(['auth'])->group(function () {
    // IMPORTANT : les routes fixes AVANT /financement/{id}
    Route::get('/financement/demande', [FinancementController::class, 'demande'])->name('financement.demande');
    Route::get('/financement/historique', [FinancementController::class, 'historique'])->name('financement.historique');
    Route::get('/financement/creer', [FinancementController::class, 'create'])->name('financement.create');
    Route::post('/financement', [FinancementController::class, 'store'])->name('financement.store');

    // Routes avec {id}
    Route::get('/financement/{id}', [FinancementController::class, 'show'])->name('financement.show');
    Route::post('/financement/{id}/annuler', [FinancementController::class, 'annuler'])->name('financement.annuler');

    /*
    | À DÉCOMMENTER seulement quand la méthode existe dans FinancementController
    | (elles n'existent pas encore : la page donnerait une erreur 500).
    |
    | Route::get('/financement/suivi', [FinancementController::class, 'suivi'])->name('financement.suivi');   // à placer AVANT /financement/{id}
    | Route::get('/financement/{id}/edit', [FinancementController::class, 'edit'])->name('financement.edit');
    | Route::delete('/financement/{id}', [FinancementController::class, 'destroy'])->name('financement.destroy');
    | Route::get('/financement/{id}/contrat', [FinancementController::class, 'contrat'])->name('financement.contrat');
    | Route::get('/financement/{id}/echeancier', [FinancementController::class, 'echeancier'])->name('financement.echeancier');
    | Route::get('/financement/{id}/imprimer', [FinancementController::class, 'imprimer'])->name('financement.imprimer');
    */
});