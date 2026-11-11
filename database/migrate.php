
<?php

/*
 * =========================================================
 * PSICOACTÚA - EJECUTOR DE MIGRACIONES
 * =========================================================
 *
 * Comandos disponibles:
 *
 * php database/migrate.php status
 * php database/migrate.php baseline 001_initial_schema.sql
 * php database/migrate.php migrate
 *
 * Compatible con MariaDB 10.4+ y PHP 8.2.
 */

// Seguridad: este archivo solamente se ejecuta desde CLI.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/../core/database.php';

const TABLA_MIGRACIONES = 'schema_migrations';

const BLOQUEO_MIGRACIONES = 'psicoactua_schema_migrations';

/**
 * Estructura original de las nueve tablas.
 *
 * Esta definición corresponde exclusivamente a la migración 001,
 * antes de ejecutar las migraciones 002 y 003.
 */
const ESQUEMA_INICIAL_COLUMNAS = [

    'roles' => [
        'id_rol',
        'nom_rol',
    ],

    'users' => [
        'id_user',
        'id_rol',
        'nom',
        'ape',
        'email',
        'password',
        'tel',
        'estado',
    ],

    'pacientes' => [
        'id_pac',
        'id_user',
        'fecha_nac',
        'genero',
        'direccion',
    ],

    'psicologos' => [
        'id_psi',
        'id_user',
        'especialidad',
        'licencia',
    ],

    'citas' => [
        'id_cita',
        'id_pac',
        'id_psi',
        'fecha',
        'hora',
        'estado',
    ],

    'disponibilidad' => [
        'id_disponibilidad',
        'id_psi',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'estado',
    ],

    'historia_clinica' => [
        'id_hist',
        'id_pac',
        'id_psi',
        'fecha_crea',
    ],

    // IMPORTANTE:
    // En la migración 001 historia_detalle NO tiene id_psi.
    // Esa columna se incorpora temporalmente en la 002.
    // En la 003 se sustituye por id_cita.
    'historia_detalle' => [
        'id_det',
        'id_hist',
        'observaciones',
        'diagnostico',
        'tratamiento',
        'fecha',
    ],

    'pagos' => [
        'id_pago',
        'id_cita',
        'monto',
        'metodo',
        'estado',
    ],
];

/**
 * Claves primarias esperadas en la migración inicial.
 */
const ESQUEMA_INICIAL_CLAVES_PRIMARIAS = [

    'roles' => 'id_rol',
    'users' => 'id_user',
    'pacientes' => 'id_pac',
    'psicologos' => 'id_psi',
    'citas' => 'id_cita',
    'disponibilidad' => 'id_disponibilidad',
    'historia_clinica' => 'id_hist',
    'historia_detalle' => 'id_det',
    'pagos' => 'id_pago',
];

/**
 * Relaciones originales de claves foráneas.
 *
 * No incluye historia_detalle.id_psi porque esa columna
 * no existe en la estructura inicial.
 */
const ESQUEMA_INICIAL_CLAVES_FORANEAS = [

    ['users', 'id_rol', 'roles', 'id_rol'],

    ['pacientes', 'id_user', 'users', 'id_user'],

    ['psicologos', 'id_user', 'users', 'id_user'],

    ['citas', 'id_pac', 'pacientes', 'id_pac'],
    ['citas', 'id_psi', 'psicologos', 'id_psi'],

    ['disponibilidad', 'id_psi', 'psicologos', 'id_psi'],

    ['historia_clinica', 'id_pac', 'pacientes', 'id_pac'],
    ['historia_clinica', 'id_psi', 'psicologos', 'id_psi'],

    ['historia_detalle', 'id_hist', 'historia_clinica', 'id_hist'],

    ['pagos', 'id_cita', 'citas', 'id_cita'],
];


/**
 * =========================================================
 * 1. SEPARACIÓN DE SENTENCIAS SQL
 * =========================================================
 *
 * Separa las sentencias por punto y coma.
 * Respeta cadenas entrecomilladas y comentarios.
 *
 * No procesa DELIMITER ni procedimientos almacenados.
 */
function separarSentenciasSql(string $sql): array
{
    $sentencias = [];
    $actual = '';
    $comillas = null;
    $longitud = strlen($sql);

    for ($i = 0; $i < $longitud; $i++) {

        $caracter = $sql[$i];
        $siguiente = $sql[$i + 1] ?? '';
        $tercero = $sql[$i + 2] ?? "\n";

        // Dentro de una cadena o identificador entrecomillado.
        if ($comillas !== null) {

            $actual .= $caracter;

            // Caracteres escapados.
            if (
                $caracter === '\\' &&
                $comillas !== '`' &&
                $i + 1 < $longitud
            ) {
                $actual .= $sql[++$i];
                continue;
            }

            // Cierre de comillas o comillas duplicadas.
            if ($caracter === $comillas) {

                if ($siguiente === $comillas) {
                    $actual .= $sql[++$i];
                } else {
                    $comillas = null;
                }
            }

            continue;
        }

        // Comentarios de una línea: --
        if (
            $caracter === '-' &&
            $siguiente === '-' &&
            ctype_space($tercero)
        ) {
            while (
                $i < $longitud &&
                $sql[$i] !== "\n"
            ) {
                $i++;
            }

            $actual .= "\n";
            continue;
        }

        // Comentarios de una línea: #
        if ($caracter === '#') {

            while (
                $i < $longitud &&
                $sql[$i] !== "\n"
            ) {
                $i++;
            }

            $actual .= "\n";
            continue;
        }

        // Comentarios de bloque.
        if (
            $caracter === '/' &&
            $siguiente === '*'
        ) {
            $finComentario = strpos(
                $sql,
                '*/',
                $i + 2
            );

            if ($finComentario === false) {
                throw new RuntimeException(
                    'Se encontró un comentario SQL sin cerrar.'
                );
            }

            $actual .= ' ';
            $i = $finComentario + 1;

            continue;
        }

        // Inicio de una cadena o identificador.
        if (
            in_array(
                $caracter,
                ["'", '"', '`'],
                true
            )
        ) {
            $comillas = $caracter;
            $actual .= $caracter;
            continue;
        }

        // Fin de una sentencia.
        if ($caracter === ';') {

            if (trim($actual) !== '') {
                $sentencias[] = trim($actual);
            }

            $actual = '';
            continue;
        }

        $actual .= $caracter;
    }

    if ($comillas !== null) {
        throw new RuntimeException(
            'Se encontró una cadena SQL sin cerrar.'
        );
    }

    if (trim($actual) !== '') {
        $sentencias[] = trim($actual);
    }

    return $sentencias;
}


/**
 * =========================================================
 * 2. TABLA DE CONTROL DE MIGRACIONES
 * =========================================================
 */
function crearTablaMigraciones(PDO $db): void
{
    $sql = "
        CREATE TABLE IF NOT EXISTS schema_migrations (

            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

            migration VARCHAR(255) NOT NULL,

            checksum CHAR(64) NOT NULL,

            applied_at DATETIME NOT NULL
                DEFAULT CURRENT_TIMESTAMP,

            PRIMARY KEY (id),

            UNIQUE KEY uq_schema_migration (migration)

        ) ENGINE=InnoDB
        DEFAULT CHARSET=utf8mb4
        COLLATE=utf8mb4_general_ci
    ";

    $db->exec($sql);
}


/**
 * =========================================================
 * 3. OBTENCIÓN Y VALIDACIÓN DE ARCHIVOS
 * =========================================================
 */
function obtenerMigraciones(): array
{
    $directorio = __DIR__ . '/migrations';

    if (!is_dir($directorio)) {
        throw new RuntimeException(
            'No existe el directorio database/migrations.'
        );
    }

    $archivos = glob($directorio . '/*.sql');

    if ($archivos === false || $archivos === []) {
        throw new RuntimeException(
            'No se encontraron archivos SQL de migración.'
        );
    }

    $migraciones = [];

    foreach ($archivos as $archivo) {

        if (!is_file($archivo)) {
            continue;
        }

        $nombre = basename($archivo);

        if (!preg_match(
            '/^(\d{3,})_[a-z0-9][a-z0-9_-]*\.sql$/i',
            $nombre,
            $coincidencias
        )) {
            throw new RuntimeException(
                "Nombre de migración no válido: {$nombre}. "
                . 'Usa el formato 001_descripcion.sql.'
            );
        }

        $migraciones[] = [
            'numero' => (int) $coincidencias[1],
            'nombre' => $nombre,
            'ruta' => $archivo,
        ];
    }

    // Orden numérico para admitir futuras migraciones 1000, 1001, etc.
    usort(
        $migraciones,
        static function (array $a, array $b): int {
            return $a['numero'] <=> $b['numero'];
        }
    );

    // Comprueba numeración continua y números duplicados.
    $esperado = 1;

    foreach ($migraciones as $migracion) {

        if ($migracion['numero'] !== $esperado) {
            throw new RuntimeException(
                'Secuencia de migraciones incompleta. '
                . 'Se esperaba '
                . sprintf('%03d', $esperado)
                . ' y se encontró '
                . $migracion['nombre']
                . '.'
            );
        }

        $esperado++;
    }

    if (
        $migraciones[0]['nombre'] !==
        '001_initial_schema.sql'
    ) {
        throw new RuntimeException(
            'La primera migración debe ser '
            . '001_initial_schema.sql.'
        );
    }

    return array_column($migraciones, 'ruta');
}


/**
 * Calcula el checksum SHA-256 de una migración.
 */
function obtenerChecksumArchivo(string $ruta): string
{
    $checksum = hash_file('sha256', $ruta);

    if ($checksum === false) {
        throw new RuntimeException(
            'No fue posible calcular el checksum de '
            . basename($ruta)
            . '.'
        );
    }

    return $checksum;
}


/**
 * Obtiene todas las migraciones registradas.
 */
function obtenerMigracionesRegistradas(PDO $db): array
{
    $filas = $db->query("
        SELECT migration, checksum, applied_at
        FROM schema_migrations
        ORDER BY migration ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $registradas = [];

    foreach ($filas as $fila) {
        $registradas[$fila['migration']] = $fila;
    }

    return $registradas;
}


/**
 * =========================================================
 * 4. VALIDACIÓN DEL ESQUEMA INICIAL
 * =========================================================
 *
 * Comprueba que una base existente corresponda a la estructura
 * original de 001_initial_schema.sql.
 *
 * Verifica:
 * - Tablas requeridas.
 * - Columnas exactas en las nueve tablas.
 * - Motor InnoDB.
 * - Claves primarias.
 * - Relaciones foráneas esperadas.
 */
function validarEsquemaInicial(PDO $db): void
{
    // Obtiene las columnas y motores actuales.
    $filas = $db->query("
        SELECT
            c.TABLE_NAME,
            c.COLUMN_NAME,
            t.ENGINE

        FROM information_schema.COLUMNS AS c

        INNER JOIN information_schema.TABLES AS t
            ON t.TABLE_SCHEMA = c.TABLE_SCHEMA
            AND t.TABLE_NAME = c.TABLE_NAME

        WHERE c.TABLE_SCHEMA = DATABASE()
          AND t.TABLE_TYPE = 'BASE TABLE'
    ")->fetchAll(PDO::FETCH_ASSOC);

    $columnasPorTabla = [];
    $motoresPorTabla = [];

    foreach ($filas as $fila) {

        $tabla = $fila['TABLE_NAME'];

        $columnasPorTabla[$tabla][] = $fila['COLUMN_NAME'];

        $motoresPorTabla[$tabla] = $fila['ENGINE'];
    }

    $problemas = [];

    // Verifica cada tabla y sus columnas.
    foreach (
        ESQUEMA_INICIAL_COLUMNAS
        as $tabla => $columnasEsperadas
    ) {

        if (!isset($columnasPorTabla[$tabla])) {
            $problemas[] = "Falta la tabla {$tabla}.";
            continue;
        }

        $columnasActuales = $columnasPorTabla[$tabla];

        sort($columnasActuales);

        $columnasEsperadasOrdenadas = $columnasEsperadas;

        sort($columnasEsperadasOrdenadas);

        $faltantes = array_diff(
            $columnasEsperadasOrdenadas,
            $columnasActuales
        );

        $adicionales = array_diff(
            $columnasActuales,
            $columnasEsperadasOrdenadas
        );

        if ($faltantes !== []) {
            $problemas[] =
                "En {$tabla} faltan columnas: "
                . implode(', ', $faltantes)
                . '.';
        }

        if ($adicionales !== []) {
            $problemas[] =
                "En {$tabla} existen columnas no previstas: "
                . implode(', ', $adicionales)
                . '.';
        }

        if (
            strcasecmp(
                (string) $motoresPorTabla[$tabla],
                'InnoDB'
            ) !== 0
        ) {
            $problemas[] =
                "La tabla {$tabla} no utiliza InnoDB.";
        }
    }

    // Verifica las claves primarias.
    $filasPk = $db->query("
        SELECT
            TABLE_NAME,
            COLUMN_NAME,
            SEQ_IN_INDEX

        FROM information_schema.STATISTICS

        WHERE TABLE_SCHEMA = DATABASE()
          AND INDEX_NAME = 'PRIMARY'

        ORDER BY TABLE_NAME, SEQ_IN_INDEX
    ")->fetchAll(PDO::FETCH_ASSOC);

    $clavesPrimarias = [];

    foreach ($filasPk as $fila) {

        $clavesPrimarias[$fila['TABLE_NAME']][] =
            $fila['COLUMN_NAME'];
    }

    foreach (
        ESQUEMA_INICIAL_CLAVES_PRIMARIAS
        as $tabla => $columnaEsperada
    ) {

        $claveReal = $clavesPrimarias[$tabla] ?? [];

        if ($claveReal !== [$columnaEsperada]) {
            $problemas[] =
                "La clave primaria de {$tabla} debe ser "
                . "{$columnaEsperada}.";
        }
    }

    // Verifica las relaciones foráneas.
    $filasFk = $db->query("
        SELECT
            TABLE_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME

        FROM information_schema.KEY_COLUMN_USAGE

        WHERE TABLE_SCHEMA = DATABASE()
          AND REFERENCED_TABLE_NAME IS NOT NULL
    ")->fetchAll(PDO::FETCH_ASSOC);

    $relacionesReales = [];

    foreach ($filasFk as $fila) {

        $clave = implode('|', [
            $fila['TABLE_NAME'],
            $fila['COLUMN_NAME'],
            $fila['REFERENCED_TABLE_NAME'],
            $fila['REFERENCED_COLUMN_NAME'],
        ]);

        $relacionesReales[$clave] = true;
    }

    foreach (
        ESQUEMA_INICIAL_CLAVES_FORANEAS
        as $relacion
    ) {

        $clave = implode('|', $relacion);

        if (!isset($relacionesReales[$clave])) {

            $problemas[] = sprintf(
                'Falta la relación foránea %s.%s -> %s.%s.',
                $relacion[0],
                $relacion[1],
                $relacion[2],
                $relacion[3]
            );
        }
    }

    if ($problemas !== []) {

        throw new RuntimeException(
            "La base de datos no coincide con el esquema inicial esperado:\n- "
            . implode("\n- ", $problemas)
            . "\nNo registres la línea base hasta revisar la estructura."
        );
    }
}


/**
 * Comprueba que no existan tablas iniciales
 * antes de ejecutar la primera migración.
 */
function validarEsquemaVacio(PDO $db, string $nombre): void
{
    $tablas = $db->query("
        SELECT TABLE_NAME

        FROM information_schema.TABLES

        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_TYPE = 'BASE TABLE'
    ")->fetchAll(PDO::FETCH_COLUMN);

    $tablasIniciales = array_keys(
        ESQUEMA_INICIAL_COLUMNAS
    );

    $existentes = array_intersect(
        $tablasIniciales,
        $tablas
    );

    if ($existentes !== []) {

        throw new RuntimeException(
            'La base ya contiene tablas de PsicoActúa: '
            . implode(', ', $existentes)
            . '. Si la estructura corresponde al esquema original, '
            . 'utiliza baseline antes de ejecutar las migraciones.'
        );
    }
}


/**
 * =========================================================
 * 5. REGISTRO DE LÍNEA BASE
 * =========================================================
 *
 * Permite registrar una estructura inicial existente
 * sin volver a ejecutar 001_initial_schema.sql.
 */
function registrarLineaBase(
    PDO $db,
    array $archivos,
    string $nombre
): void {

    if (
        $archivos === [] ||
        basename($archivos[0]) !== $nombre
    ) {
        throw new InvalidArgumentException(
            'Solo se puede registrar como línea base '
            . '001_initial_schema.sql.'
        );
    }

    $cantidadRegistradas = (int) $db->query(
        'SELECT COUNT(*) FROM schema_migrations'
    )->fetchColumn();

    if ($cantidadRegistradas > 0) {

        throw new RuntimeException(
            'La tabla schema_migrations ya contiene registros. '
            . 'No es necesario registrar otra línea base.'
        );
    }

    // Comprueba la estructura original antes de registrarla.
    validarEsquemaInicial($db);

    $checksum = obtenerChecksumArchivo(
        $archivos[0]
    );

    $stmt = $db->prepare("
        INSERT INTO schema_migrations (
            migration,
            checksum
        ) VALUES (
            :migration,
            :checksum
        )
    ");

    $stmt->execute([
        ':migration' => $nombre,
        ':checksum' => $checksum,
    ]);

    echo "Línea base registrada correctamente: {$nombre}\n";
}


/**
 * =========================================================
 * 6. ESTADO DE MIGRACIONES
 * =========================================================
 */
function mostrarEstado(PDO $db, array $archivos): void
{
    $registradas = obtenerMigracionesRegistradas($db);

    $archivosConocidos = [];
    $hayPendienteAnterior = false;

    echo "\nEstado de migraciones\n";
    echo str_repeat('-', 72) . "\n";

    foreach ($archivos as $archivo) {

        $nombre = basename($archivo);

        $archivosConocidos[$nombre] = true;

        $aplicada = $registradas[$nombre] ?? null;

        if ($aplicada === null) {

            echo "[PENDIENTE] {$nombre}\n";

            $hayPendienteAnterior = true;

            continue;
        }

        $checksumActual = obtenerChecksumArchivo($archivo);

        if (
            !hash_equals(
                $aplicada['checksum'],
                $checksumActual
            )
        ) {

            echo "[MODIFICADA] {$nombre}\n";

            continue;
        }

        if ($hayPendienteAnterior) {

            echo "[FUERA DE ORDEN] {$nombre}\n";

            continue;
        }

        echo "[APLICADA] {$nombre}\n";
    }

    // Detecta migraciones registradas cuyo archivo ya no existe.
    foreach ($registradas as $nombre => $registro) {

        if (!isset($archivosConocidos[$nombre])) {

            echo "[SIN ARCHIVO] {$nombre}\n";
        }
    }

    echo str_repeat('-', 72) . "\n";

    echo 'Total de archivos: ' . count($archivos) . "\n";

    echo 'Total registradas: ' . count($registradas) . "\n\n";
}


/**
 * =========================================================
 * 7. VALIDACIÓN DE CONSISTENCIA
 * =========================================================
 *
 * Detecta:
 * - Migraciones registradas sin archivo.
 * - Migraciones modificadas.
 * - Migraciones aplicadas fuera de orden.
 */
function validarConsistenciaMigraciones(
    PDO $db,
    array $archivos
): array {

    $registradas = obtenerMigracionesRegistradas($db);

    $archivosConocidos = [];

    foreach ($archivos as $archivo) {

        $archivosConocidos[basename($archivo)] = $archivo;
    }

    // Comprueba que cada migración registrada tenga su archivo.
    foreach ($registradas as $nombre => $registro) {

        if (!isset($archivosConocidos[$nombre])) {

            throw new RuntimeException(
                "La migración {$nombre} está registrada en la base, "
                . 'pero su archivo ya no existe. Restáuralo desde Git.'
            );
        }

        $checksumActual = obtenerChecksumArchivo(
            $archivosConocidos[$nombre]
        );

        // Comprueba que el archivo no haya cambiado.
        if (
            !hash_equals(
                $registro['checksum'],
                $checksumActual
            )
        ) {

            throw new RuntimeException(
                "La migración {$nombre} fue modificada después de aplicarse. "
                . 'Restáurala desde su versión original y crea una nueva '
                . 'migración para los cambios posteriores.'
            );
        }
    }

    // Las migraciones aplicadas deben formar una secuencia continua.
    $seEncontroPendiente = false;

    foreach ($archivos as $archivo) {

        $nombre = basename($archivo);

        if (isset($registradas[$nombre])) {

            if ($seEncontroPendiente) {

                throw new RuntimeException(
                    "La migración {$nombre} está aplicada después "
                    . 'de otra migración pendiente. Revisa el historial.'
                );
            }

        } else {

            $seEncontroPendiente = true;
        }
    }

    return $registradas;
}


/**
 * =========================================================
 * 8. EJECUCIÓN DE MIGRACIONES
 * =========================================================
 *
 * Importante:
 * MariaDB puede realizar confirmaciones implícitas durante
 * operaciones DDL. Por eso no se utiliza una transacción
 * global para ejecutar toda una migración.
 */
function ejecutarMigraciones(
    PDO $db,
    array $archivos
): void {

    $registradas = validarConsistenciaMigraciones(
        $db,
        $archivos
    );

    foreach ($archivos as $indice => $archivo) {

        $nombre = basename($archivo);

        // Si ya está aplicada y su checksum coincide, se omite.
        if (isset($registradas[$nombre])) {

            echo "[OMITIDA] {$nombre}\n";

            continue;
        }

        $checksum = obtenerChecksumArchivo($archivo);

        // Impide ejecutar la estructura inicial sobre una base existente.
        if ($indice === 0) {

            validarEsquemaVacio(
                $db,
                $nombre
            );
        }

        $contenido = file_get_contents($archivo);

        if ($contenido === false) {

            throw new RuntimeException(
                "No se pudo leer {$nombre}."
            );
        }

        // Elimina una posible marca BOM UTF-8.
        if (substr($contenido, 0, 3) === "\xEF\xBB\xBF") {

            $contenido = substr($contenido, 3);
        }

        $sentencias = separarSentenciasSql($contenido);

        if ($sentencias === []) {

            throw new RuntimeException(
                "La migración {$nombre} no contiene sentencias SQL."
            );
        }

        echo "[EJECUTANDO] {$nombre}\n";

        try {

            foreach ($sentencias as $sentencia) {

                $db->exec($sentencia);
            }

            // Solo se registra después de completar las sentencias.
            $stmt = $db->prepare("
                INSERT INTO schema_migrations (
                    migration,
                    checksum
                ) VALUES (
                    :migration,
                    :checksum
                )
            ");

            $stmt->execute([
                ':migration' => $nombre,
                ':checksum' => $checksum,
            ]);

            echo "[COMPLETADA] {$nombre}\n";

        } catch (Throwable $exception) {

            throw new RuntimeException(
                "Falló la migración {$nombre}: "
                . $exception->getMessage()
                . '. MariaDB puede haber aplicado parcialmente '
                . 'instrucciones DDL. Inspecciona el esquema antes '
                . 'de volver a ejecutar migrate.',
                0,
                $exception
            );
        }
    }

    echo "\nMigraciones finalizadas.\n";
}


/**
 * =========================================================
 * 9. BLOQUEO DE EJECUCIONES SIMULTÁNEAS
 * =========================================================
 *
 * GET_LOCK evita que dos procesos intenten modificar
 * la estructura de la base de datos simultáneamente.
 */
function adquirirBloqueoMigraciones(PDO $db): void
{
    $stmt = $db->prepare(
        'SELECT GET_LOCK(:nombre, 10)'
    );

    $stmt->execute([
        ':nombre' => BLOQUEO_MIGRACIONES,
    ]);

    if ((int) $stmt->fetchColumn() !== 1) {

        throw new RuntimeException(
            'No fue posible obtener el bloqueo de migraciones. '
            . 'Puede existir otra ejecución en curso.'
        );
    }
}


/**
 * Libera el bloqueo de migraciones.
 */
function liberarBloqueoMigraciones(PDO $db): void
{
    $stmt = $db->prepare(
        'SELECT RELEASE_LOCK(:nombre)'
    );

    $stmt->execute([
        ':nombre' => BLOQUEO_MIGRACIONES,
    ]);

    if ((int) $stmt->fetchColumn() !== 1) {

        throw new RuntimeException(
            'No fue posible confirmar la liberación '
            . 'del bloqueo de migraciones.'
        );
    }
}


/**
 * =========================================================
 * 10. PUNTO DE ENTRADA DEL EJECUTOR
 * =========================================================
 */
$db = null;

$bloqueoAdquirido = false;

$codigoSalida = 0;

try {

    // Inicializa la conexión.
    $database = new Database();

    $db = $database->connection();

    // Asegura la existencia de la tabla de control.
    crearTablaMigraciones($db);

    // Obtiene los archivos y valida su numeración.
    $archivos = obtenerMigraciones();

    // Obtiene el comando solicitado.
    $comando = $argv[1] ?? 'status';

    // Impide ejecuciones simultáneas.
    adquirirBloqueoMigraciones($db);

    $bloqueoAdquirido = true;

    switch ($comando) {

        case 'status':

            mostrarEstado($db, $archivos);

            break;

        case 'baseline':

            $nombre = $argv[2] ?? '';

            registrarLineaBase(
                $db,
                $archivos,
                $nombre
            );

            break;

        case 'migrate':

            ejecutarMigraciones(
                $db,
                $archivos
            );

            break;

        default:

            throw new InvalidArgumentException(
                'Comando no reconocido. '
                . 'Usa: status, baseline 001_initial_schema.sql o migrate.'
            );
    }

} catch (Throwable $exception) {

    fwrite(
        STDERR,
        "\nERROR: "
        . $exception->getMessage()
        . "\n"
    );

    $codigoSalida = 1;

} finally {

    // Libera el bloqueo incluso cuando ocurre un error.
    if (
        $bloqueoAdquirido &&
        $db instanceof PDO
    ) {

        try {

            liberarBloqueoMigraciones($db);

        } catch (Throwable $exception) {

            fwrite(
                STDERR,
                "\nADVERTENCIA: No fue posible liberar el bloqueo: "
                . $exception->getMessage()
                . "\n"
            );

            $codigoSalida = 1;
        }
    }
}

exit($codigoSalida);
