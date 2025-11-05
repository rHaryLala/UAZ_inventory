<!-- Sidebar -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-xl transform -translate-x-full transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0 lg:transform-none">
    <!-- Header du sidebar -->
    <div class="flex items-center justify-between h-16 px-6 bg-gradient-to-r from-blue-600 to-blue-700">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center">
                <i class="fas fa-boxes text-blue-600 text-lg"></i>
            </div>
            <h1 class="text-xl font-bold text-white">UAZ Inventory</h1>
        </div>
        <button id="sidebar-close" class="lg:hidden text-white hover:bg-blue-800 p-2 rounded-lg transition-colors">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <!-- Navigation -->
    <nav class="mt-6 px-4 h-full overflow-y-auto pb-20">
        <!-- Dashboard -->
        <a href="home.php" class="flex items-center px-4 py-3 text-gray-700 bg-blue-50 border-r-4 border-blue-600 rounded-l-lg font-medium transition-all duration-200 hover:bg-blue-100">
            <i class="fas fa-home w-5 h-5 mr-3 text-blue-600"></i>
            Dashboard
        </a>
        
        <!-- Services -->
        <a href="services.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-lg transition-all duration-200 group">
            <i class="fas fa-cogs w-5 h-5 mr-3 text-gray-400 group-hover:text-yellow-600 transition-colors"></i>
            Services
        </a>

        <!-- Catégories (uniquement pour admin) -->
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="categories.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-lg transition-all duration-200 group">
                <i class="fas fa-tags w-5 h-5 mr-3 text-gray-400 group-hover:text-purple-600 transition-colors"></i>
                Catégories
            </a>
        <?php endif; ?>

        <!-- Articles (uniquement pour admin) -->
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="items.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-lg transition-all duration-200 group">
                <i class="fas fa-box-open w-5 h-5 mr-3 text-gray-400 group-hover:text-green-600 transition-colors"></i>
                Articles
            </a>
        <?php endif; ?>

        <!-- Utilisateurs (uniquement pour admin) -->
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="users.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-lg transition-all duration-200 group">
                <i class="fas fa-users w-5 h-5 mr-3 text-gray-400 group-hover:text-blue-600 transition-colors"></i>
                Utilisateurs
            </a>
        <?php endif; ?>

        <!-- Batiment (uniquement pour admin) -->
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="buildings.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-lg transition-all duration-200 group">
                <i class="fas fa-buildings w-5 h-5 mr-3 text-gray-400 group-hover:text-blue-600 transition-colors"></i>
                Bâtiments
            </a>
        <?php endif; ?>
    </nav>
</aside>

<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden transition-opacity duration-300"></div>
