<?php
require_once '../app/models/Auth.php';
require_once '../app/config.php';
require_once '../app/core/Database.php';
require_once '../app/models/Building.php';
require_once '../app/models/Room.php';
require_once '../app/models/User.php';

$database = new Database();
$db_conn = $database->getConnection();
$building = new Building($db_conn);
$room = new Room($db_conn);
$user = new User($db_conn);

$userEmail = htmlspecialchars($_SESSION['email'] ?? '');
$username = htmlspecialchars($_SESSION['username'] ?? '');
$pageTitle = 'Gestion des Bâtiments';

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
    $sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'asc';
    
    // Construction de la requête avec comptage des salles
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(b.name LIKE ?)";
        $params[] = "%$search%";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Déterminer l'ordre de tri
    $order_clause = $sort_order === 'desc' ? 'ORDER BY b.name DESC' : 'ORDER BY b.name ASC';
    
    // Requête pour compter le total
    $count_query = "SELECT COUNT(*) as total FROM buildings b $where_clause";
    $count_stmt = $db_conn->prepare($count_query);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Requête principale avec comptage des salles
    $query = "SELECT b.*, 
                     COALESCE(COUNT(r.id), 0) as room_count 
              FROM buildings b 
              LEFT JOIN rooms r ON b.id = r.building_id 
              $where_clause 
              GROUP BY b.id 
              $order_clause 
              LIMIT ? OFFSET ?";
    $stmt = $db_conn->prepare($query);
    $all_params = array_merge($params, [$limit, $offset]);
    $types = str_repeat('s', count($params)) . 'ii';
    $stmt->bind_param($types, ...$all_params);
    $stmt->execute();
    $buildings_result = $stmt->get_result();
    $buildings = $buildings_result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'buildings' => $buildings,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'limit' => $limit,
        'offset' => $offset
    ]);
    exit;
}

// Pour le chargement initial avec comptage des salles
$query = "SELECT b.*, 
                 COALESCE(COUNT(r.id), 0) as room_count 
          FROM buildings b 
          LEFT JOIN rooms r ON b.id = r.building_id 
          GROUP BY b.id 
          ORDER BY b.name ASC";
$stmt = $db_conn->prepare($query);
$stmt->execute();
$buildings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$total_records = count($buildings);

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
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 min-h-screen">
    <div class="flex h-screen">
        <?php include 'templates/sidebar.php'; ?>

        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <?php include 'templates/navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- Messages de notification -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative animate-fade-in" role="alert">
                        <span class="block sm:inline"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative animate-fade-in" role="alert">
                        <span class="block sm:inline"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                    </div>
                <?php endif; ?>

                <!-- En-tête avec statistiques -->
                <div class="animate-fade-in">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900 mb-2">Gestion des Bâtiments</h1>
                            <p class="text-gray-600">Gérez vos bâtiments et leurs salles avec des outils modernes</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="bg-white rounded-lg px-4 py-2 shadow-sm border">
                                <span class="text-sm text-gray-500">Total:</span>
                                <span id="total-count" class="font-semibold text-blue-600 ml-1"><?php echo $total_records; ?></span>
                            </div>
                            <button id="add-building-btn" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-6 rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 flex items-center group">
                                <i class="fas fa-plus mr-2 group-hover:rotate-90 transition-transform duration-200"></i>
                                Nouveau Bâtiment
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
                                           placeholder="Rechercher par nom..." 
                                           class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                                </div>
                            </div>
                            
                            <!-- Tri par nom -->
                            <div>
                                <select id="sort-filter" class="block w-full py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="asc">Nom A → Z</option>
                                    <option value="desc">Nom Z → A</option>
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

                <!-- Tableau des bâtiments -->
                <div id="buildings-container" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-slide-up">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1">
                                            <span>Bâtiment</span>
                                            <i id="sort-icon" class="fas fa-sort-alpha-down text-blue-500"></i>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-door-open mr-1"></i>Salles
                                    </th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="buildings-tbody" class="bg-white divide-y divide-gray-200">
                                <?php if (count($buildings) > 0): ?>
                                    <?php foreach ($buildings as $index => $row): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-orange-400 to-orange-600 flex items-center justify-center">
                                                            <i class="fas fa-building text-white text-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($row['name']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                                        <?php echo $row['room_count']; ?> salle<?php echo $row['room_count'] > 1 ? 's' : ''; ?>
                                                    </span>
                                                    <button class="manage-rooms-btn text-blue-600 hover:text-blue-800 p-1 rounded transition-colors duration-200" 
                                                            data-building-id="<?php echo $row['id']; ?>"
                                                            data-building-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                            title="Gérer les salles">
                                                        <i class="fas fa-cog text-sm"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                                            data-id="<?php echo $row['id']; ?>" 
                                                            data-name="<?php echo htmlspecialchars($row['name']); ?>" 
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
                                        <td colspan="4" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center space-y-3">
                                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                                    <i class="fas fa-search text-gray-400 text-xl"></i>
                                                </div>
                                                <p class="text-gray-500 text-lg">Aucun bâtiment trouvé</p>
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

    <!-- Modal pour ajouter/modifier un bâtiment -->
    <div id="building-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg transform transition-all duration-300 ease-out scale-95 opacity-0" id="modal-content">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 id="modal-title" class="text-xl font-semibold text-gray-900">Ajouter un Bâtiment</h3>
                    <button id="close-modal-btn" class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="building-form" action="../logic/building_actions.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" id="building-id" name="id">
                <input type="hidden" id="action" name="action" value="create">

                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-building mr-2 text-blue-500"></i>Nom du Bâtiment
                    </label>
                    <input type="text" id="name" name="name" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                           placeholder="Entrez le nom du bâtiment" required>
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

    <!-- Modal pour gérer les salles -->
    <div id="rooms-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden transform transition-all duration-300 ease-out scale-95 opacity-0" id="rooms-modal-content">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 id="rooms-modal-title" class="text-xl font-semibold text-gray-900">Gestion des Salles</h3>
                    <button id="close-rooms-modal-btn" class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
                <!-- Formulaire d'ajout/modification de salle -->
                <div class="mb-6 bg-gray-50 rounded-lg p-4">
                    <h4 id="room-form-title" class="text-lg font-medium text-gray-900 mb-4">Ajouter une nouvelle salle</h4>
                    <form id="room-form" action="../logic/room_actions.php" method="POST" class="flex gap-3">
                        <input type="hidden" id="room-building-id" name="building_id">
                        <input type="hidden" id="room-action" name="action" value="create">
                        <input type="hidden" id="room-id" name="id">
                        
                        <div class="flex-1">
                            <input type="text" id="room-name" name="name" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                   placeholder="Nom de la salle" required>
                        </div>
                        <button type="button" id="room-cancel-btn" class="hidden bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">
                            <i class="fas fa-times mr-2"></i>Annuler
                        </button>
                        <button type="submit" id="room-submit-btn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">
                            <i class="fas fa-plus mr-2"></i><span id="room-submit-text">Ajouter</span>
                        </button>
                    </form>
                </div>

                <!-- Liste des salles -->
                <div>
                    <h4 class="text-lg font-medium text-gray-900 mb-4">Salles existantes</h4>
                    <div id="rooms-list" class="space-y-2">
                        <!-- Les salles seront chargées dynamiquement -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression des bâtiments -->
    <div id="delete-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all duration-300 ease-out scale-95 opacity-0" id="delete-modal-content">
            <div class="p-6 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Confirmer la suppression</h3>
                <div id="delete-message" class="text-gray-600 mb-6">
                    <!-- Le message sera généré dynamiquement -->
                </div>
                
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

    <!-- Modal de confirmation de suppression des salles -->
    <div id="delete-room-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all duration-300 ease-out scale-95 opacity-0" id="delete-room-modal-content">
            <div class="p-6 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-door-open text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Confirmer la suppression</h3>
                <p class="text-gray-600 mb-6">Êtes-vous sûr de vouloir supprimer la salle "<span id="delete-room-name" class="font-semibold"></span>" ? Cette action est irréversible.</p>
                
                <div class="flex items-center justify-center space-x-3">
                    <button type="button" id="cancel-delete-room-btn" 
                            class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors duration-200 font-medium">
                        Annuler
                    </button>
                    <button type="button" id="confirm-delete-room-btn" 
                            class="px-6 py-3 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white rounded-lg transition-all duration-200 font-medium shadow-lg hover:shadow-xl">
                        <i class="fas fa-trash mr-2"></i>
                        Supprimer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let currentPage = 1;
        let currentLimit = 10;
        let searchTimeout;
        let isEditingRoom = false;

        // Éléments du DOM
        const searchInput = document.getElementById('search-input');
        const sortFilter = document.getElementById('sort-filter');
        const limitSelect = document.getElementById('limit-select');
        const resetFiltersBtn = document.getElementById('reset-filters');
        const loadingIndicator = document.getElementById('loading-indicator');
        const buildingsContainer = document.getElementById('buildings-container');
        const buildingsTbody = document.getElementById('buildings-tbody');
        const totalCount = document.getElementById('total-count');
        const paginationInfo = document.getElementById('pagination-info');
        const paginationNav = document.getElementById('pagination-nav');
        const sortIcon = document.getElementById('sort-icon');

        // Éléments des modals
        const modal = document.getElementById('building-modal');
        const modalContent = document.getElementById('modal-content');
        const modalTitle = document.getElementById('modal-title');
        const buildingId = document.getElementById('building-id');
        const action = document.getElementById('action');
        const nameInput = document.getElementById('name');
        const submitText = document.getElementById('submit-text');
        
        const deleteModal = document.getElementById('delete-modal');
        const deleteModalContent = document.getElementById('delete-modal-content');
        const deleteBuildingName = document.getElementById('delete-building-name');
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
        const deleteMessage = document.getElementById('delete-message');

        // Éléments du modal des salles
        const roomsModal = document.getElementById('rooms-modal');
        const roomsModalContent = document.getElementById('rooms-modal-content');
        const roomsModalTitle = document.getElementById('rooms-modal-title');
        const roomBuildingId = document.getElementById('room-building-id');
        const roomsList = document.getElementById('rooms-list');

        // Éléments du formulaire des salles
        const roomFormTitle = document.getElementById('room-form-title');
        const roomAction = document.getElementById('room-action');
        const roomId = document.getElementById('room-id');
        const roomNameInput = document.getElementById('room-name');
        const roomSubmitBtn = document.getElementById('room-submit-btn');
        const roomSubmitText = document.getElementById('room-submit-text');
        const roomCancelBtn = document.getElementById('room-cancel-btn');

        // Éléments du modal de suppression des salles
        const deleteRoomModal = document.getElementById('delete-room-modal');
        const deleteRoomModalContent = document.getElementById('delete-room-modal-content');
        const deleteRoomName = document.getElementById('delete-room-name');
        const confirmDeleteRoomBtn = document.getElementById('confirm-delete-room-btn');

        // Fonction pour mettre à jour l'icône de tri
        function updateSortIcon() {
            const sortValue = sortFilter.value;
            if (sortValue === 'desc') {
                sortIcon.className = 'fas fa-sort-alpha-up text-blue-500';
            } else {
                sortIcon.className = 'fas fa-sort-alpha-down text-blue-500';
            }
        }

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
        async function loadBuildings(page = 1, showLoading = true) {
            if (showLoading) {
                loadingIndicator.classList.remove('hidden');
                buildingsContainer.classList.add('opacity-50');
            }

            const params = new URLSearchParams({
                ajax: '1',
                page: page,
                limit: currentLimit,
                search: searchInput.value,
                sort: sortFilter.value
            });

            try {
                const response = await fetch(`?${params}`);
                const data = await response.json();
                
                updateTable(data.buildings);
                updatePagination(data);
                updateStats(data);
                updateSortIcon();
                currentPage = page;
                
            } catch (error) {
                console.error('Erreur lors du chargement:', error);
                alert('Erreur lors du chargement des données');
            } finally {
                if (showLoading) {
                    loadingIndicator.classList.add('hidden');
                    buildingsContainer.classList.remove('opacity-50');
                }
            }
        }

        // Fonction pour charger les salles d'un bâtiment
        async function loadRooms(buildingId) {
            try {
                const response = await fetch(`../logic/room_actions.php?action=get_rooms&building_id=${buildingId}`);
                const rooms = await response.json();
                
                if (rooms.length === 0) {
                    roomsList.innerHTML = `
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-door-open text-3xl mb-2"></i>
                            <p>Aucune salle dans ce bâtiment</p>
                        </div>
                    `;
                    return;
                }

                roomsList.innerHTML = rooms.map(room => `
                    <div class="flex items-center justify-between bg-white border border-gray-200 rounded-lg p-3 hover:bg-gray-50 transition-colors duration-200">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-door-open text-blue-600 text-sm"></i>
                            </div>
                            <span class="font-medium text-gray-900">${escapeHtml(room.name)}</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button class="edit-room-btn text-blue-600 hover:text-blue-800 p-1 rounded transition-colors duration-200" 
                                    data-room-id="${room.id}" 
                                    data-room-name="${escapeHtml(room.name)}"
                                    title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="delete-room-btn text-red-600 hover:text-red-800 p-1 rounded transition-colors duration-200" 
                                    data-room-id="${room.id}"
                                    data-room-name="${escapeHtml(room.name)}"
                                    title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `).join('');

                // Attacher les événements pour les salles
                attachRoomEvents();
                
            } catch (error) {
                console.error('Erreur lors du chargement des salles:', error);
                roomsList.innerHTML = `
                    <div class="text-center py-8 text-red-500">
                        <i class="fas fa-exclamation-triangle text-3xl mb-2"></i>
                        <p>Erreur lors du chargement des salles</p>
                    </div>
                `;
            }
        }

        // Fonction pour entrer en mode édition
        function enterEditMode(roomIdValue, roomName) {
            isEditingRoom = true;
            
            // Mettre à jour le formulaire
            roomFormTitle.textContent = 'Modifier la salle';
            roomAction.value = 'update';
            roomId.value = roomIdValue;
            roomNameInput.value = roomName;
            
            // Changer les boutons
            roomSubmitText.textContent = 'Modifier';
            roomSubmitBtn.querySelector('i').className = 'fas fa-save mr-2';
            roomCancelBtn.classList.remove('hidden');
            
            // Focus sur l'input
            roomNameInput.focus();
            roomNameInput.select();
        }

        // Fonction pour sortir du mode édition
        function exitEditMode() {
            isEditingRoom = false;
            
            // Réinitialiser le formulaire
            roomFormTitle.textContent = 'Ajouter une nouvelle salle';
            roomAction.value = 'create';
            roomId.value = '';
            roomNameInput.value = '';
            
            // Réinitialiser les boutons
            roomSubmitText.textContent = 'Ajouter';
            roomSubmitBtn.querySelector('i').className = 'fas fa-plus mr-2';
            roomCancelBtn.classList.add('hidden');
        }

        // Fonction pour attacher les événements des salles
        function attachRoomEvents() {
            // Événements de modification des salles
            document.querySelectorAll('.edit-room-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const roomIdValue = button.dataset.roomId;
                    const roomName = button.dataset.roomName;
                    
                    // Passer en mode édition
                    enterEditMode(roomIdValue, roomName);
                });
            });

            // Événements de suppression des salles
            document.querySelectorAll('.delete-room-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const roomIdValue = button.dataset.roomId;
                    const roomName = button.dataset.roomName || 'cette salle';
                    
                    // Afficher le modal de confirmation
                    deleteRoomName.textContent = roomName;
                    confirmDeleteRoomBtn.dataset.roomId = roomIdValue;
                    showModal(deleteRoomModal, deleteRoomModalContent);
                });
            });
        }

        // Fonction pour supprimer une salle
        async function deleteRoom(roomIdValue) {
            try {
                const response = await fetch(`../logic/room_actions.php?action=delete&id=${roomIdValue}`, {
                    method: 'GET'
                });
                
                // Recharger les salles et le tableau principal
                loadRooms(roomBuildingId.value);
                loadBuildings(currentPage, false);
                
                // Masquer le modal
                hideModal(deleteRoomModal, deleteRoomModalContent);
                
            } catch (error) {
                console.error('Erreur lors de la suppression:', error);
                alert('Erreur lors de la suppression de la salle');
            }
        }

        // Fonction pour mettre à jour le tableau
        function updateTable(buildings) {
            if (buildings.length === 0) {
                buildingsTbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center space-y-3">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-search text-gray-400 text-xl"></i>
                                </div>
                                <p class="text-gray-500 text-lg">Aucun bâtiment trouvé</p>
                                <p class="text-gray-400 text-sm">Essayez de modifier vos critères de recherche</p>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }

            buildingsTbody.innerHTML = buildings.map((building, index) => `
                <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: ${index * 0.1}s">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 h-10 w-10">
                                <div class="h-10 w-10 rounded-full bg-gradient-to-r from-orange-400 to-orange-600 flex items-center justify-center">
                                    <i class="fas fa-building text-white text-sm"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-semibold text-gray-900">${escapeHtml(building.name)}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <div class="flex items-center justify-center space-x-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                ${building.room_count} salle${building.room_count > 1 ? 's' : ''}
                            </span>
                            <button class="manage-rooms-btn text-blue-600 hover:text-blue-800 p-1 rounded transition-colors duration-200" 
                                    data-building-id="${building.id}"
                                    data-building-name="${escapeHtml(building.name)}"
                                    title="Gérer les salles">
                                <i class="fas fa-cog text-sm"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <div class="flex items-center justify-center space-x-2">
                            <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                    data-id="${building.id}" 
                                    data-name="${escapeHtml(building.name)}" 
                                    title="Modifier">
                                <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                            </button>
                            <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                    data-id="${building.id}"
                                    data-name="${escapeHtml(building.name)}"
                                    title="Supprimer">
                                <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');

            // Réattacher les événements
            attachTableEvents();
        }

        // Fonction pour mettre à jour la pagination
        function updatePagination(data) {
            const { total_records, total_pages, current_page, limit, offset } = data;
            
            // Mettre à jour les informations
            const start = offset + 1;
            const end = Math.min(offset + limit, total_records);
            paginationInfo.textContent = `Affichage de ${start} à ${end} sur ${total_records} résultats`;

            // Générer la navigation
            if (total_pages <= 1) {
                paginationNav.innerHTML = '';
                return;
            }

            let paginationHTML = '';

            // Bouton précédent
            if (current_page > 1) {
                paginationHTML += `
                    <button onclick="loadBuildings(1)" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                    <button onclick="loadBuildings(${current_page - 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-left"></i>
                    </button>
                `;
            }

            // Pages
            const start_page = Math.max(1, current_page - 2);
            const end_page = Math.min(total_pages, current_page + 2);

            for (let i = start_page; i <= end_page; i++) {
                const isActive = i === current_page;
                paginationHTML += `
                    <button onclick="loadBuildings(${i})" class="px-3 py-2 text-sm ${isActive ? 'bg-blue-600 text-white' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'} rounded-lg transition-colors duration-200">
                        ${i}
                    </button>
                `;
            }

            // Bouton suivant
            if (current_page < total_pages) {
                paginationHTML += `
                    <button onclick="loadBuildings(${current_page + 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-right"></i>
                    </button>
                    <button onclick="loadBuildings(${total_pages})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-double-right"></i>
                    </button>
                `;
            }

            paginationNav.innerHTML = paginationHTML;
        }

        // Fonction pour mettre à jour les statistiques
        function updateStats(data) {
            totalCount.textContent = data.total_records;
        }

        // Fonction utilitaire pour échapper le HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Fonction pour attacher les événements du tableau
        function attachTableEvents() {
            // Événements de modification
            document.querySelectorAll('.edit-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const id = button.dataset.id;
                    const name = button.dataset.name;

                    modalTitle.textContent = 'Modifier un Bâtiment';
                    action.value = 'update';
                    buildingId.value = id;
                    nameInput.value = name;
                    submitText.textContent = 'Modifier';
                    
                    showModal(modal, modalContent);
                    nameInput.focus();
                });
            });

            // Événements de suppression
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', async (e) => {
                    e.preventDefault();
                    const id = button.dataset.id;
                    const name = button.dataset.name;
                    
                    try {
                        // Récupérer le nombre de salles
                        const response = await fetch(`../logic/building_actions.php?action=get_room_count&id=${id}`);
                        const data = await response.json();
                        const roomCount = data.room_count;
                        
                        // Générer le message approprié
                        let message;
                        if (roomCount > 0) {
                            message = `Êtes-vous sûr de vouloir supprimer le bâtiment "<span class="font-semibold">${escapeHtml(name)}</span>" ?<br><br>
                                      <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mt-3">
                                          <div class="flex items-center">
                                              <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>
                                              <span class="text-yellow-800 font-medium">Attention :</span>
                                          </div>
                                          <p class="text-yellow-700 mt-1">Ce bâtiment contient <strong>${roomCount} salle${roomCount > 1 ? 's' : ''}</strong>. 
                                          Toutes les salles seront également supprimées.</p>
                                      </div><br>
                                      Cette action est irréversible.`;
                        } else {
                            message = `Êtes-vous sûr de vouloir supprimer le bâtiment "<span class="font-semibold">${escapeHtml(name)}</span>" ? Cette action est irréversible.`;
                        }
                        
                        deleteMessage.innerHTML = message;
                        confirmDeleteBtn.href = `../logic/building_actions.php?action=delete&id=${id}`;
                        showModal(deleteModal, deleteModalContent);
                        
                    } catch (error) {
                        console.error('Erreur lors de la récupération du nombre de salles:', error);
                        // En cas d'erreur, afficher le message simple
                        deleteMessage.innerHTML = `Êtes-vous sûr de vouloir supprimer le bâtiment "<span class="font-semibold">${escapeHtml(name)}</span>" ? Cette action est irréversible.`;
                        confirmDeleteBtn.href = `../logic/building_actions.php?action=delete&id=${id}`;
                        showModal(deleteModal, deleteModalContent);
                    }
                });
            });

            // Événements de gestion des salles
            document.querySelectorAll('.manage-rooms-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const buildingIdValue = button.dataset.buildingId;
                    const buildingName = button.dataset.buildingName;
                    
                    roomsModalTitle.textContent = `Gestion des Salles - ${buildingName}`;
                    roomBuildingId.value = buildingIdValue;
                    
                    showModal(roomsModal, roomsModalContent);
                    loadRooms(buildingIdValue);
                    
                    // Réinitialiser le formulaire des salles
                    exitEditMode();
                });
            });
        }

        // Événements de recherche et filtrage
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadBuildings(1);
            }, 300);
        });

        sortFilter.addEventListener('change', () => {
            currentPage = 1;
            loadBuildings(1);
        });

        limitSelect.addEventListener('change', () => {
            currentLimit = parseInt(limitSelect.value);
            currentPage = 1;
            loadBuildings(1);
        });

        resetFiltersBtn.addEventListener('click', () => {
            searchInput.value = '';
            sortFilter.value = 'asc';
            limitSelect.value = '10';
            currentLimit = 10;
            currentPage = 1;
            loadBuildings(1);
        });

        // Événements des modals
        document.getElementById('add-building-btn').addEventListener('click', () => {
            modalTitle.textContent = 'Ajouter un Bâtiment';
            action.value = 'create';
            buildingId.value = '';
            nameInput.value = '';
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

        document.getElementById('close-rooms-modal-btn').addEventListener('click', () => {
            hideModal(roomsModal, roomsModalContent);
            exitEditMode();
        });

        document.getElementById('cancel-delete-btn').addEventListener('click', () => {
            hideModal(deleteModal, deleteModalContent);
        });

        // Gestion du bouton annuler pour les salles
        roomCancelBtn.addEventListener('click', () => {
            exitEditMode();
        });

        // Gestion de la confirmation de suppression des salles
        confirmDeleteRoomBtn.addEventListener('click', () => {
            const roomIdValue = confirmDeleteRoomBtn.dataset.roomId;
            deleteRoom(roomIdValue);
        });

        document.getElementById('cancel-delete-room-btn').addEventListener('click', () => {
            hideModal(deleteRoomModal, deleteRoomModalContent);
        });

        // Fermeture des modals en cliquant à l'extérieur
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal(modal, modalContent);
            }
        });

        roomsModal.addEventListener('click', (e) => {
            if (e.target === roomsModal) {
                hideModal(roomsModal, roomsModalContent);
                exitEditMode();
            }
        });

        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) {
                hideModal(deleteModal, deleteModalContent);
            }
        });

        deleteRoomModal.addEventListener('click', (e) => {
            if (e.target === deleteRoomModal) {
                hideModal(deleteRoomModal, deleteRoomModalContent);
            }
        });

        // Fermeture des modals avec la touche Échap
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!modal.classList.contains('hidden')) {
                    hideModal(modal, modalContent);
                }
                if (!roomsModal.classList.contains('hidden')) {
                    hideModal(roomsModal, roomsModalContent);
                    exitEditMode();
                }
                if (!deleteModal.classList.contains('hidden')) {
                    hideModal(deleteModal, deleteModalContent);
                }
                if (!deleteRoomModal.classList.contains('hidden')) {
                    hideModal(deleteRoomModal, deleteRoomModalContent);
                }
                
                // Sortir du mode édition si on appuie sur Échap
                if (isEditingRoom) {
                    exitEditMode();
                }
            }
        });

        // Gestion du formulaire d'ajout/modification de salle
        document.getElementById('room-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('../logic/room_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                // Recharger les salles et le tableau principal
                loadRooms(roomBuildingId.value);
                loadBuildings(currentPage, false);
                
                // Sortir du mode édition et réinitialiser le formulaire
                exitEditMode();
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'opération sur la salle');
            });
        });

        // Attacher les événements initiaux
        attachTableEvents();
        updateSortIcon();

        // Recharger après ajout/modification/suppression
        document.getElementById('building-form').addEventListener('submit', function(e) {
            setTimeout(() => {
                loadBuildings(currentPage, false);
                hideModal(modal, modalContent);
            }, 1000);
        });
    </script>
</body>
</html>
