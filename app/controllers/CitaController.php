<?php

require_once __DIR__ . '/../models/Psychologist.php';
require_once __DIR__ . '/../services/CitaService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

class CitaController
{
    /**
     * Muestra los psicólogos disponibles para agendar una cita.
     */
    public function seleccionarPsicologo(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        $psychologistModel = new Psychologist();
        $psicologos = $psychologistModel->getActivePsychologists();

        require_once __DIR__ . '/../views/patient/agendar.php';
    }

    /**
     * Muestra el calendario del psicólogo seleccionado.
     */
    public function mostrarCalendario(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        $idPsicologo = filter_var(
            $_GET['id_psi'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idPsicologo === false || $idPsicologo === null || $idPsicologo < 1) {
            http_response_code(400);
            exit('El psicólogo seleccionado no es válido.');
        }

        $psychologistModel = new Psychologist();
        $psicologo = $psychologistModel->findActiveById($idPsicologo);

        if ($psicologo === null) {
            http_response_code(404);
            exit('No se encontró el psicólogo seleccionado.');
        }

        // Genera el token CSRF necesario para las solicitudes POST posteriores.
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        require_once __DIR__ . '/../views/patient/calendario.php';
    }

    /**
     * Devuelve los horarios disponibles para una fecha determinada.
     */
    public function horariosDisponibles(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        $psychologistId = filter_input(
            INPUT_GET,
            'id_psi',
            FILTER_VALIDATE_INT
        );

        $date = trim($_GET['fecha'] ?? '');

        if (
            $psychologistId === false ||
            $psychologistId === null ||
            $psychologistId < 1
        ) {
            $this->jsonResponse([
                'ok' => false,
                'mensaje' => 'El psicólogo seleccionado no es válido.',
            ], 400);
        }

        try {
            $service = new CitaService();

            $horarios = $service->obtenerHorariosDisponibles(
                (int) $psychologistId,
                $date
            );

            $timezone = new DateTimeZone('America/Bogota');

            $fecha = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $date,
                $timezone
            );

            $diaSemana = $fecha !== false
                ? (int) $fecha->format('N')
                : null;

            $this->jsonResponse([
                'ok' => true,
                'fecha' => $date,
                'dia_semana' => $diaSemana,
                'duracion_minutos' => 60,
                'horarios' => $horarios,
            ]);
        } catch (InvalidArgumentException $exception) {
            $this->jsonResponse([
                'ok' => false,
                'mensaje' => $exception->getMessage(),
            ], 422);
        } catch (RuntimeException $exception) {
            $this->jsonResponse([
                'ok' => false,
                'mensaje' => $exception->getMessage(),
            ], 404);
        }
    }

    /**
     * Registra la solicitud de cita realizada por el paciente.
     */
    public function solicitarCita(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        $idPsicologo = filter_var(
            $_POST['id_psi'] ?? null,
            FILTER_VALIDATE_INT
        );

        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');

        $urlCalendario = '/paciente/agendar/calendario?id_psi='
            . (int) $idPsicologo;

        // Verifica que el psicólogo recibido sea válido.
        if (
            $idPsicologo === false ||
            $idPsicologo === null ||
            $idPsicologo < 1
        ) {
            $this->redirectWithError(
                '/paciente/agendar',
                'El psicólogo seleccionado no es válido.'
            );
        }

        // Protege la solicitud POST contra ataques CSRF.
        $token = $_POST['_token'] ?? '';

        if (
            !isset($_SESSION['csrf_token']) ||
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->redirectWithError(
                $urlCalendario,
                'La solicitud ha caducado. Recarga el calendario e inténtalo nuevamente.'
            );
        }

        try {
            $service = new CitaService();

            $service->solicitarCita(
                (int) $_SESSION['user']['id'],
                (int) $idPsicologo,
                $fecha,
                $hora
            );

            $_SESSION['cita_success'] =
                'Solicitud enviada correctamente. Tu cita está pendiente de confirmación por el psicólogo.';

            header('Location: /paciente/citas');
            exit;
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $this->redirectWithError(
                $urlCalendario,
                $exception->getMessage()
            );
        } catch (PDOException $exception) {
            // Registra el error técnico sin exponer información de la base de datos.
            error_log(
                'No se pudo crear la cita: ' . $exception->getMessage()
            );

            $this->redirectWithError(
                $urlCalendario,
                'No fue posible reservar ese horario. Puede que se haya ocupado; inténtalo nuevamente.'
            );
        }
    }

    /**
     * Muestra las citas del paciente autenticado.
     */
    public function misCitas(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        // Genera el token CSRF para los formularios de cancelación.
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $csrfToken = $_SESSION['csrf_token'];

        // Fecha actual según la zona horaria de Colombia.
        $zonaHoraria = new DateTimeZone('America/Bogota');

        $hoy = (new DateTimeImmutable(
            'today',
            $zonaHoraria
        ))->format('Y-m-d');

        // Recupera los mensajes de la operación anterior.
        $success = $_SESSION['cita_success'] ?? '';
        $citaErrors = $_SESSION['cita_errors'] ?? [];

        unset(
            $_SESSION['cita_success'],
            $_SESSION['cita_errors']
        );

        if (!is_array($citaErrors)) {
            $citaErrors = [];
        }

        try {
            $service = new CitaService();

            $citas = $service->obtenerCitasPaciente(
                (int) $_SESSION['user']['id']
            );

        } catch (Throwable $exception) {

            error_log(
                'Error al consultar las citas del paciente: '
                . $exception->getMessage()
            );

            $citas = [];

            $citaErrors[] =
                'No fue posible cargar tus citas. Inténtalo nuevamente.';
        }

        require_once __DIR__ . '/../views/patient/citas.php';
    }
    /**
     * Muestra el historial de citas del paciente autenticado.
     */
    public function historial(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        $citasHistorial = [];
        $historialErrors = [];

        try {
            $service = new CitaService();

            // Recupera únicamente las citas del paciente autenticado.
            $citas = $service->obtenerCitasPaciente(
                (int) $_SESSION['user']['id']
            );

            // Conserva solamente las citas atendidas y canceladas.
            $citasHistorial = array_values(array_filter(
                $citas,
                static function ($cita): bool {
                    return is_array($cita)
                        && in_array(
                            $cita['estado'] ?? '',
                            ['atendida', 'cancelada'],
                            true
                        );
                }
            ));

        } catch (Throwable $exception) {

            error_log(
                'Error al consultar el historial de citas: '
                . $exception->getMessage()
            );

            $historialErrors[] =
                'No fue posible cargar tu historial de citas. Inténtalo nuevamente.';
        }

        require_once __DIR__ . '/../views/patient/historial.php';
    }
    /**
     * Permite al paciente cancelar una cita propia.
     */
    public function cancelar(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([3]);

        // Validar protección CSRF.
        $token = $_POST['_token'] ?? null;
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $token)
        ) {
            $this->redirectWithError(
                '/paciente/citas',
                'La solicitud ha caducado. Recarga la página e inténtalo nuevamente.'
            );
        }

        // Validar identificador de la cita.
        $idCita = filter_var(
            $_POST['id_cita'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idCita === false || $idCita === null || $idCita < 1) {
            $this->redirectWithError(
                '/paciente/citas',
                'La cita seleccionada no es válida.'
            );
        }

        try {
            $service = new CitaService();

            $service->cancelarCitaPaciente(
                (int) $_SESSION['user']['id'],
                (int) $idCita
            );

            $_SESSION['cita_success'] =
                'La cita fue cancelada correctamente.';

        } catch (InvalidArgumentException | RuntimeException $exception) {

            $this->redirectWithError(
                '/paciente/citas',
                $exception->getMessage()
            );

        } catch (PDOException $exception) {

            error_log(
                'Error al cancelar la cita: ' . $exception->getMessage()
            );

            $this->redirectWithError(
                '/paciente/citas',
                'No fue posible cancelar la cita. Inténtalo nuevamente.'
            );
        }

        header('Location: /paciente/citas');
        exit;
    }

    /**
     * Redirige a una URL mostrando un mensaje de error.
     */
    private function redirectWithError(
        string $url,
        string $message
    ): void {
        $_SESSION['cita_errors'] = [$message];

        header('Location: ' . $url);
        exit;
    }

    /**
     * Envía una respuesta JSON y finaliza la ejecución.
     */
    private function jsonResponse(
        array $data,
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, max-age=0');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }
}