
<?php
/** @var array<int, array<string, mixed>> $pendingPsychologists */
/** @var string $success */
/** @var string $error */

$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del administrador | PsicoActúa</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body class="min-h-screen bg-slate-100">

<header class="bg-slate-900 text-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">
        <div>
            <p class="text-sm uppercase tracking-[0.3em] text-cyan-300">
                Psicoagenda
            </p>
            <h1 class="mt-1 text-xl font-bold">
                Panel del administrador
            </h1>
        </div>

        <form action="/logout" method="POST">
            <button
                type="submit"
                class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-semibold transition hover:bg-slate-800"
            >
                Cerrar sesión
            </button>
        </form>
    </div>
</header>

<main class="mx-auto max-w-7xl px-6 py-10">

    <section class="mb-8">
        <p class="text-slate-600">Bienvenido,</p>
        <h2 class="text-3xl font-bold text-slate-900">
            <?= htmlspecialchars(
                $user['name'] . ' ' . $user['last_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </h2>
    </section>

    <?php if (!empty($success)): ?>
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="mb-10 grid gap-6 md:grid-cols-2 lg:grid-cols-4">

        <a href="#solicitudes"
           class="rounded-2xl bg-white p-6 shadow-sm transition hover:shadow-md">
            <h3 class="text-lg font-semibold">Gestionar usuarios</h3>
            <p class="mt-2 text-sm text-slate-600">
                Revisar y aprobar psicólogos.
            </p>
        </a>

        <a href="#"
           class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold">Consultar citas</h3>
            <p class="mt-2 text-sm text-slate-600">
                Consultar citas y pagos.
            </p>
        </a>

        <a href="#"
           class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold">Historias clínicas</h3>
            <p class="mt-2 text-sm text-slate-600">
                Consultar información clínica.
            </p>
        </a>

        <a href="#"
           class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold">Disponibilidad</h3>
            <p class="mt-2 text-sm text-slate-600">
                Consultar horarios de atención.
            </p>
        </a>

    </section>

    <section id="solicitudes"
        class="rounded-2xl bg-white p-6 shadow-sm">

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    Solicitudes de psicólogos
                </h2>
                <p class="mt-1 text-sm text-slate-600">
                    Revisa la información profesional antes de activar una cuenta.
                </p>
            </div>

            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">
                <?= count($pendingPsychologists) ?> pendientes
            </span>
        </div>

        <?php if ($pendingPsychologists === []): ?>

            <div class="rounded-xl bg-slate-50 p-8 text-center">
                <p class="font-medium text-slate-700">
                    No hay solicitudes pendientes.
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    Las nuevas solicitudes aparecerán en esta sección.
                </p>
            </div>

        <?php else: ?>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="border-b bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Psicólogo</th>
                            <th class="px-4 py-3">Contacto</th>
                            <th class="px-4 py-3">Especialidad</th>
                            <th class="px-4 py-3">Licencia</th>
                            <th class="px-4 py-3">Acción</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <?php foreach ($pendingPsychologists as $psychologist): ?>
                            <tr>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-slate-900">
                                        <?= htmlspecialchars(
                                            $psychologist['nom'] . ' ' . $psychologist['ape'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                </td>

                                <td class="px-4 py-4">
                                    <p>
                                        <?= htmlspecialchars(
                                            $psychologist['email'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                    <p class="mt-1 text-slate-500">
                                        <?= htmlspecialchars(
                                            $psychologist['tel'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                </td>

                                <td class="px-4 py-4">
                                    <?= htmlspecialchars(
                                        $psychologist['especialidad'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td class="px-4 py-4">
                                    <?= htmlspecialchars(
                                        $psychologist['licencia'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td class="px-4 py-4">
                                    <form
                                        action="/administrador/psicologos/aprobar"
                                        method="POST"
                                        onsubmit="return confirm('¿Confirmas la aprobación de este psicólogo?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="_token"
                                            value="<?= htmlspecialchars(
                                                $_SESSION['csrf_token'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_psi"
                                            value="<?= (int) $psychologist['id_psi'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="rounded-lg bg-green-600 px-4 py-2 font-semibold text-white transition hover:bg-green-700"
                                        >
                                            Aprobar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>