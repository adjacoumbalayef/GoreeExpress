<?php
require_once __DIR__ . '/connexion.php';
$reference = trim($_GET['reference'] ?? $_POST['reference'] ?? '');
$telephone = trim($_GET['telephone'] ?? $_POST['telephone'] ?? '');
$recu = null;
$erreur = '';
function e($valeur): string
{
    return htmlspecialchars((string)($valeur ?? ''), ENT_QUOTES, 'UTF-8');
}
$modes = [
    'wave' => 'Wave',
    'orange_money' => 'Orange Money',
    'carte_bancaire' => 'Carte bancaire',
    'especes' => 'Espèces'
];
$statuts = [
    'en_attente' => 'En attente',
    'simule' => 'Paiement simulé',
    'rembourse' => 'Remboursé'
];
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' ||
    (isset($_GET['reference']) && isset($_GET['telephone']))
) {
    if ($reference === '' || $telephone === '') {
        $erreur = 'Saisis la référence et le numéro de téléphone.';
    } else {
        $sql = "
            SELECT
                r.reference,
                r.nom,
                r.prenom,
                r.telephone,
                r.email,
                r.nombre_places,
                r.prix_unitaire,
                r.montant_total,
                r.mode_paiement,
                r.statut_paiement,
                r.date_creation,
                rec.numero_recu,
                rec.date_creation AS date_recu,
                t.depart,
                t.destination,
                t.date_depart,
                b.nom AS nom_bateau
            FROM reservations r
            LEFT JOIN recus rec ON rec.reservation_id = r.id
            LEFT JOIN billets bi ON bi.reservation_id = r.id
            LEFT JOIN traversees t ON t.id = bi.traversee_id
            LEFT JOIN bateaux b ON b.id = t.bateau_id
            WHERE r.reference = :reference
              AND r.telephone = :telephone
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'reference' => $reference,
            'telephone' => $telephone
        ]);
        $recu = $stmt->fetch();
        if (!$recu) {
            $erreur = 'Aucun reçu trouvé. Vérifie la référence et le téléphone.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu de réservation - Gorée Express</title>
    <!-- Feuille de style globale de Gorée Express -->
    <link rel="stylesheet" href="css/style.css?v=4">
    <!-- Styles complémentaires de la page reçu -->
    <style>
        .recu-page {
            width: 100%;
            max-width: 800px;
            margin: 30px auto;
            padding: 0 15px;
            box-sizing: border-box;
        }
        .recu-document {
            background: var(--blanc, #fff);
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(16, 40, 63, 0.07);
        }
        .recu-entete {
            text-align: center;
            border-bottom: 2px solid var(--or, #d4af62);
            padding-bottom: 22px;
            margin-bottom: 20px;
        }
        .recu-logo {
            width: 58px;
            height: 58px;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--bleu-marine, #173653);
            border: 2px solid var(--or, #d4af62);
            color: #fff;
            font-size: 27px;
        }
        .recu-entete h1 {
            color: var(--bleu-marine, #173653);
            margin: 0 0 8px;
            letter-spacing: 1px;
        }
        .recu-entete p {
            color: var(--gris, #64748b);
            margin: 7px 0;
        }
        .recu-numero {
            display: inline-block;
            margin-top: 10px;
            padding: 9px 14px;
            border-radius: 8px;
            background: var(--bleu-clair, #eaf2f8);
            color: var(--bleu-marine, #173653);
            font-weight: 700;
            overflow-wrap: anywhere;
        }
        .recu-section-titre {
            margin: 25px 0 10px;
            color: var(--bleu-marine, #173653);
            font-size: 1rem;
        }
        .recu-ligne {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            padding: 13px 0;
            border-bottom: 1px solid var(--gris-clair, #e2e8f0);
        }
        .recu-ligne span:first-child {
            flex: 1;
            color: var(--gris, #64748b);
        }
        .recu-ligne strong {
            flex: 1;
            color: var(--bleu-marine, #173653);
            text-align: right;
            overflow-wrap: anywhere;
        }
        .recu-statut {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: var(--or-clair, #f8efd9);
            color: var(--bleu-marine, #173653);
            font-size: 0.85rem;
            font-weight: 700;
        }
        .recu-total {
            margin-top: 24px;
            padding: 22px 18px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-left: 5px solid var(--or, #d4af62);
            border-radius: 12px;
            background: var(--bleu-pale, #f5f8fb);
            text-align: center;
        }
        .recu-total p {
            margin: 0 0 8px;
            color: var(--gris, #64748b);
        }
        .recu-total h2 {
            margin: 0;
            color: var(--bleu-marine, #173653);
            font-size: 1.9rem;
        }
        .recu-merci {
            margin-top: 25px;
            text-align: center;
            color: var(--bleu-marine, #173653);
            font-weight: 600;
        }
        .recu-avertissement {
            margin-top: 12px;
            text-align: center;
            color: var(--gris, #64748b);
            font-size: 0.85rem;
            line-height: 1.7;
        }
        .recu-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 22px 0;
        }
        .recu-actions a,
        .recu-actions button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 44px;
            padding: 12px 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            box-sizing: border-box;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .recu-actions a:hover,
        .recu-actions button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 14px rgba(16, 40, 63, 0.12);
        }
        .bouton-imprimer {
            background: var(--bleu-marine, #173653);
            color: #fff;
        }
        .bouton-retour {
            background: var(--bleu-clair, #eaf2f8);
            color: var(--bleu-marine, #173653);
            border-color: var(--gris-clair, #e2e8f0) !important;
        }
        .bouton-billet {
            background: var(--or-clair, #f8efd9);
            color: var(--bleu-marine, #173653);
            border-color: var(--or, #d4af62) !important;
        }
        .recu-formulaire {
            max-width: 560px;
            margin: 0 auto;
        }
        .recu-formulaire .recu-entete {
            margin-bottom: 25px;
        }
        .recu-formulaire form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .recu-formulaire label {
            display: block;
            margin-top: 8px;
            color: var(--bleu-marine, #173653);
            font-weight: 600;
        }
        .recu-formulaire input {
            width: 100%;
            min-height: 45px;
            padding: 11px 13px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 9px;
            background: #fff;
            color: var(--bleu-marine, #173653);
            font: inherit;
            box-sizing: border-box;
        }
        .recu-formulaire input:focus {
            outline: 2px solid var(--bleu, #28658c);
            outline-offset: 2px;
        }
        .recu-formulaire button {
            width: 100%;
            min-height: 46px;
            margin-top: 15px;
            padding: 12px 18px;
            border: 0;
            border-radius: 10px;
            background: var(--bleu-marine, #173653);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        .recu-erreur {
            margin: 16px 0;
            padding: 14px 16px;
            border: 1px solid #f1c6c6;
            border-left: 4px solid #b42318;
            border-radius: 10px;
            background: #fff1f1;
            color: #912018;
            line-height: 1.6;
        }
        @media (max-width: 600px) {
            .recu-page {
                margin: 18px auto;
                padding: 0 10px;
            }
            .recu-document {
                padding: 20px 16px;
                border-radius: 12px;
            }
            .recu-ligne {
                gap: 10px;
                padding: 12px 0;
            }
            .recu-ligne span:first-child,
            .recu-ligne strong {
                font-size: 0.9rem;
            }
            .recu-total h2 {
                font-size: 1.6rem;
            }
            .recu-actions {
                flex-direction: column;
            }
            .recu-actions a,
            .recu-actions button {
                width: 100%;
            }
        }
        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }
            body {
                background: #fff !important;
                color: #111 !important;
            }
            .entete,
            .pied-page,
            .recu-actions,
            .form-recherche,
            .recu-erreur {
                display: none !important;
            }
            .recu-page {
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .recu-document {
                padding: 10px;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .recu-entete,
            .recu-ligne,
            .recu-total {
                break-inside: avoid;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .recu-total {
                border: 1px solid #d4af62;
                border-left: 5px solid #d4af62;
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
    <div class="recu-page">
        <div class="recu-actions">
            <a href="index.php" class="bouton-retour">
                Retour à l'accueil
            </a>
            <a href="historique.php" class="bouton-retour">
                Historique des billets
            </a>
        </div>
        <?php if (!$recu): ?>
            <section class="recu-document recu-formulaire form-recherche">
                <div class="recu-entete">
                    <div class="recu-logo">⚓</div>
                    <h1>GORÉE EXPRESS</h1>
                    <p>Recherche de reçu de réservation</p>
                </div>
                <?php if ($erreur !== ''): ?>
                    <div class="recu-erreur" role="alert">
                        <?= e($erreur) ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="recu.php">
                    <label for="reference">
                        Référence de réservation
                    </label>
                    <input
                        type="text"
                        id="reference"
                        name="reference"
                        value="<?= e($reference) ?>"
                        placeholder="Ex. GE-20261018-XXXXXXXXXX"
                        autocomplete="off"
                        required
                    >
                    <label for="telephone">
                        Numéro de téléphone utilisé
                    </label>
                    <input
                        type="tel"
                        id="telephone"
                        name="telephone"
                        value="<?= e($telephone) ?>"
                        placeholder="Ton numéro de téléphone"
                        autocomplete="tel"
                        required
                    >
                    <button type="submit">
                        Rechercher mon reçu →
                    </button>
                </form>
            </section>
        <?php else: ?>
            <section class="recu-document" id="document-recu">
                <div class="recu-entete">
                    <div class="recu-logo">⚓</div>
                    <h1>GORÉE EXPRESS</h1>
                    <p>Reçu de réservation</p>
                    <div class="recu-numero">
                        <?= e($recu['numero_recu'] ?? $recu['reference']) ?>
                    </div>
                </div>
                <h2 class="recu-section-titre">
                    Informations de réservation
                </h2>
                <div class="recu-ligne">
                    <span>Référence de réservation</span>
                    <strong><?= e($recu['reference']) ?></strong>
                </div>
                <div class="recu-ligne">
                    <span>Date de réservation</span>
                    <strong>
                        <?= !empty($recu['date_creation'])
                            ? e(date('d/m/Y à H:i', strtotime($recu['date_creation'])))
                            : 'Non disponible' ?>
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Passager</span>
                    <strong>
                        <?= e($recu['prenom'] . ' ' . $recu['nom']) ?>
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Téléphone</span>
                    <strong><?= e($recu['telephone']) ?></strong>
                </div>
                <?php if (!empty($recu['email'])): ?>
                    <div class="recu-ligne">
                        <span>E-mail</span>
                        <strong><?= e($recu['email']) ?></strong>
                    </div>
                <?php endif; ?>
                <h2 class="recu-section-titre">
                    Détails de la traversée
                </h2>
                <div class="recu-ligne">
                    <span>Trajet</span>
                    <strong>
                        <?= e($recu['depart'] ?? 'Non disponible') ?>
                        → <?= e($recu['destination'] ?? 'Non disponible') ?>
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Date de départ</span>
                    <strong>
                        <?= !empty($recu['date_depart'])
                            ? e(date('d/m/Y à H:i', strtotime($recu['date_depart'])))
                            : 'Non disponible' ?>
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Bateau</span>
                    <strong>
                        <?= e($recu['nom_bateau'] ?? 'Non disponible') ?>
                    </strong>
                </div>
                <h2 class="recu-section-titre">
                    Détails du paiement
                </h2>
                <div class="recu-ligne">
                    <span>Nombre de places</span>
                    <strong><?= e($recu['nombre_places']) ?></strong>
                </div>
                <div class="recu-ligne">
                    <span>Prix unitaire</span>
                    <strong>
                        <?= number_format((float)$recu['prix_unitaire'], 0, ',', ' ') ?>
                        FCFA
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Mode de paiement</span>
                    <strong>
                        <?= e($modes[$recu['mode_paiement']] ?? $recu['mode_paiement']) ?>
                    </strong>
                </div>
                <div class="recu-ligne">
                    <span>Statut du paiement</span>
                    <strong>
                        <span class="recu-statut">
                            <?= e($statuts[$recu['statut_paiement']] ?? $recu['statut_paiement']) ?>
                        </span>
                    </strong>
                </div>
                <div class="recu-total">
                    <p>Montant total</p>
                    <h2>
                        <?= number_format((float)$recu['montant_total'], 0, ',', ' ') ?>
                        FCFA
                    </h2>
                </div>
                <p class="recu-merci">
                    Merci d'avoir choisi Gorée Express !
                </p>
                <p class="recu-avertissement">
                    Ce reçu atteste qu'une réservation a été enregistrée.
                    Le paiement de ce prototype est simulé et ne constitue
                    pas un paiement réel.
                </p>
            </section>
            <div class="recu-actions">
                <button
                    type="button"
                    class="bouton-imprimer"
                    onclick="window.print()"
                >
                    Imprimer / Enregistrer en PDF
                </button>
                <a
                    class="bouton-billet"
                    href="billet.php?<?= e(http_build_query([
                        'reference' => $recu['reference'],
                        'telephone' => $recu['telephone']
                    ])) ?>"
                >
                    Voir mon billet
                </a>
                <a href="historique.php" class="bouton-retour">
                    Mon historique
                </a>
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