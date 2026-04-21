<?php
// Mantenemos EXACTAMENTE la misma lógica PHP para no romper nada.
require_once __DIR__ . "/conexion/conexion.php";

$pdo_mysql = conectarMySQL();
$pdo_pg = conectarPostgres();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tipo = $_POST["tipo"] ?? "";
    $accion = $_POST["accion"] ?? "";

    if ($tipo === "mysql") {
        if ($accion === "insertar") {
            $apellido = $_POST["apellido"] ?? "";
            $nombre = $_POST["nombre"] ?? "";
            $sql = "INSERT INTO usuario (apellido, nombre) VALUES (:apellido, :nombre)";
            $stmt = $pdo_mysql->prepare($sql);
            $stmt->execute([":apellido" => $apellido, ":nombre" => $nombre]);
        }
        if ($accion === "editar") {
            $id = $_POST["id"] ?? 0;
            $apellido = $_POST["apellido"] ?? "";
            $nombre = $_POST["nombre"] ?? "";
            $sql = "UPDATE usuario SET apellido = :apellido, nombre = :nombre WHERE id = :id";
            $stmt = $pdo_mysql->prepare($sql);
            $stmt->execute([":apellido" => $apellido, ":nombre" => $nombre, ":id" => $id]);
        }
        if ($accion === "eliminar") {
            $id = $_POST["id"] ?? 0;
            $sql = "DELETE FROM usuario WHERE id = :id";
            $stmt = $pdo_mysql->prepare($sql);
            $stmt->execute([":id" => $id]);
        }
    }

    if ($tipo === "postgres") {
        if ($accion === "insertar") {
            $nombre = $_POST["nombre"] ?? "";
            $precio = $_POST["precio"] ?? 0;
            $stock = $_POST["stock"] ?? 0;
            $sql = "INSERT INTO productos (nombre, precio, stock) VALUES (:nombre, :precio, :stock)";
            $stmt = $pdo_pg->prepare($sql);
            $stmt->execute([":nombre" => $nombre, ":precio" => $precio, ":stock" => $stock]);
        }
        if ($accion === "editar") {
            $id = $_POST["id"] ?? 0;
            $nombre = $_POST["nombre"] ?? "";
            $precio = $_POST["precio"] ?? 0;
            $stock = $_POST["stock"] ?? 0;
            $sql = "UPDATE productos SET nombre = :nombre, precio = :precio, stock = :stock WHERE id = :id";
            $stmt = $pdo_pg->prepare($sql);
            $stmt->execute([":nombre" => $nombre, ":precio" => $precio, ":stock" => $stock, ":id" => $id]);
        }
        if ($accion === "eliminar") {
            $id = $_POST["id"] ?? 0;
            $sql = "DELETE FROM productos WHERE id = :id";
            $stmt = $pdo_pg->prepare($sql);
            $stmt->execute([":id" => $id]);
        }
    }
    header("Location: index.php");
    exit;
}

$editar_mysql = null;
$editar_pg = null;

if (isset($_GET["editar_mysql"])) {
    $id = $_GET["editar_mysql"];
    $stmt = $pdo_mysql->prepare("SELECT * FROM usuario WHERE id = :id");
    $stmt->execute([":id" => $id]);
    $editar_mysql = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET["editar_pg"])) {
    $id = $_GET["editar_pg"];
    $stmt = $pdo_pg->prepare("SELECT * FROM productos WHERE id = :id");
    $stmt->execute([":id" => $id]);
    $editar_pg = $stmt->fetch(PDO::FETCH_ASSOC);
}

$usuarios = $pdo_mysql->query("SELECT * FROM usuario ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$productos = $pdo_pg->query("SELECT * FROM productos ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>DataCenter Pro | Multi-DB Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #0f172a;
            font-family: 'Inter', sans-serif;
            color: #f8fafc;
        }
        .header-title {
            background: linear-gradient(90deg, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            letter-spacing: -1.5px;
        }
        .card {
            border: none;
            border-radius: 20px;
            background-color: #1e293b;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
        }
        .card-header {
            border-radius: 20px 20px 0 0 !important;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 1.5px;
            padding: 1.25rem 1.5rem;
        }
        .bg-mysql { background-color: #0284c7 !important; }
        .bg-postgres { background-color: #4f46e5 !important; }
        
        /* ESTILOS DE FORMULARIO - AHORA CON ETIQUETAS DE COLORES */
        .form-control {
            background-color: #334155;
            border: 1px solid #475569;
            color: white;
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }
        .form-control:focus {
            background-color: #334155;
            border-color: #38bdf8;
            color: white;
            box-shadow: 0 0 0 0.25rem rgba(56, 189, 248, 0.25);
        }
        /* Colores específicos para las etiquetas (Labels) */
        .card-mysql .form-label {
            color: #38bdf8 !important; /* Cian brillante para MySQL */
            font-weight: 600;
            font-size: 0.9rem;
        }
        .card-postgres .form-label {
            color: #a5b4fc !important; /* Índigo claro para Postgres */
            font-weight: 600;
            font-size: 0.9rem;
        }

        .table {
            color: #cbd5e1;
            margin-bottom: 0;
        }
        .table thead th {
            background-color: #0f172a;
            border-bottom: 2px solid #334155;
            color: #94a3b8;
            text-transform: uppercase;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 1rem;
        }
        .table tbody tr td {
            padding: 1rem;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(51, 65, 85, 0.5);
        }
        
        .btn-action {
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0.5rem 1rem;
        }
        .badge-id {
            background-color: #334155;
            color: #38bdf8;
            padding: 6px 12px;
            border-radius: 8px;
            font-family: monospace;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <header class="text-center mb-5 pb-3">
        <h1 class="header-title display-3">DataCenter Management</h1>
        <p class="text-muted fs-5">Panel híbrido de administración de bases de datos relacionales</p>
    </header>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card card-mysql"> <div class="card-header bg-mysql text-white py-3">
                    DATABASE: MySQL Engine (Usuarios)
                </div>
                <div class="card-body p-4 p-md-5">
                    <h5 class="mb-4 text-info fw-bold"><?php echo $editar_mysql ? "⚡ Editando Usuario" : "➕ Registrar Nuevo Usuario"; ?></h5>
                    
                    <form method="POST" class="row g-3 mb-5">
                        <input type="hidden" name="tipo" value="mysql">
                        <input type="hidden" name="accion" value="<?php echo $editar_mysql ? "editar" : "insertar"; ?>">
                        <input type="hidden" name="id" value="<?php echo $editar_mysql["id"] ?? ""; ?>">

                        <div class="col-md-6">
                            <label class="form-label">Apellidos del Usuario</label> <input type="text" name="apellido" class="form-control form-control-lg fs-6" value="<?php echo htmlspecialchars($editar_mysql["apellido"] ?? ""); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nombres del Usuario</label> <input type="text" name="nombre" class="form-control form-control-lg fs-6" value="<?php echo htmlspecialchars($editar_mysql["nombre"] ?? ""); ?>" required>
                        </div>
                        <div class="col-12 mt-4 pt-2">
                            <button type="submit" class="btn btn-info text-white btn-action px-4 py-2 fs-6 shadow-sm">
                                <?php echo $editar_mysql ? "Actualizar Registro" : "Guardar Registro"; ?>
                            </button>
                            <?php if ($editar_mysql): ?>
                                <a href="index.php" class="btn btn-outline-secondary btn-action ms-2 py-2 fs-6">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <div class="table-responsive mt-3">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Información de Usuario</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $row): ?>
                                <tr>
                                    <td><span class="badge-id"><?php echo $row["id"]; ?></span></td>
                                    <td>
                                        <div class="fw-bold text-white fs-6"><?php echo htmlspecialchars($row["nombre"]); ?></div>
                                        <div class="small" style="color: #94a3b8;"><?php echo htmlspecialchars($row["apellido"]); ?></div>
                                    </td>
                                    <td class="text-end">
                                        <a href="index.php?editar_mysql=<?php echo $row["id"]; ?>" class="btn btn-outline-primary btn-sm btn-action">Editar</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar usuario?')">
                                            <input type="hidden" name="tipo" value="mysql">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?php echo $row["id"]; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm btn-action ms-1">Borrar</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card card-postgres"> <div class="card-header bg-postgres text-white py-3">
                    DATABASE: PostgreSQL Engine (Productos)
                </div>
                <div class="card-body p-4 p-md-5">
                    <h5 class="mb-4 fw-bold" style="color: #a5b4fc;"><?php echo $editar_pg ? "⚡ Editando Producto" : "➕ Registrar Nuevo Producto"; ?></h5>
                    
                    <form method="POST" class="row g-3 mb-5">
                        <input type="hidden" name="tipo" value="postgres">
                        <input type="hidden" name="accion" value="<?php echo $editar_pg ? "editar" : "insertar"; ?>">
                        <input type="hidden" name="id" value="<?php echo $editar_pg["id"] ?? ""; ?>">

                        <div class="col-md-12">
                            <label class="form-label">Nombre del Producto</label> <input type="text" name="nombre" class="form-control form-control-lg fs-6" value="<?php echo htmlspecialchars($editar_pg["nombre"] ?? ""); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Precio ($)</label> <input type="number" step="0.01" name="precio" class="form-control form-control-lg fs-6" value="<?php echo htmlspecialchars($editar_pg["precio"] ?? ""); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Stock Disponible</label> <input type="number" name="stock" class="form-control form-control-lg fs-6" value="<?php echo htmlspecialchars($editar_pg["stock"] ?? ""); ?>" required>
                        </div>
                        <div class="col-12 mt-4 pt-2">
                            <button type="submit" class="btn btn-primary btn-action px-4 py-2 fs-6 shadow-sm">
                                <?php echo $editar_pg ? "Actualizar Producto" : "Guardar Producto"; ?>
                            </button>
                            <?php if ($editar_pg): ?>
                                <a href="index.php" class="btn btn-outline-secondary btn-action ms-2 py-2 fs-6">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <div class="table-responsive mt-3">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Producto</th>
                                    <th>Precio/Stock</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productos as $row): ?>
                                <tr>
                                    <td><span class="badge-id"><?php echo $row["id"]; ?></span></td>
                                    <td class="fw-bold text-white fs-6"><?php echo htmlspecialchars($row["nombre"]); ?></td>
                                    <td>
                                        <div class="text-success fw-bold">$<?php echo number_format($row["precio"], 2); ?></div>
                                        <div class="small" style="color: #94a3b8;">Cant: <?php echo $row["stock"]; ?></div>
                                    </td>
                                    <td class="text-end">
                                        <a href="index.php?editar_pg=<?php echo $row["id"]; ?>" class="btn btn-outline-primary btn-sm btn-action">Editar</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar producto?')">
                                            <input type="hidden" name="tipo" value="postgres">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?php echo $row["id"]; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm btn-action ms-1">Borrar</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>