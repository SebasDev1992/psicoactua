<?php
// La identidad mostrada fue creada durante el login y validada por el controlador.
$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Panel del administrador | PsicoActúa</title>

    <link
        rel="stylesheet"
        href="/assets/css/app.css"
    >
</head>

<body class="min-h-screen bg-slate-100">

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
                    Panel del psicólogo
                </h1>
            </div>

            <form action="/logout" method="POST">
                <button
                    type="submit"
                    class="rounded-lg border border-slate-600
                           px-4 py-2 text-sm font-semibold
                           transition hover:bg-slate-800"
                >
                    Cerrar sesión
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-10">

        <section class="mb-8">
            <p class="text-slate-600">
                Bienvenido,
            </p>

            <!-- Evita interpretar como HTML el nombre proveniente de la sesión. -->
            <h2 class="text-3xl font-bold text-slate-900">
                <?= htmlspecialchars(
                    $user['name'] . ' ' . $user['last_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h2>
        </section>

        <section class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">

            <!-- Permite acceder a la agenda de citas del psicólogo. -->
            <a href="/psicologo/agenda" class="rounded-2xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold">
                    Mi agenda
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta tus próximas citas.
                </p>
            </a>

            <a href="/psicologo/mis-pacientes" class="rounded-2xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold">
                    Mis pacientes
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Consulta los pacientes asignados.
                </p>
            </a>

            <a href="#" class="rounded-2xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold">
                    Historias clínicas
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Registra y consulta información clínica.
                </p>
            </a>

            <a href="/psicologo/disponibilidad" class="rounded-2xl bg-white p-6 shadow-sm">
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
