-- =========================================================
-- PsicoActúa
-- Migración 001: estructura inicial de la base de datos
-- Compatible con MariaDB 10.4+
--
-- Esta migración se utiliza para instalaciones nuevas.
-- No ejecutarla sobre una base que ya tenga estas tablas.
-- =========================================================

SET NAMES utf8mb4;

-- =========================================================
-- 1. ROLES
-- =========================================================

CREATE TABLE roles (
    id_rol INT(11) NOT NULL AUTO_INCREMENT,
    nom_rol VARCHAR(100) DEFAULT NULL,

    PRIMARY KEY (id_rol)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 2. USUARIOS
-- =========================================================

CREATE TABLE users (
    id_user INT(11) NOT NULL AUTO_INCREMENT,
    id_rol INT(11) NOT NULL,
    nom VARCHAR(100) DEFAULT NULL,
    ape VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    password VARCHAR(100) DEFAULT NULL,
    tel VARCHAR(100) DEFAULT NULL,
    estado TINYINT(4) DEFAULT NULL,

    PRIMARY KEY (id_user),
    KEY users_roles_FK (id_rol),

    CONSTRAINT users_roles_FK
        FOREIGN KEY (id_rol)
        REFERENCES roles (id_rol)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 3. PACIENTES
-- =========================================================

CREATE TABLE pacientes (
    id_pac INT(11) NOT NULL AUTO_INCREMENT,
    id_user INT(11) DEFAULT NULL,
    fecha_nac DATE DEFAULT NULL,
    genero VARCHAR(100) DEFAULT NULL,
    direccion VARCHAR(100) DEFAULT NULL,

    PRIMARY KEY (id_pac),
    KEY pacientes_users_FK (id_user),

    CONSTRAINT pacientes_users_FK
        FOREIGN KEY (id_user)
        REFERENCES users (id_user)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 4. PSICÓLOGOS
-- =========================================================

CREATE TABLE psicologos (
    id_psi INT(11) NOT NULL AUTO_INCREMENT,
    id_user INT(11) NOT NULL,
    especialidad VARCHAR(100) DEFAULT NULL,
    licencia VARCHAR(100) DEFAULT NULL,

    PRIMARY KEY (id_psi),
    KEY psicologos_users_FK (id_user),

    CONSTRAINT psicologos_users_FK
        FOREIGN KEY (id_user)
        REFERENCES users (id_user)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 5. CITAS
-- =========================================================

CREATE TABLE citas (
    id_cita INT(11) NOT NULL AUTO_INCREMENT,
    id_pac INT(11) NOT NULL,
    id_psi INT(11) NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',

    PRIMARY KEY (id_cita),

    KEY citas_pacientes_FK (id_pac),
    KEY citas_psicologos_FK (id_psi),
    KEY citas_psicologo_fecha_hora (id_psi, fecha, hora),
    KEY citas_paciente_fecha_hora (id_pac, fecha, hora),

    CONSTRAINT citas_pacientes_FK
        FOREIGN KEY (id_pac)
        REFERENCES pacientes (id_pac),

    CONSTRAINT citas_psicologos_FK
        FOREIGN KEY (id_psi)
        REFERENCES psicologos (id_psi)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci
COMMENT='Agendamiento de citas';


-- =========================================================
-- 6. DISPONIBILIDAD
-- =========================================================

CREATE TABLE disponibilidad (
    id_disponibilidad INT(11) NOT NULL AUTO_INCREMENT,
    id_psi INT(11) NOT NULL,
    dia_semana TINYINT(4) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    estado TINYINT(4) NOT NULL DEFAULT 1,

    PRIMARY KEY (id_disponibilidad),
    KEY disponibilidad_psicologos_FK (id_psi),

    CONSTRAINT disponibilidad_psicologos_FK
        FOREIGN KEY (id_psi)
        REFERENCES psicologos (id_psi)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 7. HISTORIA CLÍNICA (ESTRUCTURA ORIGINAL)
-- =========================================================

CREATE TABLE historia_clinica (
    id_hist INT(11) NOT NULL AUTO_INCREMENT,
    id_pac INT(11) NOT NULL,
    id_psi INT(11) NOT NULL,
    fecha_crea DATETIME DEFAULT NULL,

    PRIMARY KEY (id_hist),

    KEY historia_clinica_pacientes_FK (id_pac),
    KEY historia_clinica_psicologos_FK (id_psi),

    CONSTRAINT historia_clinica_pacientes_FK
        FOREIGN KEY (id_pac)
        REFERENCES pacientes (id_pac),

    CONSTRAINT historia_clinica_psicologos_FK
        FOREIGN KEY (id_psi)
        REFERENCES psicologos (id_psi)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 8. DETALLES DE HISTORIA CLÍNICA
-- =========================================================

CREATE TABLE historia_detalle (
    id_det INT(11) NOT NULL AUTO_INCREMENT,
    id_hist INT(11) NOT NULL,
    observaciones TEXT DEFAULT NULL,
    diagnostico TEXT NOT NULL,
    tratamiento TEXT DEFAULT NULL,
    fecha DATETIME DEFAULT NULL,

    PRIMARY KEY (id_det),
    KEY historia_detalle_historia_clinica_FK (id_hist),

    CONSTRAINT historia_detalle_historia_clinica_FK
        FOREIGN KEY (id_hist)
        REFERENCES historia_clinica (id_hist)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- =========================================================
-- 9. PAGOS
-- =========================================================

CREATE TABLE pagos (
    id_pago INT(11) NOT NULL AUTO_INCREMENT,
    id_cita INT(11) NOT NULL,
    monto DECIMAL(10,0) DEFAULT NULL,
    metodo VARCHAR(100) NOT NULL,
    estado VARCHAR(100) NOT NULL,

    PRIMARY KEY (id_pago),
    KEY pagos_citas_FK (id_cita),

    CONSTRAINT pagos_citas_FK
        FOREIGN KEY (id_cita)
        REFERENCES citas (id_cita)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;
