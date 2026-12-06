<?php

require_once __DIR__ . '/../../core/model.php';

/**
 * Modelo encargado de consultar la información de los psicólogos.
 */
class Psychologist extends Model
{
    /**
     * Obtiene los psicólogos activos con sus datos de usuario.
     */
    public function getActivePsychologists(): array
    {
        $sql = "
            SELECT
                p.id_psi,
                p.id_user,
                p.especialidad,
                p.licencia,
                u.nom,
                u.ape
            FROM psicologos p
            INNER JOIN users u
                ON u.id_user = p.id_user
            WHERE u.estado = 1
            ORDER BY u.nom ASC, u.ape ASC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll();
    }
    /**
     * Busca el psicólogo asociado a un usuario.
     */
    public function findByUserId(int $userId): ?array
    {
        $sql = "
            SELECT
                p.id_psi,
                p.id_user,
                p.especialidad,
                p.licencia,
                u.nom,
                u.ape
            FROM psicologos p
            INNER JOIN users u
                ON u.id_user = p.id_user
            WHERE p.id_user = :id_user
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_user' => $userId,
        ]);

        $psychologist = $stmt->fetch();

        return $psychologist ?: null;
    }
    /**
     * Busca un psicólogo activo por su identificador profesional.
     */
    public function findActiveById(int $psychologistId): ?array
    {
        $sql = "
            SELECT
                p.id_psi,
                p.id_user,
                p.especialidad,
                p.licencia,
                u.nom,
                u.ape
            FROM psicologos p
            INNER JOIN users u
                ON u.id_user = p.id_user
            WHERE p.id_psi = :id_psi
            AND u.estado = 1
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $psychologistId,
        ]);

        $psychologist = $stmt->fetch();

        return $psychologist ?: null;
    }   
    /**
     * Crea el perfil profesional asociado a un usuario.
     */
    public function createProfile(
        int $userId,
        string $specialty,
        string $license
    ): int {
        $sql = "
            INSERT INTO psicologos (
                id_user,
                especialidad,
                licencia
            ) VALUES (
                :id_user,
                :especialidad,
                :licencia
            )
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_user' => $userId,
            ':especialidad' => $specialty,
            ':licencia' => $license,
        ]);

        return (int) $this->database->lastInsertId();
    }
    /**
     * Obtiene las solicitudes de psicólogos pendientes de aprobación.
     */
    public function getPendingApprovals(): array
    {
        $sql = "
            SELECT
                p.id_psi,
                p.id_user,
                p.especialidad,
                p.licencia,
                u.nom,
                u.ape,
                u.email,
                u.tel
            FROM psicologos p
            INNER JOIN users u
                ON u.id_user = p.id_user
            WHERE u.id_rol = 2
            AND u.estado = 0
            ORDER BY u.nom ASC, u.ape ASC
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Activa una cuenta de psicólogo pendiente.
     */
    public function approveById(int $idPsicologo): bool
    {
        $sql = "
            UPDATE users u
            INNER JOIN psicologos p
                ON p.id_user = u.id_user
            SET u.estado = 1
            WHERE p.id_psi = :id_psi
            AND u.id_rol = 2
            AND u.estado = 0
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->rowCount() === 1;
    }

}