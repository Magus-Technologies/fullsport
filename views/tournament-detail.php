<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";

// Get tournament details
$tournament_id = $_GET['id'] ?? null;
if (!$tournament_id) {
    header("Location: tournaments.php");
    exit();
}

$sql = "SELECT * FROM tournaments WHERE id = ?";
$stmt = $con->prepare($sql);
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$tournament = $result->fetch_assoc();

if (!$tournament) {
    header("Location: tournaments.php");
    exit();
}

// Obtener categorías del torneo
$categories_sql = "SELECT tc.*, tv.name as version_name, tv.format_type 
                   FROM tournament_categories tc
                   JOIN tournament_versions tv ON tc.tournament_version_id = tv.id
                   WHERE tv.tournament_id = ?";
$categories_stmt = $con->prepare($categories_sql);
$categories_stmt->bind_param("i", $tournament_id);
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tournament['name']); ?> - Full Sports</title>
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

        .category-card {
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #1E293B 0%, #334155 100%);
            border: 1px solid #475569;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            border-color: #7C3AED;
        }

        .category-icon {
            background: linear-gradient(135deg, #7C3AED, #A855F7);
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
            <!-- Tournament Header -->
            <div class="relative h-64 rounded-lg overflow-hidden mb-6">
                <img src="<?php echo htmlspecialchars($tournament['cover_image'] ? '../public/' . $tournament['cover_image'] : '../public/img/banner.jpg'); ?>"
                    alt="<?php echo htmlspecialchars($tournament['name']); ?> Cover" class="w-full h-full object-cover">
                <button onclick="openImageModal()"
                    class="absolute top-4 right-4 px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600">
                    Cambiar Imagen
                </button>
                <div class="absolute bottom-0 left-0 right-0 p-6 bg-gradient-to-t from-black to-transparent">
                    <div class="flex items-center gap-4">
                        <div id="tournamentLogo"
                            class="w-20 h-20 bg-gray-700 rounded-full flex items-center justify-center overflow-hidden cursor-pointer"
                            onclick="openLogoModal()">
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
                            <p class="text-gray-300"><?php echo htmlspecialchars($tournament['description']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create Category Section -->
            <div class="bg-[#1E293B] p-6 rounded-lg mb-8">
                <h3 class="text-xl font-semibold mb-6 text-center">Crear Categoría</h3>
                <form id="createCategoryForm" class="max-w-2xl mx-auto space-y-6">
                    <div>
                        <label class="block text-sm font-medium mb-2">Nombre de la Categoría:</label>
                        <input type="text" name="categoryName" id="categoryName"
                            class="w-full p-3 rounded bg-gray-700 border border-gray-600 focus:border-purple-500 focus:ring-1 focus:ring-purple-500" 
                            placeholder="Ej: Fútbol Masculino, Básquet Femenino" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Descripción:</label>
                        <textarea name="categoryDescription" id="categoryDescription"
                            class="w-full p-3 rounded bg-gray-700 border border-gray-600 focus:border-purple-500 focus:ring-1 focus:ring-purple-500" 
                            rows="4" placeholder="Describe las características de esta categoría..." required></textarea>
                    </div>

                    <div class="flex justify-center gap-4 pt-4">
                        <button type="button" onclick="window.location.href='tournaments.php'"
                            class="px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-6 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors flex items-center gap-2">
                            <i class="fas fa-plus w-4 h-4"></i>
                            Crear Categoría
                        </button>
                    </div>
                </form>
            </div>

            <!-- Categories Preview Section -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-center mb-6">Categorías Creadas</h2>
                
                <?php if ($categories_result->num_rows > 0): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <div class="category-card rounded-xl p-6 text-center">
                                <!-- Icono de la categoría -->
                                <div class="category-icon w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-layer-group text-2xl text-white"></i>
                                </div>
                                
                                <!-- Información de la categoría -->
                                <h3 class="text-xl font-bold text-white mb-2">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </h3>
                                
                                <p class="text-gray-300 text-sm mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($category['description']); ?>
                                </p>
                                
                                <!-- Badge del formato -->
                                <div class="mb-4">
                                    <span class="inline-block px-3 py-1 bg-purple-500/20 text-purple-300 rounded-full text-xs font-medium">
                                        <?php echo htmlspecialchars($category['format_type'] ?? 'Liga'); ?>
                                    </span>
                                </div>
                                
                                <!-- Botón de administrar -->
                                <a href="tournament-subcategory.php?tournament_id=<?php echo $tournament_id; ?>&category_id=<?php echo $category['id']; ?>"
                                    class="inline-block w-full px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors font-medium">
                                    <i class="fas fa-cog mr-2"></i>
                                    Administrar
                                </a>
                                
                                <!-- Información adicional -->
                                <div class="mt-3 text-xs text-gray-400">
                                    <i class="fas fa-users mr-1"></i>
                                    0 equipos registrados
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <!-- Estado vacío -->
                    <div class="text-center py-12">
                        <div class="w-24 h-24 bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-layer-group text-3xl text-gray-400"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-300 mb-2">No hay categorías creadas</h3>
                        <p class="text-gray-400 mb-6">Crea tu primera categoría para comenzar a organizar tu torneo</p>
                        <button onclick="document.getElementById('categoryName').focus()" 
                            class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            Crear Primera Categoría
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Image Upload Modal -->
            <div id="imageUploadModal"
                class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-[#1E293B] p-6 rounded-lg w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Cambiar Imagen Portada de Torneo</h2>
                    <form id="imageUploadForm" class="space-y-4">
                        <div class="bg-gray-700 p-4 rounded-lg">
                            <input type="file" id="tournamentImage" name="tournamentImage" accept="image/*"
                                class="hidden" required>
                            <label for="tournamentImage"
                                class="inline-block px-4 py-2 bg-gray-600 text-white rounded cursor-pointer hover:bg-gray-500">
                                Seleccionar archivo
                            </label>
                            <span id="selectedFileName" class="ml-2 text-gray-300">
                                Ningún archivo seleccionado
                            </span>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="closeImageModal()"
                                class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">
                                Cancelar
                            </button>
                            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">
                                Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Logo Upload Modal -->
            <div id="logoUploadModal"
                class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-[#1E293B] p-6 rounded-lg w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Cambiar Logo del Torneo</h2>
                    <form id="logoUploadForm" class="space-y-4">
                        <div class="bg-gray-700 p-4 rounded-lg">
                            <input type="file" id="logo" name="logo" accept="image/*" class="hidden" required>
                            <label for="logo"
                                class="inline-block px-4 py-2 bg-gray-600 text-white rounded cursor-pointer hover:bg-gray-500">
                                Seleccionar archivo
                            </label>
                            <span id="selectedLogoName" class="ml-2 text-gray-300">Ningún archivo seleccionado</span>
                        </div>

                        <input type="hidden" id="tournamentId" name="tournament_id"
                            value="<?php echo $tournament['id']; ?>">

                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="closeLogoModal()"
                                class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">
                                Cancelar
                            </button>
                            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">
                                Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                // Toggle sidebar
                document.getElementById('toggleSidebar').addEventListener('click', function () {
                    document.getElementById('sidebar').classList.toggle('collapsed');
                    document.getElementById('navbar').classList.toggle('collapsed');
                    document.getElementById('content').classList.toggle('collapsed');
                });

                // Create category form
                document.getElementById('createCategoryForm').addEventListener('submit', function (event) {
                    event.preventDefault();

                    const categoryName = document.getElementById('categoryName').value;
                    const categoryDescription = document.getElementById('categoryDescription').value;

                    if (!categoryName || !categoryDescription) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Campos requeridos',
                            text: 'Por favor, complete todos los campos',
                            background: '#1a1d24',
                            color: '#ffffff'
                        });
                        return;
                    }

                    fetch('../controllers/create_category_simple.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            name: categoryName,
                            description: categoryDescription,
                            tournament_id: <?php echo $tournament_id; ?>
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: 'Categoría creada exitosamente',
                                background: '#1a1d24',
                                color: '#ffffff'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message,
                                background: '#1a1d24',
                                color: '#ffffff'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Hubo un problema al crear la categoría',
                            background: '#1a1d24',
                            color: '#ffffff'
                        });
                    });
                });

                // Image upload functions
                function openImageModal() {
                    document.getElementById('imageUploadModal').classList.remove('hidden');
                    document.getElementById('imageUploadModal').classList.add('flex');
                }

                function closeImageModal() {
                    document.getElementById('imageUploadModal').classList.add('hidden');
                    document.getElementById('imageUploadModal').classList.remove('flex');
                }

                function openLogoModal() {
                    const modal = document.getElementById('logoUploadModal');
                    if (modal) {
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    }
                }

                function closeLogoModal() {
                    const modal = document.getElementById('logoUploadModal');
                    if (modal) {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                        document.getElementById('selectedLogoName').textContent = 'Ningún archivo seleccionado';
                        document.getElementById('logo').value = '';
                    }
                }

                // File input handlers
                document.getElementById('tournamentImage').addEventListener('change', function (e) {
                    const fileName = e.target.files[0]?.name || 'Ningún archivo seleccionado';
                    document.getElementById('selectedFileName').textContent = fileName;
                });

                document.getElementById('logo').addEventListener('change', function () {
                    const selectedFileName = this.files[0] ? this.files[0].name : 'Ningún archivo seleccionado';
                    document.getElementById('selectedLogoName').textContent = selectedFileName;
                });

                // Image upload form
                document.getElementById('imageUploadForm').addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const formData = new FormData();
                    const imageFile = document.getElementById('tournamentImage').files[0];
                    formData.append('image', imageFile);
                    formData.append('tournament_id', '<?php echo $tournament_id; ?>');

                    try {
                        const response = await fetch('../controllers/upload_tournament_image.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();

                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: 'Imagen actualizada exitosamente',
                                background: '#1a1d24',
                                color: '#ffffff'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Error al actualizar la imagen: ' + data.message,
                                background: '#1a1d24',
                                color: '#ffffff'
                            });
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al subir la imagen',
                            background: '#1a1d24',
                            color: '#ffffff'
                        });
                    }
                });

                // Logo upload form
                document.getElementById('logoUploadForm').addEventListener('submit', async function (event) {
                    event.preventDefault();

                    const formData = new FormData(this);

                    try {
                        const response = await fetch('../controllers/upload_tournament_logo.php', {
                            method: 'POST',
                            body: formData,
                        });

                        const result = await response.json();

                        if (result.success) {
                            const logoElement = document.querySelector('#tournamentLogo img');
                            if (logoElement) {
                                logoElement.src = '../public/' + result.logo_url;
                            } else {
                                const newImg = document.createElement('img');
                                newImg.src = '../public/' + result.logo_url;
                                newImg.alt = 'Logo del torneo';
                                newImg.className = 'w-full h-full object-cover';

                                document.getElementById('tournamentLogo').innerHTML = '';
                                document.getElementById('tournamentLogo').appendChild(newImg);
                            }

                            closeLogoModal();
                            
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: 'Logo actualizado exitosamente',
                                background: '#1a1d24',
                                color: '#ffffff'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Error al actualizar el logo.',
                                background: '#1a1d24',
                                color: '#ffffff'
                            });
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al subir el logo.',
                            background: '#1a1d24',
                            color: '#ffffff'
                        });
                    }
                });
            </script>
        </div>
    </div>
</body>

</html>