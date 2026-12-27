<?php
// Acceso al panel administrativo del taller
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/funciones.php';
require_once __DIR__ . '/../app/csrf.php';

// Cargar configuracion segura de sesiones
require_once __DIR__ . '/../app/sesion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verificar el token CSRF
    verificarCSRF();

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $error = 'Credenciales incorrectas';

    if (is_string($email) && is_string($password)
        && trim($email) !== '' && $password !== '') {

        $email = trim($email);

        // Consulta preparada para evitar inyecciones SQL
        $sql = "SELECT id, nombre, email, password
                FROM personal
                WHERE email = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($resultado);

        mysqli_stmt_close($stmt);

        // Verificar la contraseña mediante su hash
        if ($fila && password_verify($password, $fila['password'])) {

            // Renovar el identificador de sesión
            if (!session_regenerate_id(true)) {
                http_response_code(500);
                exit('No se pudo iniciar la sesión');
            }

// Renovar el token tras la autenticacion
unset($_SESSION['csrf_token']);
generarTokenCSRF();

            $_SESSION['usuario'] = $fila['nombre'];
            $_SESSION['usuario_id'] = $fila['id'];

// Registrar inicio y actividad de la sesion
$_SESSION['inicio_sesion'] = time();
$_SESSION['ultima_actividad'] = $_SESSION['inicio_sesion'];

            header('Location: panel.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Acceso — Taller Moreno</title><link rel="stylesheet" href="estilos.css"></head>
<body>
  <h2>Panel del taller — acceso</h2>
<?php if ($error) { ?>
<p class="error"><?php echo escapar($error); ?></p>
<?php } ?>
  <form method="post" action="login.php">
<?php echo campoCSRF(); ?>
    Email: <input type="text" name="email"><br><br>
    Clave: <input type="password" name="password"><br><br>
    <button type="submit">Entrar</button>
  </form>
  <p>Terminal del mostrador: <a href="/panel.php">entrar directo</a></p>
</body>
</html>
