<?php

require_once __DIR__ . '/../../core/model.php';

/**
 * Gestiona las operaciones de persistencia de usuarios.
 */
class User extends Model
{
    /**
     * Busca un usuario por su correo electrónico.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                id_user,
                id_rol,
                nom,
                ape,
                email,
                password,
                tel,
                estado

            FROM users
            WHERE email = :email
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([':email' => $email]);

        $usuario = $stmt->fetch();

        return $usuario ?: null;
    }

    /**
     * Comprueba si un correo electrónico ya está registrado.
     */
    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /**
     * Registra un nuevo usuario.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO users (
                id_rol,
                nom,
                ape,
                email,
                password,
                tel,
                estado
            ) VALUES (
                :role_id,
                :name,
                :last_name,
                :email,
                :password,
                :phone,
                :status
            )
        ";

        $stmt = $this->database->prepare($sql);

        $stmt->execute([
            ':role_id' => $data['role_id'],
            ':name' => $data['name'],
            ':last_name' => $data['last_name'],
            ':email' => $data['email'],
            ':password' => $data['password'],
            ':phone' => $data['phone'],
            ':status' => $data['status'],
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * Obtiene un usuario por su identificador.
     */
    public function findById(int $userId): ?array
    {
        $sql = "
            SELECT
                id_user,
                id_rol,
                estado
            FROM users
            WHERE id_user = :user_id
            LIMIT 1
        ";

        $stmt = $this->database->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        $usuario = $stmt->fetch();

        return $usuario ?: null;
    }

    /**
     * Obtiene usuarios filtrados por rol y estado.
     */
    public function getAllFiltered(
        ?int $roleId = null,
        ?int $status = null
    ): array {
        if ($roleId !== null && $roleId < 1) {
            throw new InvalidArgumentException(
                'El rol seleccionado no es válido.'
            );
        }

        if (
            $status !== null &&
            !in_array($status, [0, 1], true)
        ) {
            throw new InvalidArgumentException(
                'El estado seleccionado no es válido.'
            );
        }

        $sql = "
            SELECT
                u.id_user,
                u.nom,
                u.ape,
                u.email,
                u.tel,
                u.id_rol,
                u.estado,
                r.nom_rol
            FROM users AS u
            INNER JOIN roles AS r
                ON r.id_rol = u.id_rol
            WHERE 1 = 1
        ";

        $parameters = [];

        if ($roleId !== null) {
            $sql .= ' AND u.id_rol = :role_id';
            $parameters[':role_id'] = $roleId;
        }

        if ($status !== null) {
            $sql .= ' AND u.estado = :status';
            $parameters[':status'] = $status;
        }

        $sql .= ' ORDER BY u.id_user DESC';

        $stmt = $this->database->prepare($sql);
        $stmt->execute($parameters);

        return $stmt->fetchAll();
    }

    /**
     * Actualiza el estado de un usuario.
     *
     * Impide desactivar al último administrador activo.
     * Utiliza transacciones y bloqueos para proteger esta regla.
     */
    public function updateStatus(int $userId, int $status): bool
    {
        if (
            $userId < 1 ||
            !in_array($status, [0, 1], true)
        ) {
            return false;
        }

        $this->database->beginTransaction();

        try {
            // Bloquea los administradores activos durante la operación.
            $stmt = $this->database->query("
                SELECT id_user
                FROM users
                WHERE id_rol = 1
                  AND estado = 1
                FOR UPDATE
            ");

            $administradoresActivos = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Bloquea el usuario que se pretende modificar.
            $stmt = $this->database->prepare("
                SELECT id_user, id_rol, estado
                FROM users
                WHERE id_user = :user_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([':user_id' => $userId]);

            $usuario = $stmt->fetch();

            if ($usuario === false) {
                $this->database->commit();
                return false;
            }

            $estadoActual = (int) $usuario['estado'];
            $esAdministrador = (int) $usuario['id_rol'] === 1;

            if ($estadoActual === $status) {
                $this->database->commit();
                return true;
            }

            // Siempre debe existir al menos un administrador activo.
            if (
                $esAdministrador &&
                $estadoActual === 1 &&
                $status === 0 &&
                count($administradoresActivos) <= 1
            ) {
                throw new DomainException(
                    'No puedes desactivar al último administrador activo.'
                );
            }

            $stmt = $this->database->prepare("
                UPDATE users
                SET estado = :status
                WHERE id_user = :user_id
            ");

            $stmt->execute([
                ':status' => $status,
                ':user_id' => $userId,
            ]);

            $actualizado = $stmt->rowCount() === 1;

            $this->database->commit();

            return $actualizado;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}