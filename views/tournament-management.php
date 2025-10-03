<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";

// Get parameters
$tournament_id = $_GET['tournament_id'] ?? null;
$category_id = $_GET['category_id'] ?? null;
$version_id = $_GET['version_id'] ?? null;

if (!$tournament_id || !$category_id || !$version_id) {
    header("Location: tournaments.php");
    exit();
}

// Get tournament details
$tournament_sql = "SELECT * FROM tournaments WHERE id = ?";
$tournament_stmt = $con->prepare($tournament_sql);
$tournament_stmt->bind_param("i", $tournament_id);
$tournament_stmt->execute();
$tournament_result = $tournament_stmt->get_result();
$tournament = $tournament_result->fetch_assoc();

// Get category details
$category_sql = "SELECT * FROM tournament_categories WHERE id = ?";
$category_stmt = $con->prepare($category_sql);
$category_stmt->bind_param("i", $category_id);
$category_stmt->execute();
$category_result = $category_stmt->get_result();
$category = $category_result->fetch_assoc();

// Get version details
$version_sql = "SELECT * FROM tournament_versions WHERE id = ?";
$version_stmt = $con->prepare($version_sql);
$version_stmt->bind_param("i", $version_id);
$version_stmt->execute();
$version_result = $version_stmt->get_result();
$version = $version_result->fetch_assoc();

if (!$tournament || !$category || !$version) {
    header("Location: tournaments.php");
    exit();
}

// Get referees for this tournament version
$referees_sql = "SELECT * FROM referees WHERE tournament_version_id = ?";
$referees_stmt = $con->prepare($referees_sql);
$referees_stmt->bind_param("i", $version_id);
$referees_stmt->execute();
$referees_result = $referees_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - <?php echo htmlspecialchars($version['name']); ?></title>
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
                <a href="tournament-subcategory.php?tournament_id=<?php echo $tournament_id; ?>&category_id=<?php echo $category_id; ?>"
                    class="text-blue-500 hover:text-blue-600 flex items-center">
                    <i class="ri-arrow-left-line mr-2"></i>
                    Volver a <?php echo htmlspecialchars($category['name']); ?>
                </a>
            </div>

            <!-- Tournament Header -->
            <div class="relative h-64 rounded-lg overflow-hidden mb-6">
                <img src="<?php echo htmlspecialchars($tournament['cover_image'] ? '../public/' . $tournament['cover_image'] : '../public/img/banner.jpg'); ?>"
                    alt="<?php echo htmlspecialchars($tournament['name']); ?> Cover" class="w-full h-full object-cover">
                <div class="absolute bottom-0 left-0 right-0 p-6 bg-gradient-to-t from-black to-transparent">
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 bg-gray-700 rounded-full flex items-center justify-center overflow-hidden">
                            <?php if ($tournament['logo_image']): ?>
                                <img src="../public/<?php echo htmlspecialchars($tournament['logo_image']); ?>"
                                    alt="Logo del torneo" class="w-full h-full object-cover">
                            <?php else: ?>
                                <img src="../public/img/default-logo.png" alt="Logo predeterminado"
                                    class="w-full h-full object-cover">
                            <?php endif; ?>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($tournament['name']); ?></h1>
                            <p class="text-gray-300"><?php echo htmlspecialchars($category['name']); ?> - <?php echo htmlspecialchars($version['name']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tournament Actions -->
            <div class="bg-[#1E293B] rounded-lg p-6 mb-6">
                <div class="flex justify-between items-center">
                    <div class="flex gap-3 ml-auto">
                        <!-- Crear Versión -->
                        <a href="tournament_version.php?tournament_id=<?php echo htmlspecialchars($tournament['id']); ?>"
                            class="block px-4 py-2 bg-green-500 text-white text-center rounded-md hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-400 flex items-center gap-3">
                            <i class="fas fa-clipboard-list w-5 h-5"></i>
                            Crear Versión
                        </a>

                        <!-- Crear Árbitro -->
                        <button id="createRefereeButton"
                            class="px-4 py-2 bg-purple-500 text-white rounded-md hover:bg-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-400 flex items-center gap-2">
                            <i class="fas fa-user-plus w-5 h-5"></i>
                            Crear Árbitro
                        </button>

                        <!-- Editar -->
                        <button onclick="openEditModal()"
                            class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-400 flex items-center gap-2">
                            <i class="fas fa-edit w-5 h-5"></i>
                            Editar
                        </button>

                        <!-- Compartir -->
                        <button id="shareButton"
                            class="px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-400 flex items-center gap-2"
                            onclick="shareTournament()">
                            <i class="fas fa-share w-5 h-5"></i>
                            Compartir
                        </button>
                    </div>
                </div>

                <!-- Tournament URL -->
                <div class="mt-4">
                    <p class="text-sm text-gray-400 mb-2">URL del torneo:</p>
                    <div class="flex gap-2">
                        <input type="text"
                            value="https://fullsportplay.com/pages/<?php echo htmlspecialchars($tournament['url_slug']); ?>"
                            class="flex-1 bg-gray-700 rounded px-3 py-2 text-gray-200" readonly>
                        <button onclick="copyTournamentUrl()"
                            class="px-4 py-2 bg-gray-700 rounded-md hover:bg-gray-600">
                            Copiar
                        </button>
                    </div>
                </div>
            </div>

            <!-- Management Sections -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Teams Management -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-users"></i>
                        Gestión de Equipos
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Administra los equipos participantes</p>
                    <a href="tournament_overview.php?tournament_id=<?php echo $tournament_id; ?>&version_id=<?php echo $version_id; ?>"
                        class="block w-full px-4 py-2 bg-blue-500 text-white text-center rounded-md hover:bg-blue-600">
                        Ver Equipos
                    </a>
                </div>

                <!-- Fixtures Management -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-calendar-alt"></i>
                        Fixture y Partidos
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Programa y gestiona los partidos</p>
                    <a href="calendar.php?tournament_id=<?php echo $tournament_id; ?>&version_id=<?php echo $version_id; ?>"
                        class="block w-full px-4 py-2 bg-green-500 text-white text-center rounded-md hover:bg-green-600">
                        Ver Fixture
                    </a>
                </div>

                <!-- Referees Management -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-whistle"></i>
                        Árbitros
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">
                        <?php echo $referees_result->num_rows; ?> árbitro(s) registrado(s)
                    </p>
                    <button onclick="showRefereesModal()"
                        class="block w-full px-4 py-2 bg-purple-500 text-white text-center rounded-md hover:bg-purple-600">
                        Ver Árbitros
                    </button>
                </div>

                <!-- Statistics -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-chart-bar"></i>
                        Estadísticas
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Tabla de posiciones y estadísticas</p>
                    <button class="block w-full px-4 py-2 bg-yellow-500 text-white text-center rounded-md hover:bg-yellow-600">
                        Ver Estadísticas
                    </button>
                </div>

                <!-- Settings -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-cog"></i>
                        Configuración
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Ajustes del torneo y reglas</p>
                    <button class="block w-full px-4 py-2 bg-gray-500 text-white text-center rounded-md hover:bg-gray-600">
                        Configurar
                    </button>
                </div>

                <!-- Reports -->
                <div class="bg-[#1E293B] p-6 rounded-lg">
                    <h3 class="font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-file-alt"></i>
                        Reportes
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Genera reportes del torneo</p>
                    <button class="block w-full px-4 py-2 bg-indigo-500 text-white text-center rounded-md hover:bg-indigo-600">
                        Generar Reporte
                    </button>
                </div>
            </div>

            <!-- Referee Modal -->
            <div id="refereeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-[#1E293B] p-6 rounded-lg w-full max-w-md">
                    <div class="flex justify-between items-center border-b p-4">
                        <h2 class="text-xl font-bold">Crear Árbitro</h2>
                        <button onclick="closeRefereeModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
                    </div>

                    <form id="refereeForm" class="p-4">
                        <div class="mb-4">
                            <label for="refereeName" class="block text-sm font-medium mb-1">Nombre completo:</label>
                            <input type="text" id="refereeName" name="refereeName"
                                class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
                        </div>

                        <div class="mb-4">
                            <label for="refereeEmail" class="block text-sm font-medium mb-1">Correo electrónico:</label>
                            <input type="email" id="refereeEmail" name="refereeEmail"
                                class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
                        </div>

                        <div class="mb-4">
                            <label for="refereePhone" class="block text-sm font-medium mb-1">Teléfono:</label>
                            <input type="tel" id="refereePhone" name="refereePhone"
                                class="w-full p-2 rounded bg-gray-700 border border-gray-600">
                        </div>

                        <input type="hidden" name="tournament_version_id" value="<?php echo $version_id; ?>">

                        <div class="flex justify-end">
                            <button type="button" onclick="closeRefereeModal()"
                                class="mr-2 px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">Cancelar</button>
                            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">
                                Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Referees List Modal -->
            <div id="refereesListModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-[#1E293B] p-6 rounded-lg w-full max-w-2xl">
                    <div class="flex justify-between items-center border-b p-4">
                        <h2 class="text-xl font-bold">Lista de Árbitros</h2>
                        <button onclick="closeRefereesListModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
                    </div>

                    <div class="p-4">
                        <div class="space-y-3" id="refereesList">
                            <?php if ($referees_result->num_rows > 0): ?>
                                <?php while ($referee = $referees_result->fetch_assoc()): ?>
                                    <div class="bg-gray-700 p-3 rounded-lg flex justify-between items-center">
                                        <div>
                                            <h4 class="font-medium text-white"><?php echo htmlspecialchars($referee['full_name']); ?></h4>
                                            <p class="text-sm text-gray-300"><?php echo htmlspecialchars($referee['email']); ?></p>
                                            <?php if ($referee['phone']): ?>
                                                <p class="text-sm text-gray-400"><?php echo htmlspecialchars($referee['phone']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-gray-400 text-sm">No hay árbitros registrados aún.</p>
                            <?php endif; ?>
                        </div>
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

                // Referee functions
                document.getElementById('createRefereeButton').addEventListener('click', openRefereeModal);

                function openRefereeModal() {
                    const modal = document.getElementById('refereeModal');
                    if (modal) {
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    }
                }

                function closeRefereeModal() {
                    const modal = document.getElementById('refereeModal');
                    if (modal) {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                        document.getElementById('refereeForm').reset();
                    }
                }

                function showRefereesModal() {
                    const modal = document.getElementById('refereesListModal');
                    if (modal) {
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    }
                }

                function closeRefereesListModal() {
                    const modal = document.getElementById('refereesListModal');
                    if (modal) {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    }
                }

                // Referee form submission
                document.getElementById('refereeForm').addEventListener('submit', async function (e) {
                    e.preventDefault();

                    const formData = new FormData(this);

                    try {
                        const response = await fetch('../controllers/create_referee.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: 'Árbitro creado exitosamente',
                                background: '#1a1d24',
                                color: '#ffffff'
                            }).then(() => {
                                closeRefereeModal();
                                location.reload();
                            });
                        } else {
                            alert('Error: ' + (data.message || 'Error desconocido al crear el árbitro'));
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('Error al procesar la solicitud: ' + error.message);
                    }
                });

                // Share and copy functions
                function shareTournament() {
                    const tournamentUrl = document.querySelector('input[type="text"]').value;

                    if (navigator.share) {
                        navigator.share({
                            title: 'Compartir Torneo',
                            text: '¡Mira este increíble torneo!',
                            url: tournamentUrl,
                        }).then(() => {
                            console.log('Compartido con éxito');
                        }).catch((error) => {
                            console.log('Error al Compartir', error);
                        });
                    } else {
                        copyTournamentUrl();
                        alert('La API de compartir no está disponible. URL copiada!');
                    }
                }

                function copyTournamentUrl() {
                    const urlInput = document.querySelector('input[type="text"]');
                    urlInput.select();
                    document.execCommand('copy');
                    alert("URL copiada: " + urlInput.value);
                }

                function openEditModal() {
                    // Implementar modal de edición si es necesario
                    alert('Función de edición en desarrollo');
                }
            </script>
        </div>
    </div>
</body>

</html>