<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser la Commande - PayTech</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #198754;
            --primary-dark: #157347;
            --light-bg: #f8f9fa;
            --dark-text: #212529;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-text);
        }

        /* ====== Navbar ====== */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 600;
            font-size: 1.3rem;
        }

        /* ====== En-tête ====== */
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2.5rem 0;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        /* ====== Cartes ====== */
        .recap-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 1.5rem;
            border: none;
        }

        .recap-card h3 {
            font-weight: 700;
            font-size: 1.15rem;
        }

        /* ====== Lignes produits ====== */
        .recap-item {
            border-bottom: 1px solid #eee;
            padding: 1rem 0;
            transition: all 0.2s ease;
        }

        .recap-item:last-child {
            border-bottom: none;
        }

        .recap-item:hover {
            background: #f8fffd;
            border-radius: 8px;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }

        .item-image {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-placeholder {
            width: 70px;
            height: 70px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
        }

        .quantity-badge {
            background: var(--primary-color);
            color: white;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .product-price {
            font-weight: 700;
            color: var(--primary-color);
            white-space: nowrap;
        }

        /* ====== Récapitulatif ====== */
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.6rem 0;
            border-bottom: 1px dashed #dee2e6;
        }

        .summary-item:last-of-type {
            border-bottom: none;
        }

        .total-box {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            padding: 1.25rem;
            border: 2px solid var(--primary-color);
            margin-top: 1rem;
        }

        .total-amount {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        /* ====== Bouton PayTech (couleurs FUBADJ) ====== */
        .btn-paytech {
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 14px 28px;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px rgba(25, 135, 84, 0.35);
        }

        .btn-paytech:hover:not(:disabled) {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(25, 135, 84, 0.45);
        }

        .btn-paytech:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            transition: all 0.2s;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
        }

        /* ====== Blocs info ====== */
        .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-info i {
            color: var(--primary-color);
        }

        .user-info strong {
            color: #212529;
        }

        .info-alert {
            background: #d1e7dd;
            border: 1px solid #a3cfbb;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            color: #0f5132;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .info-alert i {
            color: var(--primary-dark);
            margin-top: 2px;
        }

        .secure-note {
            text-align: center;
            margin-top: 0.85rem;
            font-size: 0.78rem;
            color: #6c757d;
        }

        .secure-note i {
            color: var(--primary-color);
        }

        /* ====== Panier vide ====== */
        .empty-cart {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 3rem 1.5rem;
            text-align: center;
        }

        /* ====== Responsive ====== */
        @media (max-width: 768px) {
            .recap-card { padding: 1rem; }
            .page-header { padding: 2rem 0; }
            .page-header h1 { font-size: 1.8rem; }
            .item-image, .item-placeholder { width: 55px; height: 55px; }
            .total-amount { font-size: 1.25rem; }
        }
    </style>
</head>
<body>

    <!-- ===== Navigation ===== -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('catalogue.index') }}">
                <i class="fas fa-seedling me-2"></i>FUBADJ
            </a>
            @auth
            <div class="d-flex align-items-center">
                <a href="{{ route('dashboard.acheteur') }}" class="btn btn-light btn-sm">
                    <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                </a>
            </div>
            @endauth
        </div>
    </nav>

    <!-- ===== En-tête ===== -->
    <div class="page-header">
        <div class="container">
            <h1 class="display-5 mb-2">
                <i class="fas fa-credit-card me-3"></i>Finaliser la commande
            </h1>
            <p class="lead mb-0">Vérifiez vos articles et procédez au paiement sécurisé</p>
        </div>
    </div>

    <!-- ===== Contenu ===== -->
    <div class="container pb-5">

        {{-- Message d'erreur renvoyé par PaiementController --}}
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @php
            $nbArticles = collect($panier)->sum('quantite');
        @endphp

        @if(count($panier) === 0)

            {{-- ===== Panier vide ===== --}}
            <div class="recap-card">
                <div class="empty-cart">
                    <i class="fas fa-shopping-basket fa-4x text-muted mb-4"></i>
                    <h4 class="text-dark mb-3">Votre panier est vide</h4>
                    <p class="text-muted mb-4">Vous n'avez pas encore ajouté d'articles à votre panier</p>
                    <a href="{{ route('catalogue.index') }}" class="btn btn-success">
                        <i class="fas fa-store me-2"></i>Parcourir le catalogue
                    </a>
                </div>
            </div>

        @else

        <div class="row g-4">

            <!-- ============ PANIER ============ -->
            <div class="col-lg-8">

                <div class="recap-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="mb-0">
                            <i class="fas fa-shopping-basket me-2 text-success"></i>Vos articles
                        </h3>
                        <span class="quantity-badge">{{ $nbArticles }} article(s)</span>
                    </div>

                    @foreach($panier as $item)
                        <div class="recap-item">
                            <div class="row align-items-center g-3">
                                <div class="col-auto">
                                    @if(!empty($item['image']))
                                        <img src="{{ $item['image'] }}" class="item-image" alt="{{ $item['nom'] ?? 'Produit' }}">
                                    @else
                                        <div class="item-placeholder">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="col">
                                    <h6 class="mb-1">{{ $item['nom'] ?? 'Produit' }}</h6>
                                    <small class="text-muted">
                                        {{ number_format($item['prix'], 0, ',', ' ') }} FCFA l'unité
                                    </small>
                                </div>
                                <div class="col-auto text-center">
                                    <span class="quantity-badge">{{ $item['quantite'] }}</span>
                                </div>
                                <div class="col-auto text-end">
                                    <span class="product-price">
                                        {{ number_format($item['prix'] * $item['quantite'], 0, ',', ' ') }} FCFA
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="text-end mt-3">
                        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-plus me-1"></i>Ajouter d'autres produits
                        </a>
                    </div>
                </div>

                <!-- ===== Informations client ===== -->
                @if(isset($user))
                <div class="recap-card">
                    <h3 class="mb-3">
                        <i class="fas fa-user me-2 text-success"></i>Informations client
                    </h3>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label text-muted small">Nom complet</label>
                            <div class="form-control bg-light">{{ $user->name }}</div>
                        </div>
                        @if(!empty($user->telephone))
                        <div class="col-md-6 mb-2">
                            <label class="form-label text-muted small">Téléphone</label>
                            <div class="form-control bg-light">{{ $user->telephone }}</div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

            </div>

            <!-- ============ PAIEMENT ============ -->
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 20px;">

                    <div class="recap-card">
                        <h3 class="mb-3">
                            <i class="fas fa-receipt me-2 text-success"></i>Résumé de la commande
                        </h3>

                        @foreach($panier as $item)
                            <div class="summary-item">
                                <div>
                                    <div class="fw-medium small">{{ $item['nom'] ?? 'Produit' }}</div>
                                    <small class="text-muted">
                                        {{ $item['quantite'] }} × {{ number_format($item['prix'], 0, ',', ' ') }} FCFA
                                    </small>
                                </div>
                                <span class="fw-bold text-success small">
                                    {{ number_format($item['prix'] * $item['quantite'], 0, ',', ' ') }} FCFA
                                </span>
                            </div>
                        @endforeach

                        <div class="total-box">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold fs-5">Total</span>
                                <span class="total-amount">{{ number_format($total, 0, ',', ' ') }} FCFA</span>
                            </div>
                        </div>

                        @if(isset($user))
                        <div class="user-info mt-3">
                            <i class="fas fa-user-circle fa-lg"></i>
                            <div>
                                Commande au nom de <strong>{{ $user->name }}</strong>
                                @if(!empty($user->telephone))
                                    <br><i class="fas fa-phone me-1"></i>{{ $user->telephone }}
                                @endif
                            </div>
                        </div>
                        @endif

                        <div class="info-alert mt-3">
                            <i class="fas fa-info-circle"></i>
                            <span>
                                Vous allez être redirigé vers <strong>PayTech</strong> pour effectuer votre paiement sécurisé.
                            </span>
                        </div>

                        <div class="d-grid mt-3">
                            <form method="POST" action="{{ route('paiement.paytech.process') }}" id="paytechForm">
                                @csrf
                                <button type="submit" class="btn btn-paytech btn-lg w-100" id="paytechBtn">
                                    <i class="fas fa-shield-alt me-2"></i>
                                    Payer {{ number_format($total, 0, ',', ' ') }} FCFA avec PayTech
                                </button>
                            </form>
                        </div>

                        <div class="secure-note">
                            <i class="fas fa-lock me-1"></i>Transactions sécurisées — Cryptage SSL
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <a href="{{ route('catalogue.index') }}" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Retour au catalogue
                        </a>
                    </div>

                    <!-- Informations importantes -->
                    <div class="recap-card mt-3">
                        <h6 class="mb-3">
                            <i class="fas fa-info-circle me-2 text-success"></i>Informations importantes
                        </h6>
                        <ul class="list-unstyled small text-muted mb-0">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Paiement 100% sécurisé</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Transactions cryptées SSL</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Support client disponible</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Produits frais garantis</li>
                        </ul>
                    </div>

                </div>
            </div>

        </div>

        @endif

    </div>

    <!-- ===== Footer ===== -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">&copy; {{ date('Y') }} FUBADJ. Tous droits réservés.</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Anti double-clic : désactive le bouton pendant la redirection
        const form = document.getElementById('paytechForm');
        if (form) {
            form.addEventListener('submit', function () {
                const btn = document.getElementById('paytechBtn');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Redirection en cours...';
            });
        }
    </script>

</body>
</html>