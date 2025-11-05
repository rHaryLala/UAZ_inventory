<?php
require_once '../app/models/Auth.php';
require_once '../app/config.php';
require_once '../app/core/Database.php';
require_once '../app/models/Service.php';
require_once '../app/models/User.php';

$database = new Database();
$db_conn = $database->getConnection();
$service = new Service($db_conn);
$user = new User($db_conn);

$userEmail = htmlspecialchars($_SESSION['email'] ?? '');
$username = htmlspecialchars($_SESSION['username'] ?? '');
$pageTitle = 'Gestion des Services';

$initials = '';
if (!empty($username)) {
    $initials = strtoupper(substr($username, 0, 2));
}

// Si c'est une requête AJAX, on traite et retourne le JSON
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');
    
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(5, min(50, intval($_GET['limit']))) : 10;
    $offset = ($page - 1) * $limit;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    
    // Construction de la requête avec filtres
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(s.name LIKE ? OR s.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status_filter)) {
        if ($status_filter === 'with_responsable') {
            $where_conditions[] = "s.user_id IS NOT NULL";
        } elseif ($status_filter === 'without_responsable') {
            $where_conditions[] = "s.user_id IS NULL";
        }
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Requête pour compter le total
    $count_query = "SELECT COUNT(*) as total FROM services s LEFT JOIN users u ON s.user_id = u.id $where_clause";
    $count_stmt = $db_conn->prepare($count_query);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Requête principale avec pagination
    $query = "SELECT s.*, u.username as responsable_name FROM services s 
              LEFT JOIN users u ON s.user_id = u.id 
              $where_clause 
              ORDER BY s.name ASC 
              LIMIT ? OFFSET ?";
    $stmt = $db_conn->prepare($query);
    $all_params = array_merge($params, [$limit, $offset]);
    $types = str_repeat('s', count($params)) . 'ii';
    $stmt->bind_param($types, ...$all_params);
    $stmt->execute();
    $services_result = $stmt->get_result();
    $services = $services_result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'services' => $services,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'limit' => $limit,
        'offset' => $offset
    ]);
    exit;
}

// Pour le chargement initial
$services_result = $service->read();
$services = $services_result->fetch_all(MYSQLI_ASSOC);
$total_records = count($services);

$responsables_result = $user->getResponsables();
$responsables = $responsables_result->fetch_all(MYSQLI_ASSOC);

include 'templates/header.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                        'pulse-soft': 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                        'spin-slow': 'spin 2s linear infinite',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 h-screen">
    <div class="flex h-screen">
        <?php include 'templates/sidebar.php'; ?>

        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <?php include 'templates/navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6 space-y-6 flex-1">
                <!-- En-tête avec statistiques -->
                <div class="animate-fade-in">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900 mb-2">Gestion des Services</h1>
                            <p class="text-gray-600">Gérez vos services avec des outils modernes</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="bg-white rounded-lg px-4 py-2 shadow-sm border">
                                <span class="text-sm text-gray-500">Total:</span>
                                <span id="total-count" class="font-semibold text-blue-600 ml-1"><?php echo $total_records; ?></span>
                            </div>
                            <button id="add-service-btn" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-6 rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 flex items-center group">
                                <i class="fas fa-plus mr-2 group-hover:rotate-90 transition-transform duration-200"></i>
                                Nouveau Service
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche et filtres -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 animate-slide-up">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Recherche -->
                            <div>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-search text-gray-400"></i>
                                    </div>
                                    <input type="text" id="search-input" 
                                           placeholder="Rechercher par nom ou description..." 
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                                </div>
                            </div>
                            
                            <!-- Filtre par statut -->
                            <div>
                                <select id="status-filter" class="block w-full py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">Tous les statuts</option>
                                    <option value="with_responsable">Avec responsable</option>
                                    <option value="without_responsable">Sans responsable</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-3">
                            <button id="reset-filters" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2 rounded-lg transition-colors duration-200 flex items-center">
                                <i class="fas fa-times mr-2"></i>
                                Réinitialiser
                            </button>
                            <div class="ml-auto flex items-center gap-2">
                                <label class="text-sm text-gray-600">Afficher:</label>
                                <select id="limit-select" class="border border-gray-300 rounded px-2 py-1 text-sm">
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Indicateur de chargement -->
                <div id="loading-indicator" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
                    <div class="flex items-center justify-center space-x-3">
                        <div class="animate-spin-slow">
                            <i class="fas fa-spinner text-blue-500 text-2xl"></i>
                        </div>
                        <span class="text-gray-600">Chargement en cours...</span>
                    </div>
                </div>

                <!-- Tableau des services -->
                <div id="services-container" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-slide-up">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Service</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Description</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Responsable</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date de création</th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="services-tbody" class="bg-white divide-y divide-gray-200">
                                <?php if (count($services) > 0): ?>
                                    <?php foreach ($services as $index => $row): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-green-400 to-green-600 flex items-center justify-center">
                                                            <i class="fas fa-cogs text-white text-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($row['name']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-600 max-w-xs truncate" title="<?php echo htmlspecialchars($row['description']); ?>">
                                                    <?php echo htmlspecialchars($row['description'] ?: 'Aucune description'); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if (!empty($row['responsable_name'])): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <i class="fas fa-user mr-1"></i>
                                                        <?php echo htmlspecialchars($row['responsable_name']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                        <i class="fas fa-user-slash mr-1"></i>
                                                        Non assigné
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-600">
                                                    <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>
                                                    <?php echo date("d/m/Y", strtotime($row['created_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                                            data-id="<?php echo $row['id']; ?>" 
                                                            data-name="<?php echo htmlspecialchars($row['name']); ?>" 
                                                            data-description="<?php echo htmlspecialchars($row['description']); ?>"
                                                            data-user-id="<?php echo $row['user_id']; ?>"
                                                            title="Modifier">
                                                        <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                                                    </button>
                                                    <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                                            data-id="<?php echo $row['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                            title="Supprimer">
                                                        <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center space-y-3">
                                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                                    <i class="fas fa-search text-gray-400 text-xl"></i>
                                                </div>
                                                <p class="text-gray-500 text-lg">Aucun service trouvé</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                <div id="pagination-container" class="bg-white rounded-xl shadow-sm border border-gray-200 px-6 py-4 animate-slide-up">
                    <div class="flex flex-col sm:flex-row items-center justify-between space-y-3 sm:space-y-0">
                        <div id="pagination-info" class="text-sm text-gray-600">
                            Affichage de 1 à <?php echo min(10, $total_records); ?> sur <?php echo $total_records; ?> résultats
                        </div>
                        
                        <nav id="pagination-nav" class="flex items-center space-x-1">
                            <!-- La pagination sera générée dynamiquement -->
                        </nav>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal pour ajouter/modifier un service -->
    <div id="service-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg transform transition-all duration-300 ease-out scale-95 opacity-0" id="modal-content">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 id="modal-title" class="text-xl font-semibold text-gray-900">Ajouter un Service</h3>
                    <button id="close-modal-btn" class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="service-form" action="../logic/service_actions.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" id="service-id" name="id">
                <input type="hidden" id="action" name="action" value="create">

                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-cogs mr-2 text-blue-500"></i>Nom du Service
                    </label>
                    <input type="text" id="name" name="name" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                           placeholder="Entrez le nom du service" required>
                </div>

                <div>
                    <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-2 text-blue-500"></i>Description
                    </label>
                    <textarea id="description" name="description" rows="3" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none" 
                              placeholder="Description du service"></textarea>
                </div>

                <div>
                    <label for="user_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-blue-500"></i>Responsable
                    </label>
                    <select id="user_id" name="user_id" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                        <option value="">-- Sélectionner un responsable --</option>
                        <?php foreach ($responsables as $responsable): ?>
                            <option value="<?php echo $responsable['id']; ?>"><?php echo htmlspecialchars($responsable['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button type="button" id="cancel-btn" 
                            class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors duration-200 font-medium">
                        Annuler
                    </button>
                    <button type="submit" id="submit-btn" 
                            class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-lg transition-all duration-200 font-medium shadow-lg hover:shadow-xl">
                        <i class="fas fa-save mr-2"></i>
                        <span id="submit-text">Ajouter</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div id="delete-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all duration-300 ease-out scale-95 opacity-0" id="delete-modal-content">
            <div class="p-6 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Confirmer la suppression</h3>
                <p class="text-gray-600 mb-6">Êtes-vous sûr de vouloir supprimer le service "<span id="delete-service-name" class="font-semibold"></span>" ? Cette action est irréversible.</p>
                
                <div class="flex items-center justify-center space-x-3">
                    <button type="button" id="cancel-delete-btn" 
                            class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors duration-200 font-medium">
                        Annuler
                    </button>
                    <a id="confirm-delete-btn" href="#"
                       class="px-6 py-3 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white rounded-lg transition-all duration-200 font-medium shadow-lg hover:shadow-xl">
                        <i class="fas fa-trash mr-2"></i>
                        Supprimer
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let currentPage = 1;
        let currentLimit = 10;
        let searchTimeout;

        // Éléments du DOM
        const searchInput = document.getElementById('search-input');
        const statusFilter = document.getElementById('status-filter');
        const limitSelect = document.getElementById('limit-select');
        const resetFiltersBtn = document.getElementById('reset-filters');
        const loadingIndicator = document.getElementById('loading-indicator');
        const servicesContainer = document.getElementById('services-container');
        const servicesTbody = document.getElementById('services-tbody');
        const totalCount = document.getElementById('total-count');
        const paginationInfo = document.getElementById('pagination-info');
        const paginationNav = document.getElementById('pagination-nav');

        // Éléments des modals
        const modal = document.getElementById('service-modal');
        const modalContent = document.getElementById('modal-content');
        const modalTitle = document.getElementById('modal-title');
        const serviceId = document.getElementById('service-id');
        const action = document.getElementById('action');
        const nameInput = document.getElementById('name');
        const descriptionInput = document.getElementById('description');
        const userIdSelect = document.getElementById('user_id');
        const submitText = document.getElementById('submit-text');
        
        const deleteModal = document.getElementById('delete-modal');
        const deleteModalContent = document.getElementById('delete-modal-content');
        const deleteServiceName = document.getElementById('delete-service-name');
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');

        // Fonction pour afficher un modal
        function showModal(modalElement, contentElement) {
            modalElement.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => {
                contentElement.classList.remove('scale-95', 'opacity-0');
                contentElement.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        // Fonction pour masquer un modal
        function hideModal(modalElement, contentElement) {
            contentElement.classList.remove('scale-100', 'opacity-100');
            contentElement.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modalElement.classList.add('hidden');
                document.body.style.overflow = '';
            }, 300);
        }

        // Fonction pour charger les données via AJAX
        async function loadServices(page = 1, showLoading = true) {
            if (showLoading) {
                loadingIndicator.classList.remove('hidden');
                servicesContainer.classList.add('opacity-50');
            }

            const params = new URLSearchParams({
                ajax: '1',
                page: page,
                limit: currentLimit,
                search: searchInput.value,
                status: statusFilter.value
            });

            try {
                const response = await fetch(`?${params}`);
                const data = await response.json();
                
                updateTable(data.services);
                updatePagination(data);
                updateStats(data);
                currentPage = page;
                
            } catch (error) {
                console.error('Erreur lors du chargement:', error);
                alert('Erreur lors du chargement des données');
            } finally {
                if (showLoading) {
                    loadingIndicator.classList.add('hidden');
                    servicesContainer.classList.remove('opacity-50');
                }
            }
        }

        // Fonction pour mettre à jour le tableau
        function updateTable(services) {
            if (services.length === 0) {
                servicesTbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center space-y-3">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-search text-gray-400 text-xl"></i>
                                </div>
                                <p class="text-gray-500 text-lg">Aucun service trouvé</p>
                                <p class="text-gray-400 text-sm">Essayez de modifier vos critères de recherche</p>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }

            servicesTbody.innerHTML = services.map((service, index) => {
                const responsableHtml = service.responsable_name 
                    ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                         <i class="fas fa-user mr-1"></i>
                         ${escapeHtml(service.responsable_name)}
                       </span>`
                    : `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                         <i class="fas fa-user-slash mr-1"></i>
                         Non assigné
                       </span>`;

                return `
                    <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: ${index * 0.1}s">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-gradient-to-r from-green-400 to-green-600 flex items-center justify-center">
                                        <i class="fas fa-cogs text-white text-sm"></i>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-semibold text-gray-900">${escapeHtml(service.name)}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-600 max-w-xs truncate" title="${escapeHtml(service.description || '')}">
                                ${escapeHtml(service.description || 'Aucune description')}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            ${responsableHtml}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>
                                ${formatDate(service.created_at)}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                        data-id="${service.id}" 
                                        data-name="${escapeHtml(service.name)}" 
                                        data-description="${escapeHtml(service.description || '')}"
                                        data-user-id="${service.user_id || ''}"
                                        title="Modifier">
                                    <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                                </button>
                                <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                        data-id="${service.id}"
                                        data-name="${escapeHtml(service.name)}"
                                        title="Supprimer">
                                    <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            attachTableEvents();
        }

        // Fonction pour mettre à jour la pagination
        function updatePagination(data) {
            const { total_records, total_pages, current_page, limit, offset } = data;
            
            const start = offset + 1;
            const end = Math.min(offset + limit, total_records);
            paginationInfo.textContent = `Affichage de ${start} à ${end} sur ${total_records} résultats`;

            if (total_pages <= 1) {
                paginationNav.innerHTML = '';
                return;
            }

            let paginationHTML = '';

            if (current_page > 1) {
                paginationHTML += `
                    <button onclick="loadServices(1)" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                    <button onclick="loadServices(${current_page - 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-left"></i>
                    </button>
                `;
            }

            const start_page = Math.max(1, current_page - 2);
            const end_page = Math.min(total_pages, current_page + 2);

            for (let i = start_page; i <= end_page; i++) {
                const isActive = i === current_page;
                paginationHTML += `
                    <button onclick="loadServices(${i})" class="px-3 py-2 text-sm ${isActive ? 'bg-blue-600 text-white' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'} rounded-lg transition-colors duration-200">
                        ${i}
                    </button>
                `;
            }

            if (current_page < total_pages) {
                paginationHTML += `
                    <button onclick="loadServices(${current_page + 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-right"></i>
                    </button>
                    <button onclick="loadServices(${total_pages})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-double-right"></i>
                    </button>
                `;
            }

            paginationNav.innerHTML = paginationHTML;
        }

        function updateStats(data) {
            totalCount.textContent = data.total_records;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR');
        }

        function attachTableEvents() {
            document.querySelectorAll('.edit-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const id = button.dataset.id;
                    const serviceName = button.dataset.name;
                    const serviceDescription = button.dataset.description;
                    const userId = button.dataset.userId;

                    modalTitle.textContent = 'Modifier un Service';
                    action.value = 'update';
                    serviceId.value = id;
                    nameInput.value = serviceName;
                    descriptionInput.value = serviceDescription;
                    userIdSelect.value = userId;
                    submitText.textContent = 'Modifier';
                    
                    showModal(modal, modalContent);
                    nameInput.focus();
                });
            });

            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const id = button.dataset.id;
                    const name = button.dataset.name;
                    
                    deleteServiceName.textContent = name;
                    confirmDeleteBtn.href = `../logic/service_actions.php?action=delete&id=${id}`;
                    showModal(deleteModal, deleteModalContent);
                });
            });
        }

        // Événements de recherche et filtrage
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadServices(1);
            }, 300);
        });

        statusFilter.addEventListener('change', () => {
            currentPage = 1;
            loadServices(1);
        });

        limitSelect.addEventListener('change', () => {
            currentLimit = parseInt(limitSelect.value);
            currentPage = 1;
            loadServices(1);
        });

        resetFiltersBtn.addEventListener('click', () => {
            searchInput.value = '';
            statusFilter.value = '';
            limitSelect.value = '10';
            currentLimit = 10;
            currentPage = 1;
            loadServices(1);
        });

        // Événements des modals
        document.getElementById('add-service-btn').addEventListener('click', () => {
            modalTitle.textContent = 'Ajouter un Service';
            action.value = 'create';
            serviceId.value = '';
            nameInput.value = '';
            descriptionInput.value = '';
            userIdSelect.value = '';
            submitText.textContent = 'Ajouter';
            showModal(modal, modalContent);
            nameInput.focus();
        });

        document.getElementById('close-modal-btn').addEventListener('click', () => {
            hideModal(modal, modalContent);
        });

        document.getElementById('cancel-btn').addEventListener('click', () => {
            hideModal(modal, modalContent);
        });

        document.getElementById('cancel-delete-btn').addEventListener('click', () => {
            hideModal(deleteModal, deleteModalContent);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal(modal, modalContent);
            }
        });

        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) {
                hideModal(deleteModal, deleteModalContent);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!modal.classList.contains('hidden')) {
                    hideModal(modal, modalContent);
                }
                if (!deleteModal.classList.contains('hidden')) {
                    hideModal(deleteModal, deleteModalContent);
                }
            }
        });

        attachTableEvents();

        document.getElementById('service-form').addEventListener('submit', function(e) {
            setTimeout(() => {
                loadServices(currentPage, false);
                hideModal(modal, modalContent);
            }, 1000);
        });
    </script>


</body>
</html>