-- =========================================================
-- PsicoActúa
-- Migración 003: vincular registros clínicos con citas
-- Compatible con MariaDB 10.4+
--
-- Cada registro clínico corresponde a una cita específica.
-- El psicólogo responsable se obtiene desde esa cita.
--
-- Requiere que historia_detalle esté vacía.
-- =========================================================

ALTER TABLE historia_detalle
    DROP FOREIGN KEY fk_historia_detalle_psicologo,
    DROP INDEX idx_historia_detalle_psicologo,
    DROP COLUMN id_psi,
    ADD COLUMN id_cita INT(11) NOT NULL
        COMMENT 'Cita que origina la atención clínica'
        AFTER id_hist,
    ADD INDEX idx_historia_detalle_cita (id_cita),
    ADD CONSTRAINT fk_historia_detalle_cita
        FOREIGN KEY (id_cita)
        REFERENCES citas (id_cita);
        