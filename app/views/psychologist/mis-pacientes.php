
<?php

/**
 * Vista de pacientes vinculados al psicólogo autenticado.
 *
 * Variables recibidas desde PsychologistController:
 * @var array $pacientes
 */

// Garantiza que los pacientes sean un arreglo.
$pacientes = is_array($pacientes ?? null)
    ? $pacientes
    : [];

// Título utilizado por el encabezado compartido.
$tituloModulo = 'Mis pacientes';

// Ruta base de la aplicación.
$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

// Escapa los valores antes de mostrarlos.
$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) ($valor ?? ''),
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

    <title>Mis pacientes | PsicoActúa</title>

    <link
        rel="stylesheet"
        href="<?= $escapar($basePath . '/assets/css/app.css') ?>"
    >

</head>

<body class="min-h-screen bg-slate-100 text-slate-800">

    <!-- Encabezado compartido de PSICOACTÚA. -->
    <?php require_once __DIR__ . '/../partials/app-header.php'; ?>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">

        <!-- Introducción del módulo. -->
        <section class="mb-8">

            <p class="text-slate-600">
                Consulta los datos de contacto de los pacientes vinculados
                a tus citas.
            </p>

        </section>

        <!-- Listado de pacientes. -->
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">

            <?php if ($pacientes === []): ?>

                <div class="px-6 py-12 text-center">

                    <h2 class="text-lg font-semibold text-slate-900">
                        Aún no tienes pacientes vinculados
                    </h2>

                    <p class="mt-2 text-sm text-slate-600">
                        Aquí aparecerán los pacientes relacionados con tus citas.
                    </p>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-200">

                        <thead class="bg-slate-100">

                            <tr>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                    Nombre completo
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                    Última cita
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                    Correo electrónico
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                    Teléfono
                                </th>

                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-200 bg-white">

                            <?php foreach ($pacientes as $paciente): ?>

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900">

                                        <?= $escapar(
                                            trim(
                                                ($paciente['nom'] ?? '') . ' ' .
                                                ($paciente['ape'] ?? '')
                                            )
                                        ) ?>

                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">

                                        <?php

                                        $fecha = $paciente['ultima_cita'] ?? null;

                                        if (!empty($fecha)) {

                                            $fechaFormato = strtotime($fecha);

                                            echo $fechaFormato !== false
                                                ? date('d/m/Y', $fechaFormato)
                                                : 'No disponible';

                                        } else {

                                            echo 'No disponible';

                                        }

                                        ?>

                                    </td>

                                    <td class="px-6 py-4 text-sm text-slate-600">

                                        <?= $escapar(
                                            $paciente['email'] ?? ''
                                        ) ?: 'No registrado' ?>

                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">

                                        <?= $escapar(
                                            $paciente['tel'] ?? ''
                                        ) ?: 'No registrado' ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <p class="mt-4 text-xs text-slate-500">
            Esta pantalla muestra únicamente información de contacto
            y la fecha de la última cita registrada. No incluye historias clínicas.
        </p>

    </main>

</body>

</html>
