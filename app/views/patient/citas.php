
<?php
/**
 * Variables proporcionadas por CitaController::misCitas().
 *
 * @var array<int, array<string, mixed>> $citas
 * @var string $hoy
 * @var string $csrfToken
 * @var string $success
 * @var array<int, string> $citaErrors
 */
/**
 * Vista de citas del paciente.
 *
 * Recibe desde CitaController:
 * - $citas
 * - $hoy
 * - $csrfToken
 * - $success
 * - $citaErrors
 */

// Fecha actual en la zona horaria de Colombia.
// Se utiliza como respaldo si el controlador no la proporciona.
if (!isset($hoy) || !is_string($hoy)) {
    $zonaHoraria = new DateTimeZone('America/Bogota');

    $hoy = (new DateTimeImmutable(
        'today',
        $zonaHoraria
    ))->format('Y-m-d');
}

// Recupera el token CSRF de forma segura.
$csrfToken = is_string($csrfToken ?? null)
    ? $csrfToken
    : (string) ($_SESSION['csrf_token'] ?? '');

// Normaliza los mensajes recibidos del controlador.
$success = is_string($success ?? null)
    ? $success
    : '';

$citaErrors = is_array($citaErrors ?? null)
    ? $citaErrors
    : [];

// Clasifica las citas del paciente.
$pendientes = [];
$confirmadas = [];

foreach ($citas ?? [] as $cita) {

    if (($cita['estado'] ?? '') === 'pendiente') {
        $pendientes[] = $cita;
        continue;
    }

    if (
        ($cita['estado'] ?? '') === 'confirmada' &&
        ($cita['fecha'] ?? '') >= $hoy
    ) {
        $confirmadas[] = $cita;
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Mis citas | PsicoActúa</title>

    <!-- Hoja de estilos compilada del proyecto. -->
    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body class="bg-gray-50 font-sans antialiased">

    <div class="min-h-screen flex flex-col">

        <!-- Encabezado del portal del paciente. -->
        <header class="bg-slate-900 shadow-md">

            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4">

                <div class="flex items-center gap-3">

                    <span class="text-xl font-bold tracking-wide text-white">
                        PsicoActúa
                    </span>

                    <span class="rounded-full bg-indigo-900/60 px-2.5 py-1 text-xs text-indigo-200">
                        Portal del paciente
                    </span>

                </div>

                <a
                    href="/paciente"
                    class="flex items-center gap-1 text-sm font-medium text-white transition hover:text-indigo-200"
                >
                    ← Volver al panel
                </a>

            </div>

        </header>

        <!-- Contenido principal. -->
        <main class="mx-auto w-full max-w-5xl flex-grow px-4 py-8">

            <div class="mb-8">

                <h1 class="text-2xl font-bold text-gray-900">
                    Mis citas programadas
                </h1>

                <p class="mt-1 text-sm text-gray-600">
                    Consulta el estado de tus solicitudes y citas agendadas.
                </p>

            </div>

            <!-- Mensaje de éxito. -->
            <?php if ($success !== ''): ?>

                <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    <?= htmlspecialchars(
                        $success,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php endif; ?>

            <!-- Mensajes de error. -->
            <?php foreach ($citaErrors as $error): ?>

                <?php if (is_string($error)): ?>

                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <?= htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                <?php endif; ?>

            <?php endforeach; ?>


            <!-- SOLICITUDES PENDIENTES. -->
            <section class="mb-10">

                <h2 class="mb-4 border-b border-gray-200 pb-2 text-lg font-bold text-gray-900">
                    Solicitudes pendientes
                </h2>

                <?php if ($pendientes === []): ?>

                    <p class="rounded-xl border border-gray-200 bg-white p-4 text-sm text-gray-500 shadow-sm">
                        No tienes solicitudes pendientes en este momento.
                    </p>

                <?php else: ?>

                    <div class="space-y-3">

                        <?php foreach ($pendientes as $cita): ?>

                            <article class="rounded-xl border border-blue-100 bg-blue-50/40 p-5 shadow-sm">

                                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                                    <div class="space-y-1">

                                        <p class="text-sm font-semibold text-gray-900">
                                            Psicólogo(a):

                                            <span class="text-cyan-700">
                                                <?= htmlspecialchars(
                                                    (string) ($cita['nom'] ?? '') . ' ' . (string) ($cita['ape'] ?? ''),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </p>

                                        <p class="text-xs text-gray-600">

                                            Fecha:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    (string) ($cita['fecha'] ?? ''),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <span class="mx-1">|</span>

                                            Hora:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    date(
                                                        'g:i A',
                                                        strtotime((string) ($cita['hora'] ?? '00:00:00'))
                                                    ),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                        </p>

                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">

                                        <span class="w-fit rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                            Pendiente de aprobación
                                        </span>

                                        <!-- Formulario para cancelar una solicitud pendiente. -->
                                        <form
                                            action="/paciente/citas/cancelar"
                                            method="POST"
                                            onsubmit="return confirm('¿Estás seguro de cancelar esta solicitud?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="_token"
                                                value="<?= htmlspecialchars(
                                                    $csrfToken,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_cita"
                                                value="<?= (int) ($cita['id_cita'] ?? 0) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                                            >
                                                Cancelar solicitud
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>


            <!-- PRÓXIMAS CITAS CONFIRMADAS. -->
            <section>

                <h2 class="mb-4 border-b border-gray-200 pb-2 text-lg font-bold text-gray-900">
                    Próximas citas confirmadas
                </h2>

                <?php if ($confirmadas === []): ?>

                    <p class="rounded-xl border border-gray-200 bg-white p-4 text-sm text-gray-500 shadow-sm">
                        No tienes citas confirmadas próximas.
                    </p>

                <?php else: ?>

                    <div class="space-y-3">

                        <?php foreach ($confirmadas as $cita): ?>

                            <article class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">

                                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                                    <div class="space-y-1">

                                        <p class="text-sm font-semibold text-gray-900">

                                            Psicólogo(a):

                                            <span class="text-cyan-700">
                                                <?= htmlspecialchars(
                                                    (string) ($cita['nom'] ?? '') . ' ' . (string) ($cita['ape'] ?? ''),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                        </p>

                                        <p class="text-xs text-gray-600">

                                            Fecha:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    (string) ($cita['fecha'] ?? ''),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <span class="mx-1">|</span>

                                            Hora:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    date(
                                                        'g:i A',
                                                        strtotime((string) ($cita['hora'] ?? '00:00:00'))
                                                    ),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                        </p>

                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">

                                        <span class="w-fit rounded-full border border-emerald-200 bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                            Confirmada
                                        </span>

                                        <!-- Formulario para cancelar una cita confirmada. -->
                                        <form
                                            action="/paciente/citas/cancelar"
                                            method="POST"
                                            onsubmit="return confirm('¿Estás seguro de cancelar esta cita?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="_token"
                                                value="<?= htmlspecialchars(
                                                    $csrfToken,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_cita"
                                                value="<?= (int) ($cita['id_cita'] ?? 0) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                                            >
                                                Cancelar cita
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        </main>

        <footer class="border-t border-gray-200 bg-white py-5">

            <div class="mx-auto max-w-5xl px-4 text-center text-xs text-gray-500">
                PsicoActúa · Atención psicológica
            </div>

        </footer>

    </div>

</body>

</html>
