<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Produit;
use App\Services\PayTechService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaiementController extends Controller
{
    protected $paytech;

    public function __construct(PayTechService $paytech)
    {
        $this->paytech = $paytech;
    }

    /**
     * Page de récapitulatif avant paiement (panier en session)
     */
    public function showCheckout()
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Veuillez vous connecter pour finaliser votre commande.');
        }

        $panier = session('panier', []);

        if (empty($panier)) {
            return redirect()->route('catalogue.index')->with('error', 'Votre panier est vide');
        }

        $total = 0;
        foreach ($panier as $item) {
            $total += $item['prix'] * $item['quantite'];
        }

        $user = Auth::user();

        return view('paiement.checkout', compact('panier', 'total', 'user'));
    }

    /**
     * Crée la commande "en attente" puis redirige vers PayTech (POST)
     */
    public function process(Request $request)
    {
        $user     = Auth::user();
        $panier   = session('panier', []);
        $commande = null;

        if (empty($panier)) {
            return redirect()->route('catalogue.index')->with('error', 'Votre panier est vide');
        }

        try {
            // 1. Commande "en attente", avec les prix de la BASE (jamais ceux du navigateur)
            $commande = DB::transaction(function () use ($panier, $user) {
                $total  = 0;
                $nb     = 0;
                $lignes = [];

                foreach ($panier as $item) {
                    $p = Produit::lockForUpdate()->findOrFail($item['id']);

                    if ($item['quantite'] > $p->quantite) {
                        throw new \Exception("Stock insuffisant pour {$p->nom}");
                    }

                    $sous   = $p->prix * $item['quantite'];
                    $total += $sous;
                    $nb    += $item['quantite'];
                    $lignes[] = [$p, $item['quantite'], $sous];
                }

                $commande = Commande::create([
                    'user_id'         => $user->id,
                    'numero_commande' => 'CMD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                    'statut'          => Commande::STATUT_EN_ATTENTE,
                    'statut_paiement' => Commande::STATUT_PAIEMENT_EN_ATTENTE,
                    'total'           => $total,
                    'nombre_articles' => $nb,
                    'date_commande'   => now(),
                ]);

                foreach ($lignes as [$p, $qte, $sous]) {
                    CommandeItem::create([
                        'commande_id'   => $commande->id,
                        'produit_id'    => $p->id,
                        'quantite'      => $qte,
                        'prix_unitaire' => $p->prix,
                        'sous_total'    => $sous,
                    ]);
                }

                return $commande;
            });

            Log::info('🚀 Commande créée, appel PayTech', [
                'commande_id' => $commande->id,
                'total'       => $commande->total,
            ]);

            // 2. Initier le paiement avec le VRAI commande_id
            $response = $this->paytech->initiatePayment([
                'item_name'   => 'Commande ' . $commande->numero_commande,
                'amount'      => (int) round($commande->total),
                'reference'   => $commande->numero_commande,
                'description' => 'Commande en ligne FUBAD',
                'commande_id' => $commande->id,
                'user_id'     => $user->id,
                'panier'      => [],   // inutile : le webhook relit la commande en base
            ]);

            if (($response['success'] ?? 0) == 1 && !empty($response['redirect_url'])) {
                return redirect()->away($response['redirect_url']);
            }

            Log::error('❌ Réponse PayTech brute', ['response' => $response]);
            
            throw new \Exception('Erreur PayTech : ' . ($response['error'] ?? 'réponse invalide'));

        } catch (\Throwable $e) {
            Log::error('❌ PayTech process : ' . $e->getMessage());

            if ($commande) {
                $commande->update(['statut' => Commande::STATUT_ANNULEE]);   // paiement jamais démarré
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Page succès (retour du client depuis PayTech)
     */
    public function success(Request $request)
    {
        Log::info('✅ Retour PayTech - page success', $request->all());

        session()->forget('panier');

        return view('paiement.success', [
            'reference'      => $request->get('ref_command', 'N/A'),
            'message'        => 'Votre paiement a été traité avec succès !',
            'transaction_id' => $request->get('transaction_id', ''),
            'amount'         => $request->get('item_price', ''),
        ]);
    }

    /**
     * Page annulation (le client a quitté PayTech)
     */
    public function cancel(Request $request)
    {
        Log::info('❌ Retour PayTech - page cancel', $request->all());

        $ref = $request->get('ref_command');

        if ($ref && Auth::check()) {
            Commande::where('numero_commande', $ref)
                ->where('user_id', Auth::id())
                ->where('statut', Commande::STATUT_EN_ATTENTE)
                ->update(['statut' => Commande::STATUT_ANNULEE]);
        }

        return view('paiement.cancel', [
            'message'   => 'Vous avez annulé le paiement.',
            'reference' => $ref ?? 'N/A',
        ]);
    }

    /**
     * Webhook (IPN) appelé par PayTech : POST /webhook/paytech
     */
    public function callback(Request $request)
    {
        Log::info('📥 Webhook PayTech reçu', $request->all());

        // 1. Le webhook vient-il bien de PayTech ?
        if (!$this->ipnAuthentique($request)) {
            return response()->json(['status' => 'error', 'message' => 'Non autorisé'], 403);
        }

        // 2. Retrouver la commande créée avant le paiement
        $raw    = $request->get('custom_field', '{}');
        $custom = json_decode($raw, true) ?? json_decode(base64_decode($raw), true) ?? [];

        $commande = Commande::find($custom['commande_id'] ?? 0);
        if (!$commande) {
            Log::error('❌ Commande introuvable dans le webhook', ['custom_field' => $raw]);
            return response()->json(['status' => 'error', 'message' => 'Commande introuvable'], 404);
        }

        // 3. Paiement réussi ? (vérifiez les vraies clés dans le log ci-dessus)
        $event   = $request->get('type_event') ?? $request->get('payment_status') ?? $request->get('status') ?? '';
        $success = in_array($event, ['sale_complete', 'completed', 'success'], true);

        if ($success) {
            DB::transaction(function () use ($commande, $request) {
                $c = Commande::with('items.produit')->lockForUpdate()->find($commande->id);

                if ($c->statut_paiement === Commande::STATUT_PAIEMENT_PAYE) {
                    return;   // PayTech peut rappeler l'IPN : on ne traite qu'une fois
                }

                $moyen = strtolower((string) $request->get('payment_method', ''));

                $c->update([
                    'statut'          => Commande::STATUT_CONFIRMEE,
                    'statut_paiement' => Commande::STATUT_PAIEMENT_PAYE,
                    'mode_paiement'   => str_contains($moyen, 'carte') ? 'carte_bancaire' : 'mobile_money',
                    'notes_admin'     => 'PayTech ref: ' . $request->get('ref_command', 'N/A'),
                ]);

                foreach ($c->items as $item) {
                    $item->produit->decrement('quantite', $item->quantite);
                }
            });

            Log::info("✅ Commande #{$commande->id} payée");
        } elseif ($commande->statut_paiement !== Commande::STATUT_PAIEMENT_PAYE) {
            $commande->update(['statut' => Commande::STATUT_ANNULEE]);
            Log::warning("⚠️ Commande #{$commande->id} annulée (paiement non abouti)");
        }

        return response()->json(['status' => 'success', 'message' => 'Webhook traité']);
    }

    /**
     * PayTech envoie le SHA256 de vos clés API : on le compare aux vôtres.
     */
    private function ipnAuthentique(Request $request): bool
    {
        // ⚠️ Adaptez ces deux lignes à la façon dont PayTechService lit vos clés
        $key    = config('services.paytech.api_key', env('PAYTECH_API_KEY'));
        $secret = config('services.paytech.api_secret', env('PAYTECH_API_SECRET'));

        if (!$key || !$secret) {
            Log::error('❌ Clés PayTech non configurées : impossible de vérifier l\'IPN');
            return false;
        }

        $ok = hash_equals(hash('sha256', $key), (string) $request->get('api_key_sha256'))
           && hash_equals(hash('sha256', $secret), (string) $request->get('api_secret_sha256'));

        if (!$ok) {
            Log::warning('❌ Signature IPN PayTech invalide');
        }

        return $ok;
    }
}