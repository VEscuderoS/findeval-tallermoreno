#!/bin/bash

set -euo pipefail

generar_hash() {
    local clave confirmacion

    read -rsp "Nueva contraseña: " clave
    echo >&2
    read -rsp "Repite la contraseña: " confirmacion
    echo >&2

    if [[ "$clave" != "$confirmacion" ]]; then
        echo "Las contraseñas no coinciden" >&2
        return 1
    fi

    if [[ ${#clave} -lt 15 ]]; then
        echo "Se requieren al menos 15 caracteres" >&2
        return 1
    fi

    printf '%s' "$clave" | php -r '
        $clave = stream_get_contents(STDIN);
        $hash = password_hash($clave, PASSWORD_ARGON2ID);
        echo bin2hex($hash);
    '
}

echo "Usuario: Antonio Moreno"
HASH1=$(generar_hash)

echo "Usuario: Sonia Gil"
HASH2=$(generar_hash)

sudo mysql tallermoreno <<SQL
UPDATE personal
SET password = CASE id
    WHEN 1 THEN UNHEX('$HASH1')
    WHEN 2 THEN UNHEX('$HASH2')
END
WHERE id IN (1, 2)
AND LENGTH(password) = 32;

SELECT ROW_COUNT() AS usuarios_actualizados;
SQL
