
<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";

$tournament_id = $_GET['tournament_id'] ?? null;
$category_id = $_GET['category_id'] ?? null;

if (!$tournament_id || !$category_id) {
    header("Location: tournaments.php");
    exit();
}

// Obtener información del torneo
$tournament_sql = "SELECT * FROM tournaments WHERE id = ?";
$tournament_stmt = $con->prepare($tournament_sql);
$tournament_stmt->bind_param("i", $tournament_id);
$tournament_stmt->execute();
$tournament_result = $tournament_stmt->get_result();
$tournament = $tournament_result->fetch_assoc();

// Obtener información de la categoría
$category_sql = "SELECT * FROM tournament_categories WHERE id = ?";
$category_stmt = $con->prepare($category_sql);
$category_stmt->bind_param("i", $category_id);
$category_stmt->execute();
$category_result = $category_stmt->get_result();
$category = $category_result->fetch_assoc();

if (!$tournament || !$category) {
    header("Location: tournaments.php");
    exit();
}

// Obtener subcategorías existentes (usando tournament_versions como subcategorías)
$subcategories_sql = "SELECT * FROM tournament_versions WHERE tournament_id = ?";
$subcategories_stmt = $con->prepare($subcategories_sql);
$subcategories_stmt->bind_param("i", $tournament_id);
$subcategories_stmt->execute();
$subcategories_result = $subcategories_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subcategorías - <?php echo htmlspecialchars($category['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../public/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #121826;
            color: #fff;
            margin: 0;
            padding: 0;
            transition: background-color 0.3s ease;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .content {
            margin-left: 280px;
            padding: 20px;
            transition: margin-left 0.3s ease;
            min-height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
        }

        .content.collapsed {
            margin-left: 80px;
        }

        .content>div {
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            flex-grow: 1;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .content,
            .content.collapsed {
                margin-left: 0;
                width: 100%;
            }

            .navbar,
            .navbar.collapsed {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <img src="../public/img/logo.png" alt="Logo" class="brand-logo">
            <h4>Full Sports</h4>
        </div>
        <br>

        <a href="./" style="font-size: 12px;">
            <i class="bi bi-house-door" style="font-size: 14px; "></i><span>Inicio</span>
        </a>
        <a href="./tournaments.php" style="font-size: 12px; background: linear-gradient(90deg, #6b21a8, #7c3aed);
        color: white; box-shadow: 0 5px 15px rgba(109, 40, 217, 0.4); transform: scale(1.05);">
            <i class="bi bi-trophy" style="font-size: 14px;"></i><span>Mis Torneos</span>
        </a>
        <a href="./mis_equipos.php" style="font-size: 12px;">
            <i class="bi bi-person-lines-fill" style="font-size: 14px;"></i><span>Equipos</span>
        </a>
        <a href="#" style="font-size: 12px;">
            <i class="bi bi-calendar-check" style="font-size: 14px;"></i><span>Programar Partidos</span>
        </a>
        <a href="#" style="font-size: 12px;">
            <i class="bi bi-calendar" style="font-size: 14px;"></i><span>Calendario</span>
        </a>
        <a href="#" style="font-size: 12px;">
            <i class="bi bi-gear" style="font-size: 14px;"></i><span>Configuración</span>
        </a>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg" id="navbar">
        <div class="container-fluid">
            <button class="btn btn-outline-light me-3" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            <form class="d-flex ms-auto" style="width: 50%; max-width: 400px;">
                <input class="form-control me-2" type="search" placeholder="Buscar Torneos..." aria-label="Search"
                    style="background: linear-gradient(145deg, #f4f4f9, #d1d5db); color: #2d3748; border: none; border-radius: 30px; box-shadow: 2px 2px 8px rgba(0, 0, 0, 0.1);">
                <button class="btn btn-outline-light" type="submit"
                    style="border-radius: 30px; background-color: #6b21a8; color: white;">
                    <i class="bi bi-search"></i>
                </button>
            </form>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="bi bi-bell-fill" style="font-size: 1.2rem;"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown"
                        style="min-width: 200px;">
                        <li>
                            <a class="dropdown-item text-center text-gray-500">No hay notificaciones</a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                        <span
                            class="text-xs text-gray-400 ms-2"><?php echo htmlspecialchars($_SESSION['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <a class="nav-link dropdown-toggle ms-2" href="#" id="userDropdown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false"></a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-item" href="../auth/profile.php">
                                    <i class="bi bi-person"></i> Mi Perfil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="settings.php">
                                    <i class="bi bi-gear"></i> Configuración
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a class="dropdown-item text-danger" href="../auth/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Content -->
    <div class="content" id="content">
        <div class="p-6">
            <!-- Breadcrumb -->
            <div class="flex items-center mb-6">
                <a href="tournament-detail.php?id=<?php echo $tournament_id; ?>"
                    class="text-blue-500 hover:text-blue-600 flex items-center">
                    <i class="ri-arrow-left-line mr-2"></i>
                    Volver a <?php echo htmlspecialchars($tournament['name']); ?>
                </a>
            </div>

            <!-- Category Header -->
            <div class="bg-[#1E293B] rounded-lg p-6 mb-6">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-purple-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-layer-group text-2xl text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($category['name']); ?></h1>
                        <p class="text-gray-300"><?php echo htmlspecialchars($category['description']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Subcategories Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Create Subcategory -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4">Crear Subcategoría</h3>
                    <form id="createSubcategoryForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nombre de la Subcategoría:</label>
                            <input type="text" name="subcategoryName" id="subcategoryName"
                                class="w-full p-2 rounded bg-gray-700 border border-gray-600" 
                                placeholder="Ej: Sub 17, Sub 20, Primera División" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Tipo de Formato:</label>
                            <select name="formatType" id="formatType"
                                class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
                                <option value="">Seleccione un formato</option>
                                <option value="Liga">Liga</option>
                                <option value="Eliminatoria">Eliminatoria</option>
                                <option value="Play Off">Play Off</option>
                                <option value="Relámpago">Relámpago</option>
                            </select>
                        </div>

                        <div class="flex justify-end gap-2 pt-4">
                            <button type="button" onclick="window.history.back()"
                                class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 flex items-center gap-2">
                                <i class="fas fa-plus w-4 h-4"></i>
                                Crear Subcategoría
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Subcategories List -->
                <div class="bg-slate-800 p-6 rounded-lg shadow-lg">
                    <h3 class="font-semibold text-lg text-white mb-4">Subcategorías Creadas</h3>
                    <div class="space-y-3" id="subcategoriesList">
                        <?php if ($subcategories_result->num_rows > 0): ?>
                            <?php while ($subcategory = $subcategories_result->fetch_assoc()): ?>
                                <div class="bg-gray-700 p-3 rounded-lg flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-white"><?php echo htmlspecialchars($subcategory['name']); ?></h4>
                                        <p class="text-sm text-gray-300">Formato: <?php echo htmlspecialchars($subcategory['format_type']); ?></p>
                                    </div>
                                    <a href="tournament-management.php?tournament_id=<?php echo $tournament_id; ?>&category_id=<?php echo $category_id; ?>&version_id=<?php echo $subcategory['id']; ?>"
                                        class="px-3 py-1 bg-purple-500 text-white rounded text-sm hover:bg-purple-600">
                                        Administrar
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-gray-400 text-sm">No hay subcategorías creadas aún.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <script>
                // Toggle sidebar
                document.getElementById('toggleSidebar').addEventListener('click', function () {
                    document.getElementById('sidebar').classList.toggle('collapsed');
                    document.getElementById('navbar').classList.toggle('collapsed');
                    document.getElementById('content').classList.toggle('collapsed');
                });

                // Create subcategory form
                document.getElementById('createSubcategoryForm').addEventListener('submit', function (event) {
                    event.preventDefault();

                    const subcategoryName = document.getElementById('subcategoryName').value;
                    const formatType = document.getElementById('formatType').value;

                    if (!subcategoryName || !formatType) {
                        alert('Por favor, complete todos los campos');
                        return;
                    }

                    fetch('../controllers/create_subcategory.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            name: subcategoryName,
                            format_type: formatType,
                            tournament_id: <?php echo $tournament_id; ?>,
                            category_id: <?php echo $category_id; ?>
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: 'Subcategoría creada exitosamente',
                                background: '#1a1d24',
                                color: '#ffffff'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Hubo un problema al crear la subcategoría');
                    });
                });
            </script>
        </div>
    </div>
</body>

</html>