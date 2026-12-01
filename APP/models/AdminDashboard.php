<?php

namespace App\Models;

use App\Core\Model;

final class AdminDashboard extends Model
{
    private const PAGES = [

        'students' => [
            'title' => 'Étudiants',
            'sql' => '
                SELECT e.id_etudiant, e.CNE, e.nom, e.prenom,
                       u.email, e.telephone
                FROM Etudiant e
                JOIN Utilisateur u
                    ON u.id_utilisateur = e.id_utilisateur
                ORDER BY e.nom
            '
        ],

        'teachers' => [
            'title' => 'Enseignants',
            'sql' => '
                SELECT e.id_enseignant, e.matricule, e.nom, e.prenom,
                       u.email, e.telephone, e.specialite
                FROM Enseignant e
                JOIN Utilisateur u
                    ON u.id_utilisateur = e.id_utilisateur
                ORDER BY e.nom
            '
        ],


        'departments' => [
            'title' => 'Départements',
            'sql' => '
                SELECT code_dept, nom_dept, description
                FROM Departement
                ORDER BY nom_dept
            '
        ],

        'formations' => [
            'title' => 'Formations',
            'sql' => '
                SELECT f.code_formation, f.nom_formation, f.niveau,
                       d.nom_dept AS departement
                FROM Formation f
                JOIN Departement d
                    ON d.id_departement = f.id_departement
                ORDER BY f.nom_formation
            '
        ],

        'filieres' => [
            'title' => 'Filières',
            'sql' => '
                SELECT f.code_filiere, f.nom_filiere,
                       fo.nom_formation AS formation
                FROM Filiere f
                JOIN Formation fo
                    ON fo.id_formation = f.id_formation
                ORDER BY f.nom_filiere
            '
        ],

        'modules' => [
            'title' => 'Modules',
            'sql' => '
                SELECT code_module, nom_module, description
                FROM Module
                ORDER BY nom_module
            '
        ],

        'registrations' => [
            'title' => 'Inscriptions',
            'sql' => '
                SELECT e.CNE,
                       CONCAT(e.prenom, " ", e.nom) AS etudiant,
                       f.nom_filiere,
                       a.libelle AS annee,
                       i.date_inscription,
                       i.statut
                FROM Inscription i
                JOIN Etudiant e
                    ON e.id_etudiant = i.id_etudiant
                JOIN Filiere f
                    ON f.id_filiere = i.id_filiere
                JOIN Annee_univ a
                    ON a.id_annee = i.id_annee
                ORDER BY i.date_inscription DESC
            '
        ],

        'evaluations' => [
            'title' => 'Évaluations',
            'sql' => '
                SELECT m.code_module, m.nom_module, ev.libelle,
                       ev.type_evaluation, ev.date_evaluation, ev.note_max
                FROM Evaluation ev
                JOIN Enseignement en
                    ON en.id_enseignement = ev.id_enseignement
                JOIN Module m
                    ON m.id_module = en.id_module
                ORDER BY ev.date_evaluation DESC
            '
        ],

        'grades' => [
            'title' => 'Notes',
            'sql' => '
                SELECT e.CNE,
                       CONCAT(e.prenom, " ", e.nom) AS etudiant,
                       m.code_module,
                       ev.libelle AS evaluation,
                       n.valeur,
                       ev.note_max,
                       n.statut_validation
                FROM Note n
                JOIN Evaluation ev
                    ON ev.id_evaluation = n.id_evaluation
                JOIN Enseignement en
                    ON en.id_enseignement = ev.id_enseignement
                JOIN Module m
                    ON m.id_module = en.id_module
                JOIN Inscription i
                    ON i.id_inscription = n.id_inscription
                JOIN Etudiant e
                    ON e.id_etudiant = i.id_etudiant
                ORDER BY m.nom_module, e.nom
            '
        ],
    ];

    public function overview(): array
    {
        $kpis = [
            ['label' => 'Étudiants', 'value' => $this->count('Etudiant'), 'icon' => '♙'],
            ['label' => 'Enseignants', 'value' => $this->count('Enseignant'), 'icon' => '♧'],
            ['label' => 'Modules', 'value' => $this->count('Module'), 'icon' => '▤'],
            ['label' => 'Formations', 'value' => $this->count('Formation'), 'icon' => '⌂'],
            ['label' => 'Inscriptions', 'value' => $this->count('Inscription'), 'icon' => '✓'],
            ['label' => 'Évaluations', 'value' => $this->count('Evaluation'), 'icon' => '✎'],
            ['label' => 'Notes saisies', 'value' => $this->count('Note'), 'icon' => '≡'],
        ];

        $average = $this->db->query(
            'SELECT AVG(n.valeur / NULLIF(ev.note_max, 0) * 20)
             FROM Note n
             JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
             WHERE n.statut_validation = "VALIDEE"'
        )->fetchColumn();
        $kpis[] = [
            'label' => 'Moyenne générale / 20',
            'value' => $average === null ? null : round((float) $average, 2),
            'icon' => '◉',
        ];

        return [
            'kpis' => $kpis,
            'charts' => [
                'studentsByFiliere' => $this->rows(
                    'SELECT f.nom_filiere AS label,
                            COUNT(DISTINCT e.id_etudiant) AS value
                     FROM Filiere f
                     JOIN Inscription i ON i.id_filiere = f.id_filiere
                         AND i.statut = "VALIDEE"
                     JOIN Etudiant e ON e.id_etudiant = i.id_etudiant
                     GROUP BY f.id_filiere, f.nom_filiere
                     ORDER BY value DESC, f.nom_filiere'
                ),
                'registrationsByYear' => $this->rows(
                    'SELECT a.libelle AS label, COUNT(i.id_inscription) AS value
                     FROM Annee_univ a
                     LEFT JOIN Inscription i ON i.id_annee = a.id_annee
                     GROUP BY a.id_annee, a.libelle, a.date_debut
                     ORDER BY a.date_debut'
                ),
                'gradeDistribution' => $this->gradeDistribution(),
                'averageByModule' => $this->rows(
                    'SELECT m.code_module AS code,
                            m.nom_module AS label,
                            ROUND(AVG(n.valeur / NULLIF(ev.note_max, 0) * 20), 2) AS value
                     FROM Note n
                     JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
                     JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
                     JOIN Module m ON m.id_module = en.id_module
                     WHERE n.statut_validation = "VALIDEE"
                     GROUP BY m.id_module, m.code_module, m.nom_module
                     ORDER BY value DESC, m.nom_module'
                ),
                'evaluationsByType' => $this->rows(
                    'SELECT type_evaluation AS label, COUNT(*) AS value
                     FROM Evaluation
                     GROUP BY type_evaluation
                     ORDER BY value DESC, type_evaluation'
                ),
            ],
        ];
    }

    private function count(string $table): int
    {
        $allowedTables = ['Etudiant', 'Enseignant', 'Module', 'Formation', 'Inscription', 'Evaluation', 'Note'];
        if (!in_array($table, $allowedTables, true)) {
            return 0;
        }
        return (int) $this->db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }

    private function gradeDistribution(): array
    {
        $buckets = [
            ['label' => '0–4,9', 'min' => 0, 'max' => 5, 'value' => 0],
            ['label' => '5–9,9', 'min' => 5, 'max' => 10, 'value' => 0],
            ['label' => '10–11,9', 'min' => 10, 'max' => 12, 'value' => 0],
            ['label' => '12–13,9', 'min' => 12, 'max' => 14, 'value' => 0],
            ['label' => '14–15,9', 'min' => 14, 'max' => 16, 'value' => 0],
            ['label' => '16–17,9', 'min' => 16, 'max' => 18, 'value' => 0],
            ['label' => '18–20', 'min' => 18, 'max' => 20.0001, 'value' => 0],
        ];
        $scores = $this->rows(
            'SELECT n.valeur / NULLIF(ev.note_max, 0) * 20 AS score_sur_20
             FROM Note n
             JOIN Evaluation ev ON ev.id_evaluation = n.id_evaluation
             WHERE n.statut_validation = "VALIDEE"'
        );
        foreach ($scores as $score) {
            $value = (float) $score['score_sur_20'];
            foreach ($buckets as &$bucket) {
                if ($value >= $bucket['min'] && $value < $bucket['max']) {
                    $bucket['value']++;
                    break;
                }
            }
            unset($bucket);
        }
        return array_map(static fn(array $bucket): array => [
            'label' => $bucket['label'], 'value' => $bucket['value'],
        ], $buckets);
    }

    public function page(string $page): ?array
    {
        if (!isset(self::PAGES[$page])) {
            return null;
        }

        $sql = self::PAGES[$page]['sql'];
        $title = self::PAGES[$page]['title'];

        $records = $this->rows($sql);

        $columns = array_values(array_filter(
    array_keys($records[0] ?? []),
    fn($key) => !is_numeric($key) && !in_array($key, ['id_etudiant', 'id_enseignant'], true)
));

        return [
            'title' => $title,
            'records' => $records,
            'columns' => $columns,
        ];
    }
}
