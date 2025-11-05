<?php

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $role;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Méthodes pour gérer les rôles et permissions
    public function isAdmin() {
        return $this->role === 'admin';
    }

    public function getServicesResponsable() {
        $sql = "SELECT s.* FROM services s 
                JOIN users u ON s.responsable_id = u.id 
                WHERE u.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getUsersResponsable() {
        $sql = "SELECT u.* FROM users u 
                JOIN services s ON s.responsable_id = u.id 
                WHERE u.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Lire tous les utilisateurs
    public function readAll() {
        $query = "SELECT id, username, email, role FROM " . $this->table_name . " ORDER BY username ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Récupérer tous les utilisateurs avec le rôle 'responsable'
    public function countAll() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    public function isResponsable() {
        $query = "SELECT COUNT(*) as service_count FROM services WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['service_count'] > 0;
    }

    public function getResponsables() {
        $query = "SELECT id, username FROM " . $this->table_name . " WHERE role = 'responsable' ORDER BY username ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Créer un utilisateur
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (username, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        $stmt->bind_param("ssss", $this->username, $this->email, $hashed_password, $this->role);

        return $stmt->execute();
    }

    // Mettre à jour un utilisateur
    public function update() {
        // La requête change si le mot de passe est fourni ou non
        if (!empty($this->password)) {
            $query = "UPDATE " . $this->table_name . " SET username = ?, email = ?, password = ?, role = ? WHERE id = ?";
        } else {
            $query = "UPDATE " . $this->table_name . " SET username = ?, email = ?, role = ? WHERE id = ?";
        }
        
        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $this->id = htmlspecialchars(strip_tags($this->id));

        if (!empty($this->password)) {
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bind_param("ssssi", $this->username, $this->email, $hashed_password, $this->role, $this->id);
        } else {
            $stmt->bind_param("sssi", $this->username, $this->email, $this->role, $this->id);
        }

        return $stmt->execute();
    }

    // Supprimer un utilisateur
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bind_param("i", $this->id);

        return $stmt->execute();
    }

    public function updateProfile($id, $username, $email, $password = '') {
        $sql = $password
            ? "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?"
            : "UPDATE users SET username = ?, email = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if ($password) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bind_param("sssi", $username, $email, $hashed, $id);
        } else {
            $stmt->bind_param("ssi", $username, $email, $id);
        }
        $stmt->execute();
        $stmt->close();
    }

    public function findById($id) {
        $query = "SELECT id, username, email, role FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}
