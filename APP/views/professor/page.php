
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
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.auto-message').forEach(message => {
        setTimeout(() => {
            message.style.transition = 'opacity 0.5s ease';
            message.style.opacity = '0';

            setTimeout(() => {
                message.remove();
            }, 500);
        }, 3000);
    });
});
</script>


<?php if (!$profile): ?>

    <?php
    $emptyTitle = 'Profil académique introuvable';
    $emptyMessage = 'Le compte connecté n’a pas encore de profil associé dans la table Enseignant.';
    require dirname(__DIR__) . '/shared/empty-state.php';
    ?>


<?php elseif ($page === 'overview'): ?>
    <?php
    $kpiCards = [
        ['Mes modules', $stats['modules'] ?? 0, '▤', 'Modules distincts qui me sont attribués'],
        ['Étudiants concernés', $stats['students'] ?? 0, '♙', 'Étudiants distincts inscrits'],
        ['Évaluations', $stats['evaluations'] ?? 0, '✎', 'Évaluations de mes enseignements'],
        ['Notes saisies', $stats['grades'] ?? 0, '✓', 'Notes enregistrées'],
        ['Notes restantes', $stats['missing'] ?? 0, '…', 'Places de notes sans saisie'],
        ['Moyenne générale / 20', $stats['average'] === null ? '—' : number_format($stats['average'], 2, ',', ' '), '◉', 'Pondérée par les coefficients et barèmes'],
    ];
    ?>
    <section class="dashboard-welcome professor-welcome">
        <div><span class="dashboard-eyebrow">SUIVI PÉDAGOGIQUE</span>
            <h2>Bonjour, <?= $e($profile['prenom']) ?></h2>
            <p>Une vue actualisée de vos enseignements, étudiants et notes.</p>
        </div><a class="dashboard-primary-button" href="index.php?route=professor&amp;page=modules">Consulter mes modules</a>
    </section>

    <section class="dashboard-kpi-grid professor-kpi-grid" aria-label="Mes indicateurs">
        <?php foreach ($kpiCards as [$label, $value, $icon, $hint]): ?>
            <article class="dashboard-kpi-card"><span class="dashboard-kpi-icon" aria-hidden="true"><?= $e($icon) ?></span><span class="dashboard-kpi-label"><?= $e($label) ?></span><strong><?= $e($value) ?></strong><small><?= $e($hint) ?></small></article>
        <?php endforeach; ?>
    </section>

    <section class="dashboard-charts professor-charts" aria-label="Statistiques de mes enseignements">
        <?php
        $chartTitle = 'Étudiants par module'; $chartSubtitle = 'Étudiants inscrits distincts'; $chartType = 'bar'; $chartItems = $charts['studentsByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Évaluations par module'; $chartSubtitle = 'Évaluations rattachées à vos enseignements'; $chartType = 'bar'; $chartItems = $charts['evaluationsByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Distribution des notes'; $chartSubtitle = 'Notes converties sur 20'; $chartType = 'bar'; $chartItems = $charts['gradeDistribution'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Moyenne pondérée par module'; $chartSubtitle = 'Barème / 20 · coefficient d’évaluation appliqué'; $chartType = 'bar'; $chartItems = $charts['averageByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Évaluations par type'; $chartSubtitle = 'Types définis dans la base'; $chartType = 'donut'; $chartItems = $charts['evaluationsByType'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Saisie des notes'; $chartSubtitle = 'Notes enregistrées et emplacements restants'; $chartType = 'donut'; $chartItems = $charts['gradeProgress'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        ?>
    </section>

    <section class="professor-activities">
        <header><div><h2>Activités récentes</h2><p>Dates issues des notes saisies et des évaluations planifiées.</p></div></header>
        <?php if (empty($activities)): ?><p class="empty-inline">Aucune activité datée pour vos enseignements.</p><?php else: ?>
            <ul><?php foreach ($activities as $activity): ?><li><span class="activity-mark" aria-hidden="true"><?= $activity['type'] === 'Note saisie' ? '✓' : '◷' ?></span><div><strong><?= $e($activity['type']) ?> · <?= $e($activity['code_module']) ?></strong><span><?= $e($activity['detail']) ?><?= !empty($activity['description']) ? ' — ' . $e($activity['description']) : '' ?></span></div><time><?= $e(date('d/m/Y', strtotime($activity['date_activite']))) ?></time></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section>


<?php elseif ($page === 'profile'): ?>

    <div class="profile-card">

        <!-- Informations personnelles : lecture seule -->
        <section class="profile-section">

            <h3>Informations personnelles</h3>

            <div class="profile-field">
                <label>Nom</label>
                <p><?= $e($profile['nom'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Prénom</label>
                <p><?= $e($profile['prenom'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Matricule</label>
                <p><?= $e($profile['matricule'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Téléphone</label>
                <p><?= $e($profile['telephone'] ?: 'Non renseigné') ?></p>
            </div>

            <div class="profile-field">
                <label>Spécialité</label>
                <p><?= $e($profile['specialite'] ?: 'Non renseignée') ?></p>
            </div>

        </section>


        <!-- Changement de mot de passe -->
        <section class="profile-section">

            <h3>Sécurité</h3>

            <form
                method="POST"
                action="index.php?route=professor&page=profile"
                id="password-form"
            >

                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="change_password" value="1">

                <div class="profile-field">
                    <label for="current_password">
                        Mot de passe actuel
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="new_password">
                        Nouveau mot de passe
                    </label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="confirm_password">
                        Confirmer le nouveau mot de passe
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit">
                    Changer le mot de passe
                </button>

            </form>

        </section>

    </div>


<?php elseif ($page === 'notifications'): ?>
    <?php $notificationCount = count($announcements); ?>
    <section class="notifications-heading">
        <div><span class="dashboard-eyebrow">COMMUNICATION</span><h2>Notifications</h2><p>Annonces envoyées par l’administration · <?= (int) $announcementUnreadCount ?> non lue(s)</p></div>
        <form method="GET" action="index.php"><input type="hidden" name="route" value="professor"><input type="hidden" name="page" value="notifications">
            <label for="notification-filter">Afficher</label><select id="notification-filter" name="filter" onchange="this.form.submit()"><option value="all" <?= $announcementFilter === 'all' ? 'selected' : '' ?>>Toutes les annonces</option><option value="unread" <?= $announcementFilter === 'unread' ? 'selected' : '' ?>>Non lues uniquement</option></select><noscript><button type="submit">Filtrer</button></noscript>
        </form>
    </section>
    <?php if (!$announcements): ?><p class="announcement-empty"><?= $announcementFilter === 'unread' ? 'Vous avez lu toutes les annonces qui vous sont destinées.' : 'Aucune annonce publiée ne vous est destinée pour le moment.' ?></p><?php else: ?>
        <div class="announcement-feed professor-notification-feed">
            <?php foreach ($announcements as $announcement): ?>
                <article class="announcement-feed-card<?= empty($announcement['est_lue']) ? ' is-unread' : ' is-read' ?>">
                    <div class="announcement-feed-meta"><span><?= empty($announcement['est_lue']) ? '<span class="notification-new">Nouvelle</span>' : 'Lue' ?></span><span><?= $e($announcement['destinataires'] === 'TOUS' ? 'Enseignants et étudiants' : 'Enseignants') ?></span>
                        <?php if (!empty($announcement['date_publication'])): ?><time datetime="<?= $e($announcement['date_publication']) ?>"><?= $e(date('d/m/Y à H:i', strtotime($announcement['date_publication']))) ?></time><?php endif; ?>
                    </div>
                    <h2><?= $e($announcement['titre']) ?></h2><p><?= nl2br($e($announcement['contenu'])) ?></p>
                    <?php if (empty($announcement['est_lue'])): ?><form method="POST" action="index.php?route=professor&amp;page=notifications"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="id_annonce" value="<?= (int) $announcement['id_annonce'] ?>"><input type="hidden" name="filter" value="<?= $e($announcementFilter) ?>"><button type="submit" name="mark_announcement_read" value="1">Marquer comme lue</button></form><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>


<?php else: ?>

    <?php if ($page === 'grades'): ?>
        <?php
        $selectedEvaluation = null;
        foreach ($evaluationOptions as $evaluation) {
            if ((int) $evaluation['id_evaluation'] === (int) $selectedEvaluationId) {
                $selectedEvaluation = $evaluation;
                break;
            }
        }
        $selectedTeachingId = (int) ($selectedEvaluation['id_enseignement'] ?? ($_GET['id_enseignement'] ?? 0));
        ?>
        <section class="professor-page-heading"><div><span class="dashboard-eyebrow">SUIVI DES RÉSULTATS</span><h2>Notes</h2><p>Choisissez un enseignement et une évaluation pour afficher ses étudiants.</p></div></section>
        <form class="professor-filter-bar" id="grade-selection-form" method="GET" action="index.php">
            <input type="hidden" name="route" value="professor"><input type="hidden" name="page" value="grades">
            <label for="grade-teaching">Module<select id="grade-teaching" name="id_enseignement"><option value="0">Choisir un module</option>
                <?php foreach ($assignedModules as $teaching): ?><option value="<?= (int) $teaching['id_enseignement'] ?>" <?= $selectedTeachingId === (int) $teaching['id_enseignement'] ? 'selected' : '' ?>><?= $e($teaching['code_module'] . ' · ' . $teaching['nom_module'] . ' · ' . $teaching['annee'] . ' · ' . $teaching['semestre']) ?></option><?php endforeach; ?>
            </select></label>
            <label for="grade-evaluation-filter">Évaluation<select id="grade-evaluation-filter" name="id_evaluation"><option value="0">Choisir une évaluation</option>
                <?php foreach ($evaluationOptions as $evaluation): ?><option data-teaching="<?= (int) $evaluation['id_enseignement'] ?>" value="<?= (int) $evaluation['id_evaluation'] ?>" <?= (int) $selectedEvaluationId === (int) $evaluation['id_evaluation'] ? 'selected' : '' ?>><?= $e($evaluation['code_module'] . ' · ' . $evaluation['libelle'] . ' (' . $evaluation['note_max'] . ' pts)') ?></option><?php endforeach; ?>
            </select></label>
            <label for="grade-search">Rechercher un étudiant<input id="grade-search" type="search" name="q" value="<?= $e($gradeSearch) ?>" placeholder="Nom, prénom ou CNE"></label>
            <button class="dashboard-primary-button" type="submit">Afficher</button>
        </form>

        <?php if ($selectedEvaluation): ?>
            <form class="grade-form professor-grade-form" method="POST" action="index.php?route=professor&amp;page=grades">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="id_evaluation" value="<?= (int) $selectedEvaluation['id_evaluation'] ?>">
                <div class="grade-form-heading"><div><h3><?= $e($selectedEvaluation['code_module'] . ' · ' . $selectedEvaluation['libelle']) ?></h3><p>Barème : <?= $e($selectedEvaluation['note_max']) ?> points. Une note existante sera mise à jour.</p></div></div>
                <?php if ($registrationOptions): ?>
                    <label for="grade-student">Étudiant concerné</label>
                    <select id="grade-student" name="id_inscription" required><option value="">Choisir un étudiant inscrit</option>
                        <?php foreach ($registrationOptions as $student): ?><option value="<?= (int) $student['id_inscription'] ?>" data-grade="<?= $student['note_existante'] === null ? '' : $e($student['note_existante']) ?>"><?= $e($student['CNE'] . ' · ' . $student['prenom'] . ' ' . $student['nom'] . ($student['note_existante'] !== null ? ' — note actuelle : ' . $student['note_existante'] : ' — note à saisir')) ?></option><?php endforeach; ?>
                    </select>
                    <label for="grade-value">Note sur <?= $e($selectedEvaluation['note_max']) ?></label>
                    <input id="grade-value" type="number" name="valeur" min="0" max="<?= $e($selectedEvaluation['note_max']) ?>" step="0.01" required>
                    <label for="grade-observation">Observation (facultative)</label><input id="grade-observation" type="text" name="observation" maxlength="1000">
                    <button type="submit" name="save_grade" value="1">Enregistrer la note</button>
                <?php else: ?><p class="empty-inline">Aucun étudiant avec une inscription validée n’est concerné par cette évaluation.</p><?php endif; ?>
            </form>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const teaching = document.getElementById('grade-teaching');
                const evaluation = document.getElementById('grade-evaluation-filter');
                const student = document.getElementById('grade-student');
                const grade = document.getElementById('grade-value');
                function filterEvaluations(reset) {
                    const teachingId = teaching.value;
                    Array.from(evaluation.options).forEach(option => {
                        if (!option.dataset.teaching) return;
                        option.hidden = teachingId !== '0' && option.dataset.teaching !== teachingId;
                        if (reset && option.hidden && option.selected) option.selected = false;
                    });
                }
                teaching.addEventListener('change', () => filterEvaluations(true));
                filterEvaluations(false);
                if (student && grade) student.addEventListener('change', () => { grade.value = student.selectedOptions[0]?.dataset.grade || ''; });
            });
            </script>
        <?php else: ?><p class="empty-inline">Sélectionnez un module et une évaluation pour voir les étudiants concernés et saisir leurs notes.</p><?php endif; ?>

    <?php endif; ?>

    <?php if ($page === 'modules'): ?>
        <section class="professor-page-heading"><div><span class="dashboard-eyebrow">MES ENSEIGNEMENTS</span><h2>Mes modules</h2><p>Modules attribués à votre compte, avec leur année, semestre et coefficient.</p></div></section>
        <form class="professor-module-filters" method="GET" action="index.php">
            <input type="hidden" name="route" value="professor"><input type="hidden" name="page" value="modules">
            <label>Module<select name="id_module"><option value="0">Tous les modules</option><?php foreach ($moduleFilterOptions['modules'] as $id => $label): ?><option value="<?= (int) $id ?>" <?= $moduleFilters['id_module'] === (int) $id ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></label>
            <label>Année universitaire<select name="id_annee"><option value="0">Toutes les années</option><?php foreach ($moduleFilterOptions['years'] as $id => $label): ?><option value="<?= (int) $id ?>" <?= $moduleFilters['id_annee'] === (int) $id ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></label>
            <label>Semestre<select name="id_semestre"><option value="0">Tous les semestres</option><?php foreach ($moduleFilterOptions['semesters'] as $id => $label): ?><option value="<?= (int) $id ?>" <?= $moduleFilters['id_semestre'] === (int) $id ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></label>
            <button type="submit" class="dashboard-primary-button">Filtrer</button>
            <?php if (array_filter($moduleFilters)): ?><a class="professor-filter-reset" href="index.php?route=professor&amp;page=modules">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if (!$records): ?><p class="empty-inline">Aucun module ne vous a été attribué pour le moment.</p><?php else: ?>
            <div class="professor-module-grid">
                <?php foreach ($records as $module): ?><article class="professor-module-card">
                    <header class="professor-module-card-head"><span class="professor-module-icon" aria-hidden="true">▤</span><span class="module-code"><?= $e($module['code_module']) ?></span><span class="status-pill"><?= $e($module['statut']) ?></span></header>
                    <div class="professor-module-card-body"><p class="professor-module-track"><?= $e($module['nom_filiere']) ?></p><h3><?= $e($module['nom_module']) ?></h3><p class="professor-module-period"><?= $e($module['annee']) ?> <span>·</span> <?= $e($module['semestre']) ?></p></div>
                    <footer class="professor-module-card-footer"><span>Coefficient <strong><?= $e($module['coefficient_module']) ?></strong></span><button type="button" data-open-modal="module-students-<?= (int) $module['id_enseignement'] ?>">Voir les étudiants <span aria-hidden="true">→</span></button></footer>
                </article><?php endforeach; ?>
            </div>
            <?php foreach ($records as $module): $moduleId = (int) $module['id_enseignement']; $moduleRoster = $moduleStudents[$moduleId] ?? []; ?>
                <dialog class="admin-modal professor-students-modal" id="module-students-<?= $moduleId ?>" aria-labelledby="module-students-title-<?= $moduleId ?>">
                    <div class="admin-modal-header"><div><span class="dashboard-eyebrow"><?= $e($module['code_module']) ?> · <?= $e($module['nom_filiere']) ?></span><h2 id="module-students-title-<?= $moduleId ?>">Étudiants du module</h2><p><?= $e($module['nom_module']) ?> · <?= $e($module['annee']) ?> · <?= $e($module['semestre']) ?> · <?= count($moduleRoster) ?> étudiant(s)</p></div><button class="admin-modal-close" type="button" data-close-module-modal aria-label="Fermer">×</button></div>
                    <?php if (!$moduleRoster): ?><p class="module-students-empty">Aucun étudiant inscrit et validé pour cet enseignement.</p><?php else: ?>
                        <div class="module-students-list"><div class="module-students-row module-students-labels"><span>Étudiant</span><span>CNE</span><span>Adresse e-mail</span></div><?php foreach ($moduleRoster as $student): ?><div class="module-students-row"><strong><?= $e($student['prenom'] . ' ' . $student['nom']) ?></strong><span><?= $e($student['CNE']) ?></span><a href="mailto:<?= $e($student['email']) ?>"><?= $e($student['email']) ?></a></div><?php endforeach; ?></div>
                    <?php endif; ?>
                </dialog>
            <?php endforeach; ?>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-open-modal]').forEach(button => button.addEventListener('click', () => document.getElementById(button.dataset.openModal)?.showModal()));
                document.querySelectorAll('[data-close-module-modal]').forEach(button => button.addEventListener('click', () => button.closest('dialog')?.close()));
                document.querySelectorAll('.professor-students-modal').forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) modal.close(); }));
            });
            </script>
        <?php endif; ?>
    <?php else: ?>
        <section class="professor-page-heading"><div><span class="dashboard-eyebrow">MES DONNÉES PÉDAGOGIQUES</span><h2><?= $e($title) ?></h2></div></section>
        <?php if ($page === 'students'): ?>
            <form class="professor-filter-bar" method="GET" action="index.php"><input type="hidden" name="route" value="professor"><input type="hidden" name="page" value="students">
                <label>Enseignement<select name="id_enseignement"><option value="0">Tous mes enseignements</option><?php foreach ($assignedModules as $teaching): ?><option value="<?= (int) $teaching['id_enseignement'] ?>" <?= $studentTeaching === (int) $teaching['id_enseignement'] ? 'selected' : '' ?>><?= $e($teaching['code_module'] . ' · ' . $teaching['nom_filiere'] . ' · ' . $teaching['annee'] . ' · ' . $teaching['semestre']) ?></option><?php endforeach; ?></select></label>
                <label>Rechercher<input type="search" name="q" value="<?= $e($studentSearch) ?>" placeholder="Nom, prénom ou CNE"></label><button class="dashboard-primary-button" type="submit">Rechercher</button>
            </form>
        <?php endif; ?>
        <?php if ($page === 'evaluations'): ?><p class="page-helper">Les évaluations sont en lecture seule dans les droits actuels de l’application. Elles sont rattachées aux enseignements qui vous sont attribués.</p><?php endif; ?>
        <?php $tableClass = 'professor-data-table professor-table-' . $page; require dirname(__DIR__) . '/shared/table.php'; ?>
    <?php endif; ?>

<?php endif; ?>
