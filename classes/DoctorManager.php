<?php
// Doctor Management Class
class DoctorManager {
    private $db;
    private $scheduling;
    
    public function __construct($database, $schedulingEngine) {
        $this->db = $database->getConnection();
        $this->scheduling = $schedulingEngine;
    }
    
    /**
     * Register a new doctor
     */
    public function registerDoctor($doctor_name, $specialization_id, $room_number, 
                                  $work_start_time, $work_end_time, $time_per_patient, 
                                  $username, $password) {
        // Create user account first
        $username = $this->db->real_escape_string($username);
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        $user_sql = "INSERT INTO users (username, password, role, email) 
                     VALUES ('$username', '$password_hash', 'doctor', '')";
        
        if (!$this->db->query($user_sql)) {
            return [
                'success' => false,
                'error' => 'Failed to create user account'
            ];
        }
        
        $user_id = $this->db->insert_id;
        
        // Create doctor record
        $doctor_name = $this->db->real_escape_string($doctor_name);
        $room_number = $this->db->real_escape_string($room_number);
        
        $doctor_sql = "INSERT INTO doctors (user_id, name, specialization_id, room_number, 
                       work_start_time, work_end_time, time_per_patient, status)
                       VALUES ($user_id, '$doctor_name', $specialization_id, '$room_number', 
                               '$work_start_time', '$work_end_time', $time_per_patient, 'active')";
        
        if (!$this->db->query($doctor_sql)) {
            // Rollback user creation
            $this->db->query("DELETE FROM users WHERE id = $user_id");
            return [
                'success' => false,
                'error' => 'Failed to create doctor record'
            ];
        }
        
        $doctor_id = $this->db->insert_id;
        
        // Generate today's and tomorrow's slots
        $this->scheduling->generateSlots($doctor_id, date('Y-m-d'));
        $this->scheduling->generateSlots($doctor_id, date('Y-m-d', strtotime('+1 day')));
        
        return [
            'success' => true,
            'doctor_id' => $doctor_id,
            'user_id' => $user_id,
            'message' => 'Doctor registered successfully'
        ];
    }
    
    /**
     * Get all active doctors
     */
    public function getAllDoctors() {
        $sql = "SELECT d.id, d.name, d.room_number, d.work_start_time, d.work_end_time, 
                       d.time_per_patient, d.status, d.specialization_id, s.name as specialization
                FROM doctors d
                JOIN specializations s ON d.specialization_id = s.id
                WHERE d.status = 'active'
                ORDER BY s.name, d.name";
        
        $result = $this->db->query($sql);
        $doctors = [];
        while ($doctor = $result->fetch_assoc()) {
            $doctors[] = $doctor;
        }
        return $doctors;
    }
    
    /**
     * Get doctors by specialization
     */
    public function getDoctorsBySpecialization($specialization_id) {
        $sql = "SELECT d.id, d.name, d.room_number, d.work_start_time, d.work_end_time, 
                       d.time_per_patient, d.status
                FROM doctors d
                WHERE d.specialization_id = $specialization_id AND d.status = 'active'
                ORDER BY d.name";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get doctor details
     */
    public function getDoctorDetails($doctor_id) {
        $sql = "SELECT d.*, s.name as specialization, u.username
                FROM doctors d
                JOIN specializations s ON d.specialization_id = s.id
                JOIN users u ON d.user_id = u.id
                WHERE d.id = $doctor_id";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Update doctor information
     */
    public function updateDoctor($doctor_id, $doctor_name, $room_number, 
                                $work_start_time, $work_end_time, $time_per_patient) {
        $doctor_name = $this->db->real_escape_string($doctor_name);
        $room_number = $this->db->real_escape_string($room_number);
        
        $sql = "UPDATE doctors SET name = '$doctor_name', room_number = '$room_number',
                work_start_time = '$work_start_time', work_end_time = '$work_end_time',
                time_per_patient = $time_per_patient
                WHERE id = $doctor_id";
        
        return $this->db->query($sql);
    }
    
    /**
     * Deactivate doctor
     */
    public function deactivateDoctor($doctor_id) {
        $sql = "UPDATE doctors SET status = 'inactive' WHERE id = $doctor_id";
        return $this->db->query($sql);
    }
    
    /**
     * Activate doctor
     */
    public function activateDoctor($doctor_id) {
        $sql = "UPDATE doctors SET status = 'active' WHERE id = $doctor_id";
        return $this->db->query($sql);
    }
}
?>
