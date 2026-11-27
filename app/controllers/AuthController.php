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
        $this->generarTokenCsrf();

        require_once __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Muestra el formulario de registro de pacientes.
     */
    public function showRegister(): void
    {
        $this->generarTokenCsrf();

        require_once __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Procesa el registro de un paciente.
     */
    public function register(): void
    {
        $this->validarTokenCsrf();

        $name = $this->obtenerTextoPost('name');
        $lastName = $this->obtenerTextoPost('last_name');
        $email = strtolower($this->obtenerTextoPost('email'));
        $phone = $this->obtenerTextoPost('phone');

        $password = $this->obtenerTextoPost('password');
        $passwordConfirmation = $this->obtenerTextoPost(
            'password_confirmation'
        );

        $privacyPolicy = $this->obtenerTextoPost('privacy_policy');

        $errors = [];

        if ($name === '') {
            $errors[] = 'Los nombres son obligatorios.';
        }

        if ($lastName === '') {
            $errors[] = 'Los apellidos son obligatorios.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido.';
        }

        if ($phone === '') {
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

        // Evita superar la longitud permitida por la base de datos.
        if (
            strlen($name) > 100 ||
            strlen($lastName) > 100 ||
            strlen($email) > 100 ||
            strlen($phone) > 100
        ) {
            $errors[] = 'Uno o más campos superan la longitud permitida.';
        }

        $userModel = new User();

        if (
            $email !== '' &&
            filter_var($email, FILTER_VALIDATE_EMAIL) &&
            $userModel->emailExists($email)
        ) {
            $errors[] = 'El correo electrónico ya está registrado.';
        }

        if ($errors !== []) {
            $_SESSION['register_errors'] = $errors;

            // Conserva únicamente los datos que pueden volver al formulario.
            $_SESSION['register_old'] = [
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
            ];

            $this->redirigir('/registro');
        }

        $db = null;

        try {
            $database = new Database();
            $db = $database->connection();

            $db->beginTransaction();

            // Ambos modelos utilizan la misma conexión transaccional.
            $userModel = new User($db);
            $patientModel = new Patient($db);

            $userId = $userModel->create([
                'role_id' => 3,
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'password' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                'phone' => $phone,
                'status' => 1,
            ]);

            $patientModel->create($userId);

            $db->commit();

            // Renueva la sesión después de autenticar al usuario.
            session_regenerate_id(true);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $_SESSION['user'] = [
                'id' => $userId,
                'role_id' => 3,
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
            ];

            $this->redirectByRole(3);
        } catch (Throwable $exception) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Error durante el registro de paciente: '
                . $exception->getMessage()
            );

            $_SESSION['register_errors'] = [
                'No fue posible completar el registro. Inténtalo nuevamente.',
            ];

            $_SESSION['register_old'] = [
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
            ];

            $this->redirigir('/registro');
        }
    }

    /**
     * Procesa el inicio de sesión.
     */
    public function login(): void
    {
        $this->validarTokenCsrf();

        $email = strtolower($this->obtenerTextoPost('email'));
        $password = $this->obtenerTextoPost('password');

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
            $this->guardarErrorLogin($errors, $email);
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        // Mantiene un mensaje genérico para credenciales incorrectas.
        if (
            $user === null ||
            !password_verify($password, $user['password'])
        ) {
            $this->guardarErrorLogin(
                ['El correo o la contraseña son incorrectos.'],
                $email
            );
        }

        if ((int) $user['estado'] !== 1) {
            $this->guardarErrorLogin(
                ['El usuario se encuentra inactivo.'],
                $email
            );
        }

        // Evita ataques de fijación de sesión.
        session_regenerate_id(true);

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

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
     * Cierra la sesión del usuario.
     */
    public function logout(): void
    {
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

        $this->redirigir('/login');
    }

    /**
     * Guarda errores de autenticación y redirige al formulario.
     */
    private function guardarErrorLogin(
        array $errors,
        string $email
    ): void {
        $_SESSION['login_errors'] = $errors;
        $_SESSION['old_email'] = $email;

        $this->redirigir('/login');
    }

    /**
     * Genera el token CSRF cuando todavía no existe.
     */
    private function generarTokenCsrf(): void
    {
        if (
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token'])
        ) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Comprueba el token CSRF de las peticiones POST.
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
     * Obtiene un campo POST exclusivamente cuando es una cadena.
     */
    private function obtenerTextoPost(string $campo): string
    {
        $valor = $_POST[$campo] ?? '';

        return is_string($valor) ? trim($valor) : '';
    }

    /**
     * Redirige al panel correspondiente según el rol.
     */
    private function redirectByRole(int $roleId): void
    {
        $routes = [
            1 => '/administrador',
            2 => '/psicologo',
            3 => '/paciente',
        ];

        $this->redirigir($routes[$roleId] ?? '/');
    }

    /**
     * Construye una URL respetando la ruta base.
     */
    private function url(string $path): string
    {
        $basePath = defined('APP_BASE_PATH')
            ? APP_BASE_PATH
            : '';

        return rtrim($basePath, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Ejecuta una redirección interna.
     */
    private function redirigir(string $path): void
    {
        header('Location: ' . $this->url($path));
        exit;
    }
}
