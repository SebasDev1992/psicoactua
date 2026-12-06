
<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../models/Psychologist.php';

/**
 * Controlador del panel administrativo.
 */
class AdminController
{
    /**
     * Muestra el panel y las solicitudes de psicólogos.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([1]);

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $psychologistModel = new Psychologist();
        $pendingPsychologists = $psychologistModel->getPendingApprovals();

        $success = $_SESSION['admin_success'] ?? '';
        $error = $_SESSION['admin_error'] ?? '';

        unset($_SESSION['admin_success'], $_SESSION['admin_error']);

        require_once __DIR__ . '/../views/admin/index.php';
    }

    /**
     * Aprueba una solicitud de registro profesional.
     */
    public function approvePsychologist(): void
    {
        AuthMiddleware::handle();
        RoleMiddleware::handle([1]);

        $token = $_POST['_token'] ?? '';

        if (
            !is_string($token)
            || empty($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Solicitud no válida. Recarga el panel e inténtalo nuevamente.');
        }

        $idPsychologist = filter_var(
            $_POST['id_psi'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idPsychologist === false || $idPsychologist === null || $idPsychologist < 1) {
            $_SESSION['admin_error'] = 'El identificador del psicólogo no es válido.';
            header('Location: /administrador');
            exit;
        }

        try {
            $psychologistModel = new Psychologist();

            if ($psychologistModel->approveById($idPsychologist)) {
                $_SESSION['admin_success'] =
                    'El psicólogo fue aprobado correctamente y ya puede ingresar al sistema.';
            } else {
                $_SESSION['admin_error'] =
                    'No se encontró una solicitud pendiente para aprobar.';
            }
        } catch (Throwable $exception) {
            error_log('Error aprobando psicólogo: ' . $exception->getMessage());

            $_SESSION['admin_error'] =
                'No fue posible aprobar la solicitud. Inténtalo nuevamente.';
        }

        header('Location: /administrador');
        exit;
    }
}
