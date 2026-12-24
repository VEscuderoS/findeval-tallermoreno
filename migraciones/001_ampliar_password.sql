-- Ampliar el campo password para almacenar hashes Argon2id
-- Mantener la restriccion de campo obligatorio

ALTER TABLE personal
MODIFY COLUMN password VARCHAR(255) NOT NULL;
