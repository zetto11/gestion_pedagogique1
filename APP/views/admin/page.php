
<?php
$e = static fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
?>

<?php if (!empty($message)): ?>
    <div class="alert-success auto-message">
        <?= $e($message) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert-error auto-message">
        <?= $e($error) ?>
    </div>
<?php endif; ?>

<script>
document.querySelectorAll('.auto-message').forEach(message => {
    setTimeout(() => {
        message.style.opacity = '0';

        setTimeout(() => {
            message.remove();
        }, 400);
    }, 3000);
});
</script>


<?php if ($page === 'edit_student' && $editStudent): ?>

    <form method="POST" action="index.php?route=admin&page=edit_student&id=<?= (int) $_GET['id'] ?>">

        <label>CNE</label>
        <input type="text" name="CNE" value="<?= $e($editStudent['CNE']) ?>" required>

        <label>Nom</label>
        <input type="text" name="nom" value="<?= $e($editStudent['nom']) ?>" required>

        <label>Prénom</label>
        <input type="text" name="prenom" value="<?= $e($editStudent['prenom']) ?>" required>

        <label>Date de naissance</label>
        <input type="date" name="date_naissance" value="<?= $e($editStudent['date_naissance'] ?? '') ?>">

        <label>Téléphone</label>
        <input type="tel" name="telephone" value="<?= $e($editStudent['telephone'] ?? '') ?>">

        <label>Adresse</label>
        <textarea name="adresse"><?= $e($editStudent['adresse'] ?? '') ?></textarea>

        <button type="submit">Enregistrer les modifications</button>
    </form>


<?php elseif ($page === 'edit_teacher' && $editTeacher): ?>

    <form method="POST" action="index.php?route=admin&page=edit_teacher&id=<?= (int) $_GET['id'] ?>">

        <label>Matricule</label>
        <input type="text" name="matricule" value="<?= $e($editTeacher['matricule']) ?>" required>

        <label>Nom</label>
        <input type="text" name="nom" value="<?= $e($editTeacher['nom']) ?>" required>

        <label>Prénom</label>
        <input type="text" name="prenom" value="<?= $e($editTeacher['prenom']) ?>" required>

        <label>Téléphone</label>
        <input type="tel" name="telephone" value="<?= $e($editTeacher['telephone'] ?? '') ?>">

        <label>Spécialité</label>
        <input type="text" name="specialite" value="<?= $e($editTeacher['specialite'] ?? '') ?>">

        <button type="submit">Enregistrer les modifications</button>
    </form>


<?php elseif ($page === 'profile'): ?>

    <?php if ($profile): ?>

        <?php
        $adminProfileLabels = [
            'id_utilisateur' => 'ID',
            'nom_utilisateur' => 'Nom d’utilisateur',
            'email' => 'Email',
            'role' => 'Rôle'
        ];
        ?>

        <div class="profile-information">

            <?php foreach ($profile as $key => $value): ?>
                <p>
                    <strong>
                        <?= $e($adminProfileLabels[$key] ?? ucfirst(str_replace('_', ' ', $key))) ?> :
                    </strong>

                    <?= $e(($value !== null && $value !== '') ? $value : '—') ?>
                </p>
            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>Profil administrateur introuvable.</p>

    <?php endif; ?>


<?php elseif ($page === 'overview'): ?>
    <section class="dashboard-welcome">
        <div><span class="dashboard-eyebrow">SYNTHÈSE ACADÉMIQUE</span>
            <h2>Bonjour, <?= $e($userName) ?></h2>
            <p>Les indicateurs et graphiques sont calculés à partir des données enregistrées.</p>
        </div><span class="dashboard-welcome-mark" aria-hidden="true">✦</span>
    </section>

    <section class="dashboard-kpi-grid" aria-label="Indicateurs principaux">
        <?php foreach ($stats as $stat): ?>
            <article class="dashboard-kpi-card">
                <span class="dashboard-kpi-icon" aria-hidden="true"><?= $e($stat['icon']) ?></span>
                <span class="dashboard-kpi-label"><?= $e($stat['label']) ?></span>
                <strong><?= $stat['value'] === null ? '—' : $e(is_float($stat['value']) ? number_format($stat['value'], 2, ',', ' ') : number_format((int) $stat['value'], 0, ',', ' ')) ?></strong>
                <?php if ($stat['label'] === 'Moyenne générale / 20'): ?><small>Notes validées, normalisées sur 20</small><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="dashboard-charts" aria-label="Statistiques académiques">
        <?php
        $chartTitle = 'Étudiants par filière';
        $chartSubtitle = 'Inscriptions validées · étudiants distincts';
        $chartType = 'bar';
        $chartItems = $charts['studentsByFiliere'];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Inscriptions par année universitaire';
        $chartSubtitle = 'Toutes les inscriptions enregistrées';
        $chartType = 'line';
        $chartItems = $charts['registrationsByYear'];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Distribution des notes';
        $chartSubtitle = 'Notes validées, converties sur 20';
        $chartType = 'bar';
        $chartItems = $charts['gradeDistribution'];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Moyenne par module';
        $chartSubtitle = 'Moyennes des notes validées, sur 20';
        $chartType = 'bar';
        $chartItems = $charts['averageByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Évaluations par type';
        $chartSubtitle = 'Nombre d’évaluations enregistrées';
        $chartType = 'donut';
        $chartItems = $charts['evaluationsByType'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        ?>
    </section>

<?php elseif ($page === 'announcements'): ?>
    <?php $announcementEdit = $announcementEdit ?? null; ?>
    <section class="announcement-admin-intro">
        <div><span class="dashboard-eyebrow">COMMUNICATION</span><h2><?= $announcementEdit ? 'Modifier l’annonce' : 'Publier une annonce' ?></h2>
            <p>Les annonces publiées ne sont visibles que par les rôles sélectionnés.</p></div>
    </section>
    <form class="announcement-form" method="POST" action="index.php?route=admin&amp;page=announcements<?= $announcementEdit ? '&amp;edit=' . (int) $announcementEdit['id_annonce'] : '' ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($announcementCsrfToken) ?>">
        <?php if ($announcementEdit): ?><input type="hidden" name="id_annonce" value="<?= (int) $announcementEdit['id_annonce'] ?>"><input type="hidden" name="update_announcement" value="1"><?php else: ?><input type="hidden" name="create_announcement" value="1"><?php endif; ?>
        <label for="announcement-title">Titre</label>
        <input id="announcement-title" name="titre" type="text" maxlength="150" required value="<?= $e($announcementEdit['titre'] ?? '') ?>">
        <label for="announcement-content">Contenu</label>
        <textarea id="announcement-content" name="contenu" rows="5" required><?= $e($announcementEdit['contenu'] ?? '') ?></textarea>
        <div class="announcement-form-row">
            <div><label for="announcement-recipients">Destinataires</label>
                <select id="announcement-recipients" name="destinataires" required>
                    <?php foreach (['ETUDIANT'=>'Étudiants uniquement','ENSEIGNANT'=>'Enseignants uniquement','TOUS'=>'Étudiants et enseignants'] as $value=>$label): ?>
                        <option value="<?= $e($value) ?>" <?= ($announcementEdit['destinataires'] ?? 'TOUS') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="announcement-expiration">Date d’expiration <span>(facultative)</span></label>
                <input id="announcement-expiration" name="date_expiration" type="date" value="<?= $e($announcementEdit['date_expiration'] ?? '') ?>">
            </div>
            <div><label for="announcement-status">Statut</label>
                <select id="announcement-status" name="statut"><option value="PUBLIEE" <?= ($announcementEdit['statut'] ?? 'PUBLIEE') === 'PUBLIEE' ? 'selected' : '' ?>>Publiée</option><option value="BROUILLON" <?= ($announcementEdit['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option></select>
            </div>
        </div>
        <div class="announcement-form-actions"><button type="submit" class="dashboard-primary-button"><?= $announcementEdit ? 'Enregistrer les modifications' : 'Publier l’annonce' ?></button><?php if ($announcementEdit): ?><a href="index.php?route=admin&amp;page=announcements">Annuler</a><?php endif; ?></div>
    </form>

    <section class="announcement-list-section">
        <div class="announcement-list-heading"><div><h2>Annonces existantes</h2><p><?= count($announcements) ?> résultat(s)</p></div>
            <form class="announcement-filters" method="GET" action="index.php"><input type="hidden" name="route" value="admin"><input type="hidden" name="page" value="announcements">
                <input type="search" name="q" placeholder="Rechercher une annonce" value="<?= $e($announcementSearch) ?>" aria-label="Rechercher une annonce">
                <select name="recipient" aria-label="Filtrer par destinataire"><option value="">Tous les destinataires</option><?php foreach (['ETUDIANT'=>'Étudiants','ENSEIGNANT'=>'Enseignants','TOUS'=>'Tous'] as $value=>$label): ?><option value="<?= $e($value) ?>" <?= $announcementRecipient === $value ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select>
                <button type="submit">Filtrer</button>
            </form>
        </div>
        <?php if (!$announcements): ?><p class="announcement-empty">Aucune annonce ne correspond à cette recherche.</p><?php else: ?>
            <div class="announcement-admin-list">
                <?php foreach ($announcements as $announcement): ?>
                    <article class="announcement-admin-card">
                        <div class="announcement-admin-card-main"><div class="announcement-card-meta"><span class="announcement-audience"><?= $e($announcement['destinataires'] === 'ETUDIANT' ? 'Étudiants' : ($announcement['destinataires'] === 'ENSEIGNANT' ? 'Enseignants' : 'Étudiants + enseignants')) ?></span><span class="announcement-status <?= $announcement['statut'] === 'PUBLIEE' ? 'is-published' : 'is-draft' ?>"><?= $e($announcement['statut'] === 'PUBLIEE' ? 'Publiée' : 'Brouillon') ?></span></div>
                            <h3><?= $e($announcement['titre']) ?></h3><p><?= nl2br($e($announcement['contenu'])) ?></p>
                            <small><?= $announcement['date_publication'] ? 'Publication : ' . $e(date('d/m/Y à H:i', strtotime($announcement['date_publication']))) : 'Pas encore publiée' ?><?= $announcement['date_expiration'] ? ' · Expire le ' . $e(date('d/m/Y', strtotime($announcement['date_expiration']))) : '' ?></small>
                        </div><div class="announcement-actions"><a href="index.php?route=admin&amp;page=announcements&amp;edit=<?= (int) $announcement['id_annonce'] ?>">Modifier</a><form method="POST" action="index.php?route=admin&amp;page=announcements" onsubmit="return confirm('Supprimer cette annonce ?');"><input type="hidden" name="csrf_token" value="<?= $e($announcementCsrfToken) ?>"><input type="hidden" name="id_annonce" value="<?= (int) $announcement['id_annonce'] ?>"><button type="submit" name="delete_announcement" value="1">Supprimer</button></form></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>


<?php elseif ($page === 'students'): ?>

    <details class="teachers-add">
        <summary>+ Ajouter un étudiant</summary>

        <form action="index.php?route=admin&page=students" method="POST">
            <input type="hidden" name="create_student" value="1">

            <h3>Informations du compte</h3>

            <label for="nom_utilisateur">Nom d'utilisateur</label>
            <input type="text" id="nom_utilisateur" name="nom_utilisateur" required>

            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>

            <h3>Informations de l'étudiant</h3>

            <label for="CNE">CNE</label>
            <input type="text" id="CNE" name="CNE" required>

            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required>

            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" required>

            <label for="date_naissance">Date de naissance</label>
            <input type="date" id="date_naissance" name="date_naissance">

            <label for="telephone">Téléphone</label>
            <input type="tel" id="telephone" name="telephone">

            <label for="adresse">Adresse</label>
            <textarea id="adresse" name="adresse"></textarea>

            <button type="submit">Ajouter l'étudiant</button>
        </form>
    </details>

    <?php if (empty($records)): ?>

        <p>Aucun étudiant disponible.</p>

    <?php else: ?>

        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= $e($column) ?></th>
                    <?php endforeach; ?>

                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <td><?= $e($record[$column] ?? '') ?></td>
                        <?php endforeach; ?>

                        <td>
                            <a href="index.php?route=admin&page=edit_student&id=<?= (int) $record['id_etudiant'] ?>">
                                Modifier
                            </a>

                            <form method="POST"
                                  action="index.php?route=admin&page=delete_student"
                                  onsubmit="return confirm('Voulez-vous vraiment supprimer cet étudiant ?');">

                                <input type="hidden" name="id" value="<?= (int) $record['id_etudiant'] ?>">

                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>


<?php elseif ($page === 'teachers'): ?>

    <details class="teachers-add">
        <summary>+ Ajouter un enseignant</summary>

        <form method="POST" action="index.php?route=admin&page=teachers">
            <input type="hidden" name="create_teacher" value="1">

            <h3>Informations du compte</h3>

            <label>Nom d'utilisateur</label>
            <input type="text" name="nom_utilisateur" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Mot de passe</label>
            <input type="password" name="password" required>

            <h3>Informations de l'enseignant</h3>

            <label>Matricule</label>
            <input type="text" name="matricule" required>

            <label>Nom</label>
            <input type="text" name="nom" required>

            <label>Prénom</label>
            <input type="text" name="prenom" required>

            <label>Téléphone</label>
            <input type="tel" name="telephone">

            <label>Spécialité</label>
            <input type="text" name="specialite">

            <button type="submit">Ajouter l'enseignant</button>
        </form>
    </details>

    <?php if (empty($records)): ?>

        <p>Aucun enseignant disponible.</p>

    <?php else: ?>

        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= $e($column) ?></th>
                    <?php endforeach; ?>

                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <td><?= $e($record[$column] ?? '') ?></td>
                        <?php endforeach; ?>

                        <td>
                            <a href="index.php?route=admin&page=edit_teacher&id=<?= (int) $record['id_enseignant'] ?>">
                                Modifier
                            </a>

                            <form method="POST"
                                  action="index.php?route=admin&page=delete_teacher"
                                  onsubmit="return confirm('Voulez-vous vraiment supprimer cet enseignant ?');">

                                <input type="hidden" name="id" value="<?= (int) $record['id_enseignant'] ?>">

                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>


<?php else: ?>

    <?php if (empty($records)): ?>

        <p>Aucune donnée disponible.</p>

    <?php else: ?>

        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= $e($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <td><?= $e($record[$column] ?? '') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

<?php endif; ?>
