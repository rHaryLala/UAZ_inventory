<?php

echo "🚀 Démarrage de la migration...\n\n";

try {
    // Connexion à MySQL avec tes identifiants Hostinger
    echo "📦 Création de la base de données...\n";

    $dbHost = 'localhost';
    $dbUser = 'u430393732_root'; // 👉 ton user Hostinger
    $dbPass = '3453Student23$'; // 👉 ton mot de passe MySQL
    $dbName = 'u430393732_inventaireapp'; // 👉 ta base Hostinger

    $temp = new mysqli($dbHost, $dbUser, $dbPass);

    if ($temp->connect_error) {
        throw new Exception("Erreur de connexion MySQL: " . $temp->connect_error);
    }

    $temp->query("CREATE DATABASE IF NOT EXISTS $dbName");
    $temp->close();
    echo "✅ Base de données créée avec succès\n\n";

    // Exécution des migrations
    echo "⚙️  Exécution des migrations...\n";
    require_once 'app/core/Database.php';
    $db = new Database();
    echo "✅ Tables créées avec succès\n";
    echo "✅ Utilisateur admin par défaut créé\n";
    echo "✅ Catégories par défaut créées\n\n";

    echo "🎉 Migration terminée avec succès!\n";

} catch (Exception $e) {
    echo "\n❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
