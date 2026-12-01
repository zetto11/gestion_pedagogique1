<?php

namespace App\Models;

use App\Core\Model;

final class Announcement extends Model
{
    private const RECIPIENTS = ['ETUDIANT', 'ENSEIGNANT', 'TOUS'];
    private const STATUSES = ['BROUILLON', 'PUBLIEE'];

    public function all(string $search = '', string $recipient = ''): array
    {
        $sql = 'SELECT id_annonce, titre, contenu, destinataires,
                       date_publication, date_expiration, statut
                FROM Annonce';
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(titre LIKE ? OR contenu LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if (in_array($recipient, self::RECIPIENTS, true)) {
            $conditions[] = 'destinataires = ?';
            $params[] = $recipient;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY COALESCE(date_publication, date_modification) DESC, id_annonce DESC';
        return $this->rows($sql, $params);
    }

    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT id_annonce, titre, contenu, destinataires,
                    date_publication, date_expiration, statut
             FROM Annonce WHERE id_annonce = ?',
            [$id]
        );
    }

    public function create(array $data): void
    {
        $status = $this->validStatus($data['statut'] ?? 'PUBLIEE');
        $this->db->prepare(
            'INSERT INTO Annonce
                (titre, contenu, destinataires, date_publication,
                 date_expiration, statut)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['titre'], $data['contenu'], $data['destinataires'],
            $status === 'PUBLIEE' ? date('Y-m-d H:i:s') : null,
            $data['date_expiration'] ?: null, $status,
        ]);
    }

    public function update(int $id, array $data): void
    {
        $status = $this->validStatus($data['statut'] ?? 'PUBLIEE');
        $this->db->prepare(
            'UPDATE Annonce
             SET titre = ?, contenu = ?, destinataires = ?,
                 date_publication = CASE
                     WHEN ? = "PUBLIEE" THEN COALESCE(date_publication, CURRENT_TIMESTAMP)
                     ELSE date_publication
                 END,
                 date_expiration = ?, statut = ?
             WHERE id_annonce = ?'
        )->execute([
            $data['titre'], $data['contenu'], $data['destinataires'], $status,
            $data['date_expiration'] ?: null, $status, $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM Annonce WHERE id_annonce = ?')->execute([$id]);
    }

    public function forRecipient(string $role): array
    {
        if (!in_array($role, ['ETUDIANT', 'ENSEIGNANT'], true)) {
            return [];
        }
        return $this->rows(
            'SELECT titre, contenu, destinataires, date_publication, date_expiration
             FROM Annonce
             WHERE statut = "PUBLIEE"
               AND destinataires IN (?, "TOUS")
               AND (date_expiration IS NULL OR date_expiration >= CURRENT_DATE())
             ORDER BY date_publication DESC, id_annonce DESC',
            [$role]
        );
    }

    public function validRecipient(string $recipient): bool
    {
        return in_array($recipient, self::RECIPIENTS, true);
    }

    public function validStatus(string $status): string
    {
        return in_array($status, self::STATUSES, true) ? $status : 'PUBLIEE';
    }
}
