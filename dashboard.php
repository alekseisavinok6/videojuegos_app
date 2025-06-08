<?php
require_once 'config.php';
require_once 'functions.php';

// Verificar si el usuario está logueado, si no, redirigir a index.php
if (!isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$platform = isset($_GET['platform']) && in_array($_GET['platform'], ['xbox', 'ps2']) ? $_GET['platform'] : 'xbox'; // Plataforma por defecto

$table_name = ($platform == 'xbox') ? 'videojuegos_xbox' : 'videojuegos_ps2';

// --- Lógica para Crear/Editar/Eliminar Videojuegos ---
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action == 'create' || $action == 'edit') {
            $nombre = clean_input($_POST['nombre']);
            $descripcion = clean_input($_POST['descripcion']);
            $id_genero = clean_input($_POST['id_genero']);
            $fecha_alta = date('Y-m-d H:i:s'); // Fecha y hora actual

            if ($action == 'create') {
                $sql = "INSERT INTO $table_name (id_usuario, id_genero, nombre, descripcion, fecha_alta) VALUES (?, ?, ?, ?, ?)";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("iisss", $user_id, $id_genero, $nombre, $descripcion, $fecha_alta);
                    if ($stmt->execute()) {
                        $success_message = "Videojuego creado exitosamente.";
                    } else {
                        $error_message = "Error al crear el videojuego: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } elseif ($action == 'edit') {
                $videojuego_id = clean_input($_POST['videojuego_id']);
                $sql = "UPDATE $table_name SET id_genero = ?, nombre = ?, descripcion = ? WHERE id = ? AND id_usuario = ?";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("isssi", $id_genero, $nombre, $descripcion, $videojuego_id, $user_id);
                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $success_message = "Videojuego actualizado exitosamente.";
                        } else {
                            $error_message = "No se pudo actualizar el videojuego o no tienes permisos.";
                        }
                    } else {
                        $error_message = "Error al actualizar el videojuego: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        } elseif ($action == 'delete') {
            $videojuego_id = clean_input($_POST['videojuego_id']);
            $sql = "DELETE FROM $table_name WHERE id = ? AND id_usuario = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ii", $videojuego_id, $user_id);
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $success_message = "Videojuego eliminado exitosamente.";
                    } else {
                        $error_message = "No se pudo eliminar el videojuego o no tienes permisos.";
                    }
                } else {
                    $error_message = "Error al eliminar el videojuego: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// --- Obtener géneros para el select ---
$generos = [];
$sql_generos = "SELECT id, nombre FROM genero ORDER BY nombre";
if ($result_generos = $conn->query($sql_generos)) {
    while ($row = $result_generos->fetch_assoc()) {
        $generos[] = $row;
    }
    $result_generos->free();
}

// --- Obtener videojuegos del usuario actual para la plataforma seleccionada ---
$videojuegos = [];
$sql = "SELECT v.id, v.nombre, v.descripcion, v.fecha_alta, g.nombre AS genero_nombre
        FROM $table_name v
        JOIN genero g ON v.id_genero = g.id
        WHERE v.id_usuario = ?
        ORDER BY v.fecha_alta DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $videojuegos[] = $row;
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Videojuegos - <?php echo $username; ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/custom.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="#">Mis Videojuegos</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item <?php echo ($platform == 'xbox') ? 'active' : ''; ?>">
                    <a class="nav-link" href="?platform=xbox">Xbox</a>
                </li>
                <li class="nav-item <?php echo ($platform == 'ps2') ? 'active' : ''; ?>">
                    <a class="nav-link" href="?platform=ps2">PS2</a>
                </li>
            </ul>
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <span class="navbar-text mr-3">
                        Bienvenido, <?php echo htmlspecialchars($username); ?>!
                    </span>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <h2 class="mb-4">Mis Videojuegos de <?php echo strtoupper($platform); ?></h2>

        <button type="button" class="btn btn-primary mb-3" data-toggle="modal" data-target="#addEditVideojuegoModal" data-action="create">
            Añadir Nuevo Videojuego
        </button>

        <?php if (empty($videojuegos)): ?>
            <div class="alert alert-info">No tienes videojuegos registrados para esta plataforma.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Género</th>
                            <th>Fecha de Alta</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($videojuegos as $vj): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vj['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($vj['descripcion']); ?></td>
                                <td><?php echo htmlspecialchars($vj['genero_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($vj['fecha_alta']); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-warning edit-btn"
                                            data-toggle="modal" data-target="#addEditVideojuegoModal"
                                            data-action="edit"
                                            data-id="<?php echo $vj['id']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($vj['nombre']); ?>"
                                            data-descripcion="<?php echo htmlspecialchars($vj['descripcion']); ?>"
                                            data-genero-id="<?php
                                                // Obtener el ID del género para preseleccionar en el modal de edición
                                                foreach ($generos as $g) {
                                                    if ($g['nombre'] === $vj['genero_nombre']) {
                                                        echo $g['id'];
                                                        break;
                                                    }
                                                }
                                            ?>">
                                        Editar
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger delete-btn"
                                            data-toggle="modal" data-target="#deleteVideojuegoModal"
                                            data-id="<?php echo $vj['id']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($vj['nombre']); ?>">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="addEditVideojuegoModal" tabindex="-1" aria-labelledby="addEditVideojuegoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="videojuegoForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?platform=' . $platform; ?>" method="post">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addEditVideojuegoModalLabel"></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction">
                        <input type="hidden" name="videojuego_id" id="videojuegoId">
                        <div class="form-group">
                            <label for="nombre">Nombre:</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="form-group">
                            <label for="descripcion">Descripción:</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="id_genero">Género:</label>
                            <select class="form-control" id="id_genero" name="id_genero" required>
                                <option value="">Selecciona un género</option>
                                <?php foreach ($generos as $genero): ?>
                                    <option value="<?php echo $genero['id']; ?>"><?php echo htmlspecialchars($genero['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteVideojuegoModal" tabindex="-1" aria-labelledby="deleteVideojuegoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?platform=' . $platform; ?>" method="post">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteVideojuegoModalLabel">Confirmar Eliminación</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="videojuego_id" id="deleteVideojuegoId">
                        <p>¿Estás seguro de que quieres eliminar el videojuego "<strong id="deleteVideojuegoNombre"></strong>"?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>