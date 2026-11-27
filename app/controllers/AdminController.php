<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../services/AdminUserService.php';

/**
 * Controlador del panel administrativo.
 */
class AdminController
{
    /**
     * Muestra el panel principal del administrador.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([1]);

        require_once __DIR__ . '/../views/admin/index.php';
    }

    /**
     * Muestra y filtra los usuarios registrados.
     */
    public function users(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([1]);

        $this->generarTokenCsrf();

        $roleId = $this->obtenerFiltro(
            'role_id',
            [1, 2, 3]
        );

        $status = $this->obtenerFiltro(
            'status',
            [0, 1]
        );

        $mensajeExito = $_SESSION['admin_success'] ?? null;
        $mensajeError = $_SESSION['admin_error'] ?? null;

        unset(
            $_SESSION['admin_success'],
            $_SESSION['admin_error']
        );

        try {
            $service = new AdminUserService();

            $users = $service->obtenerUsuarios(
                $roleId,
                $status
            );
        } catch (Throwable $exception) {
            error_log(
                'Error al cargar usuarios administrativos: '
                . $exception->getMessage()
            );

            $users = [];
            $mensajeError = 'No fue posible cargar los usuarios.';
        }

        require_once __DIR__ . '/../views/admin/users.php';
    }

    /**
     * Activa o desactiva una cuenta.
     */
    public function updateUserStatus(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([1]);

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $this->validarTokenCsrf();

        $userId = $this->obtenerEnteroPost('user_id');
        $status = $this->obtenerEnteroPost('status');

        if (
            $userId === null ||
            $userId < 1 ||
            $status === null ||
            !in_array($status, [0, 1], true)
        ) {
            $this->redirigirConError(
                'Los datos proporcionados no son válidos.'
            );
        }

        try {
            $service = new AdminUserService();

            $service->cambiarEstado(
                (int) $_SESSION['user']['id'],
                $userId,
                $status
            );

            $_SESSION['admin_success'] =
                'El estado del usuario se actualizó correctamente.';
        } catch (
            InvalidArgumentException |
            DomainException |
            RuntimeException $exception
        ) {
            $_SESSION['admin_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log(
                'Error al actualizar el estado del usuario: '
                . $exception->getMessage()
            );

            $_SESSION['admin_error'] =
                'No fue posible actualizar el estado del usuario.';
        }

        header('Location: ' . $this->url('/administrador/usuarios'));
        exit;
    }

    /**
     * Obtiene un filtro entero y comprueba sus valores permitidos.
     */
    private function obtenerFiltro(
        string $nombre,
        array $valoresPermitidos
    ): ?int {
        $valor = $_GET[$nombre] ?? null;

        if ($valor === null || $valor === '') {
            return null;
        }

        if (!is_string($valor) && !is_int($valor)) {
            return null;
        }

        $entero = filter_var($valor, FILTER_VALIDATE_INT);

        if (
            $entero === false ||
            !in_array($entero, $valoresPermitidos, true)
        ) {
            return null;
        }

        return $entero;
    }

    /**
     * Obtiene un entero enviado mediante POST.
     */
    private function obtenerEnteroPost(string $nombre): ?int
    {
        $valor = $_POST[$nombre] ?? null;

        if (!is_string($valor) && !is_int($valor)) {
            return null;
        }

        $entero = filter_var($valor, FILTER_VALIDATE_INT);

        return $entero === false ? null : $entero;
    }

    /**
     * Genera el token CSRF cuando no existe.
     */
    private function generarTokenCsrf(): void
    {
        if (
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token'])
        ) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }
    }

    /**
     * Valida el token CSRF de la solicitud.
     */
    private function validarTokenCsrf(): void
    {
        $token = $_POST['_token'] ?? '';
        $tokenSesion = $_SESSION['csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !is_string($tokenSesion) ||
            $token === '' ||
            !hash_equals($tokenSesion, $token)
        ) {
            http_response_code(419);
            exit('La solicitud ha caducado. Recarga la página.');
        }
    }

    /**
     * Redirige al listado mostrando un error.
     */
    private function redirigirConError(string $mensaje): void
    {
        $_SESSION['admin_error'] = $mensaje;

        header('Location: ' . $this->url('/administrador/usuarios'));
        exit;
    }

    /**
     * Construye una URL respetando la ruta base de la aplicación.
     */
    private function url(string $ruta): string
    {
        $basePath = defined('APP_BASE_PATH')
            ? APP_BASE_PATH
            : '';

        return rtrim($basePath, '/') . $ruta;
    }
}