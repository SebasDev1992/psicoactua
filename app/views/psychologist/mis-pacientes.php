
<?php
$pacientes = $pacientes ?? [];
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pacientes | PsicoActúa</title>

    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body class="min-h-screen bg-slate-100">

    <header class="bg-slate-900 text-white shadow-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">

            <div>
                <p class="text-sm uppercase tracking-[0.3em] text-cyan-300">
                    Psicoagenda
                </p>

                <h1 class="mt-1 text-2xl font-bold">
                    Mis pacientes
                </h1>
            </div>

            <div class="text-right">
                <p class="text-sm text-slate-300">Psicólogo</p>

                <p class="font-semibold">
                    <?= htmlspecialchars(
                        ($user['name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>
            </div>

        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-8">

        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

            <div>
                <h2 class="text-xl font-bold text-slate-800">
                    Pacientes asociados
                </h2>

                <p class="mt-1 text-slate-600">
                    Consulta los datos básicos y la información de la última cita registrada.
                </p>
            </div>

            <a
                href="/psicologo"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-slate-700 transition hover:bg-slate-50"
            >
                Volver al panel
            </a>

        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

            <div class="mb-5 flex items-center justify-between">

                <h3 class="text-lg font-semibold text-slate-800">
                    Listado de pacientes
                </h3>

                <span class="text-sm text-slate-500">
                    Total: <?= count($pacientes) ?>
                </span>

            </div>

            <?php if (empty($pacientes)): ?>

                <div class="py-12 text-center">

                    <h4 class="text-lg font-semibold text-slate-700">
                        Aún no tienes pacientes asociados
                    </h4>

                    <p class="mt-2 text-slate-500">
                        Cuando tengas citas registradas, los pacientes aparecerán aquí.
                    </p>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>
                            <tr class="border-b border-slate-200 text-sm text-slate-500">

                                <th class="px-4 py-3 font-semibold">N.º</th>
                                <th class="px-4 py-3 font-semibold">Nombre</th>
                                <th class="px-4 py-3 font-semibold">Apellido</th>
                                <th class="px-4 py-3 font-semibold">Fecha de nacimiento</th>
                                <th class="px-4 py-3 font-semibold">Género</th>
                                <th class="px-4 py-3 font-semibold">Última cita</th>
                                <th class="px-4 py-3 font-semibold">Hora</th>
                                <th class="px-4 py-3 font-semibold">Estado</th>

                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($pacientes as $index => $paciente): ?>

                                <?php
                                    $estado = strtolower(
                                        trim($paciente['estado_ultima_cita'] ?? '')
                                    );

                                    $clasesEstado = [
                                        'pendiente' => 'bg-amber-100 text-amber-800',
                                        'confirmada' => 'bg-green-100 text-green-800',
                                        'cancelada' => 'bg-red-100 text-red-800',
                                    ];

                                    $claseEstado = $clasesEstado[$estado]
                                        ?? 'bg-slate-100 text-slate-700';
                                ?>

                                <tr class="border-b border-slate-100 hover:bg-slate-50">

                                    <td class="px-4 py-4 text-slate-500">
                                        <?= $index + 1 ?>
                                    </td>

                                    <td class="px-4 py-4 font-medium text-slate-800">
                                        <?= htmlspecialchars(
                                            $paciente['nom'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4 text-slate-700">
                                        <?= htmlspecialchars(
                                            $paciente['ape'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4 text-slate-700">
                                        <?= !empty($paciente['fecha_nac'])
                                            ? date('d/m/Y', strtotime($paciente['fecha_nac']))
                                            : 'No registrada' ?>
                                    </td>

                                    <td class="px-4 py-4 text-slate-700">
                                        <?= htmlspecialchars(
                                            $paciente['genero'] ?? 'No registrado',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td class="px-4 py-4 text-slate-700">
                                        <?= !empty($paciente['fecha_ultima_cita'])
                                            ? date('d/m/Y', strtotime($paciente['fecha_ultima_cita']))
                                            : 'No registrada' ?>
                                    </td>

                                    <td class="px-4 py-4 text-slate-700">
                                        <?= !empty($paciente['hora_ultima_cita'])
                                            ? date('h:i A', strtotime($paciente['hora_ultima_cita']))
                                            : 'No registrada' ?>
                                    </td>

                                    <td class="px-4 py-4">

                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold <?= $claseEstado ?>">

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

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
