<?php

namespace App\Models;

use App\Core\Model;

final class Student extends Model
{
    public function profile(int $userId): ?array
    {
        return $this->row(
            'SELECT id_etudiant, CNE, nom, prenom, date_naissance,
                    telephone, adresse
             FROM Etudiant
             WHERE id_utilisateur = ?',
            [$userId]
        );
    }

    public function academicRows(int $studentId, string $page): array
    {
        $select = match ($page) {
            'modules' => 'SELECT m.code_module, m.nom_module, f.nom_filiere,
                                a.libelle AS annee, s.libelle AS semestre,
                                en.coefficient_module, en.statut AS statut_enseignement',
            'evaluations' => 'SELECT m.code_module, m.nom_module,
                                     ev.libelle AS evaluation, ev.type_evaluation,
                                     ev.date_evaluation, ev.note_max, ev.coefficient',
            'grades' => 'SELECT m.code_module, m.nom_module, ev.libelle AS evaluation,
                                ev.date_evaluation, ev.note_max, ev.coefficient,
                                n.valeur, ROUND(n.valeur / NULLIF(ev.note_max, 0) * 20, 2) AS resultat_sur_20,
                                n.date_saisie, n.statut_validation',
            default => null,
        };
        if ($select === null) {
            return [];
        }
        $joins = ' FROM Inscription i
                   JOIN Enseignement en
                     ON en.id_filiere = i.id_filiere
                     AND en.id_annee = i.id_annee
                   JOIN Module m ON m.id_module = en.id_module
                   JOIN Filiere f ON f.id_filiere = en.id_filiere
                   JOIN Annee_univ a ON a.id_annee = en.id_annee
                   JOIN Semestre s ON s.id_semestre = en.id_semestre';

        if ($page === 'modules') {
            // Module rows need no evaluation joins.
        } elseif ($page === 'evaluations') {
            $joins .= ' JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement';
        } elseif ($page === 'grades') {
            $joins .= ' JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                        JOIN Note n ON n.id_evaluation = ev.id_evaluation
                          AND n.id_inscription = i.id_inscription
                          AND n.statut_validation = "VALIDEE"';
        } else {
            return [];
        }

        $sql = $select . $joins . '
                WHERE i.id_etudiant = ?
                  AND i.statut = "VALIDEE"';
        if ($page === 'grades') {
            $sql .= ' AND n.statut_validation = "VALIDEE"';
        }
        $sql .= match ($page) {
            'modules' => ' ORDER BY a.date_debut DESC, s.numero_semestre, m.nom_module',
            'grades' => ' ORDER BY n.date_saisie DESC, ev.date_evaluation DESC, m.nom_module',
            default => ' ORDER BY ev.date_evaluation IS NULL, ev.date_evaluation,
                                a.date_debut DESC, s.numero_semestre, m.nom_module',
        };

        return $this->rows($sql, [$studentId]);
    }

    public function dashboard(int $studentId): array
    {
        $enrollmentScope = ' FROM Inscription i
            JOIN Enseignement en ON en.id_filiere = i.id_filiere AND en.id_annee = i.id_annee
            JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
            WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"';

        $kpis = [
            'modules' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT en.id_enseignement)
                 FROM Inscription i
                 JOIN Enseignement en ON en.id_filiere = i.id_filiere AND en.id_annee = i.id_annee
                 WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"',
                [$studentId]
            ),
            'upcoming' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT ev.id_evaluation)' . $enrollmentScope . '
                   AND ev.date_evaluation >= CURRENT_DATE()',
                [$studentId]
            ),
            'grades' => (int) $this->scalar(
                'SELECT COUNT(DISTINCT n.id_note)
                 FROM Note n
                 JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                 JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                 JOIN Inscription i ON i.id_inscription = n.id_inscription
                    AND i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
                 WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                   AND n.statut_validation = "VALIDEE"',
                [$studentId]
            ),
            'average' => $this->scalar(
                'SELECT ROUND(SUM(n.valeur / NULLIF(ev.note_max, 0) * 20 * ev.coefficient)
                    / NULLIF(SUM(ev.coefficient), 0), 2)
                 FROM Note n
                 JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                 JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                 JOIN Inscription i ON i.id_inscription = n.id_inscription
                    AND i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
                 WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                   AND n.statut_validation = "VALIDEE"',
                [$studentId]
            ),
        ];

        return [
            'kpis' => $kpis,
            'charts' => [
                'averageByModule' => $this->rows(
                    'SELECT m.code_module AS label,
                            ROUND(SUM(n.valeur / NULLIF(ev.note_max, 0) * 20 * ev.coefficient)
                                / NULLIF(SUM(ev.coefficient), 0), 2) AS value
                     FROM Note n
                     JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                     JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                     JOIN Module m ON m.id_module = en.id_module
                     JOIN Inscription i ON i.id_inscription = n.id_inscription
                        AND i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
                     WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                       AND n.statut_validation = "VALIDEE"
                     GROUP BY m.id_module, m.code_module
                     ORDER BY m.code_module',
                    [$studentId]
                ),
                'gradesByEvaluation' => $this->rows(
                    'SELECT CONCAT(m.code_module, " · ", ev.libelle) AS label,
                            ROUND(n.valeur / NULLIF(ev.note_max, 0) * 20, 2) AS value
                     FROM Note n
                     JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                     JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                     JOIN Module m ON m.id_module = en.id_module
                     JOIN Inscription i ON i.id_inscription = n.id_inscription
                        AND i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
                     WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                       AND n.statut_validation = "VALIDEE"
                     ORDER BY n.date_saisie DESC, ev.id_evaluation DESC
                     LIMIT 8',
                    [$studentId]
                ),
                'evaluationsByType' => $this->rows(
                    'SELECT ev.type_evaluation AS label, COUNT(DISTINCT ev.id_evaluation) AS value' . $enrollmentScope . '
                     GROUP BY ev.type_evaluation ORDER BY ev.type_evaluation',
                    [$studentId]
                ),
                'upcomingByMonth' => $this->rows(
                    'SELECT DATE_FORMAT(ev.date_evaluation, "%m/%Y") AS label,
                            COUNT(DISTINCT ev.id_evaluation) AS value' . $enrollmentScope . '
                       AND ev.date_evaluation >= CURRENT_DATE()
                     GROUP BY DATE_FORMAT(ev.date_evaluation, "%m/%Y")
                     ORDER BY MIN(ev.date_evaluation)
                     LIMIT 8',
                    [$studentId]
                ),
            ],
            'upcomingEvaluations' => $this->rows(
                'SELECT m.code_module, m.nom_module, ev.libelle AS evaluation,
                        ev.type_evaluation, ev.date_evaluation
                 FROM Inscription i
                 JOIN Enseignement en ON en.id_filiere = i.id_filiere AND en.id_annee = i.id_annee
                 JOIN Module m ON m.id_module = en.id_module
                 JOIN Evaluation ev ON ev.id_enseignement = en.id_enseignement
                 WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                   AND ev.date_evaluation >= CURRENT_DATE()
                 GROUP BY ev.id_evaluation, m.code_module, m.nom_module,
                          ev.libelle, ev.type_evaluation, ev.date_evaluation
                 ORDER BY ev.date_evaluation, ev.libelle
                 LIMIT 5',
                [$studentId]
            ),
            'recentGrades' => $this->rows(
                'SELECT m.code_module, m.nom_module, ev.libelle AS evaluation,
                        n.valeur, ev.note_max,
                        ROUND(n.valeur / NULLIF(ev.note_max, 0) * 20, 2) AS resultat_sur_20,
                        n.date_saisie
                 FROM Note n
                 JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                 JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                 JOIN Module m ON m.id_module = en.id_module
                 JOIN Inscription i ON i.id_inscription = n.id_inscription
                    AND i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
                 WHERE i.id_etudiant = ? AND i.statut = "VALIDEE"
                   AND n.statut_validation = "VALIDEE"
                 ORDER BY n.date_saisie DESC, n.id_note DESC
                 LIMIT 5',
                [$studentId]
            ),
        ];
    }

    private function scalar(string $sql, array $params): mixed
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchColumn();
    }
}
