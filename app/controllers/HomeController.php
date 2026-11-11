<?php

/**
 * Controlador encargado de gestionar la página principal
 * de la aplicación.
 */
class HomeController
{
    public function index(): void
    {
        // Si no existe una sesión autenticada,
        // redirige al login sin generar mensajes de error.
        if (!isset($_SESSION['user'])) {

            $basePath = defined('APP_BASE_PATH')
                ? rtrim((string) APP_BASE_PATH, '/')
                : '';

            header('Location: ' . $basePath . '/login');
            exit;
        }

        $title = 'Inicio | PsicoActúa';

        // Captura la vista para insertarla en el layout compartido.
        ob_start();

        require_once __DIR__ . '/../../resources/views/home/index.php';

        $content = ob_get_clean();

        require_once __DIR__ . '/../../resources/views/layouts/app.php';
    }
}
