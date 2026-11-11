
<?php

/**
 * Vista del listado de pacientes con acceso a Historia Clínica.
 *
 * Variable recibida desde el controlador:
 * @var array $pacientes
 */

// Recupera mensajes temporales.
$success = $_SESSION['historia_success'] ?? null;
$errors = $_SESSION['historia_errors'] ?? [];

unset(
    $_SESSION['historia_success'],
    $_SESSION['historia_errors']
);

// Garantiza que los datos sean arreglos.
$pacientes = is_array($pacientes ?? null) ? $pacientes : [];
$errors = is_array($errors) ? $errors : [];

// Configura la ruta base de la aplicación.
$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

$urlVolver = $basePath . '/psicologo';

$urlHistoria = $basePath . '/psicologo/historias/paciente';

// Escapa los valores antes de mostrarlos en HTML.
$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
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

    <title>Historias clínicas | PsicoActúa</title>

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
                    Historias clínicas
                </h1>

            </div>

            <a
                href="<?= $escapar($urlVolver) ?>"
                class="rounded-lg border border-slate-600
                       px-4 py-2 text-sm font-semibold
                       transition hover:bg-slate-800"
            >
                Volver al panel
            </a>

        </div>

    </header>


    <main class="mx-auto max-w-6xl px-6 py-10">

        <!-- Presentación del módulo. -->
        <section class="mb-8">

            <h2 class="text-2xl font-bold text-slate-900">
                Pacientes
            </h2>

            <p class="mt-2 text-slate-600">
                Consulta las historias clínicas de los pacientes
                con quienes tienes una relación clínica válida.
            </p>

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
                       bg-red-50 px-4 py-3 text-sm
                       text-red-700"
            >

                <?php foreach ($errors as $error): ?>

                    <p><?= $escapar($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Resumen de pacientes. -->
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm font-medium text-slate-500">
                        Pacientes relacionados
                    </p>

                    <p class="mt-1 text-3xl font-bold text-slate-900">
                        <?= count($pacientes) ?>
                    </p>

                </div>

                <div
                    class="rounded-xl bg-indigo-50 p-4
                           text-indigo-600"
                >

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-8 w-8"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                    >

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                        />

                        <circle
                            cx="9"
                            cy="7"
                            r="4"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M20 8v6m3-3h-6"
                        />

                    </svg>

                </div>

            </div>

        </section>


        <!-- Listado de pacientes. -->
        <section class="rounded-2xl bg-white p-8 shadow-sm">

            <div class="mb-6">

                <h3 class="text-xl font-bold text-slate-900">
                    Listado de pacientes
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Selecciona un paciente para consultar su historia clínica.
                </p>

            </div>


            <?php if ($pacientes === []): ?>

                <div
                    class="rounded-xl border border-slate-200
                           bg-slate-50 px-6 py-10 text-center"
                >

                    <h4 class="text-lg font-semibold text-slate-800">
                        No tienes pacientes disponibles
                    </h4>

                    <p class="mt-2 text-sm text-slate-600">
                        Cuando tengas citas confirmadas o atendidas,
                        tus pacientes aparecerán en este listado.
                    </p>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>

                            <tr class="border-b border-slate-200">

                                <th class="px-4 py-3 text-sm font-semibold text-slate-600">
                                    Paciente
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold text-slate-600">
                                    Historia clínica
                                </th>

                                <th class="px-4 py-3 text-sm font-semibold text-slate-600">
                                    Acción
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($pacientes as $paciente): ?>

                                <?php

                                $idPaciente = (int) $paciente['id_pac'];

                                $nombreCompleto = trim(
                                    ($paciente['nom'] ?? '')
                                    . ' '
                                    . ($paciente['ape'] ?? '')
                                );

                                $idHistoria = (int) (
                                    $paciente['id_hist'] ?? 0
                                );

                                $historiaExiste = $idHistoria > 0;

                                ?>

                                <tr class="border-b border-slate-100">

                                    <!-- Nombre del paciente. -->
                                    <td class="px-4 py-5">

                                        <p class="font-semibold text-slate-800">
                                            <?= $escapar($nombreCompleto) ?>
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            Identificador: <?= $idPaciente ?>
                                        </p>

                                    </td>


                                    <!-- Estado de la historia clínica. -->
                                    <td class="px-4 py-5">

                                        <?php if ($historiaExiste): ?>

                                            <span
                                                class="rounded-full bg-green-100
                                                       px-3 py-1 text-xs
                                                       font-semibold text-green-800"
                                            >
                                                Disponible
                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="rounded-full bg-slate-100
                                                       px-3 py-1 text-xs
                                                       font-semibold text-slate-700"
                                            >
                                                Sin registros todavía
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- Acceso a la historia clínica. -->
                                    <td class="px-4 py-5">

                                        <a
                                            href="<?= $escapar(
                                                $urlHistoria
                                                . '?id_pac='
                                                . $idPaciente
                                            ) ?>"
                                            class="inline-block rounded-lg
                                                   bg-indigo-600 px-4 py-2
                                                   text-sm font-semibold
                                                   text-white transition
                                                   hover:bg-indigo-700"
                                        >
                                            Consultar historia
                                        </a>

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
