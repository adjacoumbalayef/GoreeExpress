<?php
require_once __DIR__ . '/connexion.php';
$reference = trim($_GET['reference'] ?? $_POST['reference'] ?? '');
$telephone = trim($_GET['telephone'] ?? $_POST['telephone'] ?? '');
$billet = null;
$erreur = '';
function e($valeur): string
{
    return htmlspecialchars((string)($valeur ?? ''), ENT_QUOTES, 'UTF-8');
}
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' ||
    (isset($_GET['reference']) && isset($_GET['telephone']))
) {
    if ($reference === '' || $telephone === '') {
        $erreur = 'La référence et le numéro de téléphone sont obligatoires.';
    } else {
        $sql = "
            SELECT
                bi.id AS billet_id,
                bi.numero_billet,
                bi.jeton_qr,
                bi.statut AS statut_billet,
                bi.expiration,
                bi.date_utilisation,
                r.reference,
                r.nom,
                r.prenom,
                r.telephone,
                r.email,
                r.nombre_places,
                r.montant_total,
                r.mode_paiement,
                r.statut_paiement,
                r.date_creation AS date_reservation,
                t.depart,
                t.destination,
                t.date_depart,
                t.date_arrivee,
                b.nom AS nom_bateau
            FROM billets bi
            INNER JOIN reservations r ON r.id = bi.reservation_id
            INNER JOIN traversees t ON t.id = bi.traversee_id
            INNER JOIN bateaux b ON b.id = t.bateau_id
            WHERE r.reference = :reference
              AND r.telephone = :telephone
            ORDER BY bi.id DESC
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'reference' => $reference,
            'telephone' => $telephone
        ]);
        $billet = $stmt->fetch();
        if (!$billet) {
            $erreur = 'Billet introuvable. Vérifie la référence et le numéro de téléphone.';
        }
    }
}
$statut = '';
if ($billet) {
    if ($billet['statut_billet'] === 'annule') {
        $statut = 'Annulé';
    } elseif ($billet['statut_billet'] === 'utilise') {
        $statut = 'Déjà utilisé';
    } elseif (strtotime($billet['expiration']) < time()) {
        $statut = 'Expiré';
    } else {
        $statut = 'Valide';
    }
}
$modes = [
    'wave' => 'Wave',
    'orange_money' => 'Orange Money',
    'carte_bancaire' => 'Carte bancaire',
    'especes' => 'Espèces'
];
$statutsPaiement = [
    'en_attente' => 'En attente',
    'simule' => 'Paiement simulé',
    'rembourse' => 'Remboursé'
];
$statutPaiement = $billet
    ? ($statutsPaiement[$billet['statut_paiement']] ?? $billet['statut_paiement'])
    : '';
$billetValide = $billet && $statut === 'Valide';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon billet - Gorée Express</title>
    <!-- CSS global de Gorée Express -->
    <link rel="stylesheet" href="css/style.css?v=4">
    <!-- Styles complémentaires propres au billet -->
    <style>
        .billet-page {
            width: 100%;
            max-width: 900px;
            margin: 30px auto;
            padding: 0 15px;
            box-sizing: border-box;
        }
        .billet-document {
            overflow: hidden;
            background: var(--blanc, #fff);
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 16px;
            box-shadow: 0 8px 28px rgba(16, 40, 63, 0.07);
        }
        .billet-entete {
            position: relative;
            padding: 30px 20px;
            background: var(--bleu-marine, #173653);
            border-bottom: 4px solid var(--or, #d4af62);
            color: #fff;
            text-align: center;
        }
        .billet-logo {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            border: 2px solid var(--or, #d4af62);
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.08);
            font-size: 28px;
        }
        .billet-entete h1 {
            margin: 0 0 8px;
            color: #fff;
            font-size: 28px;
            letter-spacing: 1.5px;
        }
        .billet-entete p {
            margin: 7px 0;
            color: #eaf2f8;
        }
        .billet-numero {
            display: inline-block;
            margin-top: 10px;
            padding: 9px 14px;
            border: 1px solid rgba(212, 175, 98, 0.8);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-weight: 700;
            overflow-wrap: anywhere;
        }
        .billet-corps {
            padding: 28px;
        }
        .billet-statut-conteneur {
            margin: 0 0 24px;
            text-align: center;
        }
        .billet-statut {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 17px;
            border: 1px solid #b9e5c7;
            border-radius: 30px;
            background: #eaf8ef;
            color: #176534;
            font-weight: 700;
        }
        .billet-statut.invalide {
            border-color: #f1c6c6;
            background: #fff1f1;
            color: #a21c1c;
        }
        .billet-section-titre {
            margin: 26px 0 14px;
            color: var(--bleu-marine, #173653);
            font-size: 1.05rem;
        }
        .billet-infos {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin: 20px 0;
        }
        .billet-info {
            min-width: 0;
            padding: 15px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 11px;
            background: var(--bleu-pale, #f5f8fb);
            overflow-wrap: anywhere;
        }
        .billet-info span {
            display: block;
            margin-bottom: 7px;
            color: var(--gris, #64748b);
            font-size: 0.85rem;
        }
        .billet-info strong {
            color: var(--bleu-marine, #173653);
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .billet-qr {
            margin-top: 28px;
            padding: 25px 15px;
            border-top: 1px dashed #b9c9d9;
            border-bottom: 1px dashed #b9c9d9;
            text-align: center;
        }
        .billet-qr h2 {
            margin: 0 0 10px;
            color: var(--bleu-marine, #173653);
        }
        .billet-qr p {
            color: var(--gris, #64748b);
            line-height: 1.6;
        }
        .billet-qr img {
            display: block;
            width: 220px;
            height: 220px;
            max-width: 100%;
            box-sizing: border-box;
            margin: 18px auto;
            padding: 8px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 10px;
            background: #fff;
        }
        .billet-qr .qr-code-texte {
            max-width: 100%;
            overflow-wrap: anywhere;
            font-size: 0.8rem;
        }
        .billet-mention {
            margin: 24px 0 0;
            color: var(--gris, #64748b);
            font-size: 0.85rem;
            line-height: 1.7;
            text-align: center;
        }
        .billet-merci {
            margin-top: 25px;
            color: var(--bleu-marine, #173653);
            font-weight: 700;
            text-align: center;
        }
        .billet-actions {
            display: flex;
            justify-content: center;
            align-items: stretch;
            flex-wrap: wrap;
            gap: 12px;
            margin: 22px 0;
        }
        .billet-actions a,
        .billet-actions button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 44px;
            padding: 12px 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            box-sizing: border-box;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .billet-actions a:hover,
        .billet-actions button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 14px rgba(16, 40, 63, 0.12);
        }
        .bouton-bleu {
            background: var(--bleu-marine, #173653);
            color: #fff;
        }
        .bouton-gris {
            border-color: var(--gris-clair, #e2e8f0) !important;
            background: var(--bleu-clair, #eaf2f8);
            color: var(--bleu-marine, #173653);
        }
        .bouton-or {
            border-color: var(--or, #d4af62) !important;
            background: var(--or-clair, #f8efd9);
            color: var(--bleu-marine, #173653);
        }
        .billet-erreur {
            margin: 0 0 18px;
            padding: 14px 16px;
            border: 1px solid #f1c6c6;
            border-left: 4px solid #b42318;
            border-radius: 10px;
            background: #fff1f1;
            color: #912018;
            line-height: 1.6;
        }
        .billet-formulaire .billet-corps {
            max-width: 580px;
            margin: 0 auto;
        }
        .billet-formulaire form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .billet-formulaire label {
            margin-top: 8px;
            color: var(--bleu-marine, #173653);
            font-weight: 600;
        }
        .billet-formulaire input {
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
        .billet-formulaire input:focus {
            outline: 2px solid var(--bleu, #28658c);
            outline-offset: 2px;
        }
        .billet-formulaire form button {
            width: 100%;
            min-height: 46px;
            margin-top: 14px;
            padding: 12px 18px;
            border: 0;
            border-radius: 10px;
            background: var(--bleu-marine, #173653);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        @media (max-width: 600px) {
            .billet-page {
                margin: 18px auto;
                padding: 0 10px;
            }
            .billet-entete {
                padding: 24px 15px;
            }
            .billet-entete h1 {
                font-size: 23px;
            }
            .billet-corps {
                padding: 18px 14px;
            }
            .billet-infos {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }
            .billet-info {
                padding: 13px;
            }
            .billet-actions {
                flex-direction: column;
            }
            .billet-actions a,
            .billet-actions button {
                width: 100%;
            }
        }
        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }
            body {
                background: #fff !important;
                color: #111 !important;
            }
            .entete,
            .pied-page,
            .billet-actions,
            .form-recherche,
            .billet-erreur {
                display: none !important;
            }
            .billet-page {
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .billet-document {
                border: 1px solid #bbb;
                border-radius: 0;
                box-shadow: none;
            }
            .billet-corps {
                padding: 15px;
            }
            .billet-entete {
                background: #173653 !important;
                color: #fff !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .billet-info,
            .billet-statut,
            .billet-qr {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                break-inside: avoid;
            }
            .billet-infos {
                gap: 8px;
            }
            .billet-info {
                padding: 10px;
            }
            .billet-qr img {
                width: 180px;
                height: 180px;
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
    <div class="billet-page">
        <div class="billet-actions">
            <a href="index.php" class="bouton-gris">Accueil</a>
            <a href="historique.php" class="bouton-gris">Mon historique</a>
        </div>
        <?php if (!$billet): ?>
            <section class="billet-document billet-formulaire form-recherche">
                <div class="billet-entete">
                    <div class="billet-logo">⚓</div>
                    <h1>GORÉE EXPRESS</h1>
                    <p>Retrouve ton billet de traversée</p>
                </div>
                <div class="billet-corps">
                    <?php if ($erreur !== ''): ?>
                        <div class="billet-erreur" role="alert">
                            <?= e($erreur) ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="billet.php">
                        <label for="reference">
                            Référence de réservation
                        </label>
                        <input
                            type="text"
                            name="reference"
                            id="reference"
                            value="<?= e($reference) ?>"
                            placeholder="Ex. GE-20261018-XXXXXXXXXX"
                            autocomplete="off"
                            required
                        >
                        <label for="telephone">
                            Numéro de téléphone
                        </label>
                        <input
                            type="tel"
                            name="telephone"
                            id="telephone"
                            value="<?= e($telephone) ?>"
                            placeholder="Téléphone utilisé lors de la réservation"
                            autocomplete="tel"
                            required
                        >
                        <button type="submit">
                            Afficher mon billet →
                        </button>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="billet-document">
                <div class="billet-entete">
                    <div class="billet-logo">⚓</div>
                    <h1>GORÉE EXPRESS</h1>
                    <p>Billet électronique de traversée</p>
                    <div class="billet-numero">
                        <?= e($billet['numero_billet']) ?>
                    </div>
                </div>
                <div class="billet-corps">
                    <div class="billet-statut-conteneur">
                        <span class="billet-statut <?= !$billetValide ? 'invalide' : '' ?>">
                            <?= $billetValide ? '✓ ' : '!' ?><?= e($statut) ?>
                        </span>
                    </div>
                    <h2 class="billet-section-titre">
                        Informations du passager
                    </h2>
                    <div class="billet-infos">
                        <div class="billet-info">
                            <span>Passager</span>
                            <strong>
                                <?= e($billet['prenom'] . ' ' . $billet['nom']) ?>
                            </strong>
                        </div>
                        <div class="billet-info">
                            <span>Téléphone</span>
                            <strong><?= e($billet['telephone']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Référence de réservation</span>
                            <strong><?= e($billet['reference']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Numéro du billet</span>
                            <strong><?= e($billet['numero_billet']) ?></strong>
                        </div>
                    </div>
                    <h2 class="billet-section-titre">
                        Détails de la traversée
                    </h2>
                    <div class="billet-infos">
                        <div class="billet-info">
                            <span>Départ</span>
                            <strong><?= e($billet['depart']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Destination</span>
                            <strong><?= e($billet['destination']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Date et heure du départ</span>
                            <strong>
                                <?= !empty($billet['date_depart'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['date_depart'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                        <div class="billet-info">
                            <span>Bateau</span>
                            <strong><?= e($billet['nom_bateau']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Nombre de places</span>
                            <strong><?= e($billet['nombre_places']) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Montant total</span>
                            <strong>
                                <?= number_format((float)$billet['montant_total'], 0, ',', ' ') ?>
                                FCFA
                            </strong>
                        </div>
                    </div>
                    <h2 class="billet-section-titre">
                        Informations de paiement
                    </h2>
                    <div class="billet-infos">
                        <div class="billet-info">
                            <span>Mode de paiement</span>
                            <strong>
                                <?= e($modes[$billet['mode_paiement']] ?? $billet['mode_paiement']) ?>
                            </strong>
                        </div>
                        <div class="billet-info">
                            <span>Statut du paiement</span>
                            <strong><?= e($statutPaiement) ?></strong>
                        </div>
                        <div class="billet-info">
                            <span>Date de réservation</span>
                            <strong>
                                <?= !empty($billet['date_reservation'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['date_reservation'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                        <div class="billet-info">
                            <span>Expiration du billet</span>
                            <strong>
                                <?= !empty($billet['expiration'])
                                    ? e(date('d/m/Y à H:i', strtotime($billet['expiration'])))
                                    : 'Non disponible' ?>
                            </strong>
                        </div>
                        <?php if (!empty($billet['date_utilisation'])): ?>
                            <div class="billet-info">
                                <span>Date d'utilisation</span>
                                <strong>
                                    <?= e(date('d/m/Y à H:i', strtotime($billet['date_utilisation']))) ?>
                                </strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="billet-qr">
                        <h2>QR code du billet</h2>
                        <p>
                            Présente ce QR code à l'agent lors de l'embarquement.
                        </p>
                        <?php if (!empty($billet['jeton_qr'])): ?>
                            <img
                                src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&amp;data=<?= urlencode($billet['jeton_qr']) ?>"
                                alt="QR code du billet"
                                onerror="this.style.display='none';document.getElementById('qr-erreur').style.display='block';"
                            >
                            <p id="qr-erreur" style="display:none;color:#a21c1c;">
                                Le QR code n'a pas pu être chargé. Vérifie ta connexion Internet.
                            </p>
                            <p class="qr-code-texte">
                                Code du billet :
                                <?= e(substr($billet['jeton_qr'], 0, 12)) ?>…
                            </p>
                        <?php else: ?>
                            <p class="billet-erreur">
                                Aucun jeton QR n'est enregistré pour ce billet.
                            </p>
                        <?php endif; ?>
                    </div>
                    <p class="billet-merci">
                        Merci d'avoir choisi Gorée Express !
                    </p>
                    <p class="billet-mention">
                        Un billet annulé, utilisé ou expiré ne peut pas être présenté
                        comme un billet valide. Le paiement affiché peut être simulé
                        dans cette version de démonstration.
                    </p>
                </div>
            </section>
            <div class="billet-actions">
                <button
                    type="button"
                    class="bouton-bleu"
                    onclick="window.print()"
                >
                    Imprimer / Enregistrer en PDF
                </button>
                <a
                    class="bouton-or"
                    href="recu.php?<?= e(http_build_query([
                        'reference' => $billet['reference'],
                        'telephone' => $billet['telephone']
                    ])) ?>"
                >
                    Voir le reçu
                </a>
                <a href="historique.php" class="bouton-gris">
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