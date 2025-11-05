<?php

class Database {
    private $host = 'localhost';
    private $user = 'u430393732_root'; // ton user MySQL Hostinger
    private $pass = '3453Student23$';  // ton mot de passe MySQL
    private $dbname = 'u430393732_inventaireapp'; // ta base de données
    private $conn;

    public function __construct() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);

        if ($this->conn->connect_error) {
            die("Erreur de connexion à la base de données: " . $this->conn->connect_error);
        }
        
        $this->conn->query("SET time_zone = '+03:00'");

        $this->initializeDatabase();
    }

    private function initializeDatabase() {
        $this->conn->query("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL DEFAULT 'user',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->conn->query("
            CREATE TABLE IF NOT EXISTS services (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                description TEXT,
                user_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )
        ");

        $this->conn->query("
            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->conn->query("
            CREATE TABLE IF NOT EXISTS buildings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->conn->query("
            CREATE TABLE IF NOT EXISTS rooms (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                building_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE
            )
        ");

        $this->conn->query("
            CREATE TABLE IF NOT EXISTS items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                brand VARCHAR(100) NULL,
                model VARCHAR(100) NULL,
                serial_number VARCHAR(100) NULL UNIQUE,
                type VARCHAR(100) NULL,
                color VARCHAR(50) NULL,
                quantity INT NOT NULL DEFAULT 1,
                status ENUM('Bon', 'À réparer', 'Hors service') DEFAULT 'Bon',
                acquisition_mode ENUM('Achat', 'Donation') DEFAULT 'Achat',
                movement_status ENUM('En place', 'En transit') DEFAULT 'En place',
                category_id INT NOT NULL,
                service_id INT NULL,
                room_id INT NOT NULL,
                description TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
                FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
                FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
            )
        ");

        $this->createDefaultAdmin();
        $this->createDefaultCategories();
    }

    private function createDefaultCategories() {
        $categories = [
            ['name' => 'Informatique', 'description' => 'Équipements informatiques et de réseau, y compris ordinateurs, serveurs, imprimantes et périphériques associés'],
            ['name' => 'Audiovisuel', 'description' => 'Équipements audio et vidéo pour présentations, projections et enregistrements'],
            ['name' => 'Mobilier', 'description' => 'Meubles de bureau et de salle de classe, y compris tables, chaises et rangements'],
            ['name' => 'Électroménager', 'description' => 'Appareils électroménagers pour la cuisine et les espaces communs'],
            ['name' => 'Instruments de laboratoire', 'description' => 'Équipements et instruments pour les travaux pratiques et les expériences'],
            ['name' => 'Outils & Entretien', 'description' => 'Outils de maintenance, équipements de nettoyage et matériel de réparation'],
            ['name' => 'Matériel agricole', 'description' => 'Équipements et outils pour les activités agricoles et horticoles'],
            ['name' => 'Véhicules', 'description' => 'Véhicules universitaires et équipements de transport'],
            ['name' => 'Matériel de santé', 'description' => 'Équipements médicaux et paramédicaux pour le service santé'],
            ['name' => 'Matériel pédagogique', 'description' => 'Ressources pédagogiques et matériel d\'apprentissage pour les étudiants'],
            ['name' => 'Réseau & télécom', 'description' => 'Infrastructures de réseau et équipements de télécommunication'],
            ['name' => 'Cuisine / Cafétéria', 'description' => 'Équipements de cuisine professionnelle et de service alimentaire'],
            ['name' => 'Sécurité', 'description' => 'Équipements de sécurité et de surveillance pour le campus'],
            ['name' => 'Mobilité & sport', 'description' => 'Équipements sportifs et de loisirs pour les activités physiques et sportives']
        ];

        $checkStmt = $this->conn->prepare("SELECT COUNT(*) as total FROM categories");
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['total'] == 0) {
            $insertStmt = $this->conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            foreach ($categories as $category) {
                $insertStmt->bind_param("ss", $category['name'], $category['description']);
                $insertStmt->execute();
            }
            $insertStmt->close();
        }
        $checkStmt->close();
    }

    private function createDefaultAdmin() {
        $adminEmail = 'rabenamanahary@gmail.com';

        $stmt = $this->conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $adminEmail);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $adminUsername = 'Hary Lala';
            $adminPassword = 'harylala';
            $adminRole = 'admin';
            
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);

            $insertStmt = $this->conn->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
            $insertStmt->bind_param('ssss', $adminUsername, $adminEmail, $hashedPassword, $adminRole);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $stmt->close();
    }

    public function getConnection() {
        return $this->conn;
    }
}
