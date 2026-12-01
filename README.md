# PSICOACTÚA

**Aplicación web para la gestión de un consultorio psicológico.**

PSICOACTÚA permite gestionar usuarios, pacientes, citas, disponibilidad de psicólogos e historias clínicas mediante una aplicación web desarrollada en PHP nativo y MariaDB.

## Tecnologías

- PHP 8.2
- MariaDB / MySQL
- HTML5, CSS y JavaScript
- Tailwind CSS 3
- Node.js y npm
- Apache
- Git y GitHub

## Requisitos

- XAMPP con Apache, MariaDB y PHP.
- Extensión PDO MySQL habilitada en PHP.
- Node.js y npm.
- Git.
- HeidiSQL o phpMyAdmin.

## 1. Descargar el proyecto

Clonar la rama de integración publicada:

```bash
git clone --branch integration/psicoactua-final --single-branch https://github.com/SebasDev1992/psicoactua.git
```

Ingresar a la carpeta:

```bash
cd psicoactua
```

## 2. Configurar la conexión a la base de datos

Crear el archivo local de configuración:

En PowerShell:

```powershell
Copy-Item config/database.example.php config/database.php
```

Editar `config/database.php` con los datos de conexión de MariaDB:

```php
<?php

return [
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'bd_psico_actua',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

Los valores deben ajustarse según la configuración local de cada computador.

## 3. Crear la base de datos

Iniciar Apache y MySQL desde XAMPP.

Desde HeidiSQL o phpMyAdmin, ejecutar:

```sql
CREATE DATABASE bd_psico_actua
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;
```

## 4. Ejecutar las migraciones

Desde la raíz del proyecto, ejecutar:

```powershell
C:\xampp\php\php.exe database\migrate.php migrate
```

El sistema ejecutará las migraciones numeradas en orden:

1. `001_initial_schema.sql`
2. `002_refactor_clinical_history.sql`
3. `003_link_clinical_record_to_appointment.sql`
4. `004_unique_clinical_record_per_appointment.sql`

Las migraciones crean las nueve tablas iniciales y realizan los ajustes posteriores. El ejecutor también crea y utiliza `schema_migrations` para controlar las migraciones aplicadas.

## 5. Cargar los roles iniciales

Abrir en HeidiSQL el archivo:

`database/seeders/001_roles.sql`

Ejecutar su contenido para cargar los roles:

| Identificador | Rol |
|---|---|
| 1 | Administrador |
| 2 | Psicólogo |
| 3 | Paciente |

Este archivo debe ejecutarse después de las migraciones.

**Importante:** no ejecutar adicionalmente `database/sql/availability.sql` ni `database/sql/citas.sql` durante una instalación limpia. Sus estructuras e índices correspondientes ya están contemplados en la migración inicial.

## 6. Instalar dependencias y compilar estilos

Desde la raíz del proyecto:

```bash
npm install
```

Después compilar Tailwind CSS:

```bash
npm run build
```

Esto genera los estilos necesarios en:

`public/assets/css/app.css`

Para trabajar y observar cambios de estilos durante el desarrollo:

```bash
npm run dev
```

## 7. Configurar Apache

El directorio público del proyecto debe ser:

`psicoactua/public`

Configurar un VirtualHost de Apache:

```apache
<VirtualHost *:80>
    ServerName psicoactua.test
    DocumentRoot "C:/xampp/htdocs/psicoactua/public"

    <Directory "C:/xampp/htdocs/psicoactua/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Verificar que el módulo `mod_rewrite` esté habilitado y que Apache incluya la configuración de VirtualHosts.

Agregar al archivo de Windows:

`C:\Windows\System32\drivers\etc\hosts`

La siguiente entrada:

```text
127.0.0.1 psicoactua.test
```

Reiniciar Apache.

## 8. Acceder a la aplicación

Abrir en el navegador:

http://psicoactua.test

Crear una cuenta mediante el formulario de registro para comenzar las pruebas como paciente.

## Estructura del proyecto

```text
psicoactua/
├── app/
│   ├── controllers/
│   ├── middleware/
│   ├── models/
│   ├── services/
│   └── views/
├── config/
├── core/
├── database/
│   ├── migrations/
│   ├── seeders/
│   ├── sql/
│   └── migrate.php
├── public/
│   ├── assets/
│   ├── index.php
│   └── .htaccess
├── resources/
├── routes/
├── package.json
└── README.md
```

## Consideraciones

- Cada integrante debe configurar su propia conexión local a la base de datos.
- No se incluyen usuarios, contraseñas ni historias clínicas de prueba en el seeder.
- El registro público de esta versión crea cuentas con rol de paciente.
- La creación y aprobación de cuentas profesionales y administrativas está pendiente de desarrollo.
- Los archivos de configuración local y los estilos generados no se versionan en Git.
- Esta versión está preparada para desarrollo y pruebas académicas, no para operar como servicio clínico en producción sin las validaciones y medidas de seguridad correspondientes.

## Repositorio

GitHub:

https://github.com/SebasDev1992/psicoactua

Rama de entrega:

`integration/psicoactua-final`

Proyecto académico de desarrollo de software ADSO – SENA.