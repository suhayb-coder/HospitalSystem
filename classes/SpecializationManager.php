<?php
// Specialization Management Class
class SpecializationManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Get all specializations
     */
    public function getAllSpecializations() {
        $sql = "SELECT * FROM specializations ORDER BY name";
        return $this->db->query($sql);
    }
    
    /**
     * Get specialization by ID
     */
    public function getSpecializationById($id) {
        $sql = "SELECT * FROM specializations WHERE id = $id";
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Add new specialization
     */
    public function addSpecialization($name, $description = '') {
        $name = $this->db->real_escape_string($name);
        $description = $this->db->real_escape_string($description);
        
        $sql = "INSERT INTO specializations (name, description) VALUES ('$name', '$description')";
        
        if ($this->db->query($sql)) {
            return [
                'success' => true,
                'id' => $this->db->insert_id
            ];
        }
        
        return [
            'success' => false,
            'error' => $this->db->error
        ];
    }
    
    /**
     * Update specialization
     */
    public function updateSpecialization($id, $name, $description = '') {
        $name = $this->db->real_escape_string($name);
        $description = $this->db->real_escape_string($description);
        
        $sql = "UPDATE specializations SET name = '$name', description = '$description' WHERE id = $id";
        return $this->db->query($sql);
    }
    
    /**
     * Delete specialization (only if no doctors assigned)
     */
    public function deleteSpecialization($id) {
        // Check if any doctors exist for this specialization
        $check_sql = "SELECT COUNT(*) as count FROM doctors WHERE specialization_id = $id";
        $result = $this->db->query($check_sql);
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            return [
                'success' => false,
                'error' => 'Cannot delete specialization with assigned doctors'
            ];
        }
        
        $sql = "DELETE FROM specializations WHERE id = $id";
        
        if ($this->db->query($sql)) {
            return [
                'success' => true
            ];
        }
        
        return [
            'success' => false,
            'error' => $this->db->error
        ];
    }
}
?>
