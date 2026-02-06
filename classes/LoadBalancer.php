<?php
// Load Balancer for multi-doctor distribution
class LoadBalancer {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Get doctor workload for a specialization
     */
    public function getDoctorWorkload($specialization_id, $date) {
        $sql = "SELECT d.id, d.name, d.room_number,
                COUNT(DISTINCT ds.id) as total_slots,
                SUM(CASE WHEN ds.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                SUM(CASE WHEN ds.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                FROM doctors d
                LEFT JOIN doctor_slots ds ON d.id = ds.doctor_id AND ds.slot_date = '$date'
                WHERE d.specialization_id = $specialization_id AND d.status = 'active'
                GROUP BY d.id
                ORDER BY available_slots DESC, booked_slots ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get least loaded doctor for a specialization
     */
    public function getLeastLoadedDoctor($specialization_id, $date) {
        $sql = "SELECT d.id, d.name,
                SUM(CASE WHEN ds.status = 'available' THEN 1 ELSE 0 END) as available_slots
                FROM doctors d
                LEFT JOIN doctor_slots ds ON d.id = ds.doctor_id AND ds.slot_date = '$date'
                WHERE d.specialization_id = $specialization_id AND d.status = 'active'
                GROUP BY d.id
                HAVING available_slots > 0
                ORDER BY available_slots DESC
                LIMIT 1";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Get specialization capacity
     */
    public function getSpecializationCapacity($specialization_id, $date) {
        $sql = "SELECT 
                COUNT(DISTINCT d.id) as total_doctors,
                COUNT(DISTINCT ds.id) as total_slots,
                SUM(CASE WHEN ds.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                SUM(CASE WHEN ds.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                FROM doctors d
                LEFT JOIN doctor_slots ds ON d.id = ds.doctor_id AND ds.slot_date = '$date'
                WHERE d.specialization_id = $specialization_id AND d.status = 'active'";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Get system-wide capacity
     */
    public function getSystemCapacity($date) {
        $sql = "SELECT 
                COUNT(DISTINCT d.id) as total_doctors,
                COUNT(DISTINCT ds.id) as total_slots,
                SUM(CASE WHEN ds.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                SUM(CASE WHEN ds.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                FROM doctors d
                LEFT JOIN doctor_slots ds ON d.id = ds.doctor_id AND ds.slot_date = '$date'
                WHERE d.status = 'active'";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
}
?>
