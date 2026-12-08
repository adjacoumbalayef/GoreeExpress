<?php
require_once __DIR__ . '/connexion.php';
$telephone = trim($_GET['telephone'] ?? $_POST['telephone'] ?? '');
$billets = [];
$recherche_effectuee = false;
$erreur = '';
function e($valeur): string
{
    return htmlspecialchars((string)($valeur ?? ''), ENT_QUOTES, 'UTF-8');
}
function statutBillet($billet): string
{
    if ($billet['statut'] === 'annule') {
        return 'Annulé';
    }
    if ($billet['statut'] === 'utilise') {
        return 'Utilisé';
    }
    if (strtotime($billet['expiration']) < time()) {
        return 'Expiré';
    }
    return 'Valide';
}
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' ||
    isset($_GET['telephone'])
) {
    $recherche_effectuee = true;
    if ($telephone === '') {
        $erreur = 'Saisis le numéro de téléphone utilisé lors de la réservation.';
    } else {
        $sql = "
            SELECT
                r.reference,
                r.prenom,
                r.nom,
                r.telephone,
                r.nombre_places,
                r.montant_total,
                r.statut_paiement,
                r.date_creation AS date_reservation,
                bi.numero_billet,
                bi.statut,
                bi.expiration,
                t.depart,
                t.destination,
                t.date_depart,
                b.nom AS nom_bateau
            FROM reservations r
            INNER JOIN billets bi ON bi.reservation_id = r.id
            INNER JOIN traversees t ON t.id = bi.traversee_id
            INNER JOIN bateaux b ON b.id = t.bateau_id
            WHERE r.telephone = :telephone
            ORDER BY r.date_creation DESC, bi.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['telephone' => $telephone]);
        $billets = $stmt->fetchAll();
        if (!$billets) {
            $erreur = 'Aucun billet trouvé pour ce numéro de téléphone.';
        }
    }
}
function classeStatut($statut): string
{
    if ($statut === 'Valide') {
        return 'statut-valide';
    }
    return 'statut-invalide';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des billets - Gorée Express</title>
    <!-- CSS global de Gorée Express -->
    <link rel="stylesheet" href="css/style.css?v=4">
    <!-- Styles complémentaires de l'historique -->
    <style>
        .historique-page {
            width: 100%;
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 15px;
            box-sizing: border-box;
        }
        .historique-entete {
            margin-bottom: 26px;
            padding: 28px 20px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-bottom: 4px solid var(--or, #d4af62);
            border-radius: 15px;
            background: var(--blanc, #fff);
            text-align: center;
            box-shadow: 0 6px 20px rgba(16, 40, 63, 0.05);
        }
        .historique-logo {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            border: 2px solid var(--or, #d4af62);
            border-radius: 14px;
            background: var(--bleu-marine, #173653);
            color: #fff;
            font-size: 26px;
        }
        .historique-entete h1 {
            margin: 0 0 10px;
            color: var(--bleu-marine, #173653);
        }
        .historique-entete p {
            margin: 8px 0 15px;
            color: var(--gris, #64748b);
            line-height: 1.6;
        }
        .historique-retour {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 16px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 9px;
            background: var(--bleu-clair, #eaf2f8);
            color: var(--bleu-marine, #173653);
            font-weight: 600;
            text-decoration: none;
        }
        .recherche-box {
            margin-bottom: 25px;
            padding: 24px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 15px;
            background: var(--blanc, #fff);
            box-shadow: 0 6px 20px rgba(16, 40, 63, 0.05);
        }
        .recherche-box h2 {
            margin: 0 0 8px;
            color: var(--bleu-marine, #173653);
            font-size: 1.2rem;
        }
        .recherche-description {
            margin: 0 0 18px;
            color: var(--gris, #64748b);
            line-height: 1.6;
        }
        .historique-formulaire {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .historique-formulaire label {
            margin-top: 5px;
            color: var(--bleu-marine, #173653);
            font-weight: 600;
        }
        .historique-formulaire input {
            width: 100%;
            min-height: 46px;
            padding: 11px 13px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 9px;
            background: #fff;
            color: var(--bleu-marine, #173653);
            font: inherit;
            box-sizing: border-box;
        }
        .historique-formulaire input:focus {
            outline: 2px solid var(--bleu, #28658c);
            outline-offset: 2px;
        }
        .historique-formulaire button {
            min-height: 46px;
            margin-top: 8px;
            padding: 12px 18px;
            border: 0;
            border-radius: 10px;
            background: var(--bleu-marine, #173653);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .historique-formulaire button:hover {
            transform: translateY(-1px);
        }
        .historique-resultats {
            margin: 26px 0 16px;
            color: var(--bleu-marine, #173653);
            font-size: 1.25rem;
        }
        .historique-carte {
            margin-bottom: 22px;
            padding: 24px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 15px;
            background: var(--blanc, #fff);
            box-shadow: 0 6px 22px rgba(16, 40, 63, 0.05);
            overflow: hidden;
        }
        .historique-carte-entete {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 17px;
            border-bottom: 1px solid var(--gris-clair, #e2e8f0);
        }
        .historique-carte h3 {
            margin: 0;
            color: var(--bleu-marine, #173653);
            font-size: 1.1rem;
            overflow-wrap: anywhere;
        }
        .historique-reference {
            margin-top: 8px;
            color: var(--gris, #64748b);
            font-size: 0.9rem;
            overflow-wrap: anywhere;
        }
        .statut {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 12px;
            border: 1px solid transparent;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .statut-valide {
            border-color: #b9e5c7;
            background: #eaf8ef;
            color: #176534;
        }
        .statut-invalide {
            border-color: #f1c6c6;
            background: #fff1f1;
            color: #a21c1c;
        }
        .historique-detail {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 13px;
        }
        .historique-detail-item {
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 10px;
            background: var(--bleu-pale, #f5f8fb);
        }
        .historique-detail-item span {
            display: block;
            margin-bottom: 7px;
            color: var(--gris, #64748b);
            font-size: 0.85rem;
        }
        .historique-detail-item strong {
            display: block;
            color: var(--bleu-marine, #173653);
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .historique-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
            padding-top: 17px;
            border-top: 1px solid var(--gris-clair, #e2e8f0);
        }
        .historique-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 15px;
            border: 1px solid transparent;
            border-radius: 9px;
            background: var(--bleu-marine, #173653);
            color: #fff;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .historique-actions a:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(16, 40, 63, 0.12);
        }
        .historique-actions a.secondaire {
            border-color: var(--or, #d4af62);
            background: var(--or-clair, #f8efd9);
            color: var(--bleu-marine, #173653);
        }
        .message-erreur {
            margin: 16px 0 0;
            padding: 14px 16px;
            border: 1px solid #f1c6c6;
            border-left: 4px solid #b42318;
            border-radius: 10px;
            background: #fff1f1;
            color: #912018;
            line-height: 1.6;
        }
        .historique-vide {
            padding: 26px 20px;
            border: 1px dashed var(--gris-clair, #e2e8f0);
            border-radius: 12px;
            background: var(--bleu-pale, #f5f8fb);
            color: var(--gris, #64748b);
            text-align: center;
            line-height: 1.7;
        }
        @media (max-width: 800px) {
            .historique-detail {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 550px) {
            .historique-page {
                margin: 18px auto;
                padding: 0 10px;
            }
            .historique-entete,
            .recherche-box,
            .historique-carte {
                padding: 18px 14px;
            }
            .historique-entete h1 {
                font-size: 1.5rem;
            }
            .historique-detail {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }
            .historique-carte-entete {
                flex-direction: column;
            }
            .historique-actions {
                flex-direction: column;
            }
            .historique-actions a {
                width: 100%;
                box-sizing: border-box;
            }
            .historique-formulaire button {
                width: 100%;
            }
        }
        @media print {
            .entete,
            .pied-page,
            .recherche-box,
            .historique-entete,
            .historique-actions {
                display: none !important;
            }
            .historique-page {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .historique-carte {
                box-shadow: none;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
<header class="entete">
    <div class="entete-contenu">
        <a class="logo" href="index.php">
            <div class="logo-icone">⚓</div>
            <div>
                <h1>Gorée Express</h1>
                <p>Votre traversée en toute simplicité</p>
            </div>
        </a>
        <a href="index.php" class="badge-securite">
            ← Retour aux traversées
        </a>
    </div>
</header>
<main class="conteneur">
    <div class="historique-page">
        <section class="historique-entete">
            <div class="historique-logo">⚓</div>
            <h1>Historique des billets</h1>
            <p>
                Retrouve les réservations associées à ton numéro de téléphone.
            </p>
            <a href="index.php" class="historique-retour">
                ← Retour à l'accueil
            </a>
        </section>
        <section class="recherche-box">
            <h2>Rechercher mes réservations</h2>
            <p class="recherche-description">
                Saisis le numéro de téléphone utilisé lors de la réservation
                pour retrouver les billets associés.
            </p>
            <form
                method="POST"
                action="historique.php"
                class="historique-formulaire"
            >
                <label for="telephone">
                    Numéro de téléphone
                </label>
                <input
                    type="tel"
                    name="telephone"
                    id="telephone"
                    value="<?= e($telephone) ?>"
                    placeholder="Le numéro utilisé lors de la réservation"
                    autocomplete="tel"
                    required
                >
                <button type="submit">
                    Rechercher mes billets →
                </button>
            </form>
            <?php if ($erreur !== ''): ?>
                <div class="message-erreur" role="alert">
                    <?= e($erreur) ?>
                </div>
            <?php endif; ?>
        </section>
        <?php if ($billets): ?>
            <h2 class="historique-resultats">
                Mes billets (<?= count($billets) ?>)
            </h2>
            <?php foreach ($billets as $billet): ?>
                <?php $statutCourant = statutBillet($billet); ?>
                <article class="historique-carte">
                    <div class="historique-carte-entete">
                        <div>
                            <h3>
                                Billet <?= e($billet['numero_billet']) ?>
                            </h3>
                            <div class="historique-reference">
                                Réservation : <?= e($billet['reference']) ?>
                            </div>
                        </div>
                        <span class="statut <?= e(classeStatut($statutCourant)) ?>">
                            <?= e($statutCourant) ?>
                        </span>
                    </div>
                    <div class="historique-detail">
                        <div class="historique-detail-item">
                            <span>Passager</span>
                            <strong>
                                <?= e($billet['prenom'] . ' ' . $billet['nom']) ?>
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Trajet</span>
                            <strong>
                                <?= e($billet['depart']) ?>
                                → <?= e($billet['destination']) ?>
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Date de départ</span>
                            <strong>
                                <?= !empty($billet['date_depart'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['date_depart'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Bateau</span>
                            <strong><?= e($billet['nom_bateau']) ?></strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Places réservées</span>
                            <strong><?= e($billet['nombre_places']) ?></strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Montant total</span>
                            <strong>
                                <?= number_format((float)$billet['montant_total'], 0, ',', ' ') ?>
                                FCFA
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Date de réservation</span>
                            <strong>
                                <?= !empty($billet['date_reservation'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['date_reservation'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Statut du paiement</span>
                            <strong>
                                <?php
                                $statutsPaiement = [
                                    'en_attente' => 'En attente',
                                    'simule' => 'Paiement simulé',
                                    'rembourse' => 'Remboursé'
                                ];
                                echo e(
                                    $statutsPaiement[$billet['statut_paiement']]
                                    ?? $billet['statut_paiement']
                                );
                                ?>
                            </strong>
                        </div>
                        <div class="historique-detail-item">
                            <span>Expiration du billet</span>
                            <strong>
                                <?= !empty($billet['expiration'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['expiration'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                    </div>
                    <div class="historique-actions">
                        <a href="billet.php?<?= e(http_build_query([
                            'reference' => $billet['reference'],
                            'telephone' => $billet['telephone']
                        ])) ?>">
                            Voir le billet
                        </a>
                        <a
                            class="secondaire"
                            href="recu.php?<?= e(http_build_query([
                                'reference' => $billet['reference'],
                                'telephone' => $billet['telephone']
                            ])) ?>"
                        >
                            Voir le reçu
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php elseif ($recherche_effectuee && $erreur === ''): ?>
            <div class="historique-vide">
                Aucun billet à afficher pour cette recherche.
            </div>
        <?php endif; ?>
    </div>
</main>
<footer class="pied-page">
    <p><strong>Gorée Express</strong> — Dakar ⇄ Île de Gorée</p>
    <p>Prototype avec paiement simulé.</p>
</footer>
</body>
</html>