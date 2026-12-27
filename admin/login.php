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

<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Acceso | Taller Moreno</title>

    <link rel="stylesheet" href="estilos.css?v=<?= filemtime(__DIR__ . '/estilos.css') ?>">
</head>

<body class="login-page">

    <main class="login-card">

        <div class="login-header">

            <span class="login-subtitle">
                TALLER MORENO
            </span>

            <h1>Acceso al taller</h1>

            <p>Introduce tus credenciales para continuar</p>

        </div>

        <?php if ($error) { ?>

            <div class="error" role="alert">
                <?php echo escapar($error); ?>
            </div>

        <?php } ?>

        <form method="post" action="login.php">

            <?php echo campoCSRF(); ?>

            <div class="form-group">

                <label for="email">
                    Correo electrónico
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="usuario@ejemplo.com"
                    autocomplete="username"
                    required>

            </div>

            <div class="form-group">

                <label for="password">
                    Contraseña
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Introduce tu contraseña"
                    autocomplete="current-password"
                    required>

            </div>

            <button type="submit" class="login-button">
                Iniciar sesión
            </button>

        </form>

        <div class="login-footer">
            Acceso exclusivo para personal autorizado
        </div>

    </main>

</body>
</html>
