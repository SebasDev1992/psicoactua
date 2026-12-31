<?php

/**
 * Historial de citas del paciente.
 *
 * Variables recibidas desde CitaController::historial():
 * $citasHistorial
 * $historialErrors
 */

if (!isset($citasHistorial) || !is_array($citasHistorial)) {
    $citasHistorial = [];
}

if (!isset($historialErrors) || !is_array($historialErrors)) {
    $historialErrors = [];
}

$tituloModulo = 'Historial de citas';

$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

$urlMisCitas = $basePath . '/paciente/citas';

$zonaHoraria = new DateTimeZone('America/Bogota');

/**
 * Escapa los valores antes de mostrarlos en HTML.
 */
$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
};

/**
 * Presenta la fecha en formato día/mes/año.
 */
$fechaLegible = static function ($fecha) use ($zonaHoraria): string {
    if (!is_string($fecha) || $fecha === '') {
        return 'Fecha no disponible';
    }

    $fechaObjeto = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $fecha,
        $zonaHoraria
    );

    return $fechaObjeto !== false
        ? $fechaObjeto->format('d/m/Y')
        : $fecha;
};

/**
 * Prepara las etiquetas de los estados.
 */
$estados = [
    'atendida' => [
        'nombre' => 'Atendida',
        'clases' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'
    ],
    'cancelada' => [
        'nombre' => 'Cancelada',
        'clases' => 'bg-rose-50 text-rose-700 ring-rose-200'
    ],
];

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Historial de citas | PsicoActúa</title>

    <link
        rel="stylesheet"
        href="<?= $escapar($basePath) ?>/assets/css/app.css"
    >
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">

    <?php
    require_once __DIR__ . '/../partials/app-header.php';
    ?>

    <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:px-8">

        <!-- Encabezado de contenido -->
        <section class="mb-8">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

                <div>
                    <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-indigo-600">
                        Tu seguimiento
                    </p>

                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Historial de citas
                    </h2>

                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Consulta las citas que ya fueron atendidas o canceladas.
                    </p>
                </div>

                <a
                    href="<?= $escapar($urlMisCitas) ?>"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100"
                >
                    Ver mis citas actuales
                </a>

            </div>

        </section>

        <!-- Mensajes de error -->
        <?php if (!empty($historialErrors)): ?>

            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4">

                <?php foreach ($historialErrors as $error): ?>

                    <p class="text-sm text-rose-700">
                        <?= $escapar($error) ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <!-- Resumen -->
        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between gap-4">

                <div>
                    <p class="text-sm font-medium text-slate-500">
                        Registros en tu historial
                    </p>

                    <p class="mt-1 text-3xl font-bold text-slate-900">
                        <?= count($citasHistorial) ?>
                    </p>
                </div>

                <div class="rounded-xl bg-indigo-50 px-4 py-3 text-sm font-semibold text-indigo-700">
                    Atendidas y canceladas
                </div>

            </div>

        </section>

        <!-- Listado de citas -->
        <section class="space-y-4">

            <?php if (empty($citasHistorial)): ?>

                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">

                    <h3 class="text-lg font-bold text-slate-900">
                        Aún no tienes citas en tu historial
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                        Aquí aparecerán las citas que hayan sido atendidas o canceladas.
                    </p>

                    <a
                        href="<?= $escapar($urlMisCitas) ?>"
                        class="mt-6 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        Consultar mis citas
                    </a>

                </div>

            <?php else: ?>

                <?php foreach ($citasHistorial as $cita): ?>

                    <?php
                    $estado = (string) ($cita['estado'] ?? '');

                    $configEstado = $estados[$estado] ?? [
                        'nombre' => ucfirst($estado ?: 'Sin estado'),
                        'clases' => 'bg-slate-100 text-slate-700 ring-slate-200'
                    ];

                    $nombrePsicologo = trim(
                        (string) ($cita['nom'] ?? '')
                        . ' '
                        . (string) ($cita['ape'] ?? '')
                    );

                    $hora = substr(
                        (string) ($cita['hora'] ?? ''),
                        0,
                        5
                    );
                    ?>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                            <div>

                                <h3 class="text-lg font-bold text-slate-900">
                                    <?= $escapar(
                                        $nombrePsicologo !== ''
                                            ? $nombrePsicologo
                                            : 'Profesional'
                                    ) ?>
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Psicólogo tratante
                                </p>

                            </div>

                            <span class="inline-flex w-fit items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 <?= $escapar($configEstado['clases']) ?>">
                                <?= $escapar($configEstado['nombre']) ?>
                            </span>

                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                    Fecha de la cita
                                </p>

                                <p class="mt-1 font-semibold text-slate-700">
                                    <?= $escapar(
                                        $fechaLegible($cita['fecha'] ?? null)
                                    ) ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                    Hora
                                </p>

                                <p class="mt-1 font-semibold text-slate-700">
                                    <?= $escapar(
                                        $hora !== ''
                                            ? $hora
                                            : 'No disponible'
                                    ) ?>
                                </p>
                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>