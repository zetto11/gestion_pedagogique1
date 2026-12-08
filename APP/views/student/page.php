<?php
$e = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$dashboardData = $dashboardData ?? ['kpis' => [], 'charts' => [], 'upcomingEvaluations' => [], 'recentGrades' => []];
$studentTypes = [
    'EXAMEN' => 'Examen', 'CONTROLE_CONTINU' => 'Contrôle continu',
    'TP' => 'Travaux pratiques', 'TD' => 'Travaux dirigés',
    'PROJET' => 'Projet', 'RATTRAPAGE' => 'Rattrapage', 'AUTRE' => 'Autre',
];
?>

<?php if (!empty($message)): ?><div class="alert-success auto-message"><?= $e($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert-error auto-message"><?= $e($error) ?></div><?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.auto-message').forEach(message => {
        setTimeout(() => { message.style.transition = 'opacity .45s ease'; message.style.opacity = '0'; setTimeout(() => message.remove(), 450); }, 3200);
    });
});
</script>

<?php if (!$profile): ?>
    <?php
    $emptyTitle = 'Profil académique introuvable';
    $emptyMessage = 'Aucun profil étudiant associé à ce compte.';
    require dirname(__DIR__) . '/shared/empty-state.php';
    ?>

<?php elseif ($page === 'overview'): ?>
    <?php $kpis = $dashboardData['kpis']; $charts = $dashboardData['charts']; ?>
    <?php $hasAverage = $kpis['average'] !== null && $kpis['average'] !== false; ?>
    <section class="student-welcome">
        <div class="student-welcome-copy"><span class="dashboard-eyebrow">VOTRE ESPACE ACADÉMIQUE</span><h2>Bonjour, <?= $e($profile['prenom']) ?></h2><p>Retrouvez vos résultats, vos prochaines évaluations et les informations essentielles de votre parcours.</p></div>
        <div class="student-id-chip"><span>Identifiant étudiant</span><strong><?= $e($profile['CNE']) ?></strong></div>
    </section>

    <section class="student-kpi-grid" aria-label="Mes indicateurs">
        <article class="student-kpi-card"><span class="student-kpi-icon" aria-hidden="true">▤</span><div><span>Mes enseignements</span><strong><?= number_format((int) ($kpis['modules'] ?? 0), 0, ',', ' ') ?></strong><small>Inscriptions validées</small></div></article>
        <article class="student-kpi-card"><span class="student-kpi-icon amber" aria-hidden="true">◷</span><div><span>Évaluations à venir</span><strong><?= number_format((int) ($kpis['upcoming'] ?? 0), 0, ',', ' ') ?></strong><small>Dates à partir d’aujourd’hui</small></div></article>
        <article class="student-kpi-card"><span class="student-kpi-icon green" aria-hidden="true">✓</span><div><span>Notes publiées</span><strong><?= number_format((int) ($kpis['grades'] ?? 0), 0, ',', ' ') ?></strong><small>Résultats validés</small></div></article>
        <article class="student-kpi-card"><span class="student-kpi-icon purple" aria-hidden="true">◉</span><div><span>Moyenne générale</span><strong><?= !$hasAverage ? '—' : number_format((float) $kpis['average'], 2, ',', ' ') ?><small class="student-kpi-unit"><?= !$hasAverage ? '' : '/ 20' ?></small></strong><small>Notes validées, barèmes normalisés</small></div></article>
    </section>

    <section class="dashboard-charts student-charts" aria-label="Mes résultats et échéances">
        <?php
        $chartTitle = 'Moyenne par module'; $chartSubtitle = 'Notes validées, ramenées sur 20'; $chartType = 'bar'; $chartItems = $charts['averageByModule'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Dernières notes par évaluation'; $chartSubtitle = 'Résultats publiés, ramenés sur 20'; $chartType = 'bar'; $chartItems = $charts['gradesByEvaluation'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Mes évaluations par type'; $chartSubtitle = 'Évaluations de mes enseignements'; $chartType = 'donut'; $chartItems = $charts['evaluationsByType'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Échéances par mois'; $chartSubtitle = 'Évaluations planifiées à venir'; $chartType = 'bar'; $chartItems = $charts['upcomingByMonth'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        ?>
    </section>

    <section class="student-dashboard-lists">
        <article class="student-dashboard-panel">
            <header><div><span class="dashboard-eyebrow">AGENDA</span><h2>Prochaines évaluations</h2></div><a href="index.php?route=student&amp;page=evaluations">Toutes les évaluations <span aria-hidden="true">→</span></a></header>
            <?php if (empty($dashboardData['upcomingEvaluations'])): ?><p class="student-empty-note">Aucune évaluation future n’est planifiée dans vos enseignements.</p><?php else: ?>
                <ul class="student-agenda-list">
                    <?php foreach ($dashboardData['upcomingEvaluations'] as $evaluation): ?><li><time datetime="<?= $e($evaluation['date_evaluation']) ?>"><strong><?= $e(date('d', strtotime($evaluation['date_evaluation']))) ?></strong><span><?= $e(date('m/Y', strtotime($evaluation['date_evaluation']))) ?></span></time><div><strong><?= $e($evaluation['evaluation']) ?></strong><span><?= $e($evaluation['code_module']) ?> · <?= $e($evaluation['nom_module']) ?></span></div><span class="student-type-pill"><?= $e($studentTypes[$evaluation['type_evaluation']] ?? $evaluation['type_evaluation']) ?></span></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
        <article class="student-dashboard-panel">
            <header><div><span class="dashboard-eyebrow">RÉSULTATS</span><h2>Notes récemment publiées</h2></div><a href="index.php?route=student&amp;page=grades">Toutes mes notes <span aria-hidden="true">→</span></a></header>
            <?php if (empty($dashboardData['recentGrades'])): ?><p class="student-empty-note">Vos résultats validés apparaîtront ici.</p><?php else: ?>
                <ul class="student-recent-grade-list">
                    <?php foreach ($dashboardData['recentGrades'] as $grade): ?><li><div><strong><?= $e($grade['code_module']) ?> · <?= $e($grade['evaluation']) ?></strong><span><?= $e($grade['nom_module']) ?> · <?= $e(date('d/m/Y', strtotime($grade['date_saisie']))) ?></span></div><b><?= $e(number_format((float) $grade['valeur'], 2, ',', ' ')) ?><small>/ <?= $e(number_format((float) $grade['note_max'], 2, ',', ' ')) ?></small></b></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>

<?php elseif ($page === 'profile'): ?>
    <section class="student-page-heading"><span class="dashboard-eyebrow">VOTRE COMPTE</span><h2>Mon profil</h2><p>Vos informations personnelles et les paramètres de sécurité du compte.</p></section>
    <section class="student-profile-hero"><div class="student-avatar" aria-hidden="true"><?= $e(mb_substr($profile['prenom'], 0, 1) . mb_substr($profile['nom'], 0, 1)) ?></div><div><span class="dashboard-eyebrow">ÉTUDIANT</span><h2><?= $e($profile['prenom'] . ' ' . $profile['nom']) ?></h2><p><?= $e($profile['CNE']) ?></p></div></section>
    <section class="student-profile-grid">
        <article class="student-profile-panel"><span class="dashboard-eyebrow">IDENTITÉ</span><h3>Informations personnelles</h3><dl><div><dt>Nom</dt><dd><?= $e($profile['nom']) ?></dd></div><div><dt>Prénom</dt><dd><?= $e($profile['prenom']) ?></dd></div><div><dt>CNE</dt><dd><?= $e($profile['CNE']) ?></dd></div><div><dt>Date de naissance</dt><dd><?= !empty($profile['date_naissance']) ? $e(date('d/m/Y', strtotime($profile['date_naissance']))) : 'Non renseignée' ?></dd></div></dl></article>
        <article class="student-profile-panel"><span class="dashboard-eyebrow">COORDONNÉES</span><h3>Contact</h3><dl><div><dt>Téléphone</dt><dd><?= $e($profile['telephone'] ?: 'Non renseigné') ?></dd></div><div><dt>Adresse</dt><dd><?= $e($profile['adresse'] ?: 'Non renseignée') ?></dd></div></dl></article>
        <article class="student-profile-panel student-security-panel"><span class="dashboard-eyebrow">SÉCURITÉ</span><h3>Changer le mot de passe</h3><form method="POST" action="index.php?route=student&amp;page=profile" class="student-password-form"><input type="hidden" name="change_password" value="1"><label for="current_password">Mot de passe actuel</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required><label for="new_password">Nouveau mot de passe</label><input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required><label for="confirm_password">Confirmer le nouveau mot de passe</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required><button type="submit" class="dashboard-primary-button">Mettre à jour</button></form></article>
    </section>

<?php elseif (in_array($page, ['modules', 'evaluations', 'grades'], true)): ?>
    <?php
    $pageCopy = [
        'modules' => ['MES ENSEIGNEMENTS', 'Mes modules', 'Vos modules issus des inscriptions validées, avec la filière et le semestre associés.'],
        'evaluations' => ['CALENDRIER PÉDAGOGIQUE', 'Mes évaluations', 'Les évaluations programmées dans vos enseignements et leurs barèmes.'],
        'grades' => ['RÉSULTATS PUBLIÉS', 'Mes notes', 'Seules vos notes validées sont affichées. Les barèmes sont normalisés sur 20 pour comparaison.'],
    ][$page];
    $tableClass = 'student-academic-table student-table-' . $page;
    ?>
    <section class="student-page-heading"><span class="dashboard-eyebrow"><?= $e($pageCopy[0]) ?></span><h2><?= $e($pageCopy[1]) ?></h2><p><?= $e($pageCopy[2]) ?></p></section>
    <div class="student-table-summary"><span><?= number_format(count($records), 0, ',', ' ') ?> ligne(s) affichée(s)</span><span>Données personnelles du compte connecté</span></div>
    <?php require dirname(__DIR__) . '/shared/table.php'; ?>

<?php elseif ($page === 'announcements'): ?>
    <section class="student-page-heading"><span class="dashboard-eyebrow">VIE DE L’ÉTABLISSEMENT</span><h2>Annonces</h2><p>Messages publiés par l’administration pour les étudiants et l’ensemble de la communauté pédagogique.</p></section>
    <section class="student-announcements"><div class="student-table-summary"><span><?= number_format(count($announcements), 0, ',', ' ') ?> annonce(s)</span><span>Destinées aux étudiants ou à tous</span></div><?php require dirname(__DIR__) . '/shared/announcement-feed.php'; ?></section>

<?php endif; ?>
