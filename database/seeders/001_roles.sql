INSERT INTO roles (id_rol, nom_rol) VALUES
(1, 'Administrador'),
(2, 'Psicólogo'),
(3, 'Paciente')
ON DUPLICATE KEY UPDATE
    nom_rol = VALUES(nom_rol);