<?php

class Room {
    private $conn;
    private $table_name = "rooms";

    public $id;
    public $name;
    public $building_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Compter toutes les salles
    public function countAll() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    // Compter les salles par bâtiment
    public function countByBuilding($building_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE building_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $building_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    public function readAll() {
        $query = "SELECT r.*, b.name as building_name FROM " . $this->table_name . " r 
                  LEFT JOIN buildings b ON r.building_id = b.id 
                  ORDER BY r.name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function readByBuilding($building_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE building_id = ? 
                  ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $building_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Créer une salle
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (name, building_id) VALUES (?, ?)";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->building_id = htmlspecialchars(strip_tags($this->building_id));

        $stmt->bind_param("si", $this->name, $this->building_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Lire une seule salle
    public function readOne() {
        $query = "SELECT id, name, building_id FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $this->name = $row['name'];
            $this->building_id = $row['building_id'];
            return true;
        }
        return false;
    }

    // Mettre à jour une salle
    public function update() {
        $query = "UPDATE " . $this->table_name . " SET name = ?, building_id = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->building_id = htmlspecialchars(strip_tags($this->building_id));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bind_param("sii", $this->name, $this->building_id, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer une salle
    public function delete() {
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