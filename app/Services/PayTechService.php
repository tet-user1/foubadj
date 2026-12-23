<?php
// app/Services/PayTechService.php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayTechService
{
    private $apiKey;
    private $secretKey;
    private $baseUrl;

    public function __construct()
    {
        // Pas de valeur par défaut : si la config est vide, on veut une erreur claire
        $this->apiKey = config('services.paytech.api_key');
        $this->secretKey = config('services.paytech.secret_key');
        $this->baseUrl = rtrim(config('services.paytech.base_url', 'https://paytech.sn'), '/');
    }

    /**
     * Initier un paiement PayTech : demande un token via l'API,
     * puis renvoie l'URL de paiement fournie par PayTech.
     */
    public function initiatePayment(array $data): array
    {
        if (empty($this->apiKey) || empty($this->secretKey)) {
            Log::error('PayTech : clés API manquantes dans la configuration');
            return ['success' => 0, 'error' => 'Configuration PayTech incomplète'];
        }

        $payload = [
            'item_name'    => $data['item_name'],
            'item_price'   => (int) $data['amount'],
            'currency'     => 'XOF',
            'ref_command'  => $data['reference'],
            'command_name' => $data['description'] ?? 'Commande FUBADJ',
            'env'          => app()->environment('production') ? 'prod' : 'test',
            'ipn_url'      => config('services.paytech.ipn_url') ?: route('paiement.callback'),
            'success_url'  => config('services.paytech.success_url') ?: route('paiement.success'),
            'cancel_url'   => config('services.paytech.cancel_url') ?: route('paiement.cancel'),
            // Seulement l'identifiant : la commande complète est en base
            'custom_field' => json_encode([
                'commande_id' => $data['commande_id'],
                'user_id'     => $data['user_id'] ?? null,
            ]),
        ];

        Log::info('Requête API PayTech', $payload);

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'API_KEY'    => $this->apiKey,
                    'API_SECRET' => $this->secretKey,
                ])
                ->acceptJson()
                ->post($this->baseUrl . '/api/payment/request-payment', $payload);

            $body = $response->json();

            Log::info('Réponse API PayTech', [
                'status'   => $response->status(),
                'response' => $body,
            ]);

            if ($response->successful()
                && isset($body['success']) && (int) $body['success'] === 1
                && !empty($body['redirect_url'])) {
                return [
                    'success'      => 1,
                    'redirect_url' => $body['redirect_url'],
                    'token'        => $body['token'] ?? null,
                ];
            }

            $erreur = $body['message'] ?? $body['error'] ?? $body['errors']
    ?? ('HTTP ' . $response->status() . ' : ' . substr($response->body(), 0, 300));

if (is_array($erreur)) {
    $erreur = json_encode($erreur, JSON_UNESCAPED_UNICODE);
}

            return [
                'success' => 0,
                'error'   => is_array($erreur) ? json_encode($erreur) : $erreur,
            ];
        } catch (\Throwable $e) {
            Log::error('Erreur API PayTech: ' . $e->getMessage());

            return ['success' => 0, 'error' => $e->getMessage()];
        }
    }
}