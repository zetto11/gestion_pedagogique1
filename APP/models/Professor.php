<?php

namespace App\Models;

use App\Core\Model;

final class Professor extends Model
{
    private const FILTER_COLUMNS = [
        'id_module' => 'en.id_module',
        'id_annee' => 'en.id_annee',
        'id_semestre' => 'en.id_semestre',
    ];

    public function profile(int $userId): ?array
    {
        return $this->row(
            'SELECT id_enseignant, nom, prenom, matricule, telephone, specialite
             FROM Enseignant WHERE id_utilisateur = ?',
            [$userId]
        );
    }

    public function modules(int $professorId): array
    {
        return $this->rows(
            'SELECT en.id_enseignement, en.id_module, en.id_filiere, en.id_annee,
                    en.id_semestre, en.coefficient_module, m.code_module,
                    m.nom_module, f.nom_filiere, a.libelle AS annee,
                    s.libelle AS semestre, en.statut
             FROM Enseignement en
             JOIN Module m ON m.id_module = en.id_module
             JOIN Filiere f ON f.id_filiere = en.id_filiere
             JOIN Annee_univ a ON a.id_annee = en.id_annee
             JOIN Semestre s ON s.id_semestre = en.id_semestre
             WHERE en.id_enseignant = ?
             ORDER BY a.date_debut DESC, s.numero_semestre, m.nom_module',
            [$professorId]
        );
    }

    public function validFilters(int $professorId, array $filters): bool
    {
        $sql = 'SELECT COUNT(*) FROM Enseignement en WHERE en.id_enseignant = ?';
        $params = [$professorId];
        foreach (self::FILTER_COLUMNS as $key => $column) {
            $value = (int) ($filters[$key] ?? 0);
            if ($value > 0) {
                $sql .= ' AND ' . $column . ' = ?';
                $params[] = $value;
            }
        }
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    public function dashboard(int $professorId, array $filters = []): array
    {
        [$scope, $scopeParams] = $this->scopeSql($filters);
        $from = ' FROM Enseignement en';

        $kpis = [
            'modules' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT en.id_module)' . $from . ' ' . $scope,
                [$professorId, ...$scopeParams]
            ),
            'students' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT i.id_etudiant)' . $from . '
                 JOIN Inscription i ON i.id_filiere = en.id_filiere
                    AND i.id_annee = en.id_annee AND i.statut = "VALIDEE" ' . $scope,
                [$professorId, ...$scopeParams]
            ),
            'evaluations' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT ev.id_evaluation)' . $from . '
                 JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement ' . $scope,
                [$professorId, ...$scopeParams]
            ),
            'grades' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT n.id_note)' . $from . '
                 JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                 JOIN Note n ON n.id_evaluation = ev.id_evaluation ' . $scope,
                [$professorId, ...$scopeParams]
            ),
            'missing' => (int) $this->scalar(
                'SELECT COUNT(*)' . $from . '
                 JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                 JOIN Inscription i ON i.id_filiere = en.id_filiere
                    AND i.id_annee = en.id_annee AND i.statut = "VALIDEE"
                 LEFT JOIN Note n ON n.id_evaluation = ev.id_evaluation
                    AND n.id_inscription = i.id_inscription
                 ' . $scope . ' AND n.id_note IS NULL',
                [$professorId, ...$scopeParams]
            ),
            'average' => $this->weightedAverage($professorId, $filters),
        ];

        return [
            'kpis' => $kpis,
            'charts' => [
                'studentsByModule' => $this->rows(
                    'SELECT m.code_module AS label,
                            COUNT(DISTINCT i.id_etudiant) AS value' . $from . '
                     JOIN Module m ON m.id_module = en.id_module
                     LEFT JOIN Inscription i ON i.id_filiere = en.id_filiere
                        AND i.id_annee = en.id_annee AND i.statut = "VALIDEE"
                     ' . $scope . '
                     GROUP BY m.id_module, m.code_module
                     ORDER BY m.code_module',
                    [$professorId, ...$scopeParams]
                ),
                'evaluationsByModule' => $this->rows(
                    'SELECT m.code_module AS label,
                            COUNT(DISTINCT ev.id_evaluation) AS value' . $from . '
                     JOIN Module m ON m.id_module = en.id_module
                     LEFT JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                     ' . $scope . '
                     GROUP BY m.id_module, m.code_module
                     ORDER BY m.code_module',
                    [$professorId, ...$scopeParams]
                ),
                'gradeDistribution' => $this->gradeDistribution($professorId, $filters),
                'averageByModule' => $this->rows(
                    'SELECT m.code_module AS label,
                            ROUND(SUM(n.valeur / NULLIF(ev.note_max, 0) * 20 * ev.coefficient)
                                / NULLIF(SUM(ev.coefficient), 0), 2) AS value' . $from . '
                     JOIN Module m ON m.id_module = en.id_module
                     JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                     JOIN Note n ON n.id_evaluation = ev.id_evaluation
                     ' . $scope . '
                     GROUP BY m.id_module, m.code_module
                     ORDER BY m.code_module',
                    [$professorId, ...$scopeParams]
                ),
                'evaluationsByType' => $this->rows(
                    'SELECT ev.type_evaluation AS label, COUNT(*) AS value' . $from . '
                     JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                     ' . $scope . '
                     GROUP BY ev.type_evaluation ORDER BY ev.type_evaluation',
                    [$professorId, ...$scopeParams]
                ),
                'gradeProgress' => [
                    ['label' => 'Saisies', 'value' => $kpis['grades']],
                    ['label' => 'Restantes', 'value' => $kpis['missing']],
                ],
            ],
            'activities' => $this->recentActivities($professorId, $filters),
        ];
    }

    public function students(int $professorId, string $search = '', int $teachingId = 0): array
    {
        $sql = 'SELECT DISTINCT e.CNE, e.nom, e.prenom, u.email,
                    m.code_module, m.nom_module, f.nom_filiere,
                    a.libelle AS annee, s.libelle AS semestre
             FROM Enseignement en
             JOIN Module m ON m.id_module = en.id_module
             JOIN Inscription i ON i.id_filiere = en.id_filiere
                 AND i.id_annee = en.id_annee AND i.statut = "VALIDEE"
             JOIN Etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN Utilisateur u ON u.id_utilisateur = e.id_utilisateur
             JOIN Filiere f ON f.id_filiere = en.id_filiere
             JOIN Annee_univ a ON a.id_annee = en.id_annee
             JOIN Semestre s ON s.id_semestre = en.id_semestre
             WHERE en.id_enseignant = ?';
        $params = [$professorId];
        if ($teachingId > 0) {
            $sql .= ' AND en.id_enseignement = ?';
            $params[] = $teachingId;
        }
        if ($search !== '') {
            $sql .= ' AND (e.CNE LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ?)';
            array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%');
        }
        $sql .= ' ORDER BY m.nom_module, e.nom, e.prenom';
        return $this->rows($sql, $params);
    }

    public function evaluations(int $professorId): array
    {
        return $this->rows(
            'SELECT ev.id_evaluation, en.id_enseignement, m.code_module,
                    m.nom_module, ev.libelle, ev.type_evaluation,
                    ev.date_evaluation, ev.coefficient,
                    en.coefficient_module, ev.note_max
             FROM Evaluation ev
             JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
             JOIN Module m ON m.id_module = en.id_module
             WHERE en.id_enseignant = ?
             ORDER BY ev.date_evaluation DESC, m.code_module',
            [$professorId]
        );
    }

    public function gradeRows(int $professorId, int $evaluationId = 0, string $search = ''): array
    {
        $sql = 'SELECT ev.id_evaluation, i.id_inscription,
                    m.code_module, ev.libelle AS evaluation,
                    e.CNE, CONCAT(e.prenom, " ", e.nom) AS etudiant,
                    n.valeur, ev.note_max, n.date_saisie, n.statut_validation
             FROM Evaluation ev
             JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
             JOIN Module m ON m.id_module = en.id_module
             JOIN Inscription i ON i.id_filiere = en.id_filiere
                 AND i.id_annee = en.id_annee AND i.statut = "VALIDEE"
             JOIN Etudiant e ON e.id_etudiant = i.id_etudiant
             LEFT JOIN Note n ON n.id_evaluation = ev.id_evaluation
                 AND n.id_inscription = i.id_inscription
             WHERE en.id_enseignant = ?';
        $params = [$professorId];
        if ($evaluationId > 0) {
            $sql .= ' AND ev.id_evaluation = ?';
            $params[] = $evaluationId;
        }
        if ($search !== '') {
            $sql .= ' AND (e.CNE LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ?)';
            array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%');
        }
        $sql .= ' ORDER BY ev.date_evaluation DESC, e.nom, e.prenom';
        return $this->rows($sql, $params);
    }

    public function evaluationOptions(int $professorId): array
    {
        return $this->rows(
            'SELECT ev.id_evaluation, ev.id_enseignement, ev.libelle,
                    ev.note_max, ev.type_evaluation, m.code_module
             FROM Evaluation ev
             JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
             JOIN Module m ON m.id_module = en.id_module
             WHERE en.id_enseignant = ?
             ORDER BY ev.date_evaluation DESC, ev.id_evaluation DESC',
            [$professorId]
        );
    }

    public function registrationOptions(int $professorId, int $evaluationId): array
    {
        return $this->rows(
            'SELECT i.id_inscription, e.CNE, e.prenom, e.nom,
                    n.valeur AS note_existante
             FROM Evaluation ev
             JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
             JOIN Inscription i ON i.id_filiere = en.id_filiere
                 AND i.id_annee = en.id_annee AND i.statut = "VALIDEE"
             JOIN Etudiant e ON e.id_etudiant = i.id_etudiant
             LEFT JOIN Note n ON n.id_evaluation = ev.id_evaluation
                 AND n.id_inscription = i.id_inscription
             WHERE en.id_enseignant = ? AND ev.id_evaluation = ?
             ORDER BY e.nom, e.prenom',
            [$professorId, $evaluationId]
        );
    }

    private function scopeSql(array $filters): array
    {
        $sql = 'WHERE en.id_enseignant = ?';
        $params = [];
        foreach (self::FILTER_COLUMNS as $key => $column) {
            $value = (int) ($filters[$key] ?? 0);
            if ($value > 0) {
                $sql .= ' AND ' . $column . ' = ?';
                $params[] = $value;
            }
        }
        return [$sql, $params];
    }

    private function scalar(string $sql, array $params): mixed
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchColumn();
    }

    private function weightedAverage(int $professorId, array $filters): ?float
    {
        [$scope, $scopeParams] = $this->scopeSql($filters);
        $value = $this->scalar(
            'SELECT SUM(n.valeur / NULLIF(ev.note_max, 0) * 20
                        * ev.coefficient * en.coefficient_module)
                    / NULLIF(SUM(ev.coefficient * en.coefficient_module), 0)
             FROM Enseignement en
             JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
             JOIN Note n ON n.id_evaluation = ev.id_evaluation ' . $scope,
            [$professorId, ...$scopeParams]
        );
        return $value === null ? null : round((float) $value, 2);
    }

    private function gradeDistribution(int $professorId, array $filters): array
    {
        [$scope, $scopeParams] = $this->scopeSql($filters);
        $rows = $this->rows(
            'SELECT n.valeur / NULLIF(ev.note_max, 0) * 20 AS sur_vingt
             FROM Enseignement en
             JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
             JOIN Note n ON n.id_evaluation = ev.id_evaluation ' . $scope,
            [$professorId, ...$scopeParams]
        );
        $buckets = [
            '0–4,9' => 0, '5–9,9' => 0, '10–11,9' => 0,
            '12–13,9' => 0, '14–15,9' => 0, '16–17,9' => 0, '18–20' => 0,
        ];
        foreach ($rows as $row) {
            $score = (float) $row['sur_vingt'];
            $label = match (true) {
                $score < 5 => '0–4,9', $score < 10 => '5–9,9',
                $score < 12 => '10–11,9', $score < 14 => '12–13,9',
                $score < 16 => '14–15,9', $score < 18 => '16–17,9',
                default => '18–20',
            };
            $buckets[$label]++;
        }
        return array_map(static fn($label, $value) => ['label' => $label, 'value' => $value], array_keys($buckets), $buckets);
    }

    private function recentActivities(int $professorId, array $filters): array
    {
        [$scope, $scopeParams] = $this->scopeSql($filters);
        return $this->rows(
            'SELECT * FROM (
                SELECT CONVERT("Note saisie" USING utf8mb4) COLLATE utf8mb4_unicode_ci AS type,
                       n.date_saisie AS date_activite,
                       m.code_module COLLATE utf8mb4_unicode_ci AS code_module,
                       ev.libelle COLLATE utf8mb4_unicode_ci AS detail,
                       CONVERT(CONCAT(e.prenom, " ", e.nom, " · ", n.valeur, "/", ev.note_max) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description
                FROM Enseignement en
                JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                JOIN Note n ON n.id_evaluation = ev.id_evaluation
                JOIN Module m ON m.id_module = en.id_module
                JOIN Inscription i ON i.id_inscription = n.id_inscription
                JOIN Etudiant e ON e.id_etudiant = i.id_etudiant ' . $scope . '
                UNION ALL
                SELECT CONVERT("Évaluation planifiée" USING utf8mb4) COLLATE utf8mb4_unicode_ci AS type,
                       ev.date_evaluation AS date_activite,
                       m.code_module COLLATE utf8mb4_unicode_ci AS code_module,
                       ev.libelle COLLATE utf8mb4_unicode_ci AS detail,
                       CONVERT(ev.type_evaluation USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description
                FROM Enseignement en
                JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                JOIN Module m ON m.id_module = en.id_module ' . $scope . '
                    AND ev.date_evaluation IS NOT NULL
             ) activity
             ORDER BY date_activite DESC LIMIT 8',
            [$professorId, ...$scopeParams, $professorId, ...$scopeParams]
        );
    }
}
