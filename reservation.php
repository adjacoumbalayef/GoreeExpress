<?php
session_start();
require_once __DIR__ . '/connexion.php';
function h($valeur): string
{
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}
$tarifs = [
    'enfant' => [
        'non_resident' => 2700,
        'resident' => 1700,
        'senegalais' => 500,
        'goreen' => 50
    ],
    'adulte' => [
        'non_resident' => 5200,
        'resident' => 2700,
        'senegalais' => 1500,
        'goreen' => 100
    ]
];
$categories = [
    'enfant' => 'Enfant',
    'adulte' => 'Adulte'
];
$profils = [
    'non_resident' => 'Non-résident',
    'resident' => 'Résident en Afrique',
    'senegalais' => 'Sénégalais',
    'goreen' => 'Goréen'
];
$modes = [
    'wave' => 'Wave',
    'orange_money' => 'Orange Money',
    'carte_bancaire' => 'Carte bancaire',
    'especes' => 'Espèces'
];
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$erreur = '';
$succes = '';
$referenceCreee = '';
$telephoneCree = '';
$billetCree = false;
$idTraversee = filter_input(INPUT_GET, 'traversee', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton = $_POST['csrf'] ?? '';
    if (
        !is_string($jeton) ||
        !hash_equals($_SESSION['csrf'], $jeton)
    ) {
        $erreur = 'Formulaire expiré. Recharge la page et réessaie.';
    } else {
        $idTraversee = filter_var(
            $_POST['traversee_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $categorie = $_POST['categorie_passager'] ?? '';
        $profil = $_POST['profil'] ?? '';
        $nombrePlaces = filter_var(
            $_POST['nombre_places'] ?? null,
            FILTER_VALIDATE_INT
        );
        $mode = $_POST['mode_paiement'] ?? '';
        if (!$idTraversee || $idTraversee < 1) {
            $erreur = 'Traversée invalide.';
        } elseif (
            $nom === '' || $prenom === '' || $telephone === '' ||
            mb_strlen($nom) > 100 ||
            mb_strlen($prenom) > 100 ||
            mb_strlen($telephone) > 30
        ) {
            $erreur = 'Renseigne correctement ton nom, prénom et téléphone.';
        } elseif (
            $email !== '' &&
            (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
             mb_strlen($email) > 190)
        ) {
            $erreur = 'Adresse e-mail invalide.';
        } elseif (
            !isset($tarifs[$categorie]) ||
            !isset($profils[$profil])
        ) {
            $erreur = 'Choisis une catégorie et un profil valides.';
        } elseif (
            $nombrePlaces === false ||
            $nombrePlaces < 1 ||
            $nombrePlaces > 10
        ) {
            $erreur = 'Choisis entre 1 et 10 places.';
        } elseif (!isset($modes[$mode])) {
            $erreur = 'Choisis un mode de paiement.';
        } else {
            $prix = $tarifs[$categorie][$profil];
            $total = $prix * $nombrePlaces;
            $reference = 'GE-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(5)));
            $numeroBillet = 'BIL-GE-' .
                strtoupper(bin2hex(random_bytes(5)));
            $jetonQr = bin2hex(random_bytes(32));
            $referencePaiement = 'PAY-GE-' .
                strtoupper(bin2hex(random_bytes(5)));
            $numeroRecu = 'REC-GE-' .
                strtoupper(bin2hex(random_bytes(5)));
            try {
                $pdo->beginTransaction();
                $requete = $pdo->prepare(
                    "SELECT t.*, b.capacite, b.statut AS statut_bateau
                     FROM traversees t
                     INNER JOIN bateaux b ON b.id = t.bateau_id
                     WHERE t.id = :id
                     FOR UPDATE"
                );
                $requete->execute(['id' => $idTraversee]);
                $traverseeVerrouillee = $requete->fetch();
                if (
                    !$traverseeVerrouillee ||
                    $traverseeVerrouillee['statut'] !== 'programmee' ||
                    $traverseeVerrouillee['statut_bateau'] !== 'actif' ||
                    strtotime($traverseeVerrouillee['date_depart']) <= time()
                ) {
                    throw new RuntimeException(
                        'Cette traversée n’est plus réservable.'
                    );
                }
                $requete = $pdo->prepare(
                    "SELECT COALESCE(SUM(r.nombre_places), 0)
                     FROM billets bi
                     INNER JOIN reservations r
                         ON r.id = bi.reservation_id
                     WHERE bi.traversee_id = :id
                       AND bi.statut <> 'annule'
                       AND r.statut_paiement IN ('simule', 'en_attente')"
                );
                $requete->execute(['id' => $idTraversee]);
                $reservees = (int)$requete->fetchColumn();
                $restantes =
                    (int)$traverseeVerrouillee['capacite'] - $reservees;
                if ($nombrePlaces > $restantes) {
                    throw new RuntimeException(
                        'Il ne reste que ' . max(0, $restantes) .
                        ' place(s) pour cette traversée.'
                    );
                }
                $expiration = (new DateTimeImmutable(
                    $traverseeVerrouillee['date_depart']
                ))->modify('+24 hours')->format('Y-m-d H:i:s');
                $requete = $pdo->prepare(
                    "INSERT INTO reservations (
                        reference, nom, prenom, telephone, email,
                        categorie_passager, nombre_places,
                        prix_unitaire, montant_total,
                        mode_paiement, statut_paiement
                    ) VALUES (
                        :reference, :nom, :prenom, :telephone, :email,
                        :categorie, :nombre_places, :prix, :total,
                        :mode, 'simule'
                    )"
                );
                $requete->execute([
                    'reference' => $reference,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'telephone' => $telephone,
                    'email' => $email !== '' ? $email : null,
                    'categorie' => $categorie,
                    'nombre_places' => $nombrePlaces,
                    'prix' => $prix,
                    'total' => $total,
                    'mode' => $mode
                ]);
                $reservationId = (int)$pdo->lastInsertId();
                $requete = $pdo->prepare(
                    "INSERT INTO billets (
                        reservation_id, traversee_id, numero_billet,
                        jeton_qr, statut, expiration
                    ) VALUES (
                        :reservation_id, :traversee_id, :numero,
                        :jeton, 'valide', :expiration
                    )"
                );
                $requete->execute([
                    'reservation_id' => $reservationId,
                    'traversee_id' => $idTraversee,
                    'numero' => $numeroBillet,
                    'jeton' => $jetonQr,
                    'expiration' => $expiration
                ]);
                $billetId = (int)$pdo->lastInsertId();
                $requete = $pdo->prepare(
                    "INSERT INTO historique_billets (
                        billet_id, ancien_statut,
                        nouveau_statut, commentaire
                    ) VALUES (
                        :id, NULL, 'valide',
                        'Création du billet - paiement simulé'
                    )"
                );
                $requete->execute(['id' => $billetId]);
                $requete = $pdo->prepare(
                    "INSERT INTO paiements (
                        reservation_id, reference_paiement,
                        montant, mode_paiement, statut
                    ) VALUES (
                        :id, :reference, :montant, :mode, 'simule'
                    )"
                );
                $requete->execute([
                    'id' => $reservationId,
                    'reference' => $referencePaiement,
                    'montant' => $total,
                    'mode' => $mode
                ]);
                $requete = $pdo->prepare(
                    "INSERT INTO recus (
                        reservation_id, numero_recu, montant
                    ) VALUES (:id, :numero, :montant)"
                );
                $requete->execute([
                    'id' => $reservationId,
                    'numero' => $numeroRecu,
                    'montant' => $total
                ]);
                $pdo->commit();
                $referenceCreee = $reference;
                $telephoneCree = $telephone;
                $succes = 'Réservation enregistrée avec succès !';
                $billetCree = true;
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $erreur = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Impossible d’enregistrer la réservation. Vérifie la base de données.';
            }
        }
    }
}
/* Charger la traversée pour afficher le formulaire. */
$traversee = null;
if ($idTraversee && $idTraversee > 0) {
    $requete = $pdo->prepare(
        "SELECT t.*, b.nom AS nom_bateau, b.capacite,
                COALESCE((
                    SELECT SUM(r.nombre_places)
                    FROM billets bi
                    INNER JOIN reservations r
                        ON r.id = bi.reservation_id
                    WHERE bi.traversee_id = t.id
                      AND bi.statut <> 'annule'
                      AND r.statut_paiement IN ('simule', 'en_attente')
                ), 0) AS places_reservees
         FROM traversees t
         INNER JOIN bateaux b ON b.id = t.bateau_id
         WHERE t.id = :id
         LIMIT 1"
    );
    $requete->execute(['id' => $idTraversee]);
    $traversee = $requete->fetch();
}
if (!$traversee && $succes === '') {
    $erreur = $erreur ?: 'Traversée introuvable. Retourne à la liste des départs.';
}
$restantes = $traversee
    ? max(0, (int)$traversee['capacite'] - (int)$traversee['places_reservees'])
    : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation - Gorée Express</title>
    <!-- CSS global de Gorée Express -->
    <link rel="stylesheet" href="css/style.css?v=4">
    <!-- Styles complémentaires propres à cette page -->
    <style>
        .confirmation-reservation {
            width: 100%;
            max-width: 1050px;
            margin: 30px auto;
        }
        .confirmation-message {
            background: var(--bleu-clair, #eaf2f8);
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-left: 5px solid var(--or, #d4af62);
            border-radius: 16px;
            padding: 28px 22px;
            margin-bottom: 24px;
            text-align: center;
            box-shadow: 0 8px 24px rgba(16, 40, 63, 0.06);
        }
        .confirmation-message h2 {
            color: var(--bleu-marine, #173653);
            margin: 12px 0;
        }
        .confirmation-message p {
            color: var(--gris, #64748b);
            line-height: 1.7;
            overflow-wrap: anywhere;
        }
        .confirmation-message strong {
            color: var(--bleu-marine, #173653);
        }
        .confirmation-icone {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--bleu-marine, #173653);
            color: #fff;
            border: 3px solid var(--or, #d4af62);
            font-size: 30px;
            font-weight: 700;
        }
        .billet-integre {
            width: 100%;
            background: var(--blanc, #fff);
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(16, 40, 63, 0.06);
        }
        .billet-integre iframe {
            display: block;
            width: 100%;
            height: 1400px;
            border: 0;
            background: #fff;
        }
        .confirmation-actions {
            display: flex;
            justify-content: center;
            align-items: stretch;
            flex-wrap: wrap;
            gap: 12px;
            margin: 25px 0;
        }
        .confirmation-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .confirmation-actions a:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 40, 63, 0.12);
        }
        .confirmation-actions a:first-child {
            background: var(--bleu-marine, #173653);
            color: #fff;
        }
        .confirmation-actions a:nth-child(2) {
            background: var(--bleu-clair, #eaf2f8);
            color: var(--bleu-marine, #173653);
            border: 1px solid var(--gris-clair, #e2e8f0);
        }
        .confirmation-actions a:last-child {
            background: var(--or-clair, #f8efd9);
            color: var(--bleu-marine, #173653);
            border: 1px solid var(--or, #d4af62);
        }
        .resume-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin: 22px 0;
            padding: 18px;
            border: 1px solid var(--gris-clair, #e2e8f0);
            border-left: 4px solid var(--or, #d4af62);
            border-radius: 12px;
            background: var(--bleu-pale, #f5f8fb);
        }
        .resume-total span {
            color: var(--gris, #64748b);
            font-weight: 600;
        }
        .resume-total strong {
            color: var(--bleu-marine, #173653);
            font-size: 1.3rem;
        }
        .texte-aide {
            color: var(--gris, #64748b);
            font-size: 0.9rem;
            line-height: 1.6;
            margin-top: 8px;
        }
        .places-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
            color: var(--gris, #64748b);
        }
        .places-info strong {
            color: var(--bleu-marine, #173653);
            background: var(--bleu-clair, #eaf2f8);
            border-radius: 8px;
            padding: 8px 12px;
        }
        @media (max-width: 600px) {
            .confirmation-reservation {
                margin: 18px auto;
            }
            .confirmation-message {
                padding: 22px 16px;
            }
            .billet-integre iframe {
                height: 1750px;
            }
            .confirmation-actions {
                flex-direction: column;
            }
            .confirmation-actions a {
                width: 100%;
                box-sizing: border-box;
            }
            .resume-total {
                align-items: flex-start;
                flex-direction: column;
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
<?php if ($succes !== '' && $billetCree): ?>
    <section class="confirmation-reservation">
        <div class="confirmation-message">
            <div class="confirmation-icone">✓</div>
            <h2>Réservation confirmée !</h2>
            <p>Ton billet électronique a été généré automatiquement.</p>
            <p>
                Référence :
                <strong><?= h($referenceCreee) ?></strong>
            </p>
            <p>Tu peux consulter les détails du billet et son QR code ci-dessous.</p>
        </div>
        <div class="billet-integre">
            <iframe
                title="Billet électronique Gorée Express"
                src="billet.php?<?= h(http_build_query([
                    'reference' => $referenceCreee,
                    'telephone' => $telephoneCree
                ])) ?>"
                loading="eager">
            </iframe>
        </div>
        <div class="confirmation-actions">
            <a class="bouton"
               href="recu.php?<?= h(http_build_query([
                   'reference' => $referenceCreee,
                   'telephone' => $telephoneCree
               ])) ?>">
                Voir mon reçu
            </a>
            <a class="bouton" href="historique.php">
                Mon historique
            </a>
            <a class="bouton" href="index.php">
                Retour à l'accueil
            </a>
        </div>
    </section>
<?php elseif ($traversee): ?>
    <section class="introduction">
        <span class="surtitre">Réservation maritime</span>
        <h2>Réservez votre billet</h2>
        <p>Complétez vos informations avant de confirmer.</p>
    </section>
    <?php if ($erreur !== ''): ?>
        <div class="message message-erreur"><?= h($erreur) ?></div>
    <?php endif; ?>
    <section class="carte">
        <div class="carte-titre">
            <div class="carte-icone">⛴️</div>
            <div>
                <h3><?= h($traversee['depart']) ?> → <?= h($traversee['destination']) ?></h3>
                <p><?= h($traversee['nom_bateau']) ?></p>
            </div>
        </div>
        <div class="places-info">
            <span>
                Départ le
                <?= h(date('d/m/Y à H:i', strtotime($traversee['date_depart']))) ?>
            </span>
            <strong><?= $restantes ?> place(s) restante(s)</strong>
        </div>
    </section>
    <?php if (
        $restantes > 0 &&
        $traversee['statut'] === 'programmee' &&
        strtotime($traversee['date_depart']) > time()
    ): ?>
        <section class="carte">
            <form method="post" action="reservation.php?traversee=<?= (int)$traversee['id'] ?>">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="traversee_id" value="<?= (int)$traversee['id'] ?>">
                <div class="ligne-formulaire">
                    <div class="groupe">
                        <label for="nom">Nom *</label>
                        <input id="nom" name="nom" maxlength="100" required>
                    </div>
                    <div class="groupe">
                        <label for="prenom">Prénom *</label>
                        <input id="prenom" name="prenom" maxlength="100" required>
                    </div>
                </div>
                <div class="groupe">
                    <label for="telephone">Téléphone *</label>
                    <input id="telephone" name="telephone" type="tel" maxlength="30" required>
                </div>
                <div class="groupe">
                    <label for="email">E-mail (facultatif)</label>
                    <input id="email" name="email" type="email" maxlength="190">
                </div>
                <div class="groupe">
                    <label for="profil">Catégorie de voyageur *</label>
                    <select id="profil" name="profil" required>
                        <?php foreach ($profils as $cle => $libelle): ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="groupe">
                    <label for="categorie_passager">Type de billet *</label>
                    <select id="categorie_passager" name="categorie_passager" required>
                        <?php foreach ($categories as $cle => $libelle): ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="groupe">
                    <label for="nombre_places">Nombre de places *</label>
                    <select id="nombre_places" name="nombre_places" required>
                        <?php for ($i = 1; $i <= min(10, $restantes); $i++): ?>
                            <option value="<?= $i ?>">
                                <?= $i ?> place<?= $i > 1 ? 's' : '' ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="groupe">
                    <label for="mode_paiement">Mode de paiement *</label>
                    <select id="mode_paiement" name="mode_paiement" required>
                        <?php foreach ($modes as $cle => $libelle): ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="texte-aide">
                        Paiement simulé : aucun argent ne sera débité.
                    </p>
                </div>
                <div class="resume-total">
                    <span>Montant total estimé</span>
                    <strong id="montant-total">1 500 FCFA</strong>
                </div>
                <button class="bouton" type="submit">
                    Confirmer la réservation →
                </button>
            </form>
        </section>
    <?php else: ?>
        <div class="message message-erreur">
            Cette traversée est complète ou n'est plus réservable.
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php if ($erreur !== ''): ?>
        <div class="message message-erreur"><?= h($erreur) ?></div>
    <?php endif; ?>
    <p><a href="index.php">Retour à la liste des traversées</a></p>
<?php endif; ?>
</main>
<footer class="pied-page">
    <p><strong>Gorée Express</strong> — Dakar ⇄ Île de Gorée</p>
    <p>Prototype avec paiement simulé.</p>
</footer>
<script>
const tarifs = <?= json_encode($tarifs, JSON_UNESCAPED_UNICODE) ?>;
const profil = document.getElementById('profil');
const categorie = document.getElementById('categorie_passager');
const nombre = document.getElementById('nombre_places');
const montant = document.getElementById('montant-total');
function actualiserMontant() {
    if (!profil || !categorie || !nombre || !montant) {
        return;
    }
    const prix = Number(
        tarifs[categorie.value]?.[profil.value] || 0
    );
    const total = prix * Number(nombre.value || 1);
    montant.textContent =
        new Intl.NumberFormat('fr-FR').format(total) + ' FCFA';
}
if (profil && categorie && nombre) {
    profil.addEventListener('change', actualiserMontant);
    categorie.addEventListener('change', actualiserMontant);
    nombre.addEventListener('change', actualiserMontant);
    actualiserMontant();
}
</script>
</body>
</html>