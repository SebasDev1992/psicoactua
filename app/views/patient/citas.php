<?php

$pendientes = [];
$confirmadas = [];

foreach ($citas ?? [] as $cita) {
    if ($cita['estado'] === 'pendiente') {
        $pendientes[] = $cita;
        continue;
    }

    if (
        $cita['estado'] === 'confirmada' &&
        $cita['fecha'] >= $hoy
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

            <!-- Solicitudes pendientes. -->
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
                                                    $cita['nom'] . ' ' . $cita['ape'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </p>

                                        <p class="text-xs text-gray-600">
                                            Fecha:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    $cita['fecha'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <span class="mx-1">|</span>

                                            Hora:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    date('g:i A', strtotime($cita['hora'])),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </p>

                                    </div>

                                    <span class="w-fit rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        Pendiente de aprobación
                                    </span>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>
            </section>

            <!-- Próximas citas confirmadas. -->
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
                                                    $cita['nom'] . ' ' . $cita['ape'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </p>

                                        <p class="text-xs text-gray-600">
                                            Fecha:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    $cita['fecha'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <span class="mx-1">|</span>

                                            Hora:

                                            <span class="font-medium text-gray-800">
                                                <?= htmlspecialchars(
                                                    date('g:i A', strtotime($cita['hora'])),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </p>

                                    </div>

                                    <span class="w-fit rounded-full border border-emerald-200 bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                        Confirmada
                                    </span>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>
            </section>

        </main>

    </div>

</body>

</html>