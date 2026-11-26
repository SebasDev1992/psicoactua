
<?php

require_once __DIR__ . '/../../core/model.php';

/**
 * Modelo encargado de gestionar las citas.
 *
 * Centraliza las consultas relacionadas con:
 * - Citas ocupadas de un psicólogo.
 * - Validación de disponibilidad.
 * - Validación de citas simultáneas del paciente.
 * - Creación de nuevas citas.
 * - Consulta de pacientes asociados a un psicólogo.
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
     *
     * Se utiliza nuevamente en el servidor justo antes de crear
     * la cita para evitar reservas duplicadas.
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
     */
    public function getByPsychologistId(int $idPsicologo): array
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
            INNER JOIN pacientes AS p
                ON p.id_pac = c.id_pac
            INNER JOIN users AS u
                ON u.id_user = p.id_user
            WHERE c.id_psi = :id_psi
            ORDER BY c.fecha ASC, c.hora ASC
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([
            ':id_psi' => $idPsicologo
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene los pacientes asociados a un psicólogo,
     * sin repetir registros, incluyendo sus datos básicos
     * y la información de su última cita registrada.
     */
    public function getPatientsByPsychologistId(
        int $psychologistId
    ): array {
        $sql = "
            SELECT
                p.id_pac,
                u.nom,
                u.ape,
                p.fecha_nac,
                p.genero,
                ultima.fecha AS fecha_ultima_cita,
                ultima.hora AS hora_ultima_cita,
                ultima.estado AS estado_ultima_cita
            FROM pacientes AS p

            INNER JOIN users AS u
                ON u.id_user = p.id_user

            INNER JOIN (
                SELECT c1.*
                FROM citas AS c1

                INNER JOIN (
                    SELECT
                        id_pac,
                        MAX(CONCAT(fecha, ' ', hora)) AS ultima_fecha_hora
                    FROM citas
                    WHERE id_psi = :id_psi_resumen
                    GROUP BY id_pac
                ) AS resumen
                    ON resumen.id_pac = c1.id_pac
                    AND CONCAT(c1.fecha, ' ', c1.hora) = resumen.ultima_fecha_hora

                WHERE c1.id_psi = :id_psi_detalle
            ) AS ultima
                ON ultima.id_pac = p.id_pac

            ORDER BY u.nom ASC, u.ape ASC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_psi_resumen' => $psychologistId,
            ':id_psi_detalle' => $psychologistId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene todas las citas registradas de un paciente,
     * incluyendo las canceladas y las fechas anteriores.
     */
    public function getByPatientId(int $patientId): array
    {
        $sql = "
            SELECT
                c.id_cita,
                c.fecha,
                c.hora,
                c.estado,
                u.nom,
                u.ape
            FROM citas c
            INNER JOIN psicologos p
                ON p.id_psi = c.id_psi
            INNER JOIN users u
                ON u.id_user = p.id_user
            WHERE c.id_pac = :id_pac
            ORDER BY c.fecha DESC, c.hora DESC
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':id_pac' => $patientId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Actualiza el estado de una cita pendiente.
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
            ':id_psi' => $idPsicologo
        ]);

        return $stmt->rowCount() > 0;
    }
}
