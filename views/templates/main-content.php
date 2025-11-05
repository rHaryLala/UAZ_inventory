<div class="p-6">
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Tableau de Bord</h1>

    <!-- Cartes de statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Carte Utilisateurs -->
        <div class="bg-white rounded-lg shadow-md p-6 flex items-center justify-between hover:shadow-lg transition-shadow duration-300">
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Utilisateurs</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $total_users; ?></p>
            </div>
            <div class="bg-blue-500 rounded-full p-4">
                <i class="fas fa-users text-white text-2xl"></i>
            </div>
        </div>

        <!-- Carte Services -->
        <div class="bg-white rounded-lg shadow-md p-6 flex items-center justify-between hover:shadow-lg transition-shadow duration-300">
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Services</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $total_services; ?></p>
            </div>
            <div class="bg-green-500 rounded-full p-4">
                <i class="fas fa-cogs text-white text-2xl"></i>
            </div>
        </div>

    </div>

    <!-- Section Contenu Additionnel (à venir) -->
    <div class="mt-8">
        <h2 class="text-2xl font-semibold text-gray-700">Activité Récente</h2>
        <div class="bg-white rounded-lg shadow-md p-6 mt-4">
            <p class="text-gray-600">Le journal des activités récentes sera bientôt disponible ici.</p>
        </div>
    </div>
</div>
