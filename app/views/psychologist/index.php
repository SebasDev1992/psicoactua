
<?php

// Identidad del usuario autenticado.
$user = $_SESSION['user'];

$tituloModulo = 'Panel del psicólogo';
$headerShowLogout = true;
$headerShowBreadcrumb = false;

// Ruta base de la aplicación.
$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Panel del psicólogo | PsicoActúa</title>

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(
            $basePath . '/assets/css/app.css',
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

</head>

<body class="min-h-screen bg-slate-100">

<?php
require_once __DIR__ . '/../partials/app-header.php';
?>


    <main class="mx-auto max-w-7xl px-6 py-10">

        <section class="mb-8">

            <p class="text-slate-600">
                Bienvenido,
            </p>

            <h2 class="text-3xl font-bold text-slate-900">

                <?= htmlspecialchars(
                    $user['name'] . ' ' . $user['last_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </h2>

        </section>


        <section class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">

            <!-- Agenda del psicólogo. -->
            <a
                href="<?= htmlspecialchars(
                    $basePath . '/psicologo/agenda',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                class="rounded-2xl bg-white p-6 shadow-sm transition hover:shadow-md"
            >

                <h3 class="text-lg font-semibold">
                    Mi agenda
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta tus próximas citas y gestiona tus atenciones.
                </p>

            </a>


            <!-- Pacientes del psicólogo. -->
         <a
            href="<?= htmlspecialchars($basePath . '/psicologo/mis-pacientes', ENT_QUOTES, 'UTF-8') ?>"
            class="rounded-2xl bg-white p-6 shadow-sm transition hover:shadow-md"
        >

                <h3 class="text-lg font-semibold">
                    Mis pacientes
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta los pacientes asignados.
                </p>

            </a>


            <!-- Módulo de historias clínicas. -->
            <a
                href="<?= htmlspecialchars(
                    $basePath . '/psicologo/historias',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                class="rounded-2xl bg-white p-6 shadow-sm transition hover:shadow-md"
            >

                <h3 class="text-lg font-semibold">
                    Historias clínicas
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta historias clínicas y registra evoluciones.
                </p>

            </a>


            <!-- Disponibilidad del psicólogo. -->
            <a
                href="<?= htmlspecialchars(
                    $basePath . '/psicologo/disponibilidad',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                class="rounded-2xl bg-white p-6 shadow-sm transition hover:shadow-md"
            >

                <h3 class="text-lg font-semibold">
                    Disponibilidad
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Configura tus horarios de atención.
                </p>

            </a>

        </section>

    </main>

</body>

</html>
