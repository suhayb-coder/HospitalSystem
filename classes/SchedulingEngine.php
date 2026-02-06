<?php
// Scheduling Engine Class
class SchedulingEngine {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Generate doctor slots for a given date
     */
    public function generateSlots($doctor_id, $date) {
        // Get doctor info
        $sql = "SELECT work_start_time, work_end_time, time_per_patient FROM doctors WHERE id = $doctor_id";
        $result = $this->db->query($sql);
        
        if (!$result || $result->num_rows === 0) {
            return false;
        }
        
        $doctor = $result->fetch_assoc();
        
        // Check if slots already exist for this date
        $check_sql = "SELECT COUNT(*) as slot_count FROM doctor_slots WHERE doctor_id = $doctor_id AND slot_date = '$date'";
        $check_result = $this->db->query($check_sql);
        $check_data = $check_result->fetch_assoc();
        
        // If slots already exist, don't regenerate
        if ($check_data['slot_count'] > 0) {
            return true;
        }
        
        $start_time = strtotime($doctor['work_start_time']);
        $end_time = strtotime($doctor['work_end_time']);
        $duration = $doctor['time_per_patient'] * 60;
        
        $slot_number = 1;
        $current_time = $start_time;
        
        // Generate new slots
        while ($current_time < $end_time) {
            $slot_time = date('H:i:s', $current_time);
            
            $insert_sql = "INSERT INTO doctor_slots (doctor_id, slot_date, slot_time, slot_number, status) 
                          VALUES ($doctor_id, '$date', '$slot_time', $slot_number, 'available')";
            
            if (!$this->db->query($insert_sql)) {
                return false;
            }
            
            $current_time += $duration;
            $slot_number++;
        }
        
        return true;
    }
    
    /**
     * Generate slots for all active doctors for a given date
     */
    public function generateAllDoctorSlots($date) {
        $sql = "SELECT id FROM doctors WHERE status = 'active'";
        $result = $this->db->query($sql);
        
        $success = true;
        while ($row = $result->fetch_assoc()) {
            if (!$this->generateSlots($row['id'], $date)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Get available slots for a specialization on a given date
     */
    public function getAvailableSlots($specialization_id, $date) {
        $sql = "SELECT ds.id, ds.doctor_id, ds.slot_time, ds.slot_number, d.name, d.room_number
                FROM doctor_slots ds
                JOIN doctors d ON ds.doctor_id = d.id
                WHERE d.specialization_id = $specialization_id 
                AND ds.slot_date = '$date'
                AND ds.status = 'available'
                ORDER BY ds.slot_time ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get doctor's total slots for a day
     */
    public function getTotalSlotsPerDay($doctor_id) {
        $sql = "SELECT COUNT(*) as total_slots FROM doctor_slots 
                WHERE doctor_id = $doctor_id 
                AND slot_date = CURDATE()";
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['total_slots'];
    }
    
    /**
     * Get available slots count for a doctor on a given date
     */
    public function getAvailableSlotsCount($doctor_id, $date) {
        $sql = "SELECT COUNT(*) as available_count FROM doctor_slots 
                WHERE doctor_id = $doctor_id 
                AND slot_date = '$date'
                AND status = 'available'";
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['available_count'];
    }
}
?>
