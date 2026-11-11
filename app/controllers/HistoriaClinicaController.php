
<?php

require_once __DIR__ . '/../services/HistoriaClinicaService.php';
require_once __DIR__ . '/../services/CitaService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Controlador encargado de gestionar el módulo de Historia Clínica.
 *
 * Responsabilidades:
 * - Consultar pacientes relacionados con el psicólogo.
 * - Mostrar historias clínicas compartidas.
 * - Consultar evoluciones anteriores.
 * - Registrar nuevas evoluciones clínicas.
 * - Validar las solicitudes y gestionar las respuestas.
 */
class HistoriaClinicaController
{
    /**
     * Muestra los pacientes relacionados con el psicólogo autenticado.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([2]);

        try {
            $service = new HistoriaClinicaService();

            $pacientes = $service->obtenerPacientes(
                (int) $_SESSION['user']['id']
            );

            $this->generarTokenCsrf();

            require_once __DIR__ . '/../views/psychologist/historias.php';

        } catch (Throwable $exception) {
            error_log(
                'Error al cargar pacientes de Historia Clínica: '
                . $exception->getMessage()
            );

            $this->redirectWithError(
                '/psicologo',
                'No fue posible cargar los pacientes.'
            );
        }
    }

    /**
     * Muestra la historia clínica compartida de un paciente
     * y las citas que todavía requieren evolución clínica.
     */
    public function mostrar(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([2]);

        // Valida el identificador recibido por GET.
        $idPaciente = filter_var(
            $_GET['id_pac'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $idPaciente === false ||
            $idPaciente === null ||
            $idPaciente < 1
        ) {
            http_response_code(400);
            exit('El paciente seleccionado no es válido.');
        }

        try {
            $idUsuario = (int) $_SESSION['user']['id'];

            $historiaService = new HistoriaClinicaService();
            $citaService = new CitaService();

            // Obtiene los pacientes relacionados con el psicólogo.
            $pacientes = $historiaService->obtenerPacientes(
                $idUsuario
            );

            $paciente = null;

            // Busca al paciente seleccionado.
            foreach ($pacientes as $pacienteRelacionado) {
                if (
                    (int) $pacienteRelacionado['id_pac'] ===
                    (int) $idPaciente
                ) {
                    $paciente = $pacienteRelacionado;
                    break;
                }
            }

            // Verifica que el psicólogo tenga acceso al paciente.
            if ($paciente === null) {
                throw new RuntimeException(
                    'No tienes autorización para consultar este paciente.'
                );
            }

            // Obtiene la historia clínica compartida.
            // Puede ser null cuando todavía no existen evoluciones.
            $historia = $historiaService->obtenerHistoria(
                $idUsuario,
                $idPaciente
            );

            $detalles = [];

            // Consulta las evoluciones si la historia ya existe.
            if ($historia !== null) {
                $detalles = $historiaService->obtenerDetalles(
                    $idUsuario,
                    (int) $historia['id_hist']
                );
            }

            // Obtiene las citas del psicólogo que requieren evolución.
            $citasPendientes =
                $citaService->obtenerCitasPendientesDeEvolucion(
                    $idUsuario
                );

            // Filtra únicamente las citas del paciente seleccionado.
            $citasDisponiblesParaEvolucion = array_values(
                array_filter(
                    $citasPendientes,
                    static function (array $cita) use ($idPaciente): bool {
                        return (int) ($cita['id_pac'] ?? 0) === $idPaciente;
                    }
                )
            );

            $this->generarTokenCsrf();

            require_once __DIR__ . '/../views/psychologist/historia.php';

        } catch (PDOException $exception) {
            // Los errores de base de datos no deben confundirse
            // con errores de permisos o recursos inexistentes.
            error_log(
                'Error de base de datos al consultar Historia Clínica: '
                . $exception->getMessage()
            );

            http_response_code(500);
            exit('No fue posible consultar la historia clínica.');

        } catch (InvalidArgumentException $exception) {
            http_response_code(400);

            exit(
                'Los datos enviados para consultar la historia clínica no son válidos.'
            );

        } catch (RuntimeException $exception) {
            http_response_code(404);

            exit(
                'No se encontró la historia clínica o no tienes autorización para consultarla.'
            );

        } catch (Throwable $exception) {
            error_log(
                'Error inesperado al consultar Historia Clínica: '
                . $exception->getMessage()
            );

            http_response_code(500);
            exit('No fue posible consultar la historia clínica.');
        }
    }

    /**
     * Registra una evolución clínica asociada a una cita.
     *
     * El servicio se encarga de:
     * - Validar la cita y el psicólogo.
     * - Comprobar que la cita haya finalizado.
     * - Crear la historia clínica si todavía no existe.
     * - Guardar la evolución.
     * - Marcar la cita como atendida.
     *
     * Todas estas operaciones se realizan en una transacción PDO.
     */
    public function agregarDetalle(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([2]);

        // Valida la protección CSRF antes de procesar los datos.
        $this->validarCsrf();

        // Identificador de la cita que se documentará.
        $idCita = filter_var(
            $_POST['id_cita'] ?? null,
            FILTER_VALIDATE_INT
        );

        // Este identificador se utiliza únicamente para regresar
        // a la pantalla del paciente.
        // El paciente real se obtiene de la cita en el servicio.
        $idPaciente = filter_var(
            $_POST['id_pac'] ?? null,
            FILTER_VALIDATE_INT
        );

        $observaciones = $this->obtenerTextoPost('observaciones');
        $diagnostico = $this->obtenerTextoPost('diagnostico');
        $tratamiento = $this->obtenerTextoPost('tratamiento');

        // Valida el identificador de la cita.
        if (
            $idCita === false ||
            $idCita === null ||
            $idCita < 1
        ) {
            $this->redirectWithError(
                '/psicologo/historias',
                'La cita seleccionada no es válida.'
            );
        }

        // Normaliza el identificador utilizado para regresar.
        $idPaciente = (
            $idPaciente !== false &&
            $idPaciente !== null &&
            $idPaciente > 0
        ) ? $idPaciente : 0;

        $rutaRetorno = $idPaciente > 0
            ? '/psicologo/historias/paciente?id_pac=' . $idPaciente
            : '/psicologo/historias';

        try {
            $service = new HistoriaClinicaService();

            // Registra la evolución y actualiza la cita
            // dentro de una misma transacción.
            $service->agregarDetalle(
                (int) $_SESSION['user']['id'],
                $idCita,
                $observaciones,
                $diagnostico,
                $tratamiento
            );

            $_SESSION['historia_success'] =
                'Evolución clínica registrada correctamente. '
                . 'La cita ahora figura como atendida.';

            header(
                'Location: ' . $this->ruta($rutaRetorno)
            );
            exit;

        } catch (PDOException $exception) {
            // Debe ir antes de RuntimeException porque PDOException
            // hereda de RuntimeException.
            error_log(
                'Error de base de datos al registrar evolución clínica: '
                . $exception->getMessage()
            );

            $this->redirectWithError(
                $rutaRetorno,
                'No fue posible guardar la evolución clínica.'
            );

        } catch (InvalidArgumentException | RuntimeException $exception) {
            // Errores de validación o reglas de negocio.
            $this->redirectWithError(
                $rutaRetorno,
                $exception->getMessage()
            );

        } catch (Throwable $exception) {
            // Errores inesperados.
            error_log(
                'Error inesperado al registrar evolución clínica: '
                . $exception->getMessage()
            );

            $this->redirectWithError(
                $rutaRetorno,
                'Ocurrió un error al procesar el registro clínico.'
            );
        }
    }

    /**
     * Genera el token CSRF si todavía no existe.
     */
    private function generarTokenCsrf(): void
    {
        if (
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            $_SESSION['csrf_token'] === ''
        ) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }
    }

    /**
     * Valida el token CSRF de una petición POST.
     */
    private function validarCsrf(): void
    {
        $token = $_POST['_token'] ?? '';
        $tokenSesion = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !is_string($tokenSesion) ||
            $tokenSesion === '' ||
            !hash_equals($tokenSesion, $token)
        ) {
            http_response_code(419);

            exit(
                'La solicitud ha caducado. '
                . 'Recarga la página e inténtalo nuevamente.'
            );
        }
    }

    /**
     * Obtiene un campo de texto enviado mediante POST.
     *
     * Evita errores cuando se reciben valores que no son cadenas.
     */
    private function obtenerTextoPost(string $campo): string
    {
        $valor = $_POST[$campo] ?? '';

        return is_string($valor)
            ? trim($valor)
            : '';
    }

    /**
     * Construye una URL considerando la ruta base de la aplicación.
     */
    private function ruta(string $ruta): string
    {
        $base = defined('APP_BASE_PATH')
            ? rtrim((string) APP_BASE_PATH, '/')
            : '';

        return $base . '/' . ltrim($ruta, '/');
    }

    /**
     * Redirige mostrando un mensaje de error.
     */
    private function redirectWithError(
        string $url,
        string $message
    ): void {
        $_SESSION['historia_errors'] = [$message];

        header(
            'Location: ' . $this->ruta($url)
        );
        exit;
    }
}