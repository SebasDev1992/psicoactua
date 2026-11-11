
<?php

/**
 * Vista de la historia clínica individual de un paciente.
 *
 * Variables recibidas desde HistoriaClinicaController:
 * @var array $paciente
 * @var array|null $historia
 * @var array $detalles
 * @var array $citasDisponiblesParaEvolucion
 */

// Recupera mensajes temporales.
$success = $_SESSION['historia_success'] ?? null;
$errors = $_SESSION['historia_errors'] ?? [];

unset(
    $_SESSION['historia_success'],
    $_SESSION['historia_errors']
);

// Garantiza que las variables sean arreglos.
$detalles = is_array($detalles ?? null) ? $detalles : [];

$citasDisponiblesParaEvolucion = is_array(
    $citasDisponiblesParaEvolucion ?? null
) ? $citasDisponiblesParaEvolucion : [];

$errors = is_array($errors) ? $errors : [];

// Configuración de zona horaria.
$zonaHoraria = new DateTimeZone('America/Bogota');

// Configuración de rutas.
$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

$urlHistorias = $basePath . '/psicologo/historias';
$urlRegistro = $basePath . '/psicologo/historias/registro';

// Escapa información antes de mostrarla en HTML.
$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Formatea fechas.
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

// Formatea horas.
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

// Identifica si ya existe una historia clínica.
$historiaExiste = (
    isset($historia['id_hist']) &&
    (int) $historia['id_hist'] > 0
);

// Nombre completo del paciente.
$nombrePaciente = trim(
    ($paciente['nom'] ?? '')
    . ' '
    . ($paciente['ape'] ?? '')
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Historia clínica | PsicoActúa</title>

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
                    PsicoActúa
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Historia clínica
                </h1>

            </div>

            <a
                href="<?= $escapar($urlHistorias) ?>"
                class="rounded-lg border border-slate-600
                       px-4 py-2 text-sm font-semibold
                       transition hover:bg-slate-800"
            >
                Volver a pacientes
            </a>

        </div>

    </header>


    <main class="mx-auto max-w-6xl px-6 py-10">

        <!-- =====================================================
             INFORMACIÓN DEL PACIENTE
             ===================================================== -->

        <section class="mb-8 rounded-2xl bg-white p-8 shadow-sm">

            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">
                Información del paciente
            </p>

            <h2 class="mt-2 text-2xl font-bold text-slate-900">
                <?= $escapar($nombrePaciente) ?>
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Identificador del paciente:
                <?= (int) $paciente['id_pac'] ?>
            </p>

            <div class="mt-5">

                <?php if ($historiaExiste): ?>

                    <span
                        class="rounded-full bg-green-100
                               px-3 py-1 text-xs font-semibold
                               text-green-800"
                    >
                        Historia clínica disponible
                    </span>

                <?php else: ?>

                    <span
                        class="rounded-full bg-yellow-100
                               px-3 py-1 text-xs font-semibold
                               text-yellow-800"
                    >
                        Historia sin registros todavía
                    </span>

                <?php endif; ?>

            </div>

        </section>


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


        <!-- Mensajes de error. -->
        <?php if ($errors !== []): ?>

            <div
                class="mb-6 rounded-lg border border-red-200
                       bg-red-50 px-4 py-3 text-sm text-red-700"
            >

                <?php foreach ($errors as $error): ?>

                    <p><?= $escapar($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- =====================================================
             HISTORIAL DE EVOLUCIONES
             ===================================================== -->

        <section class="mb-8 rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h2 class="text-2xl font-bold text-slate-900">
                    Historial de evoluciones
                </h2>

                <p class="mt-2 text-slate-600">
                    Consulta los registros clínicos de las atenciones
                    realizadas por los diferentes profesionales.
                </p>

            </div>


            <?php if ($detalles === []): ?>

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-5 py-8 text-center"
                >

                    <h3 class="font-semibold text-slate-800">
                        Todavía no existen evoluciones clínicas.
                    </h3>

                    <p class="mt-2 text-sm text-slate-600">
                        El primer registro se creará cuando se documente
                        una atención del paciente.
                    </p>

                </div>

            <?php else: ?>

                <div class="space-y-6">

                    <?php foreach ($detalles as $detalle): ?>

                        <article
                            class="rounded-xl border border-slate-200
                                   bg-white p-6"
                        >

                            <!-- Información de la atención. -->
                            <div
                                class="flex flex-col justify-between gap-3
                                       border-b border-slate-100 pb-4
                                       sm:flex-row"
                            >

                                <div>

                                    <p class="text-sm font-semibold text-slate-800">
                                        Atención del
                                        <?= $escapar(
                                            $formatearFecha(
                                                $detalle['fecha_cita']
                                            )
                                        ) ?>
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Hora:
                                        <?= $escapar(
                                            $formatearHora(
                                                $detalle['hora_cita']
                                            )
                                        ) ?>
                                    </p>

                                </div>

                                <div>

                                    <p class="text-sm font-medium text-slate-700">
                                        Profesional responsable
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        <?= $escapar(
                                            $detalle['psicologo_nom']
                                            . ' '
                                            . $detalle['psicologo_ape']
                                        ) ?>
                                    </p>

                                </div>

                            </div>


                            <!-- Diagnóstico. -->
                            <div class="mt-5">

                                <h3 class="font-semibold text-slate-800">
                                    Diagnóstico
                                </h3>

                                <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-600"><?= $escapar(
                                    $detalle['diagnostico']
                                ) ?></p>

                            </div>


                            <!-- Observaciones. -->
                            <div class="mt-5">

                                <h3 class="font-semibold text-slate-800">
                                    Observaciones
                                </h3>

                                <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-600"><?= $detalle['observaciones'] !== null && $detalle['observaciones'] !== ''
                                    ? $escapar($detalle['observaciones'])
                                    : 'Sin observaciones registradas.'
                                ?></p>

                            </div>


                            <!-- Tratamiento. -->
                            <div class="mt-5">

                                <h3 class="font-semibold text-slate-800">
                                    Tratamiento
                                </h3>

                                <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-600"><?= $detalle['tratamiento'] !== null && $detalle['tratamiento'] !== ''
                                    ? $escapar($detalle['tratamiento'])
                                    : 'Sin tratamiento registrado.'
                                ?></p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- =====================================================
             NUEVA EVOLUCIÓN CLÍNICA
             ===================================================== -->

        <section class="rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h2 class="text-2xl font-bold text-slate-900">
                    Registrar evolución clínica
                </h2>

                <p class="mt-2 text-slate-600">
                    Selecciona una cita finalizada para documentar
                    la atención correspondiente.
                </p>

            </div>


            <?php if ($citasDisponiblesParaEvolucion === []): ?>

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-5 py-6 text-slate-600"
                >
                    No hay citas finalizadas pendientes de evolución
                    para este paciente.
                </div>

            <?php else: ?>

                <form
                    action="<?= $escapar($urlRegistro) ?>"
                    method="POST"
                    class="space-y-6"
                >

                    <!-- Protección CSRF. -->
                    <input
                        type="hidden"
                        name="_token"
                        value="<?= $escapar(
                            $_SESSION['csrf_token'] ?? ''
                        ) ?>"
                    >

                    <!-- Identificador para volver al paciente. -->
                    <input
                        type="hidden"
                        name="id_pac"
                        value="<?= (int) $paciente['id_pac'] ?>"
                    >


                    <!-- Selección de cita. -->
                    <div>

                        <label
                            for="id_cita"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Cita que estás documentando
                        </label>

                        <select
                            id="id_cita"
                            name="id_cita"
                            required
                            class="w-full rounded-lg border border-slate-300
                                   bg-white px-4 py-3 text-sm
                                   focus:border-indigo-500
                                   focus:outline-none focus:ring-2
                                   focus:ring-indigo-200"
                        >

                            <option value="">
                                Selecciona una cita
                            </option>

                            <?php foreach (
                                $citasDisponiblesParaEvolucion as $cita
                            ): ?>

                                <option value="<?= (int) $cita['id_cita'] ?>">

                                    <?= $escapar(
                                        $formatearFecha($cita['fecha'])
                                    ) ?>

                                    -

                                    <?= $escapar(
                                        $formatearHora($cita['hora'])
                                    ) ?>

                                    (Cita #<?= (int) $cita['id_cita'] ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <p class="mt-2 text-xs text-slate-500">
                            Solamente aparecen las citas finalizadas
                            que todavía no tienen evolución registrada.
                        </p>

                    </div>


                    <!-- Diagnóstico. -->
                    <div>

                        <label
                            for="diagnostico"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Diagnóstico *
                        </label>

                        <textarea
                            id="diagnostico"
                            name="diagnostico"
                            rows="4"
                            required
                            maxlength="10000"
                            placeholder="Registra el diagnóstico correspondiente a esta atención..."
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-sm
                                   focus:border-indigo-500
                                   focus:outline-none focus:ring-2
                                   focus:ring-indigo-200"
                        ></textarea>

                    </div>


                    <!-- Observaciones. -->
                    <div>

                        <label
                            for="observaciones"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Observaciones
                        </label>

                        <textarea
                            id="observaciones"
                            name="observaciones"
                            rows="4"
                            maxlength="10000"
                            placeholder="Registra las observaciones de la sesión..."
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-sm
                                   focus:border-indigo-500
                                   focus:outline-none focus:ring-2
                                   focus:ring-indigo-200"
                        ></textarea>

                    </div>


                    <!-- Tratamiento. -->
                    <div>

                        <label
                            for="tratamiento"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Tratamiento
                        </label>

                        <textarea
                            id="tratamiento"
                            name="tratamiento"
                            rows="4"
                            maxlength="10000"
                            placeholder="Registra el tratamiento o las indicaciones correspondientes..."
                            class="w-full rounded-lg border border-slate-300
                                   px-4 py-3 text-sm
                                   focus:border-indigo-500
                                   focus:outline-none focus:ring-2
                                   focus:ring-indigo-200"
                        ></textarea>

                    </div>


                    <!-- Información del proceso. -->
                    <div
                        class="rounded-lg border border-blue-200
                               bg-blue-50 px-4 py-3 text-sm text-blue-800"
                    >
                        Al guardar la evolución, la cita pasará
                        automáticamente al estado atendida.
                        Una cita solo puede tener una evolución clínica.
                    </div>


                    <!-- Acciones. -->
                    <div class="flex flex-wrap gap-3">

                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600
                                   px-6 py-3 text-sm font-semibold
                                   text-white transition
                                   hover:bg-indigo-700"
                        >
                            Guardar evolución clínica
                        </button>

                        <a
                            href="<?= $escapar($urlHistorias) ?>"
                            class="rounded-lg border border-slate-300
                                   px-6 py-3 text-sm font-semibold
                                   text-slate-700 transition
                                   hover:bg-slate-50"
                        >
                            Cancelar
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>
