<?php

class Building {
    private $conn;
    private $table_name = "buildings";

    public $id;
    public $name;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Compter toutes les buildings
    public function countAll() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Créer un bâtiment
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (name) VALUES (?)";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));

        $stmt->bind_param("s", $this->name);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Lire un seul bâtiment
    public function readOne() {
        $query = "SELECT id, name FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $this->name = $row['name'];
            return true;
        }
        return false;
    }

    // Mettre à jour un bâtiment
    public function update() {
        $query = "UPDATE " . $this->table_name . " SET name = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bind_param("si", $this->name, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Compter les salles d'un bâtiment
    public function countRooms() {
        $query = "SELECT COUNT(*) as total FROM rooms WHERE building_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    // Supprimer toutes les salles d'un bâtiment
    public function deleteAllRooms() {
        $query = "DELETE FROM rooms WHERE building_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        return $stmt->execute();
    }

    // Supprimer un bâtiment
    public function delete() {
        // D'abord supprimer toutes les salles du bâtiment
        $this->deleteAllRooms();
        
        // Ensuite supprimer le bâtiment
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bind_param("i", $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
