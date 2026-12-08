<?php
require_once __DIR__ . '/connexion.php';

$dateRecherche = $_GET['date'] ?? date('Y-m-d');
$departRecherche = $_GET['depart'] ?? '';
$destinationRecherche = $_GET['destination'] ?? '';

$erreur = '';

$dateObjet = DateTimeImmutable::createFromFormat('!Y-m-d', $dateRecherche);
$dateValide = $dateObjet !== false
    && $dateObjet->format('Y-m-d') === $dateRecherche;

if (!$dateValide) {
    $dateRecherche = date('Y-m-d');
    $erreur = 'La date sélectionnée est invalide.';
}

if (!in_array($departRecherche, ['', 'Dakar', 'Gorée'], true)) {
    $departRecherche = '';
}

if (!in_array($destinationRecherche, ['', 'Dakar', 'Gorée'], true)) {
    $destinationRecherche = '';
}

if (
    $departRecherche !== '' &&
    $destinationRecherche !== '' &&
    $departRecherche === $destinationRecherche
) {
    $departRecherche = '';
    $destinationRecherche = '';
    $erreur = 'Le départ et la destination doivent être différents.';
}

/*
 * Tarifs aller-retour en FCFA.
 * Ces valeurs doivent correspondre à celles de reservation.php.
 */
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

$profils = [
    'non_resident' => 'Non-résident en Afrique',
    'resident' => 'Résident en Afrique',
    'senegalais' => 'National',
    'goreen' => 'Goréen'
];

function h($valeur): string
{
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

function heureFr(?string $date): string
{
    return $date ? date('H:i', strtotime($date)) : 'Non précisée';
}

function prixFr(int $prix): string
{
    return number_format($prix, 0, ',', ' ') . ' FCFA';
}

$sql = "
    SELECT
        t.id,
        t.depart,
        t.destination,
        t.date_depart,
        t.date_arrivee,
        t.statut,
        b.nom AS nom_bateau,
        b.capacite,
        COALESCE(SUM(
            CASE
                WHEN bi.id IS NOT NULL
                 AND bi.statut <> 'annule'
                THEN r.nombre_places
                ELSE 0
            END
        ), 0) AS places_reservees
    FROM traversees t
    INNER JOIN bateaux b ON b.id = t.bateau_id
    LEFT JOIN billets bi ON bi.traversee_id = t.id
    LEFT JOIN reservations r ON r.id = bi.reservation_id
    WHERE DATE(t.date_depart) = :date
      AND t.statut = 'programmee'
      AND b.statut = 'actif'
";

$params = ['date' => $dateRecherche];

if ($departRecherche !== '') {
    $sql .= " AND t.depart = :depart";
    $params['depart'] = $departRecherche;
}

if ($destinationRecherche !== '') {
    $sql .= " AND t.destination = :destination";
    $params['destination'] = $destinationRecherche;
}

$sql .= "
    GROUP BY
        t.id, t.depart, t.destination,
        t.date_depart, t.date_arrivee, t.statut,
        b.nom, b.capacite
    ORDER BY t.date_depart ASC
";

$requete = $pdo->prepare($sql);
$requete->execute($params);
$traversees = $requete->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gorée Express | Réservation de traversées</title>

    <link rel="stylesheet" href="css/style.css?v=3">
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

        <span class="badge-securite">Dakar ⇄ Gorée</span>
    </div>
</header>

<main class="conteneur">

    <section class="introduction">
        <span class="surtitre">Voyage maritime</span>
        <h2>Préparez votre traversée</h2>
        <p>
            Consultez les départs disponibles, les places restantes
            et les tarifs avant de réserver.
        </p>
    </section>

    <?php if ($erreur !== ''): ?>
        <div class="message message-erreur">
            <?= h($erreur) ?>
        </div>
    <?php endif; ?>

    <section class="carte">
        <div class="carte-titre">
            <div class="carte-icone">🔎</div>
            <div>
                <h3>Rechercher une traversée</h3>
                <p>Sélectionnez votre trajet et votre date.</p>
            </div>
        </div>

        <form method="get" action="index.php">

            <div class="ligne-formulaire">

                <div class="groupe">
                    <label for="depart">Lieu de départ</label>

                    <select id="depart" name="depart">
                        <option value="">Tous les départs</option>

                        <option value="Dakar"
                            <?= $departRecherche === 'Dakar' ? 'selected' : '' ?>>
                            Dakar
                        </option>

                        <option value="Gorée"
                            <?= $departRecherche === 'Gorée' ? 'selected' : '' ?>>
                            Île de Gorée
                        </option>
                    </select>
                </div>

                <div class="groupe">
                    <label for="destination">Destination</label>

                    <select id="destination" name="destination">
                        <option value="">Toutes les destinations</option>

                        <option value="Gorée"
                            <?= $destinationRecherche === 'Gorée' ? 'selected' : '' ?>>
                            Île de Gorée
                        </option>

                        <option value="Dakar"
                            <?= $destinationRecherche === 'Dakar' ? 'selected' : '' ?>>
                            Dakar
                        </option>
                    </select>
                </div>

            </div>

            <div class="groupe">
                <label for="date">Date du voyage</label>

                <input
                    type="date"
                    id="date"
                    name="date"
                    min="<?= h(date('Y-m-d')) ?>"
                    value="<?= h($dateRecherche) ?>"
                    required
                >
            </div>

            <button type="submit" class="bouton">
                Rechercher les traversées
            </button>

        </form>
    </section>

    <section class="section-traversees">

        <div class="section-entete">
            <div>
                <h2>Traversées disponibles</h2>
                <p>
                    Départs du
                    <?= h(date('d/m/Y', strtotime($dateRecherche))) ?>
                </p>
            </div>

            <span class="compteur">
                <?= count($traversees) ?> départ(s)
            </span>
        </div>

        <?php if (count($traversees) === 0): ?>

            <div class="carte billet-vide">
                <div class="illustration">⛴️</div>
                <h3>Aucune traversée trouvée</h3>
                <p>
                    Aucun départ n'est enregistré pour cette date.
                    Essaie une autre date ou un autre trajet.
                </p>
            </div>

        <?php else: ?>

            <div class="liste-traversees">

                <?php foreach ($traversees as $traversee): ?>

                    <?php
                    $capacite = (int)$traversee['capacite'];
                    $reservees = (int)$traversee['places_reservees'];
                    $restantes = max(0, $capacite - $reservees);

                    $pourcentagePlaces = $capacite > 0
                        ? min(100, ($restantes / $capacite) * 100)
                        : 0;
                    ?>

                    <article class="carte carte-traversee">

                        <div class="traversee-haut">
                            <span class="nom-bateau">
                                ⛴️ <?= h($traversee['nom_bateau']) ?>
                            </span>

                            <?php if ($restantes > 0): ?>
                                <span class="statut statut-valide">
                                    Disponible
                                </span>
                            <?php else: ?>
                                <span class="statut statut-annule">
                                    Complet
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="trajet">

                            <div>
                                <div class="ville-petit">Départ</div>

                                <div class="ville-nom">
                                    <?= h($traversee['depart']) ?>
                                </div>

                                <strong class="heure">
                                    <?= h(heureFr($traversee['date_depart'])) ?>
                                </strong>
                            </div>

                            <div class="fleche-trajet">➜</div>

                            <div>
                                <div class="ville-petit">Destination</div>

                                <div class="ville-nom">
                                    <?= h($traversee['destination']) ?>
                                </div>

                                <strong class="heure">
                                    <?= h(heureFr($traversee['date_arrivee'])) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="places-info">
                            <span>Capacité : <?= $capacite ?> places</span>

                            <strong>
                                <?= $restantes ?> place(s) restante(s)
                            </strong>
                        </div>

                        <div class="barre-places">
                            <div style="width: <?= $pourcentagePlaces ?>%"></div>
                        </div>

                        <!-- Tarifs aller-retour -->
                        <section class="tarifs-traversee">

                            <h3>Tarifs aller-retour</h3>

                            <p class="tarifs-description">
                                Prix par personne, selon votre profil.
                            </p>

                            <div class="table-tarifs-wrapper">
                                <table class="table-tarifs">

                                    <thead>
                                        <tr>
                                            <th>Profil</th>
                                            <th>Enfant</th>
                                            <th>Adulte</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($profils as $cle => $libelle): ?>
                                            <tr>
                                                <td><?= h($libelle) ?></td>
                                                <td><?= h(prixFr($tarifs['enfant'][$cle])) ?></td>
                                                <td><?= h(prixFr($tarifs['adulte'][$cle])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>

                                </table>
                            </div>

                        </section>

                        <?php if ($restantes > 0): ?>

                            <a
                                class="bouton lien-bouton"
                                href="reservation.php?traversee=<?= (int)$traversee['id'] ?>"
                            >
                                Réserver cette traversée →
                            </a>

                        <?php else: ?>

                            <button class="bouton" type="button" disabled>
                                Traversée complète
                            </button>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="carte informations">
        <h3>Comment réserver ?</h3>

        <div class="ligne-informations">

            <div>
                <strong>1. Choisissez</strong>
                <p>Votre trajet, votre date et votre départ.</p>
            </div>

            <div>
                <strong>2. Réservez</strong>
                <p>Renseignez vos informations et le nombre de places.</p>
            </div>

            <div>
                <strong>3. Recevez</strong>
                <p>Retrouvez votre billet et votre reçu après confirmation.</p>
            </div>

        </div>
    </section>

</main>

<footer class="pied-page">
    <p><strong>Gorée Express</strong> — Dakar ⇄ Île de Gorée</p>
    <p>Prototype de réservation maritime.</p>
</footer>

</body>
</html>