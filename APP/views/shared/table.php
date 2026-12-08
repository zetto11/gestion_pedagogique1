
<?php
$e = static fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
$tableClass = $tableClass ?? '';
$tableLabels = [
    'CNE' => 'CNE', 'prenom' => 'Prénom', 'nom' => 'Nom', 'email' => 'E-mail',
    'code_module' => 'Code module', 'nom_module' => 'Module', 'nom_filiere' => 'Filière',
    'annee' => 'Année universitaire', 'semestre' => 'Semestre', 'libelle' => 'Évaluation',
    'type_evaluation' => 'Type d’évaluation', 'date_evaluation' => 'Date prévue',
    'coefficient' => 'Coefficient', 'coefficient_module' => 'Coef. module',
    'note_max' => 'Barème', 'evaluation' => 'Évaluation', 'etudiant' => 'Étudiant',
    'valeur' => 'Note', 'date_saisie' => 'Saisie le', 'statut_validation' => 'Statut',
    'resultat_sur_20' => 'Résultat / 20', 'statut_enseignement' => 'État du module',
    'statut' => 'Statut', 'actif' => 'État',
];
$typeLabels = [
    'EXAMEN' => 'Examen', 'CONTROLE_CONTINU' => 'Contrôle continu',
    'TP' => 'Travaux pratiques', 'TD' => 'Travaux dirigés',
    'PROJET' => 'Projet', 'RATTRAPAGE' => 'Rattrapage', 'AUTRE' => 'Autre',
    'VALIDEE' => 'Validée', 'BROUILLON' => 'Brouillon',
    'EN_COURS' => 'En cours', 'PLANIFIE' => 'Planifié', 'TERMINE' => 'Terminé',
];
?>

<?php if ($records): ?>

<div class="table-wrap <?= $e($tableClass) ?>">
    <table>
        <thead>
            <tr>
                <?php foreach ($columns as $column): ?>
                    <th scope="col"><?= $e($tableLabels[$column] ?? ucfirst(str_replace('_', ' ', $column))) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <td data-label="<?= $e($tableLabels[$column] ?? ucfirst(str_replace('_', ' ', $column))) ?>">
                            <?php if (in_array($column, ['statut_validation', 'statut', 'actif'], true)): ?>
                                <?php $status = (string) ($record[$column] ?? ''); ?>
                                <span class="status-pill status-<?= $e(strtolower($status)) ?>">
                                    <?= $e($typeLabels[$status] ?? ($status !== '' ? $status : '—')) ?>
                                </span>
                            <?php elseif (in_array($column, ['date_saisie', 'date_evaluation'], true)): ?>
                                <?= !empty($record[$column]) ? $e(date($column === 'date_saisie' ? 'd/m/Y H:i' : 'd/m/Y', strtotime($record[$column]))) : '—' ?>
                            <?php elseif (isset($typeLabels[$record[$column] ?? ''])): ?>
                                <?= $e($typeLabels[$record[$column]]) ?>
                            <?php elseif (in_array($column, ['coefficient', 'coefficient_module', 'note_max', 'valeur', 'resultat_sur_20'], true) && $record[$column] !== null && $record[$column] !== ''): ?>
                                <?= $e(number_format((float) $record[$column], 2, ',', ' ')) ?>
                            <?php else: ?>
                                <?= $e($record[$column] ?? '—') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php else: ?>

<div class="empty-inline <?= $e($tableClass) ?>-empty">
    Aucune donnée à afficher pour le moment.
</div>

<?php endif; ?>
