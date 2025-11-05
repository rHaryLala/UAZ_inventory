<!-- Navbar -->
<header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-30">
    <div class="flex items-center justify-between h-16 px-6">
        <!-- Section gauche -->
        <div class="flex items-center space-x-4">
            <button id="sidebar-toggle" class="lg:hidden text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                <i class="fas fa-bars text-lg"></i>
            </button>
            <div class="hidden md:block">
                <h2 class="text-xl font-semibold text-gray-800"><?php echo $pageTitle; ?></h2>
                <p class="text-sm text-gray-500">Gérez votre inventaire efficacement</p>
            </div>
        </div>
        
        <!-- Section droite -->
        <div class="flex items-center space-x-4">
            
            <!-- Notifications -->
            <div class="relative">
                <button id="notifications-button" class="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                    <i class="fas fa-bell text-lg"></i>
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center animate-pulse">3</span>
                </button>
                
                <!-- Dropdown notifications -->
                <div id="notifications-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-gray-200 z-50 overflow-hidden">
                    <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
                            <span class="text-xs text-gray-500">3 nouvelles</span>
                        </div>
                    </div>
                    <div class="max-h-64 overflow-y-auto">
                        <div class="p-4 hover:bg-gray-50 border-b border-gray-100 cursor-pointer transition-colors">
                            <div class="flex items-start space-x-3">
                                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-exclamation-triangle text-red-600 text-sm"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">Stock faible</p>
                                    <p class="text-xs text-gray-500">Ordinateur Dell XPS - Quantité: 2</p>
                                    <p class="text-xs text-gray-400 mt-1">Il y a 5 minutes</p>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 hover:bg-gray-50 border-b border-gray-100 cursor-pointer transition-colors">
                            <div class="flex items-start space-x-3">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-plus text-blue-600 text-sm"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">Nouvel équipement</p>
                                    <p class="text-xs text-gray-500">Projecteur Sony ajouté par Admin</p>
                                    <p class="text-xs text-gray-400 mt-1">Il y a 1 heure</p>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 hover:bg-gray-50 cursor-pointer transition-colors">
                            <div class="flex items-start space-x-3">
                                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-check text-green-600 text-sm"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">Maintenance terminée</p>
                                    <p class="text-xs text-gray-500">Imprimante HP - Salle A101</p>
                                    <p class="text-xs text-gray-400 mt-1">Il y a 2 heures</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 py-3 bg-gray-50 border-t border-gray-200">
                        <a href="notifications.php" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Voir toutes les notifications</a>
                    </div>
                </div>
            </div>
            
            <!-- Menu utilisateur -->
            <div class="relative">
                <button id="user-menu-button" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-50 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold text-sm shadow-lg">
                            <?php echo $initials; ?>
                        </div>
                        <div class="hidden md:block text-left">
                            <p class="text-sm font-medium text-gray-900"><?php echo isset($_SESSION['user_role']) ? ucfirst($_SESSION['user_role']) : 'Utilisateur'; ?></p>
                            <p class="text-xs text-gray-500"><?php echo $userEmail; ?></p>
                        </div>
                    </div>
                    <i class="fas fa-chevron-down text-gray-400 text-sm"></i>
                </button>
                
                <!-- Dropdown menu utilisateur -->
                <div id="user-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-lg border border-gray-200 z-50 overflow-hidden">
                    <!-- En-tête du profil -->
                    <div class="px-4 py-3 bg-gradient-to-r from-blue-50 to-blue-100 border-b border-gray-200">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold shadow-lg">
                                <?php echo $initials; ?>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900"><?php echo $username; ?></p>
                                <p class="text-xs text-gray-600"><?php echo $userEmail; ?></p>
                                <p class="text-xs text-blue-600 font-medium">@<?php echo $username; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Menu items -->
                    <div class="py-2">
                        <a href="profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-user w-4 h-4 mr-3 text-gray-400"></i>
                            Mon Profil
                        </a>
                        <a href="account.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-user-cog w-4 h-4 mr-3 text-gray-400"></i>
                            Paramètres du compte
                        </a>
                        <a href="preferences.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-palette w-4 h-4 mr-3 text-gray-400"></i>
                            Préférences
                        </a>
                        <a href="activity.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-history w-4 h-4 mr-3 text-gray-400"></i>
                            Activité récente
                        </a>
                        <hr class="my-2">
                        <a href="help.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-question-circle w-4 h-4 mr-3 text-gray-400"></i>
                            Centre d'aide
                        </a>
                        <a href="feedback.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-comment w-4 h-4 mr-3 text-gray-400"></i>
                            Feedback
                        </a>
                        <hr class="my-2">
                        <a href="../logic/logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                            <i class="fas fa-sign-out-alt w-4 h-4 mr-3 text-red-500"></i>
                            Déconnexion
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
