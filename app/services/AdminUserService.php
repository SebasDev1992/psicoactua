<?php

require_once __DIR__ . '/../models/User.php';

/**
 * Gestiona las reglas de negocio de administración de usuarios.
 */
class AdminUserService
{
    private User $userModel;

    private const ROLES_VALIDOS = [1, 2, 3];
    private const ESTADOS_VALIDOS = [0, 1];

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Obtiene usuarios aplicando filtros permitidos.
     */
    public function obtenerUsuarios(
        ?int $roleId = null,
        ?int $status = null
    ): array {
        if (
            $roleId !== null &&
            !in_array($roleId, self::ROLES_VALIDOS, true)
        ) {
            throw new InvalidArgumentException(
                'El rol seleccionado no es válido.'
            );
        }

        if (
            $status !== null &&
            !in_array($status, self::ESTADOS_VALIDOS, true)
        ) {
            throw new InvalidArgumentException(
                'El estado seleccionado no es válido.'
            );
        }

        return $this->userModel->getAllFiltered(
            $roleId,
            $status
        );
    }

    /**
     * Cambia el estado de una cuenta de usuario.
     */
    public function cambiarEstado(
        int $idAdministrador,
        int $idUsuario,
        int $estado
    ): void {
        if ($idAdministrador < 1 || $idUsuario < 1) {
            throw new InvalidArgumentException(
                'Los identificadores proporcionados no son válidos.'
            );
        }

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw new InvalidArgumentException(
                'El estado solicitado no es válido.'
            );
        }

        // Un administrador no puede modificar su propia cuenta.
        if ($idAdministrador === $idUsuario) {
            throw new DomainException(
                'No puedes cambiar el estado de tu propia cuenta.'
            );
        }

        $usuario = $this->userModel->findById($idUsuario);

        if ($usuario === null) {
            throw new RuntimeException(
                'No se encontró el usuario seleccionado.'
            );
        }

        if ((int) $usuario['estado'] === $estado) {
            throw new InvalidArgumentException(
                'La cuenta ya tiene el estado solicitado.'
            );
        }

        if (!$this->userModel->updateStatus($idUsuario, $estado)) {
            throw new RuntimeException(
                'No fue posible actualizar el estado del usuario.'
            );
        }
    }
}