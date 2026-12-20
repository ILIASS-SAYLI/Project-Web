<?php
/* Sponsors et montants versés pour les événements du club (RG13, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();
$nc = $club['num_club'];

$errors = [];
$sp = ['num_sponsor' => '', 'nom' => '', 'telephone' => '', 'email' => ''];
$fin = ['num_sponsor' => '', 'num_evenement' => '', 'montant' => ''];

/** L'événement appartient-il au club du responsable ? (RG14) */
function evenement_du_club(int $num, int $nc): bool
{
    return (bool) q('SELECT 1 FROM evenement WHERE num_evenement = ? AND num_club = ?', [$num, $nc])->fetch();
}

if (is_post()) {
    check_csrf();
    $action = post('action');

    if ($action === 'sponsor') {                      // ajout / modification d'un sponsor
        foreach ($sp as $k => $_) $sp[$k] = post($k);
        if ($sp['nom'] === '' || mb_strlen($sp['nom']) > 100) $errors[] = 'Le nom du sponsor est obligatoire (100 caractères max).';
        if (!preg_match('/^[0-9+][0-9 .\-]{7,19}$/', $sp['telephone'])) $errors[] = 'Le téléphone est invalide (8 à 20 chiffres).';
        if (!filter_var($sp['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'L\'adresse e-mail du sponsor est invalide.';
        if (!$errors) {
            try {
                if ($sp['num_sponsor'] !== '') {
                    q('UPDATE sponsor SET nom = ?, telephone = ?, email = ? WHERE num_sponsor = ?',
                      [$sp['nom'], $sp['telephone'], $sp['email'], (int) $sp['num_sponsor']]);
                    flash('success', 'Sponsor modifié.');
                } else {
                    q('INSERT INTO sponsor (nom, telephone, email) VALUES (?, ?, ?)', [$sp['nom'], $sp['telephone'], $sp['email']]);
                    flash('success', 'Sponsor « ' . $sp['nom'] . ' » enregistré.');
                }
                redirect('responsable/sponsors.php');
            } catch (PDOException $e) {
                $errors[] = $e->errorInfo[1] == 1062 ? 'Un sponsor porte déjà ce nom.' : db_error($e);
            }
        }
    } elseif ($action === 'financement') {            // ajout / modification d'un montant
        foreach ($fin as $k => $_) $fin[$k] = post($k);
        $s = filter_var($fin['num_sponsor'], FILTER_VALIDATE_INT);
        $ev = filter_var($fin['num_evenement'], FILTER_VALIDATE_INT);
        $m = filter_var(str_replace(',', '.', $fin['montant']), FILTER_VALIDATE_FLOAT);
        if (!$s || !q('SELECT 1 FROM sponsor WHERE num_sponsor = ?', [$s])->fetch()) $errors[] = 'Choisissez un sponsor.';
        if (!$ev || !evenement_du_club($ev, $nc)) $errors[] = 'RG14 : choisissez un événement de votre club.';
        if ($m === false || $m < 0.01 || $m > 99999999) $errors[] = 'Le montant doit être un nombre positif.';
        if (!$errors) {
            // RG13 : un seul montant par sponsor et par événement ; s'il existe, on le met à jour
            q('INSERT INTO financement (num_sponsor, num_evenement, montant) VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE montant = VALUES(montant)', [$s, $ev, round($m, 2)]);
            flash('success', 'Montant enregistré : ' . money($m) . '.');
            redirect('responsable/sponsors.php');
        }
    } elseif ($action === 'supprimer_financement') {
        $s = (int) post('num_sponsor');
        $ev = (int) post('num_evenement');
        if (!evenement_du_club($ev, $nc)) {
            flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
        } else {
            q('DELETE FROM financement WHERE num_sponsor = ? AND num_evenement = ?', [$s, $ev]);
            flash('success', 'Financement supprimé.');
        }
        redirect('responsable/sponsors.php');
    } elseif ($action === 'supprimer_sponsor') {
        $s = (int) post('num_sponsor');
        try {
            q('DELETE FROM sponsor WHERE num_sponsor = ?', [$s]);
            flash('success', 'Sponsor supprimé.');
        } catch (PDOException $e) {
            flash('error', 'Ce sponsor finance encore au moins un événement : supprimez d\'abord ses financements.');
        }
        redirect('responsable/sponsors.php');
    }
}

// Pré-remplissage du formulaire de modification d'un sponsor
if (!is_post() && ($edit = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT))) {
    $sp = q('SELECT num_sponsor, nom, telephone, email FROM sponsor WHERE num_sponsor = ?', [$edit])->fetch() ?: $sp;
}

$sponsors = q('SELECT s.*, (SELECT COUNT(*) FROM financement f WHERE f.num_sponsor = s.num_sponsor) AS nb
               FROM sponsor s ORDER BY s.nom')->fetchAll();
$evenements = q('SELECT num_evenement, titre, date_evenement FROM evenement WHERE num_club = ? ORDER BY date_evenement DESC', [$nc])->fetchAll();
$financements = q('SELECT f.num_sponsor, f.num_evenement, f.montant, s.nom AS sponsor, e.titre, e.date_evenement
                   FROM financement f JOIN sponsor s ON s.num_sponsor = f.num_sponsor
                   JOIN evenement e ON e.num_evenement = f.num_evenement
                   WHERE e.num_club = ? ORDER BY e.date_evenement DESC, s.nom', [$nc])->fetchAll();
$total = array_sum(array_column($financements, 'montant'));

$title = 'Sponsors · ' . $club['nom'];
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<div class="card">
    <div class="toolbar">
        <h2>Montants versés pour les événements du club</h2>
        <strong>Total : <?= money($total) ?></strong>
    </div>
    <?php if (!$financements): ?>
        <p class="empty">Aucun financement enregistré.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Date</th><th>Sponsor</th><th class="num">Montant</th><th></th></tr>
        <?php foreach ($financements as $f): ?>
        <tr>
            <td><?= e($f['titre']) ?></td>
            <td><?= date_fr($f['date_evenement']) ?></td>
            <td><?= e($f['sponsor']) ?></td>
            <td class="num"><?= money($f['montant']) ?></td>
            <td class="actions">
                <form method="post" data-confirm="Supprimer ce financement ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="supprimer_financement">
                    <input type="hidden" name="num_sponsor" value="<?= $f['num_sponsor'] ?>">
                    <input type="hidden" name="num_evenement" value="<?= $f['num_evenement'] ?>">
                    <button class="btn btn-small btn-danger">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>

    <h2 style="margin-top:22px">Enregistrer un montant</h2>
    <form method="post" class="form-grid js-validate" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="financement">
        <div class="field">
            <label for="f_sponsor">Sponsor</label>
            <select id="f_sponsor" name="num_sponsor" data-required="Choisissez un sponsor.">
                <option value="">— Choisir —</option>
                <?php foreach ($sponsors as $s): ?>
                    <option value="<?= $s['num_sponsor'] ?>" <?= $fin['num_sponsor'] == $s['num_sponsor'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f_ev">Événement</label>
            <select id="f_ev" name="num_evenement" data-required="Choisissez un événement.">
                <option value="">— Choisir —</option>
                <?php foreach ($evenements as $ev): ?>
                    <option value="<?= $ev['num_evenement'] ?>" <?= $fin['num_evenement'] == $ev['num_evenement'] ? 'selected' : '' ?>>
                        <?= e($ev['titre']) ?> (<?= date_fr($ev['date_evenement']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f_montant">Montant (DH)</label>
            <input type="number" step="0.01" id="f_montant" name="montant" value="<?= e($fin['montant']) ?>"
                   data-required="Saisissez le montant." data-min="0.01" data-range-msg="Le montant doit être positif.">
        </div>
        <div class="field" style="justify-content:flex-end"><button class="btn" type="submit">Enregistrer</button></div>
    </form>
    <p class="muted">Si ce sponsor a déjà financé cet événement, le montant est remplacé (un seul montant par sponsor et par événement).</p>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Sponsors</h2>
        <div class="table-wrap"><table>
            <tr><th>Nom</th><th>Contact</th><th></th></tr>
            <?php foreach ($sponsors as $s): ?>
            <tr>
                <td><?= e($s['nom']) ?><br><small class="muted"><?= $s['nb'] ?> financement(s)</small></td>
                <td><?= e($s['telephone']) ?><br><small><?= e($s['email']) ?></small></td>
                <td class="actions">
                    <a class="btn btn-small btn-outline" href="?edit=<?= $s['num_sponsor'] ?>">Modifier</a>
                    <?php if (!$s['nb']): ?>
                    <form method="post" data-confirm="Supprimer le sponsor « <?= e($s['nom']) ?> » ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="supprimer_sponsor">
                        <input type="hidden" name="num_sponsor" value="<?= $s['num_sponsor'] ?>">
                        <button class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="card">
        <h2><?= $sp['num_sponsor'] !== '' ? 'Modifier le sponsor' : 'Nouveau sponsor' ?></h2>
        <form method="post" class="js-validate" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sponsor">
            <input type="hidden" name="num_sponsor" value="<?= e((string) $sp['num_sponsor']) ?>">
            <div class="field">
                <label for="s_nom">Nom</label>
                <input type="text" id="s_nom" name="nom" value="<?= e($sp['nom']) ?>" maxlength="100" data-required="Le nom est obligatoire.">
            </div>
            <div class="field">
                <label for="s_tel">Téléphone</label>
                <input type="tel" id="s_tel" name="telephone" value="<?= e($sp['telephone']) ?>" data-required="Le téléphone est obligatoire."
                       data-pattern="[0-9+][0-9 .\-]{7,19}" data-pattern-msg="Téléphone invalide (8 à 20 chiffres).">
            </div>
            <div class="field">
                <label for="s_email">E-mail</label>
                <input type="email" id="s_email" name="email" value="<?= e($sp['email']) ?>" data-required="L'e-mail est obligatoire."
                       data-email="Adresse e-mail invalide.">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Enregistrer</button>
                <?php if ($sp['num_sponsor'] !== ''): ?><a class="btn btn-outline" href="sponsors.php">Annuler</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
