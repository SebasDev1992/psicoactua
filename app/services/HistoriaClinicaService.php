
<?php

require_once __DIR__ . '/../models/HistoriaClinica.php';
require_once __DIR__ . '/../models/Psychologist.php';
require_once __DIR__ . '/../../core/database.php';

class HistoriaClinicaService
{
    private PDO $database;
    private HistoriaClinica $historiaModel;
    private Psychologist $psychologistModel;

    private const DURACION_CITA_MINUTOS = 60;
    private const ZONA_HORARIA = 'America/Bogota';

    /**
     * Inicializa los modelos utilizando una misma conexión PDO.
     *
     * Esto permite que las operaciones del registro clínico
     * compartan la misma transacción de base de datos.
     */
    public function __construct(?PDO $database = null)
    {
        if ($database === null) {
            $conexion = new Database();
            $database = $conexion->connection();
        }

        $this->database = $database;

        $this->historiaModel = new HistoriaClinica(
            $this->database
        );

        $this->psychologistModel = new Psychologist(
            $this->database
        );
    }

    /**
     * Obtiene el perfil del psicólogo asociado al usuario autenticado.
     */
    private function obtenerPsicologo(int $idUsuario): array
    {
        if ($idUsuario < 1) {
            throw new InvalidArgumentException(
                'El usuario seleccionado no es válido.'
            );
        }

        $psicologo = $this->psychologistModel->findByUserId(
            $idUsuario
        );

        if ($psicologo === null) {
            throw new RuntimeException(
                'No se encontró el perfil del psicólogo.'
            );
        }

        return $psicologo;
    }

    /**
     * Obtiene los pacientes relacionados con el psicólogo.
     *
     * Incluye pacientes con citas confirmadas o atendidas.
     */
    public function obtenerPacientes(int $idUsuario): array
    {
        $psicologo = $this->obtenerPsicologo($idUsuario);

        return $this->historiaModel->getPatientsByPsychologist(
            (int) $psicologo['id_psi']
        );
    }

    /**
     * Obtiene la historia clínica compartida de un paciente.
     *
     * El psicólogo debe tener una relación clínica válida
     * con el paciente mediante una cita confirmada o atendida.
     */
    public function obtenerHistoria(
        int $idUsuario,
        int $idPaciente
    ): ?array {
        if ($idPaciente < 1) {
            throw new InvalidArgumentException(
                'El paciente seleccionado no es válido.'
            );
        }

        $psicologo = $this->obtenerPsicologo($idUsuario);
        $idPsicologo = (int) $psicologo['id_psi'];

        if (
            !$this->historiaModel->patientBelongsToPsychologist(
                $idPaciente,
                $idPsicologo
            )
        ) {
            throw new RuntimeException(
                'No tienes autorización para consultar este paciente.'
            );
        }

        return $this->historiaModel->findByPatientAndPsychologist(
            $idPaciente,
            $idPsicologo
        );
    }

    /**
     * Obtiene las evoluciones de una historia clínica.
     *
     * Cada evolución incluye la información de la cita
     * y del psicólogo que realizó la atención.
     */
    public function obtenerDetalles(
        int $idUsuario,
        int $idHistoria
    ): array {
        if ($idHistoria < 1) {
            throw new InvalidArgumentException(
                'La historia clínica seleccionada no es válida.'
            );
        }

        $psicologo = $this->obtenerPsicologo($idUsuario);
        $idPsicologo = (int) $psicologo['id_psi'];

        $historia = $this->historiaModel->findByIdAndPsychologist(
            $idHistoria,
            $idPsicologo
        );

        if ($historia === null) {
            throw new RuntimeException(
                'No se encontró la historia clínica seleccionada.'
            );
        }

        return $this->historiaModel->getDetailsByHistory(
            $idHistoria,
            $idPsicologo
        );
    }

    /**
     * Registra una evolución clínica asociada a una cita.
     *
     * Proceso transaccional:
     *
     * 1. Verifica que la cita pertenezca al psicólogo.
     * 2. Bloquea la cita para evitar modificaciones simultáneas.
     * 3. Comprueba que esté confirmada.
     * 4. Comprueba que haya finalizado.
     * 5. Busca o crea la historia clínica del paciente.
     * 6. Inserta la evolución vinculada a la cita.
     * 7. Cambia el estado de la cita a atendida.
     * 8. Confirma toda la operación.
     *
     * Si algún paso falla, se revierte la transacción.
     */
    public function agregarDetalle(
        int $idUsuario,
        int $idCita,
        string $observaciones,
        string $diagnostico,
        string $tratamiento
    ): int {
        if ($idCita < 1) {
            throw new InvalidArgumentException(
                'La cita seleccionada no es válida.'
            );
        }

        $observaciones = trim($observaciones);
        $diagnostico = trim($diagnostico);
        $tratamiento = trim($tratamiento);

        if ($diagnostico === '') {
            throw new InvalidArgumentException(
                'El diagnóstico es obligatorio.'
            );
        }

        $psicologo = $this->obtenerPsicologo($idUsuario);
        $idPsicologo = (int) $psicologo['id_psi'];

        if ($this->database->inTransaction()) {
            throw new RuntimeException(
                'No se puede iniciar el registro clínico porque ya existe una transacción activa.'
            );
        }

        try {
            $this->database->beginTransaction();

            // 1. Obtener y bloquear la cita.
            $cita = $this->historiaModel->getAppointmentForClinicalRecord(
                $idCita,
                $idPsicologo
            );

            if ($cita === null) {
                throw new RuntimeException(
                    'La cita no existe o no pertenece a este psicólogo.'
                );
            }

            // 2. Verificar que la cita esté confirmada.
            if ($cita['estado'] !== 'confirmada') {
                throw new RuntimeException(
                    'Solo se pueden registrar evoluciones de citas confirmadas.'
                );
            }

            // 3. Comprobar que la cita ya haya terminado.
            $zonaHoraria = new DateTimeZone(
                self::ZONA_HORARIA
            );

            $fechaHoraInicio = new DateTimeImmutable(
                $cita['fecha'] . ' ' . $cita['hora'],
                $zonaHoraria
            );

            $fechaHoraFin = $fechaHoraInicio->modify(
                '+' . self::DURACION_CITA_MINUTOS . ' minutes'
            );

            $ahora = new DateTimeImmutable(
                'now',
                $zonaHoraria
            );

            if ($fechaHoraFin > $ahora) {
                throw new RuntimeException(
                    'No puedes registrar la evolución antes de que termine la cita.'
                );
            }

            // 4. Obtener el paciente asociado a la cita.
            $idPaciente = (int) $cita['id_pac'];

            if ($idPaciente < 1) {
                throw new RuntimeException(
                    'No se pudo identificar al paciente de la cita.'
                );
            }

            // 5. Buscar o crear la única historia clínica del paciente.
            $idHistoria = $this->historiaModel->findOrCreateByPatient(
                $idPaciente
            );

            if ($idHistoria < 1) {
                throw new RuntimeException(
                    'No fue posible obtener la historia clínica del paciente.'
                );
            }

            // 6. Registrar la evolución vinculada a la cita.
            $idDetalle = $this->historiaModel->createDetail(
                $idHistoria,
                $idCita,
                $observaciones,
                $diagnostico,
                $tratamiento
            );

            if ($idDetalle < 1) {
                throw new RuntimeException(
                    'No fue posible guardar la evolución clínica.'
                );
            }

            // 7. Marcar la cita como atendida.
            $actualizada = $this->historiaModel->markAppointmentAsAttended(
                $idCita,
                $idPsicologo
            );

            if (!$actualizada) {
                throw new RuntimeException(
                    'No fue posible actualizar el estado de la cita.'
                );
            }

            // 8. Confirmar todas las operaciones.
            $this->database->commit();

            return $idDetalle;

        } catch (PDOException $e) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            // Código MySQL 1062: clave duplicada.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException(
                    'Esta cita ya tiene una evolución clínica registrada.',
                    0,
                    $e
                );
            }

            throw $e;

        } catch (Throwable $e) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $e;
        }
    }
}
