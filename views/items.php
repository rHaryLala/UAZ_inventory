<?php

require_once '../app/models/Auth.php';
require_once '../app/config.php';
require_once '../app/core/Database.php';
require_once '../app/models/Item.php';
require_once '../app/models/Category.php';
require_once '../app/models/Room.php';
require_once '../app/models/Building.php';
require_once '../app/models/User.php';
require_once '../app/models/Service.php';

$database = new Database();
$db_conn = $database->getConnection();

// Initialisation des modèles
$item = new Item($db_conn);
$category = new Category($db_conn);
$room = new Room($db_conn);
$building = new Building($db_conn);
$user = new User($db_conn);
$service = new Service($db_conn);

// Informations utilisateur
$userEmail = htmlspecialchars($_SESSION['email'] ?? '');
$username = htmlspecialchars($_SESSION['username'] ?? '');
$pageTitle = 'Gestion des Articles';
$initials = !empty($username) ? strtoupper(substr($username, 0, 2)) : '';

// Récupération des données pour les filtres et formulaires
$all_categories = $category->readAll()->fetch_all(MYSQLI_ASSOC);
$all_buildings = $building->readAll()->fetch_all(MYSQLI_ASSOC);
$all_services = $service->readAll()->fetch_all(MYSQLI_ASSOC);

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
                        'bounce-soft': 'bounce 1s infinite',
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
    <style>
        .advanced-attributes {
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            opacity: 0;
        }
        .advanced-attributes.open {
            max-height: 800px;
            opacity: 1;
        }
        .glass-effect {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.9);
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 min-h-screen">
    <div class="flex h-screen">
        <?php include 'templates/sidebar.php'; ?>
        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <?php include 'templates/navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- En-tête avec statistiques -->
                <div class="animate-fade-in">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900 mb-2">Gestion des Articles</h1>
                            <p class="text-gray-600">Gérez votre inventaire avec des outils modernes et intuitifs</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="bg-white rounded-lg px-4 py-2 shadow-sm border">
                                <span class="text-sm text-gray-500">Total:</span>
                                <span id="total-items" class="font-semibold text-blue-600 ml-1">0</span>
                            </div>
                            <button id="add-item-btn" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-6 rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 flex items-center group">
                                <i class="fas fa-plus mr-2 group-hover:rotate-90 transition-transform duration-200"></i>
                                Nouvel Article
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche et filtres -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 animate-slide-up">
                    <!-- Première ligne de filtres -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                            <input type="text" id="search-input" 
                                   placeholder="Rechercher un article..." 
                                   class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                        </div>
                        
                        <select id="category-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($all_categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select id="brand-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Toutes les marques</option>
                            <!-- Les marques seront chargées dynamiquement -->
                        </select>
                        
                        <select id="model-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Tous les modèles</option>
                            <!-- Les modèles seront chargés dynamiquement -->
                        </select>
                        
                        <button id="reset-filters" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-lg transition-colors duration-200 flex items-center justify-center">
                            <i class="fas fa-times mr-2"></i>
                            Réinitialiser
                        </button>
                    </div>

                    <!-- Deuxième ligne de filtres - NOUVEAUX FILTRES -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <!-- Filtre par Service -->
                        <select id="service-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Tous les services</option>
                            <?php foreach ($all_services as $serv): ?>
                                <option value="<?php echo $serv['id']; ?>"><?php echo htmlspecialchars($serv['name']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Filtre par Statut -->
                        <select id="status-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Tous les statuts</option>
                            <option value="Bon">✅ Bon état</option>
                            <option value="À réparer">🔧 À réparer</option>
                            <option value="Hors service">❌ Hors service</option>
                        </select>

                        <!-- Filtre par Bâtiment/Emplacement -->
                        <select id="location-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Tous les emplacements</option>
                            <?php foreach ($all_buildings as $building_item): ?>
                                <option value="<?php echo $building_item['id']; ?>"><?php echo htmlspecialchars($building_item['name']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Filtre par Année -->
                        <select id="year-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Toutes les années</option>
                            <!-- Les années seront chargées dynamiquement -->
                        </select>

                        <!-- Filtre par Mois -->
                        <select id="month-filter" class="py-3 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Tous les mois</option>
                            <option value="01">Janvier</option>
                            <option value="02">Février</option>
                            <option value="03">Mars</option>
                            <option value="04">Avril</option>
                            <option value="05">Mai</option>
                            <option value="06">Juin</option>
                            <option value="07">Juillet</option>
                            <option value="08">Août</option>
                            <option value="09">Septembre</option>
                            <option value="10">Octobre</option>
                            <option value="11">Novembre</option>
                            <option value="12">Décembre</option>
                        </select>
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

                <!-- Tableau des articles -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-slide-up">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-box-open mr-3 text-blue-600"></i>
                            Liste des Articles
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1">
                                            <i class="fas fa-tag text-blue-500"></i>
                                            <span>Article</span>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-folder mr-1 text-purple-500"></i>Catégorie
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-copyright mr-1 text-green-500"></i>Marque/Modèle
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-map-marker-alt mr-1 text-orange-500"></i>Emplacement
                                    </th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-info-circle mr-1 text-yellow-500"></i>Statut
                                    </th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-calendar-plus mr-1 text-pink-500"></i>Date d'ajout
                                    </th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="items-table-body" class="bg-white divide-y divide-gray-200">
                                <!-- Les données seront chargées ici par JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal pour Ajouter/Modifier un Article -->
    <div id="item-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-6xl max-h-[95vh] overflow-hidden transform transition-all duration-300 ease-out scale-95 opacity-0" id="modal-content">
            <!-- Header du modal -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-8 py-6 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-box-open text-xl"></i>
                        </div>
                        <div>
                            <h2 id="modal-title" class="text-2xl font-bold">Ajouter un Article</h2>
                            <p class="text-blue-100 text-sm">Remplissez les informations de l'article</p>
                        </div>
                    </div>
                    <button id="close-modal-btn" class="text-white/80 hover:text-white hover:bg-white/20 p-2 rounded-lg transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Contenu du modal -->
            <div class="overflow-y-auto max-h-[calc(95vh-120px)]">
                <form id="item-form" action="../logic/item_actions.php" method="POST" class="p-8">
                    <input type="hidden" name="action" id="action" value="create">
                    <input type="hidden" name="id" id="item-id">

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                        <!-- Colonne de gauche - Informations de base -->
                        <div class="space-y-6">
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                                    Informations de base
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-tag text-blue-500 mr-1"></i>
                                            Nom de l'article <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" name="name" id="name" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Entrez le nom de l'article" required>
                                    </div>
                                    <div>
                                        <label for="quantity" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-sort-numeric-up text-green-500 mr-1"></i>
                                            Quantité <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="quantity" id="quantity" value="1" min="1"
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="category_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-folder text-purple-500 mr-1"></i>
                                        Catégorie <span class="text-red-500">*</span>
                                    </label>
                                    <select name="category_id" id="category_id" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required>
                                        <option value="">Sélectionner une catégorie</option>
                                        <?php foreach ($all_categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label for="service_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-cogs text-yellow-500 mr-1"></i>
                                        Service <span class="text-red-500">*</span>
                                    </label>
                                    <select name="service_id" id="service_id" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required>
                                        <option value="">Sélectionner un service</option>
                                        <?php foreach ($all_services as $serv): ?>
                                            <option value="<?php echo $serv['id']; ?>"><?php echo htmlspecialchars($serv['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="building_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-building text-orange-500 mr-1"></i>
                                            Bâtiment <span class="text-red-500">*</span>
                                        </label>
                                        <select id="building_id" 
                                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required>
                                            <option value="">Sélectionner un bâtiment</option>
                                            <?php foreach ($all_buildings as $building_item): ?>
                                                <option value="<?php echo $building_item['id']; ?>"><?php echo htmlspecialchars($building_item['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="room_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-door-open text-indigo-500 mr-1"></i>
                                            Salle <span class="text-red-500">*</span>
                                        </label>
                                        <select id="room_id" name="room_id" 
                                                class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required disabled>
                                            <option value="">Sélectionner d'abord un bâtiment</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="acquisition_mode" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-shopping-cart text-green-500 mr-1"></i>
                                        Mode d'acquisition <span class="text-red-500">*</span>
                                    </label>
                                    <select name="acquisition_mode" id="acquisition_mode" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" required>
                                        <option value="Achat">Achat</option>
                                        <option value="Donation">Donation</option>
                                    </select>
                                </div>

                                <div class="mb-6">
                                    <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-align-left text-gray-500 mr-1"></i>
                                        Description
                                    </label>
                                    <textarea name="description" id="description" rows="3" 
                                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200" 
                                              placeholder="Description détaillée de l'article..."></textarea>
                                </div>

                                <!-- Bouton pour afficher les attributs avancés -->
                                <button type="button" id="toggle-advanced" 
                                        class="w-full bg-gradient-to-r from-gray-100 to-gray-200 hover:from-gray-200 hover:to-gray-300 text-gray-700 font-semibold py-3 px-6 rounded-lg transition-all duration-200 flex items-center justify-center group">
                                    <i class="fas fa-cogs mr-2 group-hover:rotate-180 transition-transform duration-300"></i>
                                    <span>Afficher les attributs avancés</span>
                                    <i class="fas fa-chevron-down ml-2 transition-transform duration-300" id="toggle-icon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Colonne de droite - Attributs avancés -->
                        <div id="advanced-attributes" class="advanced-attributes space-y-6">
                            <div class="bg-gradient-to-r from-purple-50 to-pink-50 rounded-xl p-6 border border-purple-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-cogs text-purple-600 mr-2"></i>
                                    Attributs détaillés
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="brand" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-copyright text-blue-500 mr-1"></i>
                                            Marque
                                        </label>
                                        <input type="text" name="brand" id="brand" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Marque du produit">
                                    </div>
                                    <div>
                                        <label for="model" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-cube text-green-500 mr-1"></i>
                                            Modèle
                                        </label>
                                        <input type="text" name="model" id="model" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Modèle du produit">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label for="serial_number" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-barcode text-orange-500 mr-1"></i>
                                            Numéro de série
                                        </label>
                                        <input type="text" name="serial_number" id="serial_number" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Numéro de série unique">
                                    </div>
                                    <div>
                                        <label for="color" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-palette text-pink-500 mr-1"></i>
                                            Couleur
                                        </label>
                                        <input type="text" name="color" id="color" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Couleur principale">
                                    </div>
                                    <div>
                                        <label for="type" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-shapes text-indigo-500 mr-1"></i>
                                            Type
                                        </label>
                                        <input type="text" name="type" id="type" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200" 
                                               placeholder="Type d'article">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label for="status" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-info-circle text-yellow-500 mr-1"></i>
                                            État
                                        </label>
                                        <select name="status" id="status" 
                                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-200">
                                            <option value="Bon">✅ Bon état</option>
                                            <option value="À réparer">🔧 À réparer</option>
                                            <option value="Hors service">❌ Hors service</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="mt-8 flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                        <button type="button" id="cancel-btn" 
                                class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors duration-200 font-medium flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </button>
                        <button type="submit" id="submit-btn"
                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-lg transition-all duration-200 font-medium shadow-lg hover:shadow-xl flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            <span id="submit-text">Ajouter l'Article</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal pour voir les détails d'un article -->
    <div id="view-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden transform transition-all duration-300 ease-out scale-95 opacity-0" id="view-modal-content">
            <!-- Header du modal -->
            <div class="bg-gradient-to-r from-green-600 to-green-700 px-8 py-6 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-eye text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold">Détails de l'Article</h2>
                            <p class="text-green-100 text-sm">Informations complètes</p>
                        </div>
                    </div>
                    <button id="close-view-modal-btn" class="text-white/80 hover:text-white hover:bg-white/20 p-2 rounded-lg transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Contenu du modal -->
            <div class="overflow-y-auto max-h-[calc(90vh-120px)] p-8">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Informations principales -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            Informations principales
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between py-2 border-b border-blue-200">
                                <span class="text-sm font-medium text-gray-600">Nom:</span>
                                <span id="view-name" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-blue-200">
                                <span class="text-sm font-medium text-gray-600">Catégorie:</span>
                                <span id="view-category" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-blue-200">
                                <span class="text-sm font-medium text-gray-600">Service:</span>
                                <span id="view-service" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-blue-200">
                                <span class="text-sm font-medium text-gray-600">Mode d'acquisition:</span>
                                <span id="view-acquisition-mode" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-blue-200">
                                <span class="text-sm font-medium text-gray-600">Quantité:</span>
                                <span id="view-quantity" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="text-sm font-medium text-gray-600">Statut:</span>
                                <span id="view-status" class="text-sm font-semibold"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Détails techniques -->
                    <div class="bg-gradient-to-r from-purple-50 to-pink-50 rounded-xl p-6 border border-purple-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-cogs text-purple-600 mr-2"></i>
                            Détails techniques
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between py-2 border-b border-purple-200">
                                <span class="text-sm font-medium text-gray-600">Marque:</span>
                                <span id="view-brand" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-purple-200">
                                <span class="text-sm font-medium text-gray-600">Modèle:</span>
                                <span id="view-model" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-purple-200">
                                <span class="text-sm font-medium text-gray-600">Numéro de série:</span>
                                <span id="view-serial" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-purple-200">
                                <span class="text-sm font-medium text-gray-600">Couleur:</span>
                                <span id="view-color" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="text-sm font-medium text-gray-600">Type:</span>
                                <span id="view-type" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Emplacement -->
                    <div class="bg-gradient-to-r from-yellow-50 to-orange-50 rounded-xl p-6 border border-yellow-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-map-marked-alt text-yellow-600 mr-2"></i>
                            Emplacement
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between py-2 border-b border-yellow-200">
                                <span class="text-sm font-medium text-gray-600">Bâtiment:</span>
                                <span id="view-building" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="text-sm font-medium text-gray-600">Salle:</span>
                                <span id="view-room" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Historique -->
                    <div class="bg-gradient-to-r from-gray-50 to-slate-50 rounded-xl p-6 border border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-history text-gray-600 mr-2"></i>
                            Historique
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                                <span class="text-sm font-medium text-gray-600">Date de création:</span>
                                <span id="view-created-at" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-gray-200">
                                <span class="text-sm font-medium text-gray-600">Dernière modification:</span>
                                <span id="view-updated-at" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="text-sm font-medium text-gray-600">Statut de mouvement:</span>
                                <span id="view-movement-status" class="text-sm font-semibold text-gray-900"></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="bg-gradient-to-r from-indigo-50 to-blue-50 rounded-xl p-6 border border-indigo-100 col-span-1 lg:col-span-2">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-align-left text-gray-600 mr-2"></i>
                            Description
                        </h3>
                        <p id="view-description" class="text-sm text-gray-700 leading-relaxed bg-white/50 p-3 rounded-lg"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Éléments du DOM
            const modal = document.getElementById('item-modal');
            const modalContent = document.getElementById('modal-content');
            const viewModal = document.getElementById('view-modal');
            const viewModalContent = document.getElementById('view-modal-content');
            const addItemBtn = document.getElementById('add-item-btn');
            const cancelBtn = document.getElementById('cancel-btn');
            const closeModalBtn = document.getElementById('close-modal-btn');
            const closeViewModalBtn = document.getElementById('close-view-modal-btn');
            const toggleAdvancedBtn = document.getElementById('toggle-advanced');
            const advancedAttributes = document.getElementById('advanced-attributes');
            const toggleIcon = document.getElementById('toggle-icon');
            const loadingIndicator = document.getElementById('loading-indicator');
            const itemsTableBody = document.getElementById('items-table-body');
            const totalItems = document.getElementById('total-items');

            // Éléments de filtrage
            const searchInput = document.getElementById('search-input');
            const categoryFilter = document.getElementById('category-filter');
            const brandFilter = document.getElementById('brand-filter');
            const modelFilter = document.getElementById('model-filter');
            const serviceFilter = document.getElementById('service-filter');
            const statusFilter = document.getElementById('status-filter');
            const locationFilter = document.getElementById('location-filter');
            const yearFilter = document.getElementById('year-filter');
            const monthFilter = document.getElementById('month-filter');
            const resetFiltersBtn = document.getElementById('reset-filters');

            // Variables pour le filtrage
            let allItems = [];
            let filteredItems = [];
            let searchTimeout;

            // Fonction pour afficher le modal d'ajout/modification
            function showModal() {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    modalContent.classList.remove('scale-95', 'opacity-0');
                    modalContent.classList.add('scale-100', 'opacity-100');
                }, 10);
            }

            // Fonction pour masquer le modal d'ajout/modification
            function hideModal() {
                modalContent.classList.remove('scale-100', 'opacity-100');
                modalContent.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    document.body.style.overflow = '';
                }, 300);
            }

            // Fonction pour afficher le modal de visualisation
            function showViewModal() {
                viewModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    viewModalContent.classList.remove('scale-95', 'opacity-0');
                    viewModalContent.classList.add('scale-100', 'opacity-100');
                }, 10);
            }

            // Fonction pour masquer le modal de visualisation
            function hideViewModal() {
                viewModalContent.classList.remove('scale-100', 'opacity-100');
                viewModalContent.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    viewModal.classList.add('hidden');
                    document.body.style.overflow = '';
                }, 300);
            }

            // Événements des boutons
            addItemBtn.addEventListener('click', showModal);
            cancelBtn.addEventListener('click', hideModal);
            closeModalBtn.addEventListener('click', hideModal);
            closeViewModalBtn.addEventListener('click', hideViewModal);

            // Fermeture en cliquant à l'extérieur
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    hideModal();
                }
            });

            viewModal.addEventListener('click', function(e) {
                if (e.target === viewModal) {
                    hideViewModal();
                }
            });

            // Fermeture avec la touche Échap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (!modal.classList.contains('hidden')) {
                        hideModal();
                    }
                    if (!viewModal.classList.contains('hidden')) {
                        hideViewModal();
                    }
                }
            });

            // Toggle des attributs avancés
            toggleAdvancedBtn.addEventListener('click', function() {
                const isOpen = advancedAttributes.classList.contains('open');
                
                if (isOpen) {
                    advancedAttributes.classList.remove('open');
                    toggleIcon.classList.remove('rotate-180');
                    this.querySelector('span').textContent = 'Afficher les attributs avancés';
                } else {
                    advancedAttributes.classList.add('open');
                    toggleIcon.classList.add('rotate-180');
                    this.querySelector('span').textContent = 'Masquer les attributs avancés';
                }
            });

            // Logique pour les menus déroulants dépendants (Bâtiment -> Salle)
            const buildingSelect = document.getElementById('building_id');
            const roomSelect = document.getElementById('room_id');

            if (buildingSelect) {
                buildingSelect.addEventListener('change', function() {
                    const buildingId = this.value;
                    
                    roomSelect.innerHTML = '<option value="">Chargement...</option>';
                    roomSelect.disabled = true;
                    roomSelect.classList.add('bg-gray-100');

                    if (buildingId) {
                        fetch(`../logic/room_actions.php?action=get_rooms&building_id=${buildingId}`)
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('La réponse du réseau n\'était pas correcte');
                                }
                                return response.json();
                            })
                            .then(data => {
                                roomSelect.innerHTML = '<option value="">Sélectionner une salle</option>';
                                if (data && data.length > 0) {
                                    data.forEach(room => {
                                        const option = document.createElement('option');
                                        option.value = room.id;
                                        option.textContent = room.name;
                                        roomSelect.appendChild(option);
                                    });
                                    roomSelect.disabled = false;
                                    roomSelect.classList.remove('bg-gray-100');
                                } else {
                                    roomSelect.innerHTML = '<option value="">Aucune salle trouvée</option>';
                                    roomSelect.disabled = true;
                                    roomSelect.classList.add('bg-gray-100');
                                }
                            })
                            .catch(error => {
                                console.error('Erreur lors de la récupération des salles:', error);
                                roomSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                                roomSelect.disabled = true;
                                roomSelect.classList.add('bg-gray-100');
                            });
                    } else {
                        roomSelect.innerHTML = '<option value="">Sélectionner d\'abord un bâtiment</option>';
                        roomSelect.disabled = true;
                        roomSelect.classList.add('bg-gray-100');
                    }
                });
            }

            // Fonction pour charger les marques dans le filtre
            function loadBrands() {
                const brands = [...new Set(allItems.map(item => item.brand).filter(brand => brand && brand.trim() !== ''))];
                brands.sort();
                
                brandFilter.innerHTML = '<option value="">Toutes les marques</option>';
                brands.forEach(brand => {
                    const option = document.createElement('option');
                    option.value = brand;
                    option.textContent = brand;
                    brandFilter.appendChild(option);
                });
            }

            // Fonction pour charger les modèles dans le filtre
            function loadModels() {
                const models = [...new Set(allItems.map(item => item.model).filter(model => model && model.trim() !== ''))];
                models.sort();
                
                modelFilter.innerHTML = '<option value="">Tous les modèles</option>';
                models.forEach(model => {
                    const option = document.createElement('option');
                    option.value = model;
                    option.textContent = model;
                    modelFilter.appendChild(option);
                });
            }

            // NOUVELLE FONCTION : Charger les années dans le filtre
            function loadYears() {
                const years = [...new Set(allItems.map(item => {
                    if (item.created_at && item.created_at !== '0000-00-00 00:00:00') {
                        return new Date(item.created_at).getFullYear();
                    }
                    return null;
                }).filter(year => year !== null))];
                years.sort((a, b) => b - a); // Tri décroissant
                
                yearFilter.innerHTML = '<option value="">Toutes les années</option>';
                years.forEach(year => {
                    const option = document.createElement('option');
                    option.value = year;
                    option.textContent = year;
                    yearFilter.appendChild(option);
                });
            }

            // FONCTION MODIFIÉE : Filtrer les articles avec les nouveaux filtres
            function filterItems() {
                const searchTerm = searchInput.value.toLowerCase().trim();
                const selectedCategory = categoryFilter.value;
                const selectedBrand = brandFilter.value;
                const selectedModel = modelFilter.value;
                const selectedService = serviceFilter.value;
                const selectedStatus = statusFilter.value;
                const selectedLocation = locationFilter.value;
                const selectedYear = yearFilter.value;
                const selectedMonth = monthFilter.value;

                filteredItems = allItems.filter(item => {
                    // Filtre par recherche textuelle
                    const matchesSearch = !searchTerm || 
                        item.name.toLowerCase().includes(searchTerm) ||
                        (item.brand && item.brand.toLowerCase().includes(searchTerm)) ||
                        (item.model && item.model.toLowerCase().includes(searchTerm)) ||
                        (item.description && item.description.toLowerCase().includes(searchTerm)) ||
                        item.category_name.toLowerCase().includes(searchTerm) ||
                        item.building_name.toLowerCase().includes(searchTerm) ||
                        item.room_name.toLowerCase().includes(searchTerm);

                    // Filtre par catégorie
                    const matchesCategory = !selectedCategory || item.category_id == selectedCategory;

                    // Filtre par marque
                    const matchesBrand = !selectedBrand || (item.brand && item.brand === selectedBrand);

                    // Filtre par modèle
                    const matchesModel = !selectedModel || (item.model && item.model === selectedModel);

                    // NOUVEAU : Filtre par service
                    const matchesService = !selectedService || item.service_id == selectedService;

                    // NOUVEAU : Filtre par statut
                    const matchesStatus = !selectedStatus || item.status === selectedStatus;

                    // NOUVEAU : Filtre par emplacement (bâtiment)
                    const matchesLocation = !selectedLocation || item.building_id == selectedLocation;

                    // NOUVEAU : Filtre par année
                    let matchesYear = true;
                    if (selectedYear && item.created_at && item.created_at !== '0000-00-00 00:00:00') {
                        const itemYear = new Date(item.created_at).getFullYear();
                        matchesYear = itemYear == selectedYear;
                    } else if (selectedYear) {
                        matchesYear = false;
                    }

                    // NOUVEAU : Filtre par mois
                    let matchesMonth = true;
                    if (selectedMonth && item.created_at && item.created_at !== '0000-00-00 00:00:00') {
                        const itemMonth = String(new Date(item.created_at).getMonth() + 1).padStart(2, '0');
                        matchesMonth = itemMonth === selectedMonth;
                    } else if (selectedMonth) {
                        matchesMonth = false;
                    }

                    return matchesSearch && matchesCategory && matchesBrand && matchesModel && 
                           matchesService && matchesStatus && matchesLocation && matchesYear && matchesMonth;
                });

                displayItems(filteredItems);
            }

            function getStatusBadge(status) {
                const statusClass = status === 'Bon' ? 'bg-green-100 text-green-800' :
                                    status === 'À réparer' ? 'bg-yellow-100 text-yellow-800' :
                                    'bg-red-100 text-red-800';
                const statusIcon = status === 'Bon' ? 'fas fa-check-circle' :
                                   status === 'À réparer' ? 'fas fa-exclamation-triangle' :
                                   'fas fa-times-circle';
                return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusClass}">
                            <i class="${statusIcon} mr-1"></i>
                            ${escapeHtml(status)}
                        </span>`;
            }

            // Fonction pour formater les dates
            function formatDate(dateString) {
                if (!dateString || dateString === '0000-00-00 00:00:00') return 'N/A';
                const date = new Date(dateString);
                return date.toLocaleDateString('fr-FR', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            }

            // Fonction pour afficher les détails d'un article
            function showItemDetails(item) {
                // Helper pour formater les dates
                const formatDateLong = (dateString) => {
                    if (!dateString || dateString === '0000-00-00 00:00:00') return 'N/A';
                    return new Date(dateString).toLocaleString('fr-FR', {
                        year: 'numeric', month: 'long', day: 'numeric',
                        hour: '2-digit', minute: '2-digit'
                    });
                };

                // Infos de base
                document.getElementById('view-name').textContent = item.name || 'N/A';
                document.getElementById('view-category').textContent = item.category_name || 'N/A';
                document.getElementById('view-quantity').textContent = item.quantity || 'N/A';
                document.getElementById('view-status').innerHTML = getStatusBadge(item.status);
                document.getElementById('view-service').textContent = item.service_name || 'Non assigné';
                document.getElementById('view-acquisition-mode').textContent = item.acquisition_mode || 'N/A';

                // Détails techniques
                document.getElementById('view-brand').textContent = item.brand || 'N/A';
                document.getElementById('view-model').textContent = item.model || 'N/A';
                document.getElementById('view-serial').textContent = item.serial_number || 'N/A';
                document.getElementById('view-color').textContent = item.color || 'N/A';
                document.getElementById('view-type').textContent = item.type || 'N/A';

                // Emplacement
                document.getElementById('view-building').textContent = item.building_name || 'N/A';
                document.getElementById('view-room').textContent = item.room_name || 'N/A';

                // Historique
                document.getElementById('view-created-at').textContent = formatDateLong(item.created_at);
                document.getElementById('view-updated-at').textContent = formatDateLong(item.updated_at);
                document.getElementById('view-movement-status').textContent = item.movement_status || 'Aucun mouvement';

                // Description
                document.getElementById('view-description').textContent = item.description || 'Aucune description fournie.';

                showViewModal(); // Affiche la modale
            }

            // Fonction pour afficher les articles
            function displayItems(items) {
                totalItems.textContent = items.length;
                itemsTableBody.innerHTML = '';
                
                if (items.length === 0) {
                    itemsTableBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-search text-gray-400 text-xl"></i>
                                    </div>
                                    <p class="text-gray-500 text-lg">Aucun article trouvé</p>
                                    <p class="text-gray-400 text-sm">Essayez de modifier vos critères de recherche</p>
                                </div>
                            </td>
                        </tr>
                    `;
                    return;
                }

                items.forEach((item, index) => {
                    const row = `
                        <tr class="hover:bg-gray-50 transition-colors duration-150 animate-fade-in" style="animation-delay: ${index * 0.05}s">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-blue-400 to-blue-600 flex items-center justify-center">
                                            <i class="fas fa-box text-white text-sm"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-semibold text-gray-900">${escapeHtml(item.name)}</div>
                                        <div class="text-sm text-gray-500">${escapeHtml(item.serial_number || 'N/A')}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    ${escapeHtml(item.category_name)}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div class="flex items-center">
                                    <i class="fas fa-copyright text-green-500 mr-1"></i>
                                    ${escapeHtml(item.brand || 'N/A')}
                                </div>
                                <div class="flex items-center text-gray-500">
                                    <i class="fas fa-cube text-blue-500 mr-1"></i>
                                    ${escapeHtml(item.model || 'N/A')}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div class="flex items-center">
                                    <i class="fas fa-building text-orange-500 mr-1"></i>
                                    ${escapeHtml(item.building_name)}
                                </div>
                                <div class="flex items-center text-gray-500">
                                    <i class="fas fa-door-open text-indigo-500 mr-1"></i>
                                    ${escapeHtml(item.room_name)}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                ${getStatusBadge(item.status)}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center">
                                    <i class="fas fa-calendar-plus text-pink-500 mr-1"></i>
                                    <span class="text-sm text-gray-600">${formatDate(item.created_at)}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <button class="view-btn bg-green-100 hover:bg-green-200 text-green-700 p-2 rounded-lg transition-colors duration-200 group" 
                                            data-item='${JSON.stringify(item)}' title="Voir les détails">
                                        <i class="fas fa-eye group-hover:scale-110 transition-transform duration-200"></i>
                                    </button>
                                    <button class="edit-btn bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg transition-colors duration-200 group" 
                                            data-id="${item.id}" title="Modifier">
                                        <i class="fas fa-edit group-hover:scale-110 transition-transform duration-200"></i>
                                    </button>
                                    <button class="delete-btn bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg transition-colors duration-200 group" 
                                            data-id="${item.id}" title="Supprimer">
                                        <i class="fas fa-trash group-hover:scale-110 transition-transform duration-200"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                    itemsTableBody.innerHTML += row;
                });

                // Attacher les événements aux boutons "Voir"
                document.querySelectorAll('.view-btn').forEach(button => {
                    button.addEventListener('click', function() {
                        const item = JSON.parse(this.dataset.item);
                        showItemDetails(item);
                    });
                });
            }

            // Fonction pour échapper le HTML
            function escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // ÉVÉNEMENTS DE FILTRAGE MODIFIÉS : Ajout des nouveaux filtres
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    filterItems();
                }, 300);
            });

            categoryFilter.addEventListener('change', filterItems);
            brandFilter.addEventListener('change', filterItems);
            modelFilter.addEventListener('change', filterItems);
            serviceFilter.addEventListener('change', filterItems);
            statusFilter.addEventListener('change', filterItems);
            locationFilter.addEventListener('change', filterItems);
            yearFilter.addEventListener('change', filterItems);
            monthFilter.addEventListener('change', filterItems);

            // FONCTION MODIFIÉE : Réinitialiser tous les filtres
            resetFiltersBtn.addEventListener('click', function() {
                searchInput.value = '';
                categoryFilter.value = '';
                brandFilter.value = '';
                modelFilter.value = '';
                serviceFilter.value = '';
                statusFilter.value = '';
                locationFilter.value = '';
                yearFilter.value = '';
                monthFilter.value = '';
                filterItems();
            });

            // Fonction pour charger les articles
            function loadItems() {
                loadingIndicator.classList.remove('hidden');
                
                fetch('../logic/item_actions.php?action=get_all')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.items) {
                            allItems = data.items;
                            filteredItems = [...allItems];
                            loadBrands();
                            loadModels();
                            loadYears(); // NOUVEAU : Charger les années
                            displayItems(filteredItems);
                        } else {
                            allItems = [];
                            filteredItems = [];
                            totalItems.textContent = '0';
                            itemsTableBody.innerHTML = `
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center space-y-3">
                                            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                                            </div>
                                            <p class="text-red-500 text-lg">Erreur lors du chargement</p>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        allItems = [];
                        filteredItems = [];
                        totalItems.textContent = '0';
                        itemsTableBody.innerHTML = `
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center space-y-3">
                                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                                        </div>
                                        <p class="text-red-500 text-lg">Erreur lors du chargement</p>
                                    </div>
                                </td>
                            </tr>
                        `;
                    })
                    .finally(() => {
                        loadingIndicator.classList.add('hidden');
                    });
            }

            // Charger les articles au démarrage
            loadItems();

            // Gestion du formulaire
            document.getElementById('item-form').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const submitBtn = document.getElementById('submit-btn');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<i class="fas fa-spinner animate-spin mr-2"></i>Enregistrement...';
                submitBtn.disabled = true;
                
                const formData = new FormData(this);
                
                fetch('../logic/item_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        hideModal();
                        loadItems();
                        this.reset();
                        roomSelect.innerHTML = '<option value="">Sélectionner d\'abord un bâtiment</option>';
                        roomSelect.disabled = true;
                        roomSelect.classList.add('bg-gray-100');
                    } else {
                        alert('Erreur: ' + (data.message || 'Une erreur est survenue'));
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de l\'enregistrement');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            });
        });
    </script>
</body>
</html>
