<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Announcement;
use App\Models\Grade;
use App\Models\Professor;
use App\Models\User;
use PDOException;
use RuntimeException;
use Throwable;

final class ProfessorController extends Controller
{
    private const NAV = [
        'overview' => 'Tableau de bord',
        'modules' => 'Mes modules',
        'students' => 'Mes étudiants',
        'evaluations' => 'Évaluations',
        'grades' => 'Notes',
        'notifications' => 'Notifications',
    ];

    public function index(): void
    {
        $this->requireRole('ENSEIGNANT');

        $model = new Professor();
        $gradeModel = new Grade();
        $userModel = new User();
        $announcementModel = new Announcement();
        $userId = (int) $_SESSION['user_id'];
        $profile = $model->profile($userId);
        if ($profile) {
            $profile = array_filter($profile, fn($key) => !is_numeric($key), ARRAY_FILTER_USE_KEY);
        }

        $page = $_GET['page'] ?? 'overview';
        if ($page === 'announcements') {
            $page = 'notifications';
        }
        if (!in_array($page, array_merge(array_keys(self::NAV), ['profile']), true)) {
            $page = 'overview';
        }

        $csrfToken = $_SESSION['professor_csrf'] ??= bin2hex(random_bytes(32));
        $message = $_SESSION['professor_flash_message'] ?? '';
        unset($_SESSION['professor_flash_message']);
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_announcement_read'])) {
            $postedToken = (string) ($_POST['csrf_token'] ?? '');
            $announcementId = filter_var($_POST['id_annonce'] ?? null, FILTER_VALIDATE_INT);
            if (!hash_equals($csrfToken, $postedToken)) {
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } elseif (!$announcementId || !$announcementModel->markRead((int) $announcementId, 'ENSEIGNANT', $userId)) {
                $error = 'Cette annonce n’est pas disponible pour votre compte.';
            } else {
                $_SESSION['professor_flash_message'] = 'Annonce marquée comme lue.';
                $filter = ($_POST['filter'] ?? '') === 'unread' ? 'unread' : 'all';
                header('Location: index.php?route=professor&page=notifications&filter=' . $filter);
                exit;
            }
            $page = 'notifications';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password']) && $page === 'profile') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } elseif ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $error = 'Veuillez remplir tous les champs.';
            } elseif (strlen($newPassword) < 8) {
                $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Les nouveaux mots de passe ne correspondent pas.';
            } elseif ($currentPassword === $newPassword) {
                $error = 'Le nouveau mot de passe doit être différent de l’ancien.';
            } else {
                $result = $userModel->changePassword($userId, $currentPassword, $newPassword);
                $message = match ($result) {
                    'success' => 'Votre mot de passe a été modifié avec succès.',
                    'invalid_current' => '',
                    'not_found' => '',
                    default => '',
                };
                if ($result === 'invalid_current') {
                    $error = 'Votre mot de passe actuel est incorrect.';
                } elseif ($result === 'not_found') {
                    $error = 'Utilisateur introuvable.';
                } elseif ($result !== 'success') {
                    $error = 'Erreur lors du changement de mot de passe.';
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grade'])) {
            try {
                if (!$profile) {
                    throw new RuntimeException('Aucun profil enseignant n’est rattaché à ce compte.');
                }
                if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
                    throw new RuntimeException('Votre session a expiré. Rechargez la page et réessayez.');
                }
                $evaluationId = filter_var($_POST['id_evaluation'] ?? null, FILTER_VALIDATE_INT);
                $registrationId = filter_var($_POST['id_inscription'] ?? null, FILTER_VALIDATE_INT);
                $value = filter_var($_POST['valeur'] ?? null, FILTER_VALIDATE_FLOAT);
                if (!$evaluationId || !$registrationId || $value === false || $value === null) {
                    throw new RuntimeException('Vérifiez les champs de la note.');
                }
                $gradeModel->saveForProfessor(
                    (int) $profile['id_enseignant'], (int) $evaluationId,
                    (int) $registrationId, (float) $value,
                    trim((string) ($_POST['observation'] ?? ''))
                );
                $message = 'Note enregistrée ou mise à jour.';
                $_GET['id_evaluation'] = (string) $evaluationId;
            } catch (Throwable $exception) {
                $error = $exception instanceof PDOException
                    ? 'Impossible d’enregistrer cette note. Vérifiez les règles d’inscription et réessayez.'
                    : $exception->getMessage();
            }
            $page = 'grades';
        }

        $assignedModules = $profile ? $model->modules((int) $profile['id_enseignant']) : [];
        $moduleFilters = [
            'id_module' => $this->getPositiveInt('id_module'),
            'id_annee' => $this->getPositiveInt('id_annee'),
            'id_semestre' => $this->getPositiveInt('id_semestre'),
        ];
        if ($profile && $page === 'modules' && array_filter($moduleFilters) && !$model->validFilters((int) $profile['id_enseignant'], $moduleFilters)) {
            $moduleFilters = array_fill_keys(array_keys($moduleFilters), 0);
            $error = 'Les filtres choisis ne correspondent pas à vos enseignements.';
        }
        $moduleFilterOptions = ['modules' => [], 'years' => [], 'semesters' => []];
        foreach ($assignedModules as $teaching) {
            $moduleFilterOptions['modules'][(int) $teaching['id_module']] = $teaching['nom_module'] . ' (' . $teaching['code_module'] . ')';
            $moduleFilterOptions['years'][(int) $teaching['id_annee']] = $teaching['annee'];
            $moduleFilterOptions['semesters'][(int) $teaching['id_semestre']] = $teaching['semestre'];
        }
        $overviewData = $profile && $page === 'overview'
            ? $model->dashboard((int) $profile['id_enseignant'])
            : ['kpis' => [], 'charts' => [], 'activities' => []];

        $records = [];
        $columns = [];
        $moduleStudents = [];
        $studentSearch = trim(substr((string) ($_GET['q'] ?? ''), 0, 100));
        $studentTeaching = $this->getPositiveInt('id_enseignement');
        $teachingIds = array_map('intval', array_column($assignedModules, 'id_enseignement'));
        if ($studentTeaching && !in_array($studentTeaching, $teachingIds, true)) {
            $studentTeaching = 0;
            $error = 'Cet enseignement ne vous est pas attribué.';
        }

        $evaluationOptions = $profile ? $model->evaluationOptions((int) $profile['id_enseignant']) : [];
        $selectedEvaluationId = $this->getPositiveInt('id_evaluation');
        $evaluationIds = array_map('intval', array_column($evaluationOptions, 'id_evaluation'));
        if ($selectedEvaluationId && !in_array($selectedEvaluationId, $evaluationIds, true)) {
            $selectedEvaluationId = 0;
            $error = 'Cette évaluation ne vous est pas attribuée.';
        }
        $registrationOptions = $profile && $selectedEvaluationId
            ? $model->registrationOptions((int) $profile['id_enseignant'], $selectedEvaluationId)
            : [];
        $gradeSearch = trim(substr((string) ($_GET['q'] ?? ''), 0, 100));

        if ($profile) {
            $professorId = (int) $profile['id_enseignant'];
            if ($page === 'modules') {
                $records = $assignedModules;
                foreach ($moduleFilters as $filter => $value) {
                    if ($value > 0) {
                        $records = array_filter($records, static fn(array $module): bool => (int) $module[$filter] === $value);
                    }
                }
                $records = array_values($records);
                foreach ($records as $module) {
                    $moduleStudents[(int) $module['id_enseignement']] = $model->students(
                        $professorId,
                        '',
                        (int) $module['id_enseignement']
                    );
                }
                $columns = ['code_module', 'nom_module', 'nom_filiere', 'annee', 'semestre', 'coefficient_module', 'statut'];
            } elseif ($page === 'students') {
                $records = $model->students($professorId, $studentSearch, $studentTeaching);
                $columns = ['CNE', 'prenom', 'nom', 'email', 'code_module', 'nom_module', 'nom_filiere', 'annee', 'semestre'];
            } elseif ($page === 'evaluations') {
                $records = $model->evaluations($professorId);
                $columns = ['code_module', 'nom_module', 'libelle', 'type_evaluation', 'date_evaluation', 'coefficient', 'note_max'];
            } elseif ($page === 'grades') {
                $records = $model->gradeRows($professorId, $selectedEvaluationId, $gradeSearch);
                $columns = ['code_module', 'evaluation', 'CNE', 'etudiant', 'valeur', 'note_max', 'date_saisie', 'statut_validation'];
            }
        }

        $announcementFilter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
        $announcements = [];
        $announcementUnreadCount = 0;
        if ($profile) {
            try {
                $announcementUnreadCount = $announcementModel->unreadCount('ENSEIGNANT', $userId);
            } catch (PDOException $exception) {
                if ($page === 'notifications') {
                    $error = 'Les migrations des annonces et de leur suivi de lecture doivent être installées par l’administrateur.';
                }
            }
        }
        if ($page === 'notifications') {
            try {
                $announcements = $announcementModel->forRecipient('ENSEIGNANT', $userId, $announcementFilter === 'unread');
            } catch (PDOException $exception) {
                $error = 'Les migrations des annonces et de leur suivi de lecture doivent être installées par l’administrateur.';
            }
        }

        $titles = self::NAV;
        $titles['profile'] = 'Mon profil';
        $nav = self::NAV;
        if ($announcementUnreadCount > 0) {
            $navBadges = ['notifications' => $announcementUnreadCount];
        } else {
            $navBadges = [];
        }

        $this->render('professor/page', [
            'page' => $page,
            'title' => $titles[$page],
            'nav' => $nav,
            'navBadges' => $navBadges,
            'roleLabel' => 'Professeur',
            'roleTitle' => 'Espace enseignant',
            'userName' => $_SESSION['user_name'] ?? '',
            'profile' => $profile,
            'stats' => $overviewData['kpis'],
            'charts' => $overviewData['charts'],
            'activities' => $overviewData['activities'],
            'moduleFilters' => $moduleFilters,
            'moduleFilterOptions' => $moduleFilterOptions,
            'assignedModules' => $assignedModules,
            'moduleStudents' => $moduleStudents,
            'records' => $records,
            'columns' => $columns,
            'message' => $message,
            'error' => $error,
            'csrfToken' => $csrfToken,
            'evaluationOptions' => $evaluationOptions,
            'selectedEvaluationId' => $selectedEvaluationId,
            'registrationOptions' => $registrationOptions,
            'studentSearch' => $studentSearch,
            'studentTeaching' => $studentTeaching,
            'gradeSearch' => $gradeSearch,
            'announcements' => $announcements,
            'announcementFilter' => $announcementFilter,
            'announcementUnreadCount' => $announcementUnreadCount,
        ], ['role' => 'ENSEIGNANT']);
    }

    private function getPositiveInt(string $key): int
    {
        $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
        return $value !== false && $value !== null && $value > 0 ? $value : 0;
    }
}
