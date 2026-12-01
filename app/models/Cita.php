<?php

require_once __DIR__ . '/../../core/model.php';

/**
 * Modelo encargado de gestionar las citas.
 *
 * Centraliza las consultas relacionadas con:
 * - Citas ocupadas de un psicólogo.
 * - Validación de disponibilidad.
 * - Validación de citas simultáneas del paciente.
 * - Creación y gestión de citas.
 * - Consulta de citas pendientes de evolución clínica.
 */
class Cita extends Model
{
    /**
     * Obtiene las horas ocupadas de un psicólogo para una fecha.
     *
     * Las citas canceladas no bloquean el horario.
     */
    public function getOccupiedTimes(
        int $psychologistId,
        string $date
    ): array {
        $sql = "
            SELECT hora
            FROM citas
            WHERE id_psi = :id_psi
              AND fecha = :fecha
              AND estado <> 'cancelada'
            ORDER BY hora ASC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $psychologistId,
            ':fecha' => $date,
        ]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Comprueba si una hora concreta ya está ocupada.
     */
    public function isTimeOccupied(
        int $psychologistId,
        string $date,
        string $time
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM citas
            WHERE id_psi = :id_psi
              AND fecha = :fecha
              AND hora = :hora
              AND estado <> 'cancelada'
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $psychologistId,
            ':fecha' => $date,
            ':hora' => $time,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Comprueba si el paciente ya tiene una cita activa
     * en la misma fecha y hora.
     */
    public function patientHasAppointment(
        int $patientId,
        string $date,
        string $time
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM citas
            WHERE id_pac = :id_pac
              AND fecha = :fecha
              AND hora = :hora
              AND estado <> 'cancelada'
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $patientId,
            ':fecha' => $date,
            ':hora' => $time,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea una nueva cita con estado pendiente.
     */
    public function create(
        int $patientId,
        int $psychologistId,
        string $date,
        string $time
    ): int {
        $sql = "
            INSERT INTO citas (
                id_pac,
                id_psi,
                fecha,
                hora,
                estado
            ) VALUES (
                :id_pac,
                :id_psi,
                :fecha,
                :hora,
                'pendiente'
            )
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $patientId,
            ':id_psi' => $psychologistId,
            ':fecha' => $date,
            ':hora' => $time,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * Obtiene las citas del psicólogo con los datos del paciente.
     *
     * Incluye id_pac para permitir la navegación hacia
     * la historia clínica correspondiente.
     */
    public function getByPsychologistId(int $idPsicologo): array
    {
        $sql = "
            SELECT
                c.id_cita,
                c.id_pac,
                c.fecha,
                c.hora,
                c.estado,
                u.nom,
                u.ape
            FROM citas AS c
            INNER JOIN pacientes AS p
                ON p.id_pac = c.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            WHERE c.id_psi = :id_psi
            ORDER BY c.fecha ASC, c.hora ASC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene las citas que requieren una evolución clínica.
     *
     * Condiciones:
     * - Pertenecen al psicólogo autenticado.
     * - Están confirmadas.
     * - Su hora de finalización ya pasó.
     * - No tienen un detalle clínico registrado.
     *
     * $fechaHoraLimite corresponde a la hora actual
     * menos la duración de una cita.
     */
    public function getPendingClinicalRecordAppointments(
        int $idPsicologo,
        string $fechaHoraLimite
    ): array {
        $sql = "
            SELECT
                c.id_cita,
                c.id_pac,
                c.fecha,
                c.hora,
                c.estado,
                u.nom,
                u.ape
            FROM citas AS c
            INNER JOIN pacientes AS p
                ON p.id_pac = c.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            WHERE c.id_psi = :id_psi
              AND c.estado = 'confirmada'
              AND TIMESTAMP(c.fecha, c.hora) <= :fecha_limite
              AND NOT EXISTS (
                    SELECT 1
                    FROM historia_detalle AS hd
                    WHERE hd.id_cita = c.id_cita
              )
            ORDER BY c.fecha DESC, c.hora DESC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi' => $idPsicologo,
            ':fecha_limite' => $fechaHoraLimite,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Actualiza el estado de una cita pendiente.
     *
     * Se utiliza para confirmar o cancelar solicitudes.
     * El estado atendida se gestiona exclusivamente
     * desde la transacción del registro clínico.
     *
     * Solo permite modificar citas pertenecientes al psicólogo
     * autenticado y que todavía estén pendientes.
     */
    public function updateStatus(
        int $idCita,
        int $idPsicologo,
        string $estado
    ): bool {
        $sql = "
            UPDATE citas
            SET estado = :estado
            WHERE id_cita = :id_cita
              AND id_psi = :id_psi
              AND estado = 'pendiente'
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':estado' => $estado,
            ':id_cita' => $idCita,
            ':id_psi' => $idPsicologo,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Obtiene las citas del paciente con los datos del psicólogo.
     */
    public function getByPatientId(int $idPaciente): array
    {
        $sql = "
            SELECT
                c.id_cita,
                c.fecha,
                c.hora,
                c.estado,
                u.nom,
                u.ape
            FROM citas AS c
            INNER JOIN psicologos AS psi
                ON psi.id_psi = c.id_psi
            INNER JOIN users AS u
                ON u.id_user = psi.id_user
            WHERE c.id_pac = :id_pac
            ORDER BY c.fecha ASC, c.hora ASC
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([
            ':id_pac' => $idPaciente,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Permite al paciente cancelar su propia cita si está pendiente o confirmada.
     */
    public function cancelByPatient(int $idCita, int $idPaciente): bool
    {
        $sql = "
            UPDATE citas
            SET estado = 'cancelada'
            WHERE id_cita = :id_cita
              AND id_pac = :id_pac
              AND estado IN ('pendiente', 'confirmada')
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([
            ':id_cita' => $idCita,
            ':id_pac' => $idPaciente,
        ]);

        return $stmt->rowCount() > 0;
    }
    /**
 * Obtiene los pacientes vinculados a un psicólogo,
 * con su última fecha de cita, correo y teléfono.
 */
public function getPatientsByPsychologistId(int $psychologistId): array
{
    $sql = "
        SELECT
            p.id_pac,
            u.nom,
            u.ape,
            u.email,
            u.tel,
            MAX(c.fecha) AS ultima_cita
        FROM citas AS c
        INNER JOIN pacientes AS p
            ON p.id_pac = c.id_pac
        INNER JOIN users AS u
            ON u.id_user = p.id_user
        WHERE c.id_psi = :id_psi
        GROUP BY
            p.id_pac,
            u.nom,
            u.ape,
            u.email,
            u.tel
        ORDER BY
            u.ape ASC,
            u.nom ASC
    ";

    $stmt = $this->database->prepare($sql);

    $stmt->execute([
        ':id_psi' => $psychologistId,
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}