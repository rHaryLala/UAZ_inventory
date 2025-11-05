<?php
require_once '../app/models/Auth.php';
require_once '../app/config.php';
require_once '../app/core/Database.php';
require_once '../app/models/User.php';

$database = new Database();
$db_conn = $database->getConnection();
$user_model = new User($db_conn);

$userEmail = htmlspecialchars($_SESSION['email'] ?? '');
$username = htmlspecialchars($_SESSION['username'] ?? '');
$pageTitle = 'Gestion des Utilisateurs';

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
    
    // Construction de la requête avec filtres
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(username LIKE ? OR email LIKE ? OR role LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Déterminer l'ordre de tri
    $order_clause = $sort_order === 'desc' ? 'ORDER BY username DESC' : 'ORDER BY username ASC';
    
    // Requête pour compter le total
    $count_query = "SELECT COUNT(*) as total FROM users $where_clause";
    $count_stmt = $db_conn->prepare($count_query);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Requête principale avec pagination
    $query = "SELECT * FROM users $where_clause $order_clause LIMIT ? OFFSET ?";
    $stmt = $db_conn->prepare($query);
    $all_params = array_merge($params, [$limit, $offset]);
    $types = str_repeat('s', count($params)) . 'ii';
    $stmt->bind_param($types, ...$all_params);
    $stmt->execute();
    $users_result = $stmt->get_result();
    $users = $users_result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'users' => $users,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'limit' => $limit,
        'offset' => $offset
    ]);
    exit;
}

// Pour le chargement initial
$users_result = $user_model->readAll();
$users = $users_result->fetch_all(MYSQLI_ASSOC);
$total_records = count($users);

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
                            <h1 class="text-3xl font-bold text-gray-900 mb-2">Gestion des Utilisateurs</h1>
                            <p class="text-gray-600">Gérez vos utilisateurs avec des outils modernes</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="bg-white rounded-lg px-4 py-2 shadow-sm border">
                                <span class="text-sm text-gray-500">Total:</span>
                                <span id="total-count" class="font-semibold text-blue-600 ml-1"><?php echo $total_records; ?></span>
                            </div>
                            <button id="add-user-btn" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-6 rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 flex items-center group">
                                <i class="fas fa-plus mr-2 group-hover:rotate-90 transition-transform duration-200"></i>
                                Nouvel Utilisateur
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
                                           placeholder="Rechercher par nom, email ou rôle..." 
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

                <!-- Tableau des utilisateurs -->
                <div id="users-container" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-slide-up">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1">
                                            <span>Utilisateur</span>
                                            <i id="sort-icon" class="fas fa-sort-alpha-down text-blue-500"></i>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Rôle</th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="users-tbody" class="bg-white divide-y divide-gray-200">
                                <?php if (count($users) > 0): ?>
                                    <?php foreach ($users as $index => $row): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-purple-400 to-purple-600 flex items-center justify-center">
                                                            <i class="fas fa-user text-white text-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($row['username']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($row['email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $roleColors = [
                                                    'admin' => 'bg-red-100 text-red-800',
                                                    'responsable' => 'bg-green-100 text-green-800',
                                                    'user' => 'bg-gray-100 text-gray-800'
                                                ];
                                                $roleColor = $roleColors[$row['role']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $roleColor; ?>">
                                                    <i class="fas fa-<?php echo $row['role'] === 'admin' ? 'crown' : ($row['role'] === 'responsable' ? 'user-tie' : 'user'); ?> mr-1"></i>
                                                    <?php echo htmlspecialchars(ucfirst($row['role'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                                            data-id="<?php echo $row['id']; ?>" 
                                                            data-username="<?php echo htmlspecialchars($row['username']); ?>" 
                                                            data-email="<?php echo htmlspecialchars($row['email']); ?>"
                                                            data-role="<?php echo htmlspecialchars($row['role']); ?>"
                                                            title="Modifier">
                                                        <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                                                    </button>
                                                    <?php if ($row['role'] !== 'admin'): ?>
                                                        <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                                                data-id="<?php echo $row['id']; ?>"
                                                                data-username="<?php echo htmlspecialchars($row['username']); ?>"
                                                                title="Supprimer">
                                                            <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="bg-gray-100 text-gray-400 p-2 rounded-lg cursor-not-allowed" 
                                                                title="Les administrateurs ne peuvent pas être supprimés" disabled>
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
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
                                                <p class="text-gray-500 text-lg">Aucun utilisateur trouvé</p>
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

    <!-- Modal pour ajouter/modifier un utilisateur -->
    <div id="user-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg transform transition-all duration-300 ease-out scale-95 opacity-0" id="modal-content">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 id="modal-title" class="text-xl font-semibold text-gray-900">Ajouter un Utilisateur</h3>
                    <button id="close-modal-btn" class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="user-form" action="../logic/user_actions.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" id="user-id" name="id">
                <input type="hidden" id="action" name="action" value="create">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-user mr-2 text-blue-500"></i>Nom d'utilisateur
                        </label>
                        <input type="text" id="username" name="username" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                               placeholder="Nom d'utilisateur" required>
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-envelope mr-2 text-blue-500"></i>Email
                        </label>
                        <input type="email" id="email" name="email" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                               placeholder="email@exemple.com" required>
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-blue-500"></i>Mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" 
                               class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                               placeholder="Mot de passe">
                        <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-gray-700">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p id="password-help" class="text-xs text-gray-500 mt-1">Laissez vide si vous ne souhaitez pas le modifier.</p>
                </div>

                <div>
                    <label for="role" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user-tag mr-2 text-blue-500"></i>Rôle
                    </label>
                    <select id="role" name="role" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                        <option value="user">Utilisateur</option>
                        <option value="responsable">Responsable</option>
                        <option value="admin">Administrateur</option>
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
                <p class="text-gray-600 mb-6">Êtes-vous sûr de vouloir supprimer l'utilisateur "<span id="delete-user-name" class="font-semibold"></span>" ? Cette action est irréversible.</p>
                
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
        const sortFilter = document.getElementById('sort-filter');
        const limitSelect = document.getElementById('limit-select');
        const resetFiltersBtn = document.getElementById('reset-filters');
        const loadingIndicator = document.getElementById('loading-indicator');
        const usersContainer = document.getElementById('users-container');
        const usersTbody = document.getElementById('users-tbody');
        const totalCount = document.getElementById('total-count');
        const paginationInfo = document.getElementById('pagination-info');
        const paginationNav = document.getElementById('pagination-nav');
        const sortIcon = document.getElementById('sort-icon');

        // Éléments des modals
        const modal = document.getElementById('user-modal');
        const modalContent = document.getElementById('modal-content');
        const modalTitle = document.getElementById('modal-title');
        const userId = document.getElementById('user-id');
        const action = document.getElementById('action');
        const usernameInput = document.getElementById('username');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const roleSelect = document.getElementById('role');
        const submitText = document.getElementById('submit-text');
        const passwordHelp = document.getElementById('password-help');
        
        const deleteModal = document.getElementById('delete-modal');
        const deleteModalContent = document.getElementById('delete-modal-content');
        const deleteUserName = document.getElementById('delete-user-name');
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');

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
        async function loadUsers(page = 1, showLoading = true) {
            if (showLoading) {
                loadingIndicator.classList.remove('hidden');
                usersContainer.classList.add('opacity-50');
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
                
                updateTable(data.users);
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
                    usersContainer.classList.remove('opacity-50');
                }
            }
        }

        // Fonction pour mettre à jour le tableau
        function updateTable(users) {
            if (users.length === 0) {
                usersTbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center space-y-3">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-search text-gray-400 text-xl"></i>
                                </div>
                                <p class="text-gray-500 text-lg">Aucun utilisateur trouvé</p>
                                <p class="text-gray-400 text-sm">Essayez de modifier vos critères de recherche</p>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }

            usersTbody.innerHTML = users.map((user, index) => {
                const roleColors = {
                    'admin': 'bg-red-100 text-red-800',
                    'responsable': 'bg-green-100 text-green-800',
                    'user': 'bg-gray-100 text-gray-800'
                };
                const roleIcons = {
                    'admin': 'crown',
                    'responsable': 'user-tie',
                    'user': 'user'
                };
                const roleColor = roleColors[user.role] || 'bg-gray-100 text-gray-800';
                const roleIcon = roleIcons[user.role] || 'user';

                return `
                    <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: ${index * 0.1}s">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-gradient-to-r from-purple-400 to-purple-600 flex items-center justify-center">
                                        <i class="fas fa-user text-white text-sm"></i>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-semibold text-gray-900">${escapeHtml(user.username)}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-600">${escapeHtml(user.email)}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${roleColor}">
                                <i class="fas fa-${roleIcon} mr-1"></i>
                                ${escapeHtml(user.role.charAt(0).toUpperCase() + user.role.slice(1))}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                        data-id="${user.id}" 
                                        data-username="${escapeHtml(user.username)}" 
                                        data-email="${escapeHtml(user.email)}"
                                        data-role="${escapeHtml(user.role)}"
                                        title="Modifier">
                                    <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                                </button>
                                ${user.role !== 'admin' ? `
                                    <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                            data-id="${user.id}"
                                            data-username="${escapeHtml(user.username)}"
                                            title="Supprimer">
                                        <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                                    </button>
                                ` : `
                                    <button class="bg-gray-100 text-gray-400 p-2 rounded-lg cursor-not-allowed" 
                                            title="Les administrateurs ne peuvent pas être supprimés" disabled>
                                        <i class="fas fa-trash"></i>
                                    </button>
                                `}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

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
                    <button onclick="loadUsers(1)" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                    <button onclick="loadUsers(${current_page - 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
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
                    <button onclick="loadUsers(${i})" class="px-3 py-2 text-sm ${isActive ? 'bg-blue-600 text-white' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'} rounded-lg transition-colors duration-200">
                        ${i}
                    </button>
                `;
            }

            // Bouton suivant
            if (current_page < total_pages) {
                paginationHTML += `
                    <button onclick="loadUsers(${current_page + 1})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                        <i class="fas fa-angle-right"></i>
                    </button>
                    <button onclick="loadUsers(${total_pages})" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors duration-200">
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
                    const username = button.dataset.username;
                    const email = button.dataset.email;
                    const role = button.dataset.role;

                    modalTitle.textContent = 'Modifier un Utilisateur';
                    action.value = 'update';
                    userId.value = id;
                    usernameInput.value = username;
                    emailInput.value = email;
                    passwordInput.value = '';
                    roleSelect.value = role;
                    submitText.textContent = 'Modifier';
                    passwordHelp.style.display = 'block';
                    
                    showModal(modal, modalContent);
                    usernameInput.focus();
                });
            });

            // Événements de suppression
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const id = button.dataset.id;
                    const username = button.dataset.username;
                    
                    deleteUserName.textContent = username;
                    confirmDeleteBtn.href = `../logic/user_actions.php?action=delete&id=${id}`;
                    showModal(deleteModal, deleteModalContent);
                });
            });
        }

        // Événements de recherche et filtrage
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadUsers(1);
            }, 300);
        });

        sortFilter.addEventListener('change', () => {
            currentPage = 1;
            loadUsers(1);
        });

        limitSelect.addEventListener('change', () => {
            currentLimit = parseInt(limitSelect.value);
            currentPage = 1;
            loadUsers(1);
        });

        resetFiltersBtn.addEventListener('click', () => {
            searchInput.value = '';
            sortFilter.value = 'asc';
            limitSelect.value = '10';
            currentLimit = 10;
            currentPage = 1;
            loadUsers(1);
        });

        // Événements des modals
        document.getElementById('add-user-btn').addEventListener('click', () => {
            modalTitle.textContent = 'Ajouter un Utilisateur';
            action.value = 'create';
            userId.value = '';
            usernameInput.value = '';
            emailInput.value = '';
            passwordInput.value = '';
            roleSelect.value = 'user';
            submitText.textContent = 'Ajouter';
            passwordHelp.style.display = 'none';
            showModal(modal, modalContent);
            usernameInput.focus();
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

        // Toggle password visibility
        document.getElementById('toggle-password').addEventListener('click', () => {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.querySelector('#toggle-password i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        });

        // Fermeture des modals en cliquant à l'extérieur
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

        // Fermeture des modals avec la touche Échap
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

        // Attacher les événements initiaux
        attachTableEvents();
        updateSortIcon();

        // Recharger après ajout/modification/suppression
        document.getElementById('user-form').addEventListener('submit', function(e) {
            setTimeout(() => {
                loadUsers(currentPage, false);
                hideModal(modal, modalContent);
            }, 1000);
        });
    </script>


</body>
</html>