
<?php

require_once __DIR__ . '/../../core/model.php';

/**
 * Modelo encargado de gestionar las historias clínicas.
 *
 * Arquitectura:
 * - Cada paciente tiene una única historia clínica.
 * - Cada detalle clínico pertenece a una cita.
 * - El psicólogo responsable se obtiene mediante la cita.
 * - El acceso a la historia depende de una relación clínica válida.
 */
class HistoriaClinica extends Model
{

    /**
     * Obtiene los pacientes relacionados con un psicólogo.
     *
     * Solo considera citas confirmadas o atendidas.
     *
     * La historia clínica es compartida por paciente,
     * independientemente del psicólogo que lo haya atendido.
     */
    public function getPatientsByPsychologist(int $idPsicologo): array
    {
        $sql = "
            SELECT DISTINCT
                p.id_pac,
                u.nom,
                u.ape,
                hc.id_hist,
                hc.fecha_crea
            FROM citas AS c
            INNER JOIN pacientes AS p
                ON p.id_pac = c.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            LEFT JOIN historia_clinica AS hc
                ON hc.id_pac = p.id_pac
            WHERE c.id_psi = :id_psi
              AND c.estado IN ('confirmada', 'atendida')
            ORDER BY u.nom ASC, u.ape ASC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Busca la historia clínica de un paciente,
     * verificando que el psicólogo tenga una relación clínica válida.
     */
    public function findByPatientAndPsychologist(
        int $idPaciente,
        int $idPsicologo
    ): ?array {
        $sql = "
            SELECT
                hc.id_hist,
                hc.id_pac,
                hc.fecha_crea,
                u.nom,
                u.ape
            FROM historia_clinica AS hc
            INNER JOIN pacientes AS p
                ON p.id_pac = hc.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            WHERE hc.id_pac = :id_pac
              AND EXISTS (
                    SELECT 1
                    FROM citas AS c
                    WHERE c.id_pac = hc.id_pac
                      AND c.id_psi = :id_psi
                      AND c.estado IN ('confirmada', 'atendida')
              )
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $idPaciente,
            ':id_psi' => $idPsicologo,
        ]);

        $historia = $stmt->fetch();

        return $historia ?: null;
    }

    /**
     * Busca una historia clínica por su identificador,
     * comprobando los permisos del psicólogo.
     */
    public function findByIdAndPsychologist(
        int $idHistoria,
        int $idPsicologo
    ): ?array {
        $sql = "
            SELECT
                hc.id_hist,
                hc.id_pac,
                hc.fecha_crea,
                u.nom,
                u.ape
            FROM historia_clinica AS hc
            INNER JOIN pacientes AS p
                ON p.id_pac = hc.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            WHERE hc.id_hist = :id_hist
              AND EXISTS (
                    SELECT 1
                    FROM citas AS c
                    WHERE c.id_pac = hc.id_pac
                      AND c.id_psi = :id_psi
                      AND c.estado IN ('confirmada', 'atendida')
              )
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_hist' => $idHistoria,
            ':id_psi' => $idPsicologo,
        ]);

        $historia = $stmt->fetch();

        return $historia ?: null;
    }

    /**
     * Comprueba si existe una relación clínica válida
     * entre un paciente y un psicólogo.
     */
    public function patientBelongsToPsychologist(
        int $idPaciente,
        int $idPsicologo
    ): bool {
        $sql = "
            SELECT 1
            FROM citas
            WHERE id_pac = :id_pac
              AND id_psi = :id_psi
              AND estado IN ('confirmada', 'atendida')
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $idPaciente,
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Obtiene todas las evoluciones de una historia clínica.
     *
     * Incluye información de la cita y del psicólogo
     * responsable de cada atención.
     *
     * Un psicólogo autorizado puede consultar la historia
     * compartida, incluyendo registros de otros profesionales.
     */
    public function getDetailsByHistory(
        int $idHistoria,
        int $idPsicologo
    ): array {
        $sql = "
            SELECT
                hd.id_det,
                hd.id_hist,
                hd.id_cita,
                hd.observaciones,
                hd.diagnostico,
                hd.tratamiento,
                hd.fecha AS fecha_registro,
                c.fecha AS fecha_cita,
                c.hora AS hora_cita,
                u.nom AS psicologo_nom,
                u.ape AS psicologo_ape
            FROM historia_detalle AS hd
            INNER JOIN historia_clinica AS hc
                ON hc.id_hist = hd.id_hist
            INNER JOIN citas AS c
                ON c.id_cita = hd.id_cita
            INNER JOIN psicologos AS psi
                ON psi.id_psi = c.id_psi
            INNER JOIN users AS u
                ON u.id_user = psi.id_user
            WHERE hd.id_hist = :id_hist
              AND EXISTS (
                    SELECT 1
                    FROM citas AS acceso
                    WHERE acceso.id_pac = hc.id_pac
                      AND acceso.id_psi = :id_psi
                      AND acceso.estado IN ('confirmada', 'atendida')
              )
            ORDER BY
                c.fecha DESC,
                c.hora DESC,
                hd.id_det DESC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_hist' => $idHistoria,
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Busca o crea la historia clínica única de un paciente.
     *
     * IMPORTANTE:
     * La tabla tiene una restricción UNIQUE sobre id_pac.
     * LAST_INSERT_ID permite recuperar el ID existente
     * cuando otro proceso ya creó la historia.
     *
     * Este método está diseñado para utilizarse dentro
     * de la transacción de registro clínico.
     */
    public function findOrCreateByPatient(int $idPaciente): int
    {
        $sql = "
            INSERT INTO historia_clinica (
                id_pac,
                fecha_crea
            ) VALUES (
                :id_pac,
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                id_hist = LAST_INSERT_ID(id_hist)
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $idPaciente,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * Obtiene y bloquea una cita para registrar su evolución.
     *
     * Debe ejecutarse dentro de una transacción PDO.
     *
     * FOR UPDATE evita que otro proceso modifique
     * simultáneamente la cita durante el registro clínico.
     */
    public function getAppointmentForClinicalRecord(
        int $idCita,
        int $idPsicologo
    ): ?array {
        $sql = "
            SELECT
                id_cita,
                id_pac,
                id_psi,
                fecha,
                hora,
                estado
            FROM citas
            WHERE id_cita = :id_cita
              AND id_psi = :id_psi
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_cita' => $idCita,
            ':id_psi' => $idPsicologo,
        ]);

        $cita = $stmt->fetch();

        return $cita ?: null;
    }

    /**
     * Registra una evolución clínica vinculada a una cita.
     *
     * La base de datos impide registrar dos evoluciones
     * para una misma cita mediante uq_historia_detalle_cita.
     *
     * El cambio de estado de la cita se realizará desde
     * el servicio, dentro de la misma transacción PDO.
     */
    public function createDetail(
        int $idHistoria,
        int $idCita,
        string $observaciones,
        string $diagnostico,
        string $tratamiento
    ): int {
        $sql = "
            INSERT INTO historia_detalle (
                id_hist,
                id_cita,
                observaciones,
                diagnostico,
                tratamiento,
                fecha
            ) VALUES (
                :id_hist,
                :id_cita,
                :observaciones,
                :diagnostico,
                :tratamiento,
                NOW()
            )
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_hist' => $idHistoria,
            ':id_cita' => $idCita,
            ':observaciones' => $observaciones,
            ':diagnostico' => $diagnostico,
            ':tratamiento' => $tratamiento,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * Cambia una cita confirmada a atendida.
     *
     * Este método debe ejecutarse en la misma transacción
     * en la que se guarda el detalle clínico.
     *
     * Solo modifica citas pertenecientes al psicólogo indicado.
     */
    public function markAppointmentAsAttended(
        int $idCita,
        int $idPsicologo
    ): bool {
        $sql = "
            UPDATE citas
            SET estado = 'atendida'
            WHERE id_cita = :id_cita
              AND id_psi = :id_psi
              AND estado = 'confirmada'
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_cita' => $idCita,
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->rowCount() === 1;
    }
}
