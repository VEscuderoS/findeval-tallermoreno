# Bastionado del servidor - Taller Moreno

## 1. Objetivo

Este directorio recoge las configuraciones de seguridad
implementadas en el servidor web del proyecto Taller Moreno.

Su finalidad es permitir la revisión, reproducción y
mantenimiento de las medidas de seguridad aplicadas.

## 2. Entorno tecnológico

- Ubuntu Server 26.04.
- Apache 2.4.
- PHP 8.5.
- MySQL.
- HTTPS mediante una autoridad certificadora propia.
- Autenticación mediante certificados de cliente (mTLS).

## 3. Estructura de configuraciones

| Archivo | Descripción |
|---|---|
| apache/security.conf.example | Seguridad general de Apache |
| apache/directorios.conf.example | Restricciones de directorios |
| apache/tallermoreno-admin.conf.example | VirtualHost administrativo |
| php/99-tallermoreno.ini | Configuración de seguridad PHP |

## 4. Bastionado de Apache

Se han implementado las siguientes medidas de seguridad.

- Ocultación de la versión mediante ServerTokens Prod.
- Desactivación de ServerSignature.
- Desactivación del listado automático de directorios.
- Desactivación de la ejecución CGI en el panel.
- Desactivación de la configuración serve-cgi-bin.
- Desactivación del módulo status.
- Mantenimiento de mod_autoindex con Indexes deshabilitado.
- Restricción de acceso mediante dirección IP.
- Autenticación mediante certificado de cliente.
- Comprobación del nombre común del certificado.
- Uso exclusivo de TLS 1.2 y TLS 1.3.
- Registros independientes de acceso y errores.

## 5. Cabeceras de seguridad HTTP

| Cabecera | Finalidad |
|---|---|
| Content-Security-Policy | Restricción de recursos y prevención de XSS |
| Strict-Transport-Security | Uso obligatorio de HTTPS durante 24 horas |
| X-Content-Type-Options | Prevención de interpretaciones MIME incorrectas |
| X-Frame-Options | Protección frente a clickjacking |
| Referrer-Policy | Protección de información de navegación |
| Permissions-Policy | Restricción de cámara, micrófono y geolocalización |

## 6. Bastionado de PHP

Se ha creado una configuración personalizada e independiente
del archivo php.ini original.

Ubicación de la configuración:

```
/etc/php/8.5/apache2/conf.d/99-tallermoreno.ini
```

Medidas implementadas:

- Desactivación de la exposición de la versión de PHP.
- Desactivación de la visualización de errores en pantalla.
- Registro interno de errores.
- Desactivación de allow_url_fopen.
- Desactivación de enable_dl.
- Desactivación de PCRE JIT para mantener la compatibilidad
  con MemoryDenyWriteExecute de systemd.
- Gestión de excepciones de conexión a MySQL.
- Mensajes de error genéricos para el usuario.

## 7. Adaptación de las plantillas

Las configuraciones de Apache contienen valores de ejemplo.

| Parámetro | Valor de ejemplo |
|---|---|
| Servidor | 192.0.2.10 |
| Administrador | 192.0.2.20 |
| Dominio | admin.tallermoreno.test |
| CN del cliente | Administrador-Ejemplo |

Antes del despliegue deben adaptarse las direcciones IP,
el dominio, las rutas de los certificados y la identidad
del administrador autorizado.

Las plantillas son fragmentos de referencia que deben
integrarse en la configuración existente del servidor.

## 8. Despliegue

Realizar previamente una copia de seguridad de las
configuraciones originales.

Deshabilitar los componentes innecesarios:

```bash
sudo a2dismod status
sudo a2disconf serve-cgi-bin
```

Instalar la configuración personalizada de PHP desde
la raíz del repositorio:

```bash
sudo install -o root -g root -m 644 \
config/php/99-tallermoreno.ini \
/etc/php/8.5/apache2/conf.d/99-tallermoreno.ini
```

Validar la configuración y reiniciar Apache:

```bash
sudo apache2ctl configtest && sudo systemctl restart apache2
sudo systemctl is-active apache2
```

## 9. Verificación

Comprobar los VirtualHost y los módulos habilitados:

```bash
sudo apache2ctl -S
sudo apache2ctl -M
```

Ejecutar las pruebas automatizadas:

```bash
php tests/test_sesion.php activa
php tests/test_sesion.php inactividad
php tests/test_sesion.php duracion
php -d allow_url_fopen=0 tests/test_imagenes.php
php -d allow_url_fopen=0 tests/test_presupuestos.php
```

Comprobaciones funcionales realizadas:

- Inicio y cierre de sesión.
- Acceso al panel administrativo.
- Caducidad de sesiones.
- Subida de fotografías.
- Visualización y descarga de presupuestos.
- Comprobación de integridad mediante SHA-256.
- Verificación de cabeceras HTTP.
- Revisión de registros de Apache.

## 10. Protección de información sensible

Las credenciales de MySQL, secretos de aplicación,
claves privadas y certificados personales deben
permanecer fuera del repositorio.

Las fotografías, presupuestos reales, registros y copias
de seguridad deben almacenarse fuera del directorio
público del servidor web y del repositorio Git.
