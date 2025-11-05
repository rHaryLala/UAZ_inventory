<?php
class Item {
    private $conn;
    private $table_name = "items";

    // Propriétés de l'objet
    public $id;
    public $name;
    public $brand;
    public $model;
    public $serial_number;
    public $color;
    public $quantity;
    public $status;
    public $acquisition_mode;
    public $movement_status;
    public $category_id;
    public $service_id;
    public $room_id;
    public $description;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Méthode pour lire tous les articles avec jointures
    public function readAll() {
        $query = "SELECT 
                    i.id, i.name, i.brand, i.model, i.serial_number, i.quantity, i.status,
                    i.description, i.acquisition_mode, i.color, i.type, i.movement_status,
                    i.created_at, i.updated_at,
                    c.name as category_name,
                    s.name as service_name,
                    r.name as room_name,
                    b.name as building_name
                  FROM " . $this->table_name . " i
                  LEFT JOIN categories c ON i.category_id = c.id
                  LEFT JOIN services s ON i.service_id = s.id
                  LEFT JOIN rooms r ON i.room_id = r.id
                  LEFT JOIN buildings b ON r.building_id = b.id
                  ORDER BY i.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Compter tous les articles
    public function countAll(){
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['total'];
    }

    // Créer un nouvel article
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                    (name, quantity, category_id, room_id, service_id, brand, model, serial_number, color, status, description, acquisition_mode, type)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);

        // Nettoyage des données
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->quantity = intval($this->quantity);
        $this->category_id = intval($this->category_id);
        $this->room_id = intval($this->room_id);
        $this->service_id = intval($this->service_id);
        $this->brand = !empty($this->brand) ? htmlspecialchars(strip_tags($this->brand)) : null;
        $this->model = !empty($this->model) ? htmlspecialchars(strip_tags($this->model)) : null;
        $this->serial_number = !empty($this->serial_number) ? htmlspecialchars(strip_tags($this->serial_number)) : null;
        $this->color = !empty($this->color) ? htmlspecialchars(strip_tags($this->color)) : null;
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->description = !empty($this->description) ? htmlspecialchars(strip_tags($this->description)) : null;
        $this->acquisition_mode = !empty($this->acquisition_mode) ? htmlspecialchars(strip_tags($this->acquisition_mode)) : 'Achat';
        $this->type = !empty($this->type) ? htmlspecialchars(strip_tags($this->type)) : null;

        // Liaison des paramètres
        $stmt->bind_param("siiiissssssss", 
            $this->name, $this->quantity, $this->category_id, $this->room_id, $this->service_id,
            $this->brand, $this->model, $this->serial_number, $this->color, $this->status,
            $this->description, $this->acquisition_mode, $this->type
        );

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
