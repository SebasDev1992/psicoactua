
<?php
/**
 * Historial de citas recuperado por CitaController::historial().
 *
 * @var array $citas
 */
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Historial de citas | PsicoActúa</title>

    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body class="min-h-screen bg-slate-100">

    <!-- Encabezado -->
    <header class="bg-slate-900 text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">

            <div>
                <p class="text-sm uppercase tracking-[0.3em] text-cyan-300">
                    Psicoagenda
                </p>

                <h1 class="mt-1 text-xl font-bold">
                    Historial de citas
                </h1>
            </div>

            <a
                href="/paciente"
                class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-semibold transition hover:bg-slate-800"
            >
                Volver
            </a>

        </div>
    </header>

    <!-- Contenido principal -->
    <main class="mx-auto max-w-7xl px-6 py-10">

        <!-- Título y descripción -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-slate-900">
                Mis citas
            </h2>

            <p class="mt-2 text-sm text-slate-600">
                Consulta las citas registradas, incluyendo las anteriores y las canceladas.
            </p>
        </div>

        <?php if (empty($citas)): ?>

            <!-- Mensaje cuando no existen citas -->
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm">

                <h3 class="text-lg font-semibold text-slate-900">
                    Aún no tienes citas registradas
                </h3>

                <p class="mt-2 text-sm text-slate-600">
                    Cuando agendes una cita, podrás consultar aquí su información.
                </p>

                <a
                    href="/paciente/agendar"
                    class="mt-6 inline-block rounded-lg px-5 py-3 font-semibold text-white transition"
                    style="background-color: #0891b2;"
                >
                    Agendar una cita
                </a>

            </div>

        <?php else: ?>

            <?php
            // Calcular el resumen de citas
            $totalCitas = count($citas);
            $citasPendientes = 0;
            $citasConfirmadas = 0;
            $citasCanceladas = 0;

            foreach ($citas as $cita) {
                $estadoResumen = trim(strtolower($cita['estado'] ?? ''));

                if ($estadoResumen === 'pendiente') {
                    $citasPendientes++;
                } elseif ($estadoResumen === 'confirmada') {
                    $citasConfirmadas++;
                } elseif ($estadoResumen === 'cancelada') {
                    $citasCanceladas++;
                }
            }
            ?>

            <!-- Tarjetas de resumen -->
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                <!-- Total de citas -->
                <div class="rounded-2xl bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">
                        Total de citas
                    </p>

                    <p class="mt-2 text-3xl font-bold text-slate-800">
                        <?= $totalCitas ?>
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Citas registradas
                    </p>
                </div>

                <!-- Citas pendientes -->
                <div class="rounded-2xl bg-white p-5 shadow-sm">

                    <p class="text-sm font-medium" style="color: #c2410c;">
                        Citas pendientes
                    </p>

                    <p class="mt-2 text-3xl font-bold" style="color: #ea580c;">
                        <?= $citasPendientes ?>
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Pendientes de atención
                    </p>
                </div>

                <!-- Citas confirmadas -->
                <div class="rounded-2xl bg-white p-5 shadow-sm">

                    <p class="text-sm font-medium" style="color: #15803d;">
                        Citas confirmadas
                    </p>

                    <p class="mt-2 text-3xl font-bold" style="color: #16a34a;">
                        <?= $citasConfirmadas ?>
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Citas confirmadas por el psicólogo
                    </p>
                </div>

                <!-- Citas canceladas -->
                <div class="rounded-2xl bg-white p-5 shadow-sm">

                    <p class="text-sm font-medium" style="color: #b91c1c;">
                        Citas canceladas
                    </p>

                    <p class="mt-2 text-3xl font-bold" style="color: #dc2626;">
                        <?= $citasCanceladas ?>
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Citas que fueron canceladas
                    </p>
                </div>

            </div>

            <!-- Tabla del historial -->
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm">

                <div class="overflow-x-auto">

                    <table class="w-full text-left text-sm">

                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">

                            <tr>
                                <th class="px-6 py-4">Psicólogo</th>
                                <th class="px-6 py-4">Fecha</th>
                                <th class="px-6 py-4">Hora</th>
                                <th class="px-6 py-4">Estado</th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100 text-slate-700">

                            <?php foreach ($citas as $cita): ?>

                                <?php
                                // Normalizar el estado
                                $estado = trim(strtolower($cita['estado'] ?? ''));

                                // Asignar colores directamente mediante CSS
                                $estiloEstado = match ($estado) {
                                    'confirmada' => 'background-color: #dcfce7; color: #15803d;',
                                    'cancelada' => 'background-color: #fee2e2; color: #b91c1c;',
                                    'pendiente' => 'background-color: #ffedd5; color: #c2410c;',
                                    default => 'background-color: #f1f5f9; color: #334155;',
                                };

                                $nombrePsicologo = trim(
                                    ($cita['nom'] ?? '') . ' ' . ($cita['ape'] ?? '')
                                );
                                ?>

                                <tr class="transition hover:bg-slate-50">

                                    <!-- Nombre del psicólogo -->
                                    <td class="px-6 py-4 font-medium text-slate-900">
                                        <?= htmlspecialchars(
                                            $nombrePsicologo !== '' ? $nombrePsicologo : 'No disponible',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <!-- Fecha -->
                                    <td class="px-6 py-4">
                                        <?= htmlspecialchars(
                                            date('d/m/Y', strtotime($cita['fecha'])),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <!-- Hora -->
                                    <td class="px-6 py-4">
                                        <?= htmlspecialchars(
                                            substr($cita['hora'], 0, 5),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <!-- Estado -->
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                            style="<?= $estiloEstado ?>"
                                        >
                                            <?= htmlspecialchars(
                                                ucfirst($estado),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        <?php endif; ?>

    </main>

</body>
</html>
