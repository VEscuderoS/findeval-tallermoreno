# Auditoría de Taller Moreno | Víctor Escudero

**Trabajo individual · Opción A · Revisión del 1 de enero de 2027**

El anexo D actualiza el estado de las comprobaciones anteriores. El anexo E recoge las revisiones comparadas y los resultados de SonarQube.

La aplicación PHP, Apache y MySQL se alojan en una única máquina virtual, `srv-taller`. El alcance comprende la aplicación y su configuración. La comparación se realizó en Windows con dos directorios de trabajo del mismo fork. El anexo E identifica las revisiones exactas y las evidencias de Git.

[Plantilla de clase](https://github.com/andriufit/laboratorio_no_guiado_codigo_seguro#entregable-informemd-plantilla) · [Clasificación OWASP Top 10 de 2025](https://owasp.org/Top10/2025/)

## 0. Resumen ejecutivo

- Se documentan cinco hallazgos de seguridad y dos incidencias funcionales. El anexo B recoge los demás cambios del fork.
- La severidad máxima propuesta es alta. Cuatro fichas tienen prioridad alta, una de ellas condicionada a confirmar el impacto de H-05.
- Los cambios de desarrollo incluyen la migración a Argon2id, la separación de secretos y el control centralizado de sesión.
- PHPUnit completó 28 pruebas con 93 aserciones. Composer no comunicó avisos conocidos en las dependencias examinadas.
- SonarQube registró cuatro avisos de seguridad en el original y cero en la versión bastionada. El total pasó de 11 incidencias distintas a una de accesibilidad en el listado de citas. El anexo E recoge su ubicación y la correspondencia con los cambios de Git.

## 1. Matriz de herramientas clásicas frente a IA

| Hallazgo | Manual | Composer audit | Snyk test | Snyk Code | SonarQube | ZAP | IA |
|---|---|---|---|---|---|---|---|
| H-01 · MD5 | SQL y esquema | N/A | S/D | S/D | Hash débil en `login.php`, L13 | S/D | S/D |
| H-02 · Acceso MySQL | Configuración y permisos | N/A | S/D | S/D | Sin aviso directo | S/D | S/D |
| H-04 · Claves iniciales | SQL y CLI | N/A | S/D | S/D | Sin aviso directo | S/D | S/D |
| H-05 · Control de sesión | Historial y pruebas parciales | N/A | S/D | S/D | Sin aviso directo sobre acceso a páginas | S/D | S/D |
| H-03 · Secreto | Configuración y Git | N/A | S/D | S/D | Sin aviso directo | S/D | S/D |
| Identificador de sesión | Pendiente de cotejo | N/A | S/D | S/D | `login.php`, L6 | S/D | S/D |
| Consultas SQL del panel | Cambio `4520a5a` | N/A | S/D | S/D | `panel.php`, L15 y L22 | S/D | S/D |

**S/D** indica que falta una salida atribuible a la herramienta. **N/A** indica que el control queda fuera del análisis de dependencias. La columna manual identifica el material revisado. «Sin aviso directo» se refiere a las 11 incidencias visibles en el listado original. La ausencia de una alerta no descarta un hallazgo manual.

Se utilizó `composer audit` en lugar de `npm audit` por tratarse de una aplicación PHP. La IA ayudó a organizar evidencias y redactar este informe. No consta una lista independiente de detecciones de IA que permita medir su aportación.

## 2. Hallazgos por severidad

La valoración considera el impacto potencial de la versión inicial. En este trabajo individual no consta una segunda persona que haya confirmado las fichas. Se distingue entre la evidencia disponible, el posible impacto y la validación del cambio. Las contraseñas y secretos se omiten.

### H-01 · Contraseñas almacenadas con MD5 — Alta — OWASP A04:2025

- **Ubicación** — `setup.sql`, tabla `personal` y autenticación en `admin/login.php`.
- **Severidad propuesta** — Alta.
- **Flujo de fuente a sumidero o condición lógica** — Contraseña inicial → cálculo MD5 en `setup.sql` → campo de contraseña de `personal` → autenticación.
- **Visto por** — Revisión documental de SQL y esquema de MySQL. **Confirmación independiente** pendiente.
- **Evidencia** — En el SQL inicial, la línea 10 reservaba 64 caracteres y las líneas 32 y 33 utilizaban MD5.
- **Explotación potencial** — La exposición de la tabla facilitaría la recuperación de contraseñas débiles y la suplantación de usuarios. No consta una entrada y respuesta que demuestren explotación previa.
- **Corrección** — `14b6a6a` migró la autenticación a Argon2id y consultas preparadas. `71ae41b` adaptó el esquema de instalación. Se amplió el campo a 255 caracteres para almacenar el formato completo.
- **Trazabilidad** — El 30 de diciembre de 2026 se revisó la salida de `git show --stat`. El commit `14b6a6a` afecta al acceso y a los dos archivos de migración. El commit `71ae41b` incluye el alta por consola y el esquema de instalación.
- **Verificación del código** — En la copia de trabajo de `srv-taller`, el alta selecciona explícitamente Argon2id. El acceso comprueba la contraseña recibida frente al hash almacenado. Estos son los fragmentos observados en la terminal.

```php
// scripts/crear_admin.php, línea 119
$hash = password_hash($clave, PASSWORD_ARGON2ID);

// admin/login.php, línea 43
if ($fila && password_verify($password, $fila['password'])) {
```

- **Entorno y datos** — `password_algos()` incluyó `argon2id` en PHP CLI. En la comprobación anterior de MySQL se observó el campo `VARCHAR(255) NOT NULL` y el prefijo Argon2id en las dos cuentas revisadas. El acceso correcto quedó registrado.
- **Despliegue verificado el 31 de diciembre** — En `srv-taller`, `sudo diff -qs admin/login.php /var/www/tallermoreno/admin/login.php` indicó que los dos archivos eran idénticos. Esto confirma la coincidencia del archivo de acceso desplegado con la copia de trabajo en ese momento. La comparación solo abarcó ese archivo. La rotación de claves iniciales se evalúa en H-04.

### H-02 · Credenciales de MySQL incluidas en el repositorio — Alta — OWASP A07:2025

- **Ubicación** — `config.php` y `db.php` originales, hoy bajo `app/`.
- **Severidad propuesta** — Alta.
- **Flujo de fuente a sumidero o condición lógica** — Configuración versionada en `config.php` → conexión de `db.php` → permisos de la cuenta MySQL.
- **Visto por** — Revisión documental de configuración y permisos. **Confirmación independiente** pendiente.
- **Evidencia** — La versión inicial contenía parámetros de acceso en el código. El cambio `56d650e` documenta su extracción.
- **Explotación potencial** — Quien tuviera acceso a esos valores y conectividad con MySQL podría operar con los permisos de la aplicación. No consta una entrada y respuesta que demuestren explotación previa.
- **Corrección** — `56d650e` trasladó la configuración a `/etc/tallermoreno/credenciales.json`. La aplicación la consume desde `app/config.php` y `app/db.php`.
- **Referencia del parche** — `/etc/tallermoreno/credenciales.json` con modo `0640`. Falta adjuntar el fragmento exacto del diff anonimizado.
- **Verificación del 31 de diciembre** — `git show --stat 56d650e` documenta el cambio en `config.php` para H-02 y H-03. En `srv-taller`, el directorio `/etc/tallermoreno` tenía propietario y grupo `root:www-data` y modo `0750`. El archivo `credenciales.json` tenía el mismo propietario y grupo y modo `0640`. Al ejecutar `test -r` y `test -w` como `www-data`, la lectura resultó permitida y la escritura denegada. La comprobación preservó la confidencialidad de los valores. Falta acreditar que la contraseña anterior se invalidó.
- **Cronología** — MySQL registró `2026-12-22 09:49:11` en `password_last_changed` para `tallermoreno@127.0.0.1`. La consulta no indicaba la zona horaria. El archivo externo se creó y modificó el 22 de diciembre a las 11:31:39 UTC. La fecha de modificación corresponde al archivo completo. Estos datos no permiten afirmar que la contraseña actual difiera de la publicada inicialmente.
- **Comparación del 31 de diciembre de 2026** — En `srv-taller` se leyó el valor no vacío de `DB_PASS` desde el JSON externo con permisos de `www-data`. La búsqueda local de ese valor en el texto de `c8d8762:config.php` devolvió «SIN COINCIDENCIA LITERAL». No se mostró la contraseña. La prueba se limita a ese archivo y revisión. No demuestra que MySQL haya invalidado la clave anterior.

### H-04 · Credenciales iniciales conocidas — Alta — OWASP A07:2025

- **Ubicación** — `setup.sql` y `scripts/crear_admin.php`.
- **Severidad propuesta** — Alta.
- **Flujo de fuente a sumidero o condición lógica** — Datos iniciales de `setup.sql` → creación de dos cuentas con contraseñas conocidas → inicio de sesión.
- **Visto por** — Revisión documental de SQL y salida de la consola. **Confirmación independiente** pendiente.
- **Evidencia** — Las líneas 29 a 33 de la versión original incluían datos de acceso legibles junto a las altas de usuarios.
- **Explotación potencial** — Una instalación que conservara esas claves permitiría acceder a quien las conociera y pudiera alcanzar el panel. No consta una entrada y respuesta que demuestren explotación previa.
- **Corrección** — `71ae41b` eliminó las credenciales predeterminadas e incorporó `scripts/crear_admin.php` para el alta inicial por consola.
- **Trazabilidad del parche** — El resumen del commit `71ae41b` muestra cambios en `setup.sql` y la incorporación de `scripts/crear_admin.php` con 147 líneas. La línea 119 del script se reproduce en H-01.
- **Revisión del SQL del 31 de diciembre de 2026** — En la copia de trabajo, la búsqueda por líneas de instrucciones directas `INSERT INTO personal` en `setup.sql` devolvió 0 coincidencias. Esta comprobación se limita al patrón buscado. Falta confirmar el estado inicial de la tabla al instalar el esquema en una base de pruebas vacía.
- **Sintaxis y ubicación** — `php -l scripts/crear_admin.php` validó la sintaxis de la copia del repositorio. La copia desplegada se encuentra en `/opt/tallermoreno/scripts/crear_admin.php`, fuera del directorio publicado por Apache. Tiene propietario y grupo `root:www-data` y permisos `0640`. El 31 de diciembre de 2026, `diff -qs` confirmó que las dos copias de 5.779 bytes eran idénticas.
- **Cambio de contraseñas** — El 31 de diciembre de 2026 el responsable de la práctica confirmó que cambió las contraseñas de las cuentas predeterminadas de la aplicación. Esta confirmación es independiente de la migración a Argon2id. No consta una prueba documentada del rechazo de las claves anteriores. La confirmación no abarca la cuenta de servicio de MySQL ni el secreto de aplicación.
- **Verificación parcial del alta** — Se ejecutó el modo `--comprobar`. El alta real requiere permiso de inserción en `personal`. La cuenta web solo dispone de lectura en esa tabla. El ensayo posterior con una identidad separada figura en D.3.
- **Reescaneo y repetición** — Sin comparativa equivalente antes y después. El modo de comprobación no crea usuarios.

### H-05 · Control de sesión disperso en páginas privadas — Alta condicionada — OWASP A01:2025

- **Ubicación** — `admin/panel.php`, `admin/subir.php`, `admin/presupuesto.php`, `app/auth.php` y `app/sesion.php`.
- **Severidad propuesta** — Alta si se confirma acceso sin sesión a datos o acciones privadas.
- **Flujo de fuente a sumidero o condición lógica** — Solicitud al panel, subida o presupuestos → comprobación de sesión → acceso a la operación protegida.
- **Visto por** — Revisión documental de cambios en Git y resultados de PHPUnit. **Confirmación independiente** pendiente.
- **Evidencia** — El cambio `f43da9a` vincula H-05 con la centralización de los controles. No se dispone de una captura previa que demuestre acceso indebido.
- **Explotación potencial** — Una página que omitiera el control podría servir información o aceptar operaciones sin una sesión válida. No consta una entrada y respuesta que demuestren explotación previa.
- **Corrección** — `f43da9a` centralizó el control y `aa3d365` añadió caducidad por inactividad, duración máxima y protección de cookies.
- **Trazabilidad** — El resumen de `f43da9a` vincula las tres páginas privadas con `app/auth.php`. El de `aa3d365` incluye el inicio y cierre de sesión, `app/auth.php`, `app/sesion.php` y `tests/test_sesion.php`.
- **Despliegue** — El 31 de diciembre de 2026, `diff -qs` confirmó que `app/auth.php` y `app/sesion.php` eran idénticos a sus respectivas copias en `/var/www/tallermoreno/app/`.
- **Prueba de regresión** — En `srv-taller` se ejecutó `vendor/bin/phpunit --filter Caducidad --testdox` con PHP 8.5.4 y PHPUnit 13.5.7. Pasaron 3 de 3 casos con 21 aserciones en 0,091 segundos. Son un subconjunto de las 28 pruebas del anexo C.

| Caso | Resultado comprobado por PHPUnit |
|---|---|
| Actividad reciente | La sesión sigue activa |
| 901 segundos sin actividad (15 minutos y 1 segundo) | La sesión caduca por inactividad |
| 28.801 segundos de duración total (8 horas y 1 segundo) | La sesión caduca por duración máxima |

**Prueba funcional en el navegador** — El 31 de diciembre de 2026 el responsable de la práctica confirmó que pudo entrar en el panel, cerrar la sesión y volver al formulario de acceso. Al actualizar la página, el navegador siguió mostrando el formulario. La evidencia disponible es su confirmación manual. No se han aportado los códigos HTTP de esta prueba.

**Cierre entre pestañas** — El 31 de diciembre de 2026 el responsable abrió el panel en dos pestañas del mismo navegador. Tras cerrar la sesión en la primera, actualizó la segunda con F5 y obtuvo el formulario de acceso. El panel dejó de mostrarse al recargarlo. La prueba se limita a ese navegador y al panel. Quedan pendientes las comprobaciones independientes de subida y presupuestos tras el cierre, así como la comparación HTTP antes y después.

### H-03 · Secreto de aplicación versionado — Media provisional — OWASP A04:2025

- **Ubicación** — `config.php` original y `app/config.php` actual.
- **Severidad propuesta** — Media provisional, pendiente de identificar qué operaciones dependen del secreto.
- **Flujo de fuente a sumidero o condición lógica** — Secreto en la configuración original → carga de la configuración → consumidores del secreto pendientes de documentar.
- **Visto por** — Revisión documental de configuración y cambios en Git. **Confirmación independiente** pendiente.
- **Evidencia** — El commit `56d650e` recoge la extracción del secreto. La configuración externa contiene el campo `APP_SECRET`.
- **Explotación potencial** — Una copia del repositorio podía revelar el valor. No se ha demostrado que ese valor permita suplantar sesiones ni alterar datos. No consta una entrada y respuesta que demuestren explotación previa.
- **Corrección** — `56d650e` separó el secreto del código para poder gestionarlo de forma independiente.
- **Referencia del parche** — `APP_SECRET` en el archivo externo. Falta adjuntar el fragmento exacto del diff anonimizado.
- **Verificación parcial** — El secreto comparte el archivo externo de H-02. El 31 de diciembre se comprobó que la identidad web podía leerlo y carecía de permiso de escritura. En la copia de trabajo, la búsqueda literal de `APP_SECRET` en `app/`, `admin/` y `scripts/` solo devolvió `app/config.php`. Queda pendiente comprobar si el valor se utiliza indirectamente y si se sustituyó el secreto histórico.
- **Comparación del 31 de diciembre de 2026** — La misma comprobación local devolvió «SIN COINCIDENCIA LITERAL» para el valor no vacío de `APP_SECRET`. El valor actual no aparece escrito literalmente en `c8d8762:config.php`. La prueba no evalúa expresiones PHP ni otras representaciones del secreto y no acredita cuándo se generó o sustituyó.

## 3. Diferencias entre herramientas clásicas e IA

| Grupo | Resultado que se puede justificar |
|---|---|
| Exclusivos de la IA | Indeterminado. Falta la salida inicial de IA sobre la misma revisión |
| Exclusivos de las herramientas clásicas | Indeterminado. Falta una comparación por identificador y versión |
| Coincidencias | Pendientes de cotejo. El informe redactado con IA parte de evidencias ya conocidas |

Por ejemplo, el resultado de Composer trata de paquetes instalados. H-01 se documentó mediante el esquema y los datos iniciales. Ambos resultados son compatibles.

## 4. Falsos positivos de la IA

No hay alertas de IA descartadas con evidencia suficiente. H-05 permanece pendiente de validar porque centralizar la sesión no demuestra por sí mismo que la versión anterior permitiera un acceso indebido. Se mantiene separado de F-01, que afectaba a usuarios autenticados.

## 5. Conclusiones y controles recomendados

| Momento | Decisión para Taller Moreno | Evidencia que debe conservarse |
|---|---|---|
| Desarrollo | Revisar cambios de autenticación y archivos, ejecutar PHPUnit y excluir secretos | Diff anonimizado y resultados asociados al commit |
| Antes de integrar | Auditar dependencias con Composer y revisar los avisos de análisis estático PHP con Snyk Code o SonarQube | Versiones, alertas y justificación de las descartadas |
| Entorno de pruebas | Separar controles de Apache, sesiones PHP y permisos MySQL. Incorporar resultados de ZAP cuando estén disponibles | Evidencias comparables del comportamiento anterior y posterior |
| Antes del despliegue | Verificar la rotación de secretos y separar el alta inicial de la cuenta web | Acta sin claves y referencia de la versión desplegada |
| Mantenimiento | Revisar dependencias y repetir las pruebas tras cada cambio relevante | Historial de revisiones y regresiones |

La prioridad para el taller es demostrar que las claves anteriores dejaron de ser válidas y que las páginas privadas exigen sesión. La revisión asistida por IA debe limitarse a material sin secretos ni datos de clientes y contrastarse con el código.

## Anexo A. Incidencias funcionales

| ID | Problema y efecto | Cambio y motivo | Evidencia posterior |
|---|---|---|---|
| F-01 | El panel podía devolver al usuario al acceso tras autenticarse | `5da4033` inicializa la sesión antes de consultarla en el panel | POST de acceso con 302 seguido de GET del panel con 200 |
| F-02 | Las páginas privadas mantenían comprobaciones de sesión separadas | `f43da9a` unifica el criterio para evitar comportamientos distintos | Tras cerrar sesión, el panel volvió al formulario al recargar la segunda pestaña. Subida y presupuestos redirigieron al login sin sesión (evidencia 19) |

## Anexo B. Otros cambios del fork

Las referencias siguientes describen la finalidad de cada cambio según Git. La última columna delimita lo comprobado y lo pendiente.

| Commit | Qué se cambió y por qué | Evidencia o límite |
|---|---|---|
| `7501130` | Se separaron el panel, la lógica interna y el almacenamiento para limitar los archivos publicados | Apache apunta a `/var/www/tallermoreno/admin` |
| `4520a5a` | Se parametrizaron las consultas del panel y se validaron entradas para separar datos y SQL | Se observaron cambios de estado y observaciones de citas. Falta verificación específica del control SQL |
| `606d68b` | Se centralizó el escape HTML para mostrar texto como datos | Cinco casos de TextoHtml superados. No cubren todos los contextos de salida |
| `268fd72` | Se incorporó validación CSRF y cierre por POST para proteger cambios de estado | Seis casos CSRF superados en CLI. El POST vacío al login devolvió HTTP 403 (evidencia 19) |
| `1502da5` | Se reforzó la subida con validación MIME, GD, nombres aleatorios y permisos restrictivos | Pruebas de imágenes superadas. El POST con 200 por sí solo no acredita persistencia |
| `a69e6b5` | Se limitaron las rutas y documentos válidos al servir presupuestos | Pruebas de archivos superadas y respuestas 200 en consulta y descarga autorizadas |
| `4f85d65` | Se externalizaron estilos para admitir CSP y se limitaron detalles de errores MySQL | Pendiente contrastar cabeceras y respuesta de error en el despliegue |
| `7d8c960` | Se incorporaron plantillas Apache/PHP y exclusiones de Git para reproducir la configuración | Se observó el virtual host administrativo. Falta cotejar todas las plantillas con la configuración activa |
| `675ed10` | Se actualizó la interfaz de acceso, citas y subida con CSS externo y WebP | Cambio visual sin atribuirle una mejora de seguridad |
| `71ae41b` | Se retiró `info.php` para evitar divulgar información del entorno | El archivo ya no figura en el árbol revisado. GET /info.php devolvió 404 (evidencia 19) |
| `f87d0df` | Se incorporaron PHPUnit, configuración, dependencias fijadas y documentación para repetir las pruebas | 28 pruebas y 93 aserciones satisfactorias |

## Anexo C. Evidencias y reproducción

El virtual host observado para `admin.tallermoreno.test` utiliza `192.168.30.20:443`, exige certificado de cliente y restringe el origen a `192.168.30.1`. MySQL escucha en `127.0.0.1:3306`. Estas medidas limitan la exposición. Conviene verificar los controles PHP desde un cliente que ya cumpla los requisitos de Apache.

### Pruebas en desarrollo

Desde la raíz de una copia de desarrollo con las dependencias instaladas, ejecutar lo siguiente.

```bash
git log -1 --oneline
composer check-platform-reqs
vendor/bin/phpunit --testdox
composer audit
```

| Grupo | Pruebas | Aserciones |
|---|---:|---:|
| Unitarias de tarifas y texto HTML | 17 | 17 |
| Integración de sesiones, archivos y CSRF | 11 | 76 |
| **Total** | **28** | **93** |

Las dos ejecuciones en `srv-taller` usaron PHP 8.5.4 y PHPUnit 13.5.7. La segunda generó los informes TestDox y JUnit que se copiaron a Windows.

| Ejecución | Pruebas superadas | Aserciones | Duración | Memoria |
|---|---:|---:|---:|---:|
| Conjunta inicial | 28/28 | 93 | 0,889 s | 22 MB |
| Con exportación de resultados | 28/28 | 93 | 1,014 s | 22 MB |

El 100 % de la salida indica que se ejecutaron los 28 casos. No se midió el porcentaje de código cubierto. La suite no reproduce el recorrido completo por navegador, Apache y MySQL. Los recuentos se tomaron de la salida de PHPUnit. El listado de Windows acredita la presencia y tamaño de los informes.

`composer audit` no comunicó avisos conocidos en las dependencias revisadas. Durante la instalación apareció una advertencia separada sobre la propia herramienta Composer. Queda pendiente comprobar las actualizaciones disponibles para el paquete de Ubuntu.

## Anexo D. Verificación de las correcciones y límites de la auditoría

**Revisión del 1 de enero de 2027.** Este anexo actualiza el estado de las comprobaciones descritas en los apartados anteriores. Se contrastó el original `c8d8762` con la revisión `f87d0df` y con los archivos instalados en `srv-taller`. La prueba de primera alta se realizó por separado en Docker.

### D.1. Correspondencia con el despliegue

Los 14 archivos PHP de `admin/` y `app/` y el script `scripts/crear_admin.php` instalados coinciden con los de `f87d0df`. El archivo `99-tallermoreno.ini` contiene tres líneas vacías adicionales al final. Las siete directivas comparadas conservan los mismos valores. La evidencia `16-verificacion-despliegue-servidor.png` delimita el alcance de esta comparación.

### D.2. Resultados por hallazgo

| Hallazgo y referencia original | Comprobación y resultado | Alcance de la evidencia |
|---|---|---|
| H-01 · MD5 en `login.php`, línea 13, y `setup.sql`, líneas 32 y 33 | Las dos cuentas de personal presentan el prefijo Argon2id. La columna admite 255 caracteres y exige un valor. El acceso corregido usa `password_verify()`. | `09-verificacion-contrasenas-argon2id.png` acredita el formato almacenado. La prueba de alta del apartado D.3 verifica además el formato de una cuenta nueva. |
| H-02 · Contraseña de MySQL en `config.php`, línea 5 | La aplicación lee la configuración fuera del directorio publicado. El valor instalado de `DB_PASS` difiere del original. MySQL registra el último cambio de la clave de servicio el 22 de diciembre de 2026 a las 09:49:11. | Evidencias 06, 07 y 16. La cuenta web puede leer el archivo de credenciales y carece de permiso de escritura sobre él. |
| H-03 · Secreto en `config.php`, línea 7 | El valor instalado de `APP_SECRET` difiere del original. La comparación se realizó sin mostrar ninguno de los dos valores. | La evidencia 16 acredita la sustitución en el despliegue revisado. Se mantiene la severidad provisional porque no se ha demostrado el impacto de su uso. |
| H-04 · Cuentas iniciales en `setup.sql`, líneas 31 a 33 | El responsable confirmó que cambió ambas contraseñas durante la migración. El esquema corregido ya no carga cuentas predeterminadas. | El cambio de claves se documenta por confirmación del responsable. El formato Argon2id por sí solo no demuestra ese cambio. La prueba de instalación limpia se detalla en D.3. |
| H-05 · Control de sesión en `panel.php`, línea 6, `subir.php`, línea 5, y `presupuesto.php`, líneas 1 a 6 | Las páginas privadas de la revisión corregida cargan `app/auth.php`. El registro de Apache confirma la redirección al volver a solicitar el panel tras salir. | Se conserva la valoración condicionada. La evidencia 19 acredita las tres redirecciones en la revisión final. Falta contraste histórico equivalente. |

### D.3. Alta inicial en una instalación limpia

El 1 de enero se ejecutó `Prueba-Alta-Taller.ps1` con PHP 8.5.14 y MySQL 8.4.13 en una red interna de Docker sin puertos publicados. La identidad temporal disponía de SELECT e INSERT sobre `tallermoreno.personal`. La cuenta web de la VM conservó sus permisos.

| Paso | Resultado esperado | Resultado observado |
|---|---|---|
| Consultar la tabla vacía | Alta disponible | Cero cuentas y alta pendiente |
| Crear la primera cuenta de prueba | Una cuenta con hash Argon2id | Una fila y formato Argon2id confirmado |
| Repetir `--crear` | Bloqueo sin insertar otra fila | Mensaje «Ya existe personal», código de salida 1 y una única cuenta al finalizar |

La prueba terminó con «PRUEBA SUPERADA». Se retiraron el contenedor de la base de datos, la red, el volumen y la imagen temporal de prueba. La huella SHA-256 del script registrada en `18-alta-inicial-tmprueba2ca190d6bad4.txt` coincide con la de la copia local del repositorio. La captura `18-alta-inicial-docker.webp` recoge el resultado de esa misma ejecución.

### D.4. Controles de acceso

- **Certificado de cliente, 31 de diciembre.** Desde gestión, el certificado autorizado permitió llegar al formulario. Al cancelar la selección, Chrome mostró `ERR_BAD_SSL_CLIENT_AUTH_CERT`. Esta comprobación corresponde al acceso previo a la autenticación de la aplicación.
- **Cierre de sesión, 1 de enero.** El panel respondió con HTTP 200 durante la sesión. Tras el POST a `salir.php` con respuesta 303, una nueva petición a `panel.php` recibió 302 y el navegador cargó `login.php` con 200. Las evidencias 10 a 12 documentan la secuencia. El registro del 24 de diciembre también muestra redirecciones de subida y presupuestos en una versión anterior.
- **Filtrado de red, 1 de enero.** Desde la red doméstica el servidor respondió al ping, pero fallaron ambas conexiones TCP. UFW registró los bloqueos en `ens33` para los puertos 22 y 443. Las evidencias 14 y 15 corresponden al mismo origen y destino IPv4.

### D.5. Pruebas complementarias del 1 de enero

Con certificado de cliente y sin sesión de aplicación, el formulario respondió con 200. Las peticiones GET al panel, subida y presupuestos devolvieron 302 hacia login.php. El POST vacío a login.php devolvió 403. En el código, la comprobación CSRF precede al tratamiento de las credenciales. GET /salir.php devolvió 405, GET /img/ devolvió 403 y GET /info.php devolvió 404.

La salida de Windows (ZIP, evidencias/despues/19-cierre-20270101-213826.txt) conserva el fallo SSH 255. La captura de Ubuntu (ZIP, evidencias/despues/20-apache-docker-ubuntu.png) documenta la comprobación manual posterior. Apache indicó Syntax OK. Desde la VM no se completó la conexión al puerto 9000 de Windows durante el ensayo. La publicación local de Docker impide aislar el efecto del firewall con esta prueba.

### D.6. Límites del cierre

La prueba HTTP de CSRF se limita al formulario de acceso. La comparación de secretos acredita valores distintos en el servidor revisado, sin extender esa conclusión a otros entornos. Estos límites se mantienen separados de los controles verificados.

## Anexo E. Versiones y alcance de los cambios

El 29 de diciembre de 2026 se registraron dos revisiones mediante `git worktree`. Los identificadores permiten reproducir la comparación aunque las ramas avancen.

| Versión | Rama | Commit | Directorio de trabajo en Windows |
|---|---|---|---|
| Original | `main` | `c8d8762` | `TallerMoreno-Original` |
| Con las correcciones | `desarrollo` | `f87d0df` | `findeval-tallermoreno` |

Git mostró que el directorio original estaba limpio y sincronizado con `origin/main`. La revisión de desarrollo coincidía con `origin/desarrollo`. El comando `git diff --stat c8d8762 f87d0df` contabilizó **47 archivos con cambios, 4.370 inserciones y 175 eliminaciones**.

De las inserciones, 1.877 (43,0 %) corresponden a `composer.lock`, que registra las versiones de las dependencias. Las 2.493 restantes incluyen código, estilos, configuración, documentación y pruebas. Git también registró el traslado de `tarifas.php` a `app/tarifas.php` sin cambios de contenido. Estas cifras describen el volumen de trabajo y por sí solas no acreditan la eficacia de las correcciones.

### Cambios en archivos PHP

El 30 de diciembre de 2026 se limitó la comparación a los archivos PHP mediante `git diff --stat c8d8762 f87d0df -- "*.php"`. El resumen de Git registró 30 archivos con cambios, 1.744 inserciones y 169 eliminaciones.

| Grupo de archivos | Inserciones | Eliminaciones |
|---|---:|---:|
| Panel administrativo en `admin/` | 584 | 0 |
| Lógica interna en `app/` | 537 | 0 |
| Alta inicial en `scripts/crear_admin.php` | 147 | 0 |
| Pruebas y utilidades en `tests/` | 476 | 0 |
| Archivos retirados de la raíz | 0 | 169 |
| **Total PHP** | **1.744** | **169** |

El panel y la lógica interna suman 1.121 inserciones. Las pruebas representan el 27,3 % de las inserciones PHP. El aumento neto es de 1.575 líneas. Al reorganizar el proyecto, Git contabilizó algunas páginas como eliminaciones en la raíz y altas en otra carpeta. Estas cifras miden diferencias entre revisiones, no la cantidad de funcionalidad nueva ni la cobertura de pruebas.

### Evidencias guardadas en Windows

| Archivo en `C:\Auditoria-TallerMoreno\evidencias` | Qué permite comprobar |
|---|---|
| `versiones-auditadas.txt` | Directorio, rama y commit de cada copia |
| `historial-cambios.txt` | Secuencia de commits de desarrollo respecto a la referencia original |
| `resumen-cambios.txt` | Diferencias por archivo y totales de Git |
| `comparativa-php.txt` | Desglose de los cambios en archivos PHP entre las dos revisiones |
| `configuracion/sonarqube-estado.json` | Estado y versión del servidor (110 bytes) |
| `configuracion/sonarscanner-version.txt` | Versión del cliente (273 bytes) |
| `phpunit/resultados-phpunit.txt` | Listado TestDox de los casos ejecutados (1.401 bytes) |
| `phpunit/resultados-phpunit.xml` | Resultados en formato JUnit (9.199 bytes) |

### Comparación de SonarQube del 31 de diciembre de 2026

Se compararon los resultados iniciales tras corregir la carpeta de origen de los dos proyectos privados en la vista **Projects → Overall Status** de la instancia local de Windows. El responsable confirmó que repitió el análisis original sobre la carpeta correcta. La aplicación sigue alojada en una sola máquina virtual, `srv-taller`.

| Indicador | TallerMoreno-Original | TallerMoreno-Bastionado |
|---|---|---|
| Referencia prevista | `main` · `c8d8762` | `desarrollo` · `f87d0df` |
| Directorio de trabajo | `TallerMoreno-Original` | `findeval-tallermoreno` |
| Quality Gate | Passed | Passed |
| Lenguajes mostrados | PHP | PHP, CSS |
| Líneas de código | 104 | 1.340 |
| Seguridad | D · 4 incidencias | A · 0 incidencias |
| Fiabilidad | C · 7 incidencias | C · 1 incidencia |
| Mantenibilidad | A · 2 incidencias | A · 1 incidencia |
| Hotspots revisados | Sin porcentaje | Sin porcentaje |
| Líneas duplicadas | 0,0 % | 0,0 % |
| Cobertura global inicial | 0,0 % | 0,0 % |
| Cobertura tras importar el XML solo en el bastionado | Sin nueva medición | 12,7 % |

**Resultados** — SonarQube registró cuatro avisos de seguridad en el original y ninguno en la versión bastionada. La fiabilidad mantiene la nota C pese a pasar de siete avisos a uno. La mantenibilidad conserva la nota A y pasa de dos avisos a uno. El resumen por categorías no permite identificar qué reglas se activaron ni asociar automáticamente esos cuatro avisos con las cinco fichas de revisión manual.

**Alcance** — El panel redondea el tamaño de la versión bastionada a 1,3 mil líneas. La vista **Code** precisa 1.340, repartidas entre `admin/` (476), `app/` (376), `scripts/` (131) y `tests/` (357). Una sola incidencia afecta a la fiabilidad y a la mantenibilidad. Los proyectos difieren en tamaño, lenguajes y presencia de pruebas. Los recuentos describen lo que detectó la herramienta en cada conjunto de archivos. El panel no muestra el identificador Git exacto de cada ejecución.

**Control de las evidencias** — Se descartó la primera ejecución etiquetada como original porque utilizó por error la carpeta de desarrollo. Mostraba los mismos cuatro directorios y 1.340 líneas. La repetición sobre la carpeta original muestra 104 líneas y únicamente PHP. Solo se utiliza esta última ejecución como referencia inicial.

### Detalle de las 11 incidencias de TallerMoreno-Original

Las tres capturas de **Analysis → Issues** muestran el listado completo de 11 incidencias y una estimación de esfuerzo de 2 horas. Se contabilizan cuatro incidencias con impacto en seguridad y siete de fiabilidad. Los dos avisos SQL tienen además impacto bajo en mantenibilidad. Por eso las categorías suman 13 impactos sobre 11 incidencias distintas.

| Archivo original | Línea | Impacto | Observación de SonarQube | Relación con la corrección |
|---|---:|---|---|---|
| `login.php` | 13 | Seguridad alta | Uso de un algoritmo de hash débil en el acceso | Coincide con H-01. El cambio `14b6a6a` introdujo la migración y el acceso actual usa `password_verify()`. La alerta corresponde al acceso PHP, no a las líneas de `setup.sql`. |
| `login.php` | 6 | Seguridad media | Revisar el origen y la generación del identificador de sesión | El cambio `aa3d365` aborda sesiones. Queda por documentar el tratamiento concreto del identificador. H-05 cubre el control de acceso a páginas privadas. |
| `panel.php` | 15 | Seguridad media y mantenibilidad baja | Revisar la composición de una consulta SQL | `4520a5a` incorporó consultas preparadas y validación. Pendiente de asociar esta sentencia a su equivalente actual. |
| `panel.php` | 22 | Seguridad media y mantenibilidad baja | Revisar la composición de otra consulta SQL | Mismo cambio del panel. Requiere cotejo independiente de la segunda sentencia. |

**Fiabilidad y accesibilidad** — Las siete incidencias de fiabilidad tienen prioridad media y piden vincular el campo del formulario con su etiqueta mediante un identificador.

| Archivo original | Líneas | Incidencias |
|---|---|---:|
| `login.php` | 32 y 33 | 2 |
| `panel.php` | 51, 52, 58 y 59 | 4 |
| `subir.php` | 27 | 1 |

Para comprobar la corrección de los formularios se revisará que cada campo tenga un identificador único y que el atributo `for` de la etiqueta coincida con él. En las filas repetidas del panel se comprobará que cada etiqueta active el campo de su propia fila.

### Única incidencia de TallerMoreno-Bastionado

La vista **Analysis → Issues → All** muestra una incidencia abierta en `admin/panel.php`, línea 146. SonarQube cuestiona el uso de `tabindex` en un elemento no interactivo. El aviso tiene impacto medio en fiabilidad y bajo en mantenibilidad. El esfuerzo estimado es de cinco minutos. Difiere de los siete avisos originales sobre etiquetas de formulario.

**Revisión del código** — En la copia local `f87d0df`, el contenedor «Listado de citas» usa `tabindex="0"`, `role="region"` y `aria-label="Listado de citas"`. En `admin/panel.css`, el contenedor admite desplazamiento mediante `overflow:auto` y la tabla tiene un ancho mínimo de 1.020 px en la vista de escritorio. Esta combinación facilita el desplazamiento con teclado cuando la tabla supera el ancho disponible, de acuerdo con la [guía de accesibilidad de MDN](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/overflow#accessibility).

**Prueba manual del 31 de diciembre de 2026** — En Chrome, con la ventana reducida, apareció una barra de desplazamiento horizontal bajo la tabla. El responsable de la práctica confirmó que al pulsar Tab se mostraba un contorno azul alrededor del listado y que las flechas derecha e izquierda permitían consultar las observaciones y volver al inicio sin usar el ratón.

**Decisión** — Se conserva `tabindex="0"` para facilitar el desplazamiento con teclado. La prueba respalda esta decisión en el navegador y la vista comprobados. El aviso figura abierto en el último análisis de SonarQube.

**Límites de la comparación** — El recuento global pasó de 11 a 1 y los avisos de seguridad de 4 a 0. Las capturas por sí solas no demuestran explotación ni garantizan la ausencia de otras vulnerabilidades.

### Criterios de calidad registrados el 30 de diciembre de 2026

En **Quality profiles**, el perfil predeterminado para PHP era **Sonar way core**, con 78 reglas. La columna de uso indicaba `Never`. Se conservará la misma configuración para que las dos revisiones se evalúen con criterios comparables.

En **Quality gates**, el control predeterminado **Sonar way** agrupaba las cuatro condiciones siguientes bajo **Conditions on New Code**.

| Indicador sobre código nuevo | Requisito configurado |
|---|---:|
| Incidencias | 0 |
| Puntos de seguridad que requieren revisión (Security Hotspots) | 100 % revisados |
| Cobertura de pruebas | Al menos el 80 % |
| Líneas duplicadas | Como máximo el 3 % |

El estado **Passed** figura en ambos proyectos. Los umbrales anteriores se definen para el código nuevo, mientras que la captura muestra la cobertura global. Las 28 pruebas superadas documentan el comportamiento de los casos ejecutados. El XML JUnit y el listado TestDox recogen resultados de pruebas. La primera captura mostraba un 0,0 % antes de importar el XML de cobertura. El resultado posterior se documenta al final de este apartado.

Como las revisiones pertenecen a proyectos independientes, se compararon sus métricas globales por separado. La etiqueta de código nuevo de cada proyecto depende de su propia referencia y no identifica por sí sola las diferencias entre los dos commits de Git.

### Cobertura local de la versión bastionada

El 31 de diciembre de 2026 se ejecutó PHPUnit 13.5.7 en Ubuntu con PHP 8.5.4 y PCOV 1.0.12 habilitado para la línea de comandos. Las 28 pruebas superaron las 93 aserciones. La medición incluyó `app/`, `admin/` y `scripts/` y excluyó `vendor/` y `tests/`.

PHPUnit mostró **2,27 % de cobertura de líneas (16 de 702)**. Los contadores de clases y métodos indican 0/0. En `~/evidencias/phpunit/` se generaron `cobertura.txt`, `cobertura.xml` (Clover) y `cobertura-html/`.

**Límite de la medición** — En la copia local `f87d0df`, las pruebas unitarias cargan directamente `app/tarifas.php` y `app/funciones.php`. Las 11 pruebas de integración de `tests/Integration/BackendTest.php` ejecutan scripts en procesos PHP separados mediante `proc_open()`. La ejecución inicial no combina la cobertura de esos procesos con la del proceso principal. Una línea sin cobertura registrada puede haberse ejecutado en un proceso secundario.

**Desglose de Clover** — La consulta del XML en Ubuntu muestra 15 archivos y 702 líneas contabilizadas. Solo dos archivos registran ejecución.

| Archivos | Líneas cubiertas / contabilizadas |
|---|---:|
| `app/funciones.php` | 5 / 5 |
| `app/tarifas.php` | 11 / 11 |
| `app/csrf.php`, `app/imagenes.php`, `app/presupuestos.php` y `app/sesion.php` | 0 / 220 |
| `app/auth.php`, `app/config.php` y `app/db.php` | 0 / 56 |
| Cinco archivos de `admin/` | 0 / 318 |
| `scripts/crear_admin.php` | 0 / 92 |
| **Total** | **16 / 702** |

**Comprobación aislada de presupuestos** — El 31 de diciembre de 2026 se ejecutó `tests/test_presupuestos.php` con PCOV activo dentro del mismo proceso PHP que el script. Se superaron las nueve comprobaciones internas, sin fallos. PCOV registró 21 líneas ejecutadas en `app/presupuestos.php`, mientras que el informe Clover inicial mostraba 0 de 34 para ese archivo. Estas nueve comprobaciones forman parte de un caso de integración de PHPUnit.

**Comprobación aislada de imágenes** — El 31 de diciembre de 2026 se ejecutó `tests/test_imagenes.php` con PCOV en el mismo proceso. Pasaron las seis comprobaciones internas. Se aceptó un PNG válido y se comprobaron los rechazos por extensión no permitida, MIME incompatible y exceso de anchura, altura o resolución. PCOV registró 37 líneas ejecutadas en `app/imagenes.php`. El Clover inicial mostraba 0 de 131.

Los dos scripts ejecutan código que no figuraba como cubierto en el informe inicial. Las 21 y 37 líneas proceden de ejecuciones independientes. Para calcular la cobertura conjunta se deben cotejar los números de línea de cada archivo con las líneas ejecutables del XML y contar cada una una sola vez. Se mantiene la medición inicial del 2,27 % como referencia.

### Medición conjunta de PHPUnit y los procesos secundarios

El 31 de diciembre de 2026 se repitió la suite con `cobertura_taller.py`. Pasaron las 28 pruebas con 93 aserciones. Se registraron los 11 procesos secundarios previstos, tres de sesión, seis de CSRF, uno de imágenes y uno de presupuestos.

| Archivo o grupo | Proceso principal | Medición conjunta |
|---|---:|---:|
| `app/csrf.php` | 0/17 | 16/17 |
| `app/imagenes.php` | 0/131 | 36/131 |
| `app/presupuestos.php` | 0/34 | 20/34 |
| `app/sesion.php` | 0/38 | 22/38 |
| `app/funciones.php` y `app/tarifas.php` | 16/16 | 16/16 |
| Otros nueve archivos | 0/466 | 0/466 |
| **Total** | **16/702** | **110/702 (15,67 %)** |

La medición conjunta recoge **94 líneas adicionales** con las mismas pruebas. El script reúne los números de línea por archivo y solo cuenta una vez cada línea ejecutable incluida en Clover. Por ello se usan los recuentos conjuntos de imágenes y presupuestos en lugar de sumar los resultados aislados. Quedan 592 líneas sin ejecución registrada dentro del alcance definido.

**Validación en Windows** — Se comprobó el archivo `evidencias/phpunit/conjunta-5qzhl9xu/sonar-generico.xml` frente a la copia de `desarrollo` en `f87d0df`. El XML genérico de versión 1 contiene 15 archivos y 702 entradas de línea, 110 marcadas como cubiertas. Todas las rutas existen en la copia bastionada y las líneas están dentro de los límites de cada archivo, sin números repetidos por archivo. Esta comprobación no acredita por sí sola que las copias de Ubuntu y Windows sean idénticas.

### Importación confirmada en SonarQube el 31 de diciembre de 2026

El registro de SonarScanner identifica el proyecto `TallerMoreno-Bastionado` y la revisión `f87d0df036e677e74f8f061cb1b7c8f315d9c7e5`. El sensor de cobertura genérica procesó `/informes/sonar-generico.xml` e indicó `Imported coverage data for 15 files`. La ejecución terminó con `EXECUTION SUCCESS`. El panel **Overview** mostró **12,7 % de cobertura global**, Quality Gate superado, una incidencia abierta, cero incidencias de seguridad y 0,0 % de duplicación.

**Interpretación** — El 15,67 % local corresponde a 110 de 702 líneas de los 15 archivos del XML. La diferencia respecto a la cobertura global del panel es de 2,97 puntos porcentuales. SonarQube puede contar líneas ejecutables de otros archivos y combinar cobertura de líneas y condiciones. La vista anterior de **Code** incluía `tests/`, que queda fuera del XML. Para determinar su contribución hay que consultar el desglose de líneas y condiciones del último análisis. El umbral del 80 % del Quality Gate se refiere al código nuevo.

**Alcance del escaneo** — El sensor de secretos omitió siete archivos identificados automáticamente como pruebas y limitó la selección a archivos asociados a lenguajes. El registro indica que se omitió el análisis de dependencias en esta ejecución. La revisión de Composer se documenta por separado.

### Comprobaciones de funcionamiento

El 29 de diciembre de 2026 se realizaron tres comprobaciones desde PowerShell.

| Comprobación | Resultado observado | Alcance |
|---|---|---|
| `docker ps` | `sonarqube-tallermoreno` activo durante 3 horas, con puerto publicado en `127.0.0.1:9000` | Estado del contenedor y publicación local |
| `GET /api/system/status` desde Windows | SonarQube Community Build `26.12.0.136340` con estado `UP` | El servidor respondió desde Windows |
| `sonar-scanner-cli --version` en un contenedor temporal | SonarScanner CLI `8.5.0.16571` en Linux sobre WSL2, arquitectura amd64 | Arranque del ejecutable |

En la consulta de versión no se montó el código del proyecto. El mensaje `Project root configuration file: NONE` corresponde a esa ejecución. Estas comprobaciones no acreditan la conexión del contenedor temporal con el servidor ni el procesamiento del código. Los resultados posteriores aparecen en la comparación del 31 de diciembre. La matriz distingue los avisos visibles de SonarQube de las comprobaciones manuales.

## Anexo F. Docker Desktop y firewall de Windows

El 1 de enero de 2027, SonarQube respondió en 127.0.0.1:9000. Al limitar la publicación al equipo local se evita exponer el análisis en la red. Para comprobar por separado el filtrado, se publicó Nginx temporalmente en 192.168.30.1:18081, con destino al puerto 80 del contenedor. La regla de entrada de la prueba se limitó a TCP desde 192.168.30.20. Se mantuvo la misma publicación y se verificó la respuesta local en cada fase.

| Fase | Regla para Ubuntu | Windows | Ubuntu | Registro de Nginx |
|---|---|---|---|---|
| A | Permitir | 200 | 200 | GET /?vm=A |
| B | Permitir y bloquear explícitamente | 200 | Tiempo agotado tras 5002 ms | Sin solicitud B en la salida recogida |
| C | Retirar el bloqueo y mantener el permiso | 200 | 200 | GET /?vm=C |

El bloqueo impidió el acceso desde la VM mientras el servicio siguió disponible localmente. Al retirarlo, Ubuntu recuperó el acceso. El resultado se limita al puerto y al entorno probados. El valor 000 de curl indica que no se recibió un código HTTP. El script confirmó la ausencia del contenedor y de ambas reglas temporales al finalizar.

Ubuntu (ZIP, evidencias/despues/21a-ubuntu.png) · Windows (ZIP, evidencias/despues/21b-windows.png) · Registro de ejecución (ZIP, evidencias/despues/21-docker-firewall-20270101-220400.txt)
