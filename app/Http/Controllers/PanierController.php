<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Produit;

class PanierController extends Controller
{
    /**
     * Page du panier (GET /panier)
     */
    public function index()
    {
        $panier = session()->get('panier', []);

        return view('panier.index', [
            'panier' => $panier,
            'total' => $this->calculerTotal($panier),
            'nombreArticles' => $this->compterArticles($panier),
        ]);
    }

    /**
     * Contenu du panier en JSON (GET /panier/get et /panier/recapitulatif)
     */
    public function afficher()
    {
        $panier = session()->get('panier', []);

        return response()->json([
            'success' => true,
            'panier' => $panier,
            'total' => $this->calculerTotal($panier),
            'nombre_articles' => $this->compterArticles($panier),
        ]);
    }

    /**
     * Ajouter un produit (POST /panier/ajouter/{id}, corps : quantite)
     */
    public function ajouter(Request $request, $id)
    {
        $request->validate([
            'quantite' => 'required|integer|min:1',
        ]);

        try {
            $quantite = (int) $request->quantite;
            $produit = Produit::findOrFail($id);

            if ($produit->quantite < $quantite) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuffisant. Seulement ' . $produit->quantite . ' unité(s) disponible(s).',
                ], 400);
            }

            $panier = session()->get('panier', []);

            if (isset($panier[$produit->id])) {
                $nouvelleQuantite = $panier[$produit->id]['quantite'] + $quantite;

                if ($nouvelleQuantite > $produit->quantite) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock insuffisant pour cette quantité totale.',
                    ], 400);
                }

                $panier[$produit->id]['quantite'] = $nouvelleQuantite;
            } else {
                $panier[$produit->id] = [
                    'id' => $produit->id,
                    'nom' => $produit->nom,
                    'prix' => $produit->prix,
                    'quantite' => $quantite,
                    'image' => $produit->image_url,
                    'stock_disponible' => $produit->quantite,
                ];
            }

            session()->put('panier', $panier);

            return response()->json([
                'success' => true,
                'message' => $produit->nom . ' ajouté au panier',
                'panier' => $panier,
                'total' => $this->calculerTotal($panier),
                'nombre_articles' => $this->compterArticles($panier),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur ajout panier: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'ajout au panier',
            ], 500);
        }
    }

    /**
     * Modifier une quantité (PUT /panier/mettre-a-jour/{id}, corps : quantite)
     */
    public function mettreAJour(Request $request, $id)
    {
        $request->validate([
            'quantite' => 'required|integer|min:0',
        ]);

        try {
            $quantite = (int) $request->quantite;
            $panier = session()->get('panier', []);

            if (!isset($panier[$id])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produit non trouvé dans le panier',
                ], 404);
            }

            if ($quantite === 0) {
                unset($panier[$id]);
            } else {
                $produit = Produit::findOrFail($id);

                if ($quantite > $produit->quantite) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock insuffisant',
                    ], 400);
                }

                $panier[$id]['quantite'] = $quantite;
            }

            session()->put('panier', $panier);

            return response()->json([
                'success' => true,
                'message' => 'Panier mis à jour',
                'panier' => $panier,
                'total' => $this->calculerTotal($panier),
                'nombre_articles' => $this->compterArticles($panier),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour panier: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour',
            ], 500);
        }
    }

    /**
     * Supprimer un produit (DELETE /panier/supprimer/{id})
     */
    public function supprimer($id)
    {
        $panier = session()->get('panier', []);
        unset($panier[$id]);
        session()->put('panier', $panier);

        return response()->json([
            'success' => true,
            'message' => 'Produit retiré du panier',
            'panier' => $panier,
            'total' => $this->calculerTotal($panier),
            'nombre_articles' => $this->compterArticles($panier),
        ]);
    }

    /**
     * Vider le panier (POST /panier/vider)
     */
    public function vider()
    {
        session()->forget('panier');

        return response()->json([
            'success' => true,
            'message' => 'Panier vidé',
            'panier' => [],
            'total' => 0,
            'nombre_articles' => 0,
        ]);
    }

    /**
     * Synchroniser le localStorage avec la session (POST /panier/synchroniser)
     * Le navigateur envoie seulement id + quantity ; nom, prix et stock sont relus en base.
     */
    public function synchroniser(Request $request)
    {
        $data = $request->validate([
            'panier' => 'required|array',
            'panier.*.id' => 'required|integer|exists:produits,id',
            'panier.*.quantity' => 'required|integer|min:1',
        ]);

        $panier = [];

        foreach ($data['panier'] as $ligne) {
            $produit = Produit::find($ligne['id']);
            $dejaLa = $panier[$produit->id]['quantite'] ?? 0;
            $qte = min($dejaLa + (int) $ligne['quantity'], $produit->quantite);

            if ($qte < 1) {
                continue;
            }

            $panier[$produit->id] = [
                'id' => $produit->id,
                'nom' => $produit->nom,
                'prix' => $produit->prix,
                'quantite' => $qte,
                'image' => $produit->image_url,
                'stock_disponible' => $produit->quantite,
            ];
        }

        session()->put('panier', $panier);

        return response()->json([
            'success' => true,
            'message' => 'Panier synchronisé',
            'panier' => $panier,
            'total' => $this->calculerTotal($panier),
            'nombre_articles' => $this->compterArticles($panier),
        ]);
    }

    /**
     * Passage en caisse (POST /panier/checkout)
     * Vérifie la connexion et le panier, puis affiche la page de paiement.
     * La commande est créée une seule fois, par PaiementController::process.
     */
    public function checkout(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Veuillez vous connecter pour passer commande.');
        }

        if (empty(session()->get('panier', []))) {
            return redirect()->route('catalogue.index')->with('error', 'Votre panier est vide.');
        }

        return redirect()->route('paiement.checkout');
    }

    /* ---------- Utilitaires ---------- */

    private function calculerTotal($panier)
    {
        $total = 0;
        foreach ($panier as $item) {
            $total += $item['prix'] * $item['quantite'];
        }
        return $total;
    }

    private function compterArticles($panier)
    {
        $count = 0;
        foreach ($panier as $item) {
            $count += $item['quantite'];
        }
        return $count;
    }
}