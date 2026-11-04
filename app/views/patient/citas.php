<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Citas - PsicoActúa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="min-h-screen flex flex-col">
        <!-- Encabezado corporativo -->
        <header class="bg-[#0B132B] shadow-md">
            <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <span class="text-white font-bold text-xl tracking-wide">PsicoActúa</span>
                    <span class="text-xs text-indigo-200 bg-indigo-900/60 px-2.5 py-1 rounded-full">Portal del paciente</span>
                </div>
                <a href="/paciente" class="text-sm text-white hover:text-indigo-200 font-medium transition-colors flex items-center space-x-1">
                    <span>← Volver al panel</span>
                </a>
            </div>
        </header>

        <!-- Contenido Principal -->
        <main class="flex-grow max-w-5xl w-full mx-auto px-4 py-8">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900">Mis Citas Programadas</h2>
                <p class="text-sm text-gray-600">Consulta el estado de tus solicitudes y citas agendadas.</p>
            </div>

            <?php
            // Separar las citas por estado
            $pendientes = [];
            $confirmadas = [];
            $otras = [];

            $hoy = date('Y-m-d');

            if (!empty($citas)) {
                foreach ($citas as $cita) {
                    if ($cita['estado'] === 'pendiente') {
                        $pendientes[] = $cita;
                    } elseif ($cita['estado'] === 'confirmada' && $cita['fecha'] >= $hoy) {
                        $confirmadas[] = $cita;
                    } else {
                        $otras[] = $cita;
                    }
                }
            }
            ?>

            <!-- Sección: Solicitudes Pendientes -->
            <section class="mb-10">
                <h3 class="text-lg font-bold text-gray-900 mb-4 pb-2 border-b border-gray-200">
                    Solicitudes Pendientes
                </h3>
                <?php if (empty($pendientes)): ?>
                    <p class="text-sm text-gray-500 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">No tienes solicitudes pendientes en este momento.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($pendientes as $cita): ?>
                            <div class="bg-blue-50/40 p-5 rounded-xl border border-blue-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-all hover:border-blue-300">
                                <div class="space-y-1">
                                    <p class="text-sm font-semibold text-gray-900">
                                        Psicólogo(a): <span class="text-[#0e7490]"><?= htmlspecialchars($cita['nom'] . ' ' . $cita['ape']) ?></span>
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        Fecha: <span class="font-medium text-gray-800"><?= htmlspecialchars($cita['fecha']) ?></span> | 
                                        Hora: <span class="font-medium text-gray-800"><?= date("g:i A", strtotime($cita['hora'])) ?></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="px-3 py-1 text-xs font-semibold bg-amber-100 text-amber-800 rounded-full border border-amber-200">
                                        Pendiente de aprobación
                                    </span>
                                    <!-- Botón de Cancelar -->
                                    <form action="/paciente/citas/cancelar" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta solicitud?');">
                                        <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                        <button type="submit" class="px-3 py-1 text-xs font-semibold bg-white text-red-600 rounded-full border border-red-200 hover:bg-red-50 transition-colors">
                                            Cancelar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Sección: Próximas Citas Confirmadas -->
            <section class="mb-10">
                <h3 class="text-lg font-bold text-gray-900 mb-4 pb-2 border-b border-gray-200">
                    Próximas Citas Confirmadas
                </h3>
                <?php if (empty($confirmadas)): ?>
                    <p class="text-sm text-gray-500 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">No tienes citas confirmadas próximas.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($confirmadas as $cita): ?>
                            <div class="bg-blue-50/40 p-5 rounded-xl border border-blue-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-all hover:border-blue-300">
                                <div class="space-y-1">
                                    <p class="text-sm font-semibold text-gray-900">
                                        Psicólogo(a): <span class="text-[#0e7490]"><?= htmlspecialchars($cita['nom'] . ' ' . $cita['ape']) ?></span>
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        Fecha: <span class="font-medium text-gray-800"><?= htmlspecialchars($cita['fecha']) ?></span> | 
                                        Hora: <span class="font-medium text-gray-800"><?= date("g:i A", strtotime($cita['hora'])) ?></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="px-3 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full border border-emerald-200">
                                        Confirmada
                                    </span>
                                    <!-- Botón de Cancelar -->
                                    <form action="/paciente/citas/cancelar" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta cita confirmada?');">
                                        <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                        <button type="submit" class="px-3 py-1 text-xs font-semibold bg-white text-red-600 rounded-full border border-red-200 hover:bg-red-50 transition-colors">
                                            Cancelar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Sección: Historial (Anteriores o Canceladas) -->
            <section>
                <h3 class="text-lg font-bold text-gray-900 mb-4 pb-2 border-b border-gray-200">
                    Historial (Anteriores o Canceladas)
                </h3>
                <?php if (empty($otras)): ?>
                    <p class="text-sm text-gray-500 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">No hay registros en tu historial.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($otras as $cita): ?>
                            <div class="bg-blue-50/40 p-5 rounded-xl border border-blue-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-all hover:border-blue-300">
                                <div class="space-y-1">
                                    <p class="text-sm font-semibold text-gray-900">
                                        Psicólogo(a): <span class="text-[#0e7490]"><?= htmlspecialchars($cita['nom'] . ' ' . $cita['ape']) ?></span>
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        Fecha: <span class="font-medium text-gray-800"><?= htmlspecialchars($cita['fecha']) ?></span> | 
                                        Hora: <span class="font-medium text-gray-800"><?= date("g:i A", strtotime($cita['hora'])) ?></span>
                                    </p>
                                </div>
                                <div>
                                    <?php if ($cita['estado'] === 'cancelada'): ?>
                                        <span class="px-3 py-1 text-xs font-semibold bg-red-100 text-red-800 rounded-full border border-red-200">Cancelada</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 text-xs font-semibold bg-gray-200 text-gray-700 rounded-full border border-gray-300"><?= ucfirst(htmlspecialchars($cita['estado'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>