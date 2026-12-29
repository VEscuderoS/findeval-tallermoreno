# Taller Moreno · Pruebas del backend PHP

## Ejecución reproducible

Desde la raíz del repositorio en Linux, con PHP CLI 8.4 o superior compatible con PHPUnit 13, Composer, GD, Fileinfo, DOM, mbstring, XML, XMLWriter, sesiones y proc_open disponibles, ejecutar sin sudo.

```bash
composer install
composer check-platform-reqs
composer test
```

La primera instalación genera composer.lock si todavía no existe. Guardar este archivo junto a composer.json en Git para reproducir las versiones. Excluir vendor/ y .phpunit.cache/. Mantener las pruebas y dependencias de desarrollo fuera del directorio web. Se necesitan los tres scripts test_*.php originales en tests/ y los módulos PHP del directorio app/.

Para separar los resultados y guardar una evidencia local opcional en formato JUnit se pueden utilizar estos comandos.

```bash
vendor/bin/phpunit --testsuite Unitarias --testdox
vendor/bin/phpunit --testsuite Integracion --testdox
vendor/bin/phpunit --log-junit "$HOME/tallermoreno-junit.xml"
```

## Alcance

| Grupo | Casos PHPUnit previstos | Qué comprueba |
|---|---:|---|
| Tarifas | 12 | Cuatro tarifas base y un tipo desconocido. Mano de obra, minutos negativos, redondeo y descuento antes, al alcanzar y después del tercer año. |
| Texto HTML | 5 | Etiquetas y comillas, apóstrofo, nulo, cero y sustitución de UTF-8 incompleto. |
| Sesiones | 3 | Una sesión activa, caducidad por inactividad y duración máxima. El script existente carga app/sesion.php y verifica también la respuesta de cierre. |
| Imágenes | 1 | Agrupa seis comprobaciones del script anterior sobre PNG, extensión, MIME y límites de anchura, altura y resolución. |
| Presupuestos | 1 | Agrupa nueve comprobaciones existentes sobre documento autorizado, ruta, MIME, nombres, extensiones y documento inexistente. |
| CSRF y sesión | 6 | Generación sin sesión, estabilidad y campo oculto, POST válido y rechazo con código 403 ante token ausente, diferente o de tipo incorrecto. |

Se esperan 28 casos PHPUnit, 17 unitarios y 11 de integración. Las 18 comprobaciones anteriores quedan representadas por cinco casos de integración. No se deben sumar de nuevo al total. El recuento es una previsión hasta ejecutar la suite en el proyecto.

Las unitarias llaman a las funciones de la aplicación con entradas y resultados conocidos. Las de integración combinan módulos con sesiones reales de PHP CLI, archivos temporales o el procesamiento de formularios simulado. Se ejecutan en procesos independientes porque algunos módulos terminan mediante exit. Los adaptadores verifican la salida además del código de retorno para detectar terminaciones prematuras. Si cambia el formato o el número de casos de los scripts originales, revisar las expectativas del adaptador.

## Límites

Las pruebas de CSRF simulan POST sin navegador. No comprueban que cada formulario real use el token ni la entrega de cookies a través de HTTPS. La prueba de texto solo cubre la función escapar en contexto HTML. Los casos de imágenes comprueban validaciones, sin demostrar la subida multipart completa o la persistencia en producción. La suite no verifica autenticación contra MySQL, cambios de citas en la base, creación inicial del administrador, Apache, mTLS, SSH, cortafuegos ni aislamiento de redes. Estas comprobaciones requieren evidencias independientes. El número de pruebas superadas no representa un porcentaje de cobertura de código.

## Registro de resultados

Conservar la salida de composer test junto al identificador de git rev-parse --short HEAD, la fecha y las versiones de PHP y PHPUnit. Registrar fallos o advertencias y repetir tras las correcciones. No incluir secretos ni datos reales de clientes.
