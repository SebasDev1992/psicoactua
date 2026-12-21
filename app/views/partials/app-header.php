
<?php

/**
 * Encabezado compartido de PSICOACTÚA.
 *
 * Variables opcionales:
 * $tituloModulo
 * $headerShowLogout
 * $headerActionUrl
 * $headerActionText
 */

$tituloModulo = is_string($tituloModulo ?? null)
    ? trim($tituloModulo)
    : '';

$basePath = defined('APP_BASE_PATH')
    ? rtrim((string) APP_BASE_PATH, '/')
    : '';

$roleId = (int) ($_SESSION['user']['role_id'] ?? 0);

$panelesPorRol = [
    1 => '/administrador',
    2 => '/psicologo',
    3 => '/paciente',
];

$urlPanel = $basePath . ($panelesPorRol[$roleId] ?? '/');

$headerShowLogout = ($headerShowLogout ?? false) === true;

$headerShowBreadcrumb = ($headerShowBreadcrumb ?? true) === true;

$headerActionUrlInput = $headerActionUrl ?? null;

$headerActionUrl = is_string($headerActionUrlInput)
    ? trim($headerActionUrlInput)
    : '';

$headerActionTextInput = $headerActionText ?? null;

$headerActionText = is_string($headerActionTextInput)
    ? trim($headerActionTextInput)
    : '';

$urlAccionHeader = $headerActionUrl !== ''
    ? $basePath . '/' . ltrim($headerActionUrl, '/')
    : '';

$escaparHeader = static function ($valor): string {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<header class="bg-slate-900 text-white shadow-sm">

    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

        <!-- Identidad de la aplicación. -->
        <div>

            <a
                href="<?= $escaparHeader($urlPanel) ?>"
                class="inline-block text-sm font-bold uppercase tracking-[0.3em] text-cyan-300 transition hover:text-cyan-200"
                aria-label="Ir al panel principal de PSICOACTÚA"
            >
                PSICOACTÚA
            </a>

            <!-- Miga de pan. -->
            <?php if ($tituloModulo !== '' && $headerShowBreadcrumb): ?>

                <h1 class="mt-1 text-xl font-bold">
                    <?= $escaparHeader($tituloModulo) ?>
                </h1>

            <?php endif; ?>

        </div>

        <!-- Navegación y acción contextual. -->
        <div class="flex flex-wrap items-center gap-4">

            <?php if ($tituloModulo !== '' && $headerShowBreadcrumb): ?>

                <nav aria-label="Miga de pan">

                    <ol class="flex flex-wrap items-center gap-2 text-sm">

                        <li>
                            <a
                                href="<?= $escaparHeader($urlPanel) ?>"
                                class="font-medium text-slate-300 transition hover:text-white"
                            >
                                Panel principal
                            </a>
                        </li>

                        <li class="text-slate-500" aria-hidden="true">
                            /
                        </li>

                        <li
                            class="font-semibold text-white"
                            aria-current="page"
                        >
                            <?= $escaparHeader($tituloModulo) ?>
                        </li>

                    </ol>

                </nav>

            <?php endif; ?>

            <?php if ($headerShowLogout): ?>

                <form
                    action="<?= $escaparHeader($basePath . '/logout') ?>"
                    method="POST"
                >
                    <button
                        type="submit"
                        class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-semibold transition hover:bg-slate-800"
                    >
                        Cerrar sesión
                    </button>
                </form>

            <?php elseif (
                $urlAccionHeader !== '' &&
                $headerActionText !== ''
            ): ?>

                <a
                    href="<?= $escaparHeader($urlAccionHeader) ?>"
                    class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-semibold transition hover:bg-slate-800"
                >
                    <?= $escaparHeader($headerActionText) ?>
                </a>

            <?php endif; ?>

        </div>

    </div>

</header>
