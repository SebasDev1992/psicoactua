<?php

$basePath = defined('APP_BASE_PATH')
    ? APP_BASE_PATH
    : '';

$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$idUsuarioActual = (int) ($_SESSION['user']['id'] ?? 0);
$tokenCsrf = $_SESSION['csrf_token'] ?? '';

$urlUsuarios = $basePath . '/administrador/usuarios';
$urlPanel = $basePath . '/administrador';
$urlCss = $basePath . '/assets/css/app.css';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de usuarios | PsicoActúa</title>

    <link rel="stylesheet" href="<?= $escapar($urlCss) ?>">
</head>

<body class="min-h-screen bg-slate-100">

    <header class="bg-slate-900 text-white">
        <div class="mx-auto max-w-7xl px-6 py-5">

            <h1 class="text-xl font-bold">
                Gestión de usuarios
            </h1>

            <p class="mt-1 text-sm text-slate-300">
                Administración de roles y estados de las cuentas.
            </p>

        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-10">

        <a
            href="<?= $escapar($urlPanel) ?>"
            class="text-sm font-semibold text-blue-700 hover:underline"
        >
            ← Volver al panel
        </a>

        <?php if (!empty($mensajeExito)): ?>
            <div
                role="status"
                class="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
            >
                <?= $escapar($mensajeExito) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensajeError)): ?>
            <div
                role="alert"
                class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
            >
                <?= $escapar($mensajeError) ?>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm">

            <h2 class="text-lg font-semibold text-slate-900">
                Filtrar usuarios
            </h2>

            <form
                action="<?= $escapar($urlUsuarios) ?>"
                method="GET"
                class="mt-5 flex flex-wrap items-end gap-4"
            >

                <div>
                    <label
                        for="role_id"
                        class="mb-2 block text-sm font-medium text-slate-700"
                    >
                        Rol
                    </label>

                    <select
                        name="role_id"
                        id="role_id"
                        class="rounded-lg border border-slate-300 px-4 py-2"
                    >
                        <option value="">
                            Todos los roles
                        </option>

                        <option
                            value="1"
                            <?= $roleId === 1 ? 'selected' : '' ?>
                        >
                            Administrador
                        </option>

                        <option
                            value="2"
                            <?= $roleId === 2 ? 'selected' : '' ?>
                        >
                            Psicólogo
                        </option>

                        <option
                            value="3"
                            <?= $roleId === 3 ? 'selected' : '' ?>
                        >
                            Paciente
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="status"
                        class="mb-2 block text-sm font-medium text-slate-700"
                    >
                        Estado
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="rounded-lg border border-slate-300 px-4 py-2"
                    >
                        <option value="">
                            Todos los estados
                        </option>

                        <option
                            value="1"
                            <?= $status === 1 ? 'selected' : '' ?>
                        >
                            Activos
                        </option>

                        <option
                            value="0"
                            <?= $status === 0 ? 'selected' : '' ?>
                        >
                            Inactivos
                        </option>
                    </select>
                </div>

                <button
                    type="submit"
                    class="rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white hover:bg-blue-800"
                >
                    Filtrar
                </button>

                <a
                    href="<?= $escapar($urlUsuarios) ?>"
                    class="rounded-lg border border-slate-300 px-5 py-2 text-slate-700 hover:bg-slate-100"
                >
                    Limpiar filtros
                </a>

            </form>
        </section>

        <!-- Listado de usuarios -->
        <section class="mt-6 overflow-x-auto rounded-2xl bg-white p-6 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-slate-900">
                Usuarios registrados
            </h2>

            <table class="w-full text-left text-sm">

                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Correo electrónico</th>
                        <th class="px-4 py-3">Teléfono</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Acción</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200">

                    <?php if ($users === []): ?>

                        <tr>
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-slate-500"
                            >
                                No se encontraron usuarios.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $item): ?>

                            <?php
                            $esActivo = (int) $item['estado'] === 1;
                            $esUsuarioActual =
                                (int) $item['id_user'] === $idUsuarioActual;

                            $nuevoEstado = $esActivo ? 0 : 1;
                            ?>

                            <tr>

                                <td class="px-4 py-4">
                                    <?= $escapar(
                                        $item['nom'] . ' ' . $item['ape']
                                    ) ?>
                                </td>

                                <td class="px-4 py-4">
                                    <?= $escapar($item['email']) ?>
                                </td>

                                <td class="px-4 py-4">
                                    <?= $escapar($item['tel']) ?>
                                </td>

                                <td class="px-4 py-4">
                                    <?= $escapar($item['nom_rol']) ?>
                                </td>

                                <td class="px-4 py-4">

                                    <?php if ($esActivo): ?>

                                        <span class="font-semibold text-green-700">
                                            Activo
                                        </span>

                                    <?php else: ?>

                                        <span class="font-semibold text-red-700">
                                            Inactivo
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="px-4 py-4">

                                    <?php if ($esUsuarioActual): ?>

                                        <span class="text-xs font-medium text-slate-500">
                                            Tu cuenta
                                        </span>

                                    <?php else: ?>

                                        <form
                                            action="<?= $escapar($urlUsuarios . '/estado') ?>"
                                            method="POST"
                                            onsubmit="return confirm('¿Confirmas el cambio de estado de esta cuenta?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="_token"
                                                value="<?= $escapar($tokenCsrf) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int) $item['id_user'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="<?= $nuevoEstado ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="rounded-lg px-3 py-2 font-semibold
                                                <?= $esActivo
                                                    ? 'bg-red-100 text-red-700 hover:bg-red-200'
                                                    : 'bg-green-100 text-green-700 hover:bg-green-200' ?>"
                                            >
                                                <?= $esActivo
                                                    ? 'Desactivar'
                                                    : 'Activar' ?>
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</body>
</html>