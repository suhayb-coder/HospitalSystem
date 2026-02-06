<?php
// Appointment Assignment Engine
class AssignmentEngine {
    private $db;
    private $scheduling;
    
    public function __construct($database, $schedulingEngine) {
        $this->db = $database->getConnection();
        $this->scheduling = $schedulingEngine;
    }
    
    /**
     * Find and assign next available slot for queued patient
     */
    public function assignNextAppointment($queue_patient) {
        $queue_id = $queue_patient['id'];
        $specialization_id = $queue_patient['specialization_id'];
        $patient_name = $queue_patient['patient_name'];
        $patient_phone = $queue_patient['patient_phone'];
        $problem_description = $queue_patient['problem_description'];
        $reference_number = $queue_patient['reference_number'];
        
        // Start from today
        $current_date = date('Y-m-d');
        
        for ($i = 0; $i < 30; $i++) {
            $target_date = date('Y-m-d', strtotime($current_date . " + $i days"));
            
            // Generate slots for this date if not exists
            $this->scheduling->generateAllDoctorSlots($target_date);
            
            // Get available slots for specialization
            $slots_result = $this->scheduling->getAvailableSlots($specialization_id, $target_date);
            
            if ($slots_result && $slots_result->num_rows > 0) {
                $slot = $slots_result->fetch_assoc();
                
                // Assign this slot
                return $this->createAppointment(
                    $queue_id,
                    $reference_number,
                    $slot['doctor_id'],
                    $slot['id'],
                    $target_date,
                    $slot['slot_time'],
                    $slot['room_number'],
                    $patient_name,
                    $patient_phone,
                    $problem_description
                );
            }
        }
        
        // No slots found in next 30 days
        return [
            'success' => false,
            'error' => 'No available slots found in next 30 days'
        ];
    }
    
    /**
     * Create appointment record
     */
    private function createAppointment($queue_id, $reference_number, $doctor_id, $slot_id, 
                                      $appointment_date, $appointment_time, $room_number, 
                                      $patient_name, $patient_phone, $problem_description) {
        $patient_name = $this->db->real_escape_string($patient_name);
        $patient_phone = $this->db->real_escape_string($patient_phone);
        $problem_description = $this->db->real_escape_string($problem_description);
        
        // Create appointment
        $insert_sql = "INSERT INTO appointments 
                      (reference_number, queue_id, doctor_id, slot_id, appointment_date, 
                       appointment_time, room_number, patient_name, patient_phone, problem_description, status)
                      VALUES ('$reference_number', $queue_id, $doctor_id, $slot_id, '$appointment_date', 
                              '$appointment_time', '$room_number', '$patient_name', '$patient_phone', 
                              '$problem_description', 'scheduled')";
        
        if (!$this->db->query($insert_sql)) {
            return [
                'success' => false,
                'error' => $this->db->error
            ];
        }
        
        $appointment_id = $this->db->insert_id;
        
        // Mark slot as booked
        $update_slot_sql = "UPDATE doctor_slots SET status = 'booked' WHERE id = $slot_id";
        $this->db->query($update_slot_sql);
        
        // Update queue status
        $update_queue_sql = "UPDATE appointment_queue SET status = 'assigned' WHERE id = $queue_id";
        $this->db->query($update_queue_sql);
        
        // Log the assignment
        $this->logAppointmentAction($appointment_id, $reference_number, 'assigned', 'queued', 'assigned', 
                                   'Appointment assigned from queue');
        
        return [
            'success' => true,
            'appointment_id' => $appointment_id,
            'reference_number' => $reference_number,
            'doctor_id' => $doctor_id,
            'appointment_date' => $appointment_date,
            'appointment_time' => $appointment_time,
            'room_number' => $room_number
        ];
    }
    
    /**
     * Get appointment details by reference number
     */
    public function getAppointmentByReference($reference_number) {
        $reference_number = $this->db->real_escape_string($reference_number);
        
        // First, try to find in appointments table (assigned appointments)
        $sql = "SELECT a.*, d.name as doctor_name, s.name as specialization, 'assigned' as appointment_type
                FROM appointments a
                JOIN doctors d ON a.doctor_id = d.id
                JOIN specializations s ON d.specialization_id = s.id
                WHERE a.reference_number = '$reference_number'";
        
        $result = $this->db->query($sql);
        $appointment = $result->fetch_assoc();
        
        // If not found in appointments, check in queue (pending appointments)
        if (!$appointment) {
            $sql = "SELECT aq.*, s.name as specialization, 'queued' as appointment_type, 
                    NULL as doctor_name, NULL as doctor_id, NULL as appointment_time, 
                    NULL as room_number
                    FROM appointment_queue aq
                    JOIN specializations s ON aq.specialization_id = s.id
                    WHERE aq.reference_number = '$reference_number'";
            
            $result = $this->db->query($sql);
            $appointment = $result->fetch_assoc();
        }
        
        return $appointment;
    }
    
    /**
     * Get today's appointments for a doctor
     */
    public function getDoctorAppointments($doctor_id) {
        $sql = "SELECT a.*, d.name as doctor_name, d.room_number, s.name as specialization
                FROM appointments a
                JOIN doctors d ON a.doctor_id = d.id
                JOIN specializations s ON d.specialization_id = s.id
                WHERE a.doctor_id = $doctor_id 
                AND a.status IN ('scheduled', 'pending')
                ORDER BY a.appointment_date DESC, a.appointment_time ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Cancel appointment
     */
    public function cancelAppointment($appointment_id, $reason = '') {
        $reason = $this->db->real_escape_string($reason);
        
        // Get appointment details
        $sql = "SELECT * FROM appointments WHERE id = $appointment_id";
        $result = $this->db->query($sql);
        $appointment = $result->fetch_assoc();
        
        // Update appointment status
        $update_sql = "UPDATE appointments SET status = 'cancelled' WHERE id = $appointment_id";
        $this->db->query($update_sql);
        
        // Release the slot
        $release_slot = "UPDATE doctor_slots SET status = 'available' WHERE id = " . $appointment['slot_id'];
        $this->db->query($release_slot);
        
        // Log the action
        $this->logAppointmentAction($appointment_id, $appointment['reference_number'], 'cancelled', 
                                   'scheduled', 'cancelled', $reason);
        
        return true;
    }
    
    /**
     * Mark appointment as completed
     */
    public function completeAppointment($appointment_id) {
        $update_sql = "UPDATE appointments SET status = 'completed', completed_at = NOW() WHERE id = $appointment_id";
        $result = $this->db->query($update_sql);
        
        if ($result) {
            $sql = "SELECT reference_number FROM appointments WHERE id = $appointment_id";
            $res = $this->db->query($sql);
            $apt = $res->fetch_assoc();
            
            $this->logAppointmentAction($appointment_id, $apt['reference_number'], 'completed', 
                                       'scheduled', 'completed', 'Treatment completed');
        }
        
        return $result;
    }
    
    /**
     * Mark appointment as no-show
     */
    public function markNoShow($appointment_id) {
        $update_sql = "UPDATE appointments SET status = 'no_show' WHERE id = $appointment_id";
        $result = $this->db->query($update_sql);
        
        // Also update queue status
        $sql = "SELECT queue_id, reference_number FROM appointments WHERE id = $appointment_id";
        $res = $this->db->query($sql);
        $apt = $res->fetch_assoc();
        
        if ($apt) {
            $this->db->query("UPDATE appointment_queue SET status = 'no_show' WHERE id = " . $apt['queue_id']);
            $this->logAppointmentAction($appointment_id, $apt['reference_number'], 'no_show', 
                                       'scheduled', 'no_show', 'Patient did not appear');
        }
        
        return $result;
    }
    
    /**
     * Log appointment action
     */
    private function logAppointmentAction($appointment_id, $reference_number, $action, $old_status, $new_status, $notes = '') {
        $notes = $this->db->real_escape_string($notes);
        
        $sql = "INSERT INTO appointment_logs (appointment_id, reference_number, action, old_status, new_status, notes)
                VALUES ($appointment_id, '$reference_number', '$action', '$old_status', '$new_status', '$notes')";
        
        return $this->db->query($sql);
    }
}
?>
