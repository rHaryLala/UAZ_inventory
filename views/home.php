<?php
require_once '../app/config.php';
require_once '../app/models/Auth.php';
Auth::check();

$userEmail = htmlspecialchars($_SESSION['email'] ?? '');
$username = htmlspecialchars($_SESSION['username'] ?? '');
$pageTitle = 'Tableau de Bord';

$initials = '';
if (!empty($username)) {
    $initials = strtoupper(substr($username, 0, 2));
}

// Inclure les dépendances et initialiser les modèles
require_once '../app/core/Database.php';
require_once '../app/models/User.php';
require_once '../app/models/Service.php';
require_once '../app/models/Category.php';
require_once '../app/models/Building.php';
require_once '../app/models/Room.php';

$database = new Database();
$db = $database->getConnection();

$user_model = new User($db);
$service_model = new Service($db);
$category_model = new Category($db);
$building_model = new Building($db);
$room_model = new Room($db);

// Récupérer les statistiques
$total_users = $user_model->countAll();
$total_services = $service_model->countAll();
$total_categories = $category_model->countAll();
$total_buildings = $building_model->countAll();
$total_rooms = $room_model->countAll();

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
    <link rel="icon" href="/views/logo.png" type="image/png">   
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 0.6s ease-in-out',
                        'slide-up': 'slideUp 0.4s ease-out',
                        'bounce-soft': 'bounce 1s ease-in-out infinite',
                        'pulse-soft': 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' }
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(30px)', opacity: '0' },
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
            
            <main class="flex-1 overflow-y-auto p-6 space-y-8">
                <!-- En-tête du tableau de bord -->
                <div class="animate-fade-in">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900 mb-2">Tableau de Bord</h1>
                            <p class="text-gray-600">Vue d'ensemble de votre système de gestion</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="bg-white rounded-lg px-4 py-2 shadow-sm border">
                                <span class="text-sm text-gray-500">Dernière mise à jour:</span>
                                <span class="font-semibold text-gray-700 ml-1"><?php echo date('H:i'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cartes de statistiques -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">
                    <!-- Statistique Utilisateurs -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-all duration-300 animate-slide-up group" style="animation-delay: 0.1s">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Utilisateurs</p>
                                <p class="text-3xl font-bold text-gray-900 group-hover:text-blue-600 transition-colors duration-300"><?php echo number_format($total_users); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Comptes actifs</p>
                            </div>
                            <div class="bg-gradient-to-br from-blue-100 to-blue-200 p-4 rounded-xl group-hover:from-blue-200 group-hover:to-blue-300 transition-all duration-300">
                                <i class="fas fa-users text-blue-600 text-xl group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Statistique Services -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-all duration-300 animate-slide-up group" style="animation-delay: 0.2s">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Services</p>
                                <p class="text-3xl font-bold text-gray-900 group-hover:text-green-600 transition-colors duration-300"><?php echo number_format($total_services); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Services disponibles</p>
                            </div>
                            <div class="bg-gradient-to-br from-green-100 to-green-200 p-4 rounded-xl group-hover:from-green-200 group-hover:to-green-300 transition-all duration-300">
                                <i class="fas fa-cogs text-green-600 text-xl group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Statistique Catégories -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-all duration-300 animate-slide-up group" style="animation-delay: 0.3s">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Catégories</p>
                                <p class="text-3xl font-bold text-gray-900 group-hover:text-purple-600 transition-colors duration-300"><?php echo number_format($total_categories); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Classifications</p>
                            </div>
                            <div class="bg-gradient-to-br from-purple-100 to-purple-200 p-4 rounded-xl group-hover:from-purple-200 group-hover:to-purple-300 transition-all duration-300">
                                <i class="fas fa-tags text-purple-600 text-xl group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Statistique Bâtiments -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-all duration-300 animate-slide-up group" style="animation-delay: 0.4s">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Bâtiments</p>
                                <p class="text-3xl font-bold text-gray-900 group-hover:text-orange-600 transition-colors duration-300"><?php echo number_format($total_buildings); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Infrastructures</p>
                            </div>
                            <div class="bg-gradient-to-br from-orange-100 to-orange-200 p-4 rounded-xl group-hover:from-orange-200 group-hover:to-orange-300 transition-all duration-300">
                                <i class="fas fa-building text-orange-600 text-xl group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Statistique Salles -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-lg transition-all duration-300 animate-slide-up group" style="animation-delay: 0.5s">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Salles</p>
                                <p class="text-3xl font-bold text-gray-900 group-hover:text-indigo-600 transition-colors duration-300"><?php echo number_format($total_rooms); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Espaces disponibles</p>
                            </div>
                            <div class="bg-gradient-to-br from-indigo-100 to-indigo-200 p-4 rounded-xl group-hover:from-indigo-200 group-hover:to-indigo-300 transition-all duration-300">
                                <i class="fas fa-door-open text-indigo-600 text-xl group-hover:scale-110 transition-transform duration-300"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section de résumé rapide -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 animate-fade-in" style="animation-delay: 0.6s">
                    <!-- Carte de bienvenue -->
                    <div class="bg-gradient-to-br from-blue-600 to-blue-800 rounded-xl shadow-lg p-8 text-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold mb-2">Bienvenue, <?php echo htmlspecialchars($username); ?> !</h3>
                                <p class="text-blue-100 mb-4">Voici un aperçu de votre système de gestion</p>
                                <div class="flex items-center space-x-4 text-sm">
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar-alt mr-2"></i>
                                        <span><?php echo date('d/m/Y'); ?></span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-clock mr-2"></i>
                                        <span><?php echo date('H:i'); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="hidden md:block">
                                <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                    <i class="fas fa-chart-line text-3xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Carte d'actions rapides -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                        <h3 class="text-xl font-bold text-gray-900 mb-6">Actions Rapides</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <a href="buildings.php" class="flex flex-col items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors duration-200 group">
                                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center mb-3 group-hover:bg-orange-200 transition-colors duration-200">
                                    <i class="fas fa-building text-orange-600"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700">Gérer Bâtiments</span>
                            </a>
                            
                            <a href="users.php" class="flex flex-col items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-200 group">
                                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mb-3 group-hover:bg-blue-200 transition-colors duration-200">
                                    <i class="fas fa-users text-blue-600"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700">Gérer Utilisateurs</span>
                            </a>
                            
                            <a href="services.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-200 group">
                                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mb-3 group-hover:bg-green-200 transition-colors duration-200">
                                    <i class="fas fa-cogs text-green-600"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700">Gérer Services</span>
                            </a>
                            
                            <a href="categories.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors duration-200 group">
                                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mb-3 group-hover:bg-purple-200 transition-colors duration-200">
                                    <i class="fas fa-tags text-purple-600"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700">Gérer Catégories</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Section de statistiques détaillées -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 animate-fade-in" style="animation-delay: 0.8s">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Aperçu du Système</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-database text-blue-600 text-xl"></i>
                            </div>
                            <h4 class="font-semibold text-gray-900">Total Enregistrements</h4>
                            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_users + $total_services + $total_categories + $total_buildings + $total_rooms); ?></p>
                        </div>
                        
                        <div class="text-center">
                            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-chart-pie text-green-600 text-xl"></i>
                            </div>
                            <h4 class="font-semibold text-gray-900">Taux d'Occupation</h4>
                            <p class="text-2xl font-bold text-green-600"><?php echo $total_buildings > 0 ? round(($total_rooms / $total_buildings), 1) : 0; ?></p>
                            <p class="text-xs text-gray-500">salles/bâtiment</p>
                        </div>
                        
                        <div class="text-center">
                            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-building text-orange-600 text-xl"></i>
                            </div>
                            <h4 class="font-semibold text-gray-900">Infrastructure</h4>
                            <p class="text-2xl font-bold text-orange-600"><?php echo number_format($total_buildings + $total_rooms); ?></p>
                            <p class="text-xs text-gray-500">espaces totaux</p>
                        </div>
                        
                        <div class="text-center">
                            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-users-cog text-purple-600 text-xl"></i>
                            </div>
                            <h4 class="font-semibold text-gray-900">Gestion</h4>
                            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_users + $total_services + $total_categories); ?></p>
                            <p class="text-xs text-gray-500">éléments gérés</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Animation au chargement
        document.addEventListener('DOMContentLoaded', function() {
            // Ajouter une animation de compteur pour les statistiques
            const counters = document.querySelectorAll('.text-3xl.font-bold');
            
            counters.forEach(counter => {
                const target = parseInt(counter.textContent.replace(/,/g, ''));
                const increment = target / 50;
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        counter.textContent = target.toLocaleString();
                        clearInterval(timer);
                    } else {
                        counter.textContent = Math.floor(current).toLocaleString();
                    }
                }, 30);
            });
        });

        // Mise à jour de l'heure en temps réel
        function updateTime() {
            const now = new Date();
            const timeElements = document.querySelectorAll('[data-time]');
            timeElements.forEach(element => {
                element.textContent = now.toLocaleTimeString('fr-FR', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            });
        }

        // Mettre à jour l'heure toutes les minutes
        setInterval(updateTime, 60000);
    </script>
</body>
</html>