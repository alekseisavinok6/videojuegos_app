<?php
require_once 'config.php';
require_once 'functions.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['register'])) {
        $nombre = clean_input($_POST['nombre']);
        $apellido = clean_input($_POST['apellido']);
        $correo = clean_input($_POST['correo']);
        $contrasena = clean_input($_POST['contrasena']);

        // Verificar si el correo ya existe
        $sql = "SELECT id FROM usuarios WHERE correo = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $correo);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error_message = "El correo ya está registrado.";
            } else {
                // Insertar nuevo usuario (contraseña simple, sin hashing por simplicidad)
                $sql = "INSERT INTO usuarios (nombre, apellido, correo, contrasena) VALUES (?, ?, ?, ?)";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("ssss", $nombre, $apellido, $correo, $contrasena);
                    if ($stmt->execute()) {
                        $_SESSION['user_id'] = $stmt->insert_id;
                        $_SESSION['username'] = $nombre;
                        redirect('dashboard.php');
                    } else {
                        $error_message = "Error al registrar: " . $stmt->error;
                    }
                }
            }
            $stmt->close();
        }
    } elseif (isset($_POST['login'])) {
        $correo = clean_input($_POST['correo']);
        $contrasena = clean_input($_POST['contrasena']);

        $sql = "SELECT id, nombre, contrasena FROM usuarios WHERE correo = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $correo);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows == 1) {
                $stmt->bind_result($id, $nombre, $hashed_password);
                if ($stmt->fetch()) {
                    // Comparación de contraseña simple (sin hashing)
                    if ($contrasena === $hashed_password) {
                        $_SESSION['user_id'] = $id;
                        $_SESSION['username'] = $nombre;
                        redirect('dashboard.php');
                    } else {
                        $error_message = "Contraseña incorrecta.";
                    }
                }
            } else {
                $error_message = "No se encontró el usuario.";
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Videojuegos - Iniciar Sesión / Registrarse</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/custom.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-center">
                        <h3>Bienvenido a Videojuegos</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                        <ul class="nav nav-tabs" id="myTab" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="login-tab" data-toggle="tab" href="#login" role="tab" aria-controls="login" aria-selected="true">Iniciar Sesión</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="register-tab" data-toggle="tab" href="#register" role="tab" aria-controls="register" aria-selected="false">Registrarse</a>
                            </li>
                        </ul>
                        <div class="tab-content mt-3" id="myTabContent">
                            <div class="tab-pane fade show active" id="login" role="tabpanel" aria-labelledby="login-tab">
                                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                    <div class="form-group">
                                        <label for="loginCorreo">Correo Electrónico:</label>
                                        <input type="email" class="form-control" id="loginCorreo" name="correo" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="loginContrasena">Contraseña:</label>
                                        <input type="password" class="form-control" id="loginContrasena" name="contrasena" required>
                                    </div>
                                    <button type="submit" name="login" class="btn btn-primary btn-block">Iniciar Sesión</button>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="register" role="tabpanel" aria-labelledby="register-tab">
                                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                    <div class="form-group">
                                        <label for="registerNombre">Nombre:</label>
                                        <input type="text" class="form-control" id="registerNombre" name="nombre" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="registerApellido">Apellido:</label>
                                        <input type="text" class="form-control" id="registerApellido" name="apellido" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="registerCorreo">Correo Electrónico:</label>
                                        <input type="email" class="form-control" id="registerCorreo" name="correo" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="registerContrasena">Contraseña:</label>
                                        <input type="password" class="form-control" id="registerContrasena" name="contrasena" required>
                                    </div>
                                    <button type="submit" name="register" class="btn btn-success btn-block">Registrarse</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>