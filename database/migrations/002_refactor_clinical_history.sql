-- =========================================================
-- PsicoActúa
-- Migración 002: reorganización de historias clínicas
-- Compatible con MariaDB 10.4+
--
-- Una historia clínica pertenece a un paciente.
-- Cada detalle identifica al psicólogo responsable.
--
-- Requiere haber aplicado previamente la migración 001.
-- Requiere que las tablas clínicas estén vacías.
-- =========================================================


-- =========================================================
-- 1. HISTORIA CLÍNICA
-- =========================================================

-- Elimina la relación directa entre historia y psicólogo.
ALTER TABLE historia_clinica
    DROP FOREIGN KEY historia_clinica_psicologos_FK;

-- Elimina el índice asociado a la relación anterior.
ALTER TABLE historia_clinica
    DROP INDEX historia_clinica_psicologos_FK;

-- Elimina el campo que asociaba la historia a un profesional.
ALTER TABLE historia_clinica
    DROP COLUMN id_psi;

-- Garantiza una sola historia clínica por paciente.
ALTER TABLE historia_clinica
    ADD CONSTRAINT uq_historia_clinica_paciente
    UNIQUE (id_pac);


-- =========================================================
-- 2. DETALLES DE HISTORIA CLÍNICA
-- =========================================================

-- Identifica al psicólogo responsable de cada atención.
ALTER TABLE historia_detalle
    ADD COLUMN id_psi INT(11) NOT NULL
    COMMENT 'Psicólogo responsable del registro clínico'
    AFTER id_hist;

-- Facilita las consultas por profesional.
ALTER TABLE historia_detalle
    ADD INDEX idx_historia_detalle_psicologo (id_psi);

-- Garantiza que el profesional exista.
ALTER TABLE historia_detalle
    ADD CONSTRAINT fk_historia_detalle_psicologo
    FOREIGN KEY (id_psi)
    REFERENCES psicologos (id_psi);
    