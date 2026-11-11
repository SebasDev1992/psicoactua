<?php

/**
 * Vista de la agenda del psicólogo.
 *
 * Variables recibidas desde el controlador:
 * @var array $citas
 * @var array $citasPendientesDeEvolucion
 */

// Recupera los mensajes temporales.
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;

unset($_SESSION['success'], $_SESSION['error']);

// Configuración de fecha y hora.
$zonaHoraria = new DateTimeZone('America/Bogota');
$ahora = new DateTimeImmutable('now', $zonaHoraria);

// Duración estándar de las citas.
$duracionCita = 60;

// Garantiza que las variables sean arreglos.
$citas = is_array($citas ?? null) ? $citas : [];

$citasPendientesDeEvolucion = is_array(
    $citasPendientesDeEvolucion ?? null
) ? $citasPendientesDeEvolucion : [];

// Separa las citas por estado y fecha.
$citasPendientes = [];
$citasProximas = [];

foreach ($citas as $cita) {

    $fechaHoraCita = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $cita['fecha'] . ' ' . $cita['hora'],
        $zonaHoraria
    );

    if ($fechaHoraCita === false) {
        continue;
    }

    // Solicitudes que necesitan confirmación o cancelación.
    if ($cita['estado'] === 'pendiente') {
        $citasPendientes[] = $cita;
        continue;
    }

    // Citas confirmadas que todavía no han terminado.
    if ($cita['estado'] === 'confirmada') {

        $fechaHoraFin = $fechaHoraCita->modify(
            '+' . $duracionCita . ' minutes'
        );

        if ($fechaHoraFin > $ahora) {
            $citasProximas[] = $cita;
        }
    }
}

// Construye las rutas respetando la ubicación de la aplicación.
$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

$urlAgenda = $basePath . '/psicologo/agenda/estado';

$urlHistorias = $basePath . '/psicologo/historias/paciente';

// Funciones auxiliares para mostrar datos de forma segura.
$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatearFecha = static function (string $fecha) use (
    $zonaHoraria
): string {
    $resultado = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $fecha,
        $zonaHoraria
    );

    return $resultado !== false
        ? $resultado->format('d/m/Y')
        : 'Fecha no válida';
};

$formatearHora = static function (string $hora) use (
    $zonaHoraria
): string {
    $resultado = DateTimeImmutable::createFromFormat(
        '!H:i:s',
        $hora,
        $zonaHoraria
    );

    return $resultado !== false
        ? $resultado->format('g:i A')
        : 'Hora no válida';
};

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Mi agenda | PsicoActúa</title>

    <link
        rel="stylesheet"
        href="<?= $escapar($basePath . '/assets/css/app.css') ?>"
    >

</head>

<body class="min-h-screen bg-slate-100">

    <!-- Encabezado principal. -->
    <header class="bg-slate-900 text-white">

        <div
            class="mx-auto flex max-w-7xl items-center
                   justify-between px-6 py-5"
        >

            <div>

                <p class="text-sm uppercase tracking-[0.3em] text-cyan-300">
                    Psicoagenda
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Mi agenda
                </h1>

            </div>

            <a
                href="<?= $escapar($basePath . '/psicologo') ?>"
                class="rounded-lg border border-slate-600
                       px-4 py-2 text-sm font-semibold
                       transition hover:bg-slate-800"
            >
                Volver
            </a>

        </div>

    </header>


    <main class="mx-auto max-w-6xl px-6 py-10">

        <!-- Mensaje de éxito. -->
        <?php if ($success !== null): ?>

            <div
                class="mb-6 rounded-lg border border-green-200
                       bg-green-50 px-4 py-3 text-sm
                       font-medium text-green-800"
            >
                <?= $escapar($success) ?>
            </div>

        <?php endif; ?>


        <!-- Mensaje de error. -->
        <?php if ($error !== null): ?>

            <div
                class="mb-6 rounded-lg border border-red-200
                       bg-red-50 px-4 py-3 text-sm
                       font-medium text-red-700"
            >
                <?= $escapar($error) ?>
            </div>

        <?php endif; ?>


        <!-- =====================================================
             1. SOLICITUDES PENDIENTES
             ===================================================== -->

        <section class="mb-8 rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h2 class="text-2xl font-bold text-slate-900">
                    Solicitudes pendientes
                </h2>

                <p class="mt-2 text-slate-600">
                    Revisa y gestiona las solicitudes de cita realizadas
                    por tus pacientes.
                </p>

            </div>


            <?php if ($citasPendientes === []): ?>

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-4 py-5 text-slate-600"
                >
                    No tienes solicitudes de cita pendientes.
                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>

                            <tr class="border-b border-slate-200">

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Paciente
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Fecha
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Hora
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Estado
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Acciones
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($citasPendientes as $cita): ?>

                                <tr class="border-b border-slate-100">

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $cita['nom'] . ' ' . $cita['ape']
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $formatearFecha($cita['fecha'])
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $formatearHora($cita['hora'])
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">

                                        <span
                                            class="rounded-full bg-yellow-100
                                                   px-3 py-1 text-xs font-semibold
                                                   text-yellow-800"
                                        >
                                            Pendiente
                                        </span>

                                    </td>

                                    <td class="px-4 py-4">

                                        <div class="flex flex-wrap gap-2">

                                            <!-- Confirmar cita. -->
                                            <form
                                                action="<?= $escapar($urlAgenda) ?>"
                                                method="POST"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="_token"
                                                    value="<?= $escapar(
                                                        $_SESSION['csrf_token'] ?? ''
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_cita"
                                                    value="<?= (int) $cita['id_cita'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="estado"
                                                    value="confirmada"
                                                >

                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-green-600
                                                           px-3 py-2 text-sm
                                                           font-semibold text-white
                                                           transition hover:bg-green-700"
                                                >
                                                    Confirmar
                                                </button>

                                            </form>


                                            <!-- Cancelar cita. -->
                                            <form
                                                action="<?= $escapar($urlAgenda) ?>"
                                                method="POST"
                                                onsubmit="return confirm(
                                                    '¿Deseas cancelar esta cita?'
                                                );"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="_token"
                                                    value="<?= $escapar(
                                                        $_SESSION['csrf_token'] ?? ''
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_cita"
                                                    value="<?= (int) $cita['id_cita'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="estado"
                                                    value="cancelada"
                                                >

                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-red-600
                                                           px-3 py-2 text-sm
                                                           font-semibold text-white
                                                           transition hover:bg-red-700"
                                                >
                                                    Cancelar
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- =====================================================
             2. PRÓXIMAS CITAS Y CITAS EN CURSO
             ===================================================== -->

        <section class="mb-8 rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h2 class="text-2xl font-bold text-slate-900">
                    Próximas citas
                </h2>

                <p class="mt-2 text-slate-600">
                    Citas confirmadas que todavía no han finalizado.
                </p>

            </div>


            <?php if ($citasProximas === []): ?>

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-4 py-5 text-slate-600"
                >
                    No tienes próximas citas confirmadas.
                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>

                            <tr class="border-b border-slate-200">

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Paciente
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Fecha
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Hora
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Estado
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($citasProximas as $cita): ?>

                                <tr class="border-b border-slate-100">

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $cita['nom'] . ' ' . $cita['ape']
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $formatearFecha($cita['fecha'])
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">
                                        <?= $escapar(
                                            $formatearHora($cita['hora'])
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4">

                                        <span
                                            class="rounded-full bg-green-100
                                                   px-3 py-1 text-xs font-semibold
                                                   text-green-800"
                                        >
                                            Confirmada
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- =====================================================
             3. CITAS FINALIZADAS PENDIENTES DE EVOLUCIÓN
             ===================================================== -->

        <section class="rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h2 class="text-2xl font-bold text-slate-900">
                    Atenciones pendientes de evolución
                </h2>

                <p class="mt-2 text-slate-600">
                    Citas que ya finalizaron y todavía necesitan
                    su correspondiente registro clínico.
                </p>

            </div>


            <?php if ($citasPendientesDeEvolucion === []): ?>

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-4 py-5 text-slate-600"
                >
                    No tienes atenciones pendientes de evolución clínica.
                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>

                            <tr class="border-b border-slate-200">

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Paciente
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Fecha
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Hora
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Estado
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold">
                                    Acción
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach (
                                $citasPendientesDeEvolucion as $cita
                            ): ?>

                                <tr class="border-b border-slate-100">

                                    <td class="px-4 py-4">

                                        <?= $escapar(
                                            $cita['nom'] . ' ' . $cita['ape']
                                        ) ?>

                                    </td>

                                    <td class="px-4 py-4">

                                        <?= $escapar(
                                            $formatearFecha($cita['fecha'])
                                        ) ?>

                                    </td>

                                    <td class="px-4 py-4">

                                        <?= $escapar(
                                            $formatearHora($cita['hora'])
                                        ) ?>

                                    </td>

                                    <td class="px-4 py-4">

                                        <span
                                            class="rounded-full bg-orange-100
                                                   px-3 py-1 text-xs font-semibold
                                                   text-orange-800"
                                        >
                                            Pendiente de evolución
                                        </span>

                                    </td>

                                    <td class="px-4 py-4">

                                        <?php if ((int) $cita['id_pac'] > 0): ?>

                                            <a
                                                href="<?= $escapar(
                                                    $urlHistorias
                                                    . '?id_pac='
                                                    . (int) $cita['id_pac']
                                                ) ?>"
                                                class="inline-block rounded-lg
                                                       bg-indigo-600 px-4 py-2
                                                       text-sm font-semibold
                                                       text-white transition
                                                       hover:bg-indigo-700"
                                            >
                                                Abrir historia clínica
                                            </a>

                                        <?php else: ?>

                                            <span class="text-sm text-red-600">
                                                Paciente no identificado
                                            </span>

                                        <?php endif; ?>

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
