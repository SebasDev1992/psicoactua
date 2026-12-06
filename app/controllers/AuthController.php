<?php
require_once __DIR__ . '/../../core/database.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Controlador encargado de la autenticación de usuarios.
 */
class AuthController
{
    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function showLogin(): void
    {
        require_once __DIR__ . '/../views/auth/login.php';
    }
    /**
     * Muestra el formulario de registro de pacientes.
     */
    public function showRegister(): void
    {
        require_once __DIR__ . '/../views/auth/register.php';
    }

    public function register(): void
    {
        // Normalizar los datos recibidos.
        $obtenerTexto = static function (string $campo): string {
            $valor = $_POST[$campo] ?? '';
            return is_string($valor) ? trim($valor) : '';
        };

        $name = $obtenerTexto('name');
        $lastName = $obtenerTexto('last_name');
        $email = strtolower($obtenerTexto('email'));
        $phone = $obtenerTexto('phone');
        $accountType = $obtenerTexto('account_type') ?: 'patient';
        $specialty = $obtenerTexto('specialty');
        $license = $obtenerTexto('license');

        $password = is_string($_POST['password'] ?? null)
            ? $_POST['password'] : '';

        $passwordConfirmation = is_string(
            $_POST['password_confirmation'] ?? null
        ) ? $_POST['password_confirmation'] : '';

        $privacyPolicy = $_POST['privacy_policy'] ?? null;

        $errors = [];

        // Validaciones generales.
        if ($name === '' || strlen($name) > 100) {
            $errors[] = 'Los nombres son obligatorios y no deben superar 100 caracteres.';
        }

        if ($lastName === '' || strlen($lastName) > 100) {
            $errors[] = 'Los apellidos son obligatorios y no deben superar 100 caracteres.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors[] = 'El correo electrónico no es válido.';
        }

        if ($phone === '' || strlen($phone) > 100) {
            $errors[] = 'El número de teléfono es obligatorio.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener mínimo 8 caracteres.';
        }

        if ($password !== $passwordConfirmation) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        if ($privacyPolicy !== '1') {
            $errors[] = 'Debes aceptar la política de privacidad.';
        }

        // Solo se admiten pacientes y psicólogos desde el registro público.
        if (!in_array($accountType, ['patient', 'psychologist'], true)) {
            $errors[] = 'El tipo de cuenta seleccionado no es válido.';
        }

        // Datos profesionales obligatorios para los psicólogos.
        if ($accountType === 'psychologist') {
            if ($specialty === '' || strlen($specialty) > 100) {
                $errors[] = 'La especialidad es obligatoria y no debe superar 100 caracteres.';
            }

            if ($license === '' || strlen($license) > 100) {
                $errors[] = 'El número de licencia profesional es obligatorio.';
            }
        }

        // Guardar únicamente datos no sensibles para mostrar errores.
        $guardarDatosAnteriores = static function () use (
            $name,
            $lastName,
            $email,
            $phone,
            $accountType,
            $specialty,
            $license
        ): void {
            $_SESSION['register_old'] = [
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'account_type' => $accountType,
                'specialty' => $specialty,
                'license' => $license,
            ];
        };

        if ($errors !== []) {
            $_SESSION['register_errors'] = $errors;
            $guardarDatosAnteriores();

            header('Location: /registro');
            exit;
        }

        $db = null;

        try {
            // Una sola conexión para toda la operación.
            $database = new Database();
            $db = $database->connection();

            $userModel = new User($db);

            if ($userModel->emailExists($email)) {
                $_SESSION['register_errors'] = [
                    'El correo electrónico ya está registrado.'
                ];

                $guardarDatosAnteriores();

                header('Location: /registro');
                exit;
            }

            $esPsicologo = $accountType === 'psychologist';

            $roleId = $esPsicologo ? 2 : 3;
            $status = $esPsicologo ? 0 : 1;

            $db->beginTransaction();

            // Crear cuenta de usuario.
            $userId = $userModel->create([
                'role_id' => $roleId,
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'phone' => $phone,
                'status' => $status,
            ]);

            if ($esPsicologo) {
                // Crear el perfil profesional pendiente de aprobación.
                $psychologistModel = new Psychologist($db);

                $psychologistModel->createProfile(
                    $userId,
                    $specialty,
                    $license
                );
            } else {
                // Crear la ficha del paciente.
                $patientModel = new Patient($db);
                $patientModel->create($userId);
            }

            $db->commit();

        } catch (Throwable $exception) {

            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Error en registro PSICOACTUA: ' . $exception->getMessage());

            $_SESSION['register_errors'] = [
                'No fue posible completar el registro. Inténtalo nuevamente.'
            ];

            $guardarDatosAnteriores();

            header('Location: /registro');
            exit;
        }

        unset(
            $_SESSION['register_errors'],
            $_SESSION['register_old']
        );

        if ($esPsicologo) {
            // No iniciar sesión hasta que el profesional sea aprobado.
            $_SESSION['register_success'] =
                'Tu solicitud fue registrada correctamente. '
                . 'Tu cuenta está pendiente de validación profesional.';

            header('Location: /registro');
            exit;
        }

        // Los pacientes quedan activos y pueden ingresar inmediatamente.
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $userId,
            'role_id' => 3,
            'name' => $name,
            'last_name' => $lastName,
            'email' => $email,
        ];

        $this->redirectByRole(3);
    }
    /**
     * Procesa el inicio de sesión.
     */
    public function login(): void
    {
        // Valida primero lo mínimo para no consultar datos incompletos.
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';


        $errors = [];

        if ($email === '') {
            $errors[] = 'El correo electrónico es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido.';
        }

        if ($password === '') {
            $errors[] = 'La contraseña es obligatoria.';
        }

        if ($errors !== []) {
            $_SESSION['login_errors'] = $errors;
            $_SESSION['old_email'] = $email;

            header('Location: /login');
            exit;
        }

        // La contraseña se verifica contra el hash recuperado por el modelo.
        $userModel = new User();
        $user = $userModel->findByEmail($email);
      

        if (
            $user === null
            || !password_verify($password, $user['password'])
        ) {
            $_SESSION['login_errors'] = [
                'El correo o la contraseña son incorrectos.',
            ];

            $_SESSION['old_email'] = $email;

            header('Location: /login');
            exit;
        }

        if ((int) $user['estado'] !== 1) {
            $_SESSION['login_errors'] = [
                'El usuario se encuentra inactivo.',
            ];

            header('Location: /login');
            exit;
        }

        /**
         * Regeneramos el identificador para evitar
         * ataques de fijación de sesión.
         */
        session_regenerate_id(true);

        // Guarda únicamente los datos necesarios durante la sesión autenticada.
        $_SESSION['user'] = [
            'id' => (int) $user['id_user'],
            'role_id' => (int) $user['id_rol'],
            'name' => $user['nom'],
            'last_name' => $user['ape'],
            'email' => $user['email'],
        ];

        $this->redirectByRole((int) $user['id_rol']);
    }
    /**
     * Cierra la sesión del usuario y lo redirige al login.
     */
    public function logout(): void
    {
        // Elimina los datos en memoria y la cookie para cerrar la sesión por completo.
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookieParameters = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookieParameters['path'],
                $cookieParameters['domain'],
                $cookieParameters['secure'],
                $cookieParameters['httponly']
            );
        }

        session_destroy();

        header('Location: /login');
        exit;
    }
    /**
     * Redirige al usuario al panel correspondiente según su rol.
     */
    private function redirectByRole(int $roleId): void
    {
        // Centraliza el destino inicial de cada tipo de usuario.
        $routes = [
            1 => '/administrador',
            2 => '/psicologo',
            3 => '/paciente',
        ];

        header('Location: ' . ($routes[$roleId] ?? '/'));
        exit;
    }
}
