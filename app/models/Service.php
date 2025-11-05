<?php

class Service {
    private $conn;
    private $table_name = "services";

    public $id;
    public $name;
    public $description;
    public $user_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Lire tous les services avec le nom du responsable
    public function countAll() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    public function readAll() {
        $query = "SELECT id, name FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function readByResponsable($responsable_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE responsable_id = ? 
                  ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $responsable_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function read() {
        $query = "SELECT s.id, s.name, s.description, s.user_id, s.created_at, u.username AS responsable_name 
                  FROM " . $this->table_name . " s 
                  LEFT JOIN users u ON s.user_id = u.id 
                  ORDER BY s.name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Créer un service
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (name, description, user_id) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));

        $userId = !empty($this->user_id) ? $this->user_id : null;

        $stmt->bind_param("ssi", $this->name, $this->description, $userId);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Lire un seul service
    public function readOne() {
        $query = "SELECT id, name, description FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $this->name = $row['name'];
            $this->description = $row['description'];
            return true;
        }
        return false;
    }

    // Mettre à jour un service
    public function update() {
        $query = "UPDATE " . $this->table_name . " SET name = ?, description = ?, user_id = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $userId = !empty($this->user_id) ? $this->user_id : null;

        $stmt->bind_param("ssii", $this->name, $this->description, $userId, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer un service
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
