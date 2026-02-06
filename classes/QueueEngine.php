<?php
// Queue Management Engine (FIFO)
class QueueEngine {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Add patient to queue
     */
    public function addToQueue($patient_name, $patient_phone, $specialization_id, $problem_description) {
        $reference = $this->generateReferenceNumber();
        
        $patient_name = $this->db->real_escape_string($patient_name);
        $patient_phone = $this->db->real_escape_string($patient_phone);
        $problem_description = $this->db->real_escape_string($problem_description);
        
        $sql = "INSERT INTO appointment_queue (reference_number, patient_name, patient_phone, specialization_id, problem_description, status)
                VALUES ('$reference', '$patient_name', '$patient_phone', $specialization_id, '$problem_description', 'queued')";
        
        if ($this->db->query($sql)) {
            return [
                'success' => true,
                'reference_number' => $reference,
                'queue_id' => $this->db->insert_id
            ];
        }
        
        return [
            'success' => false,
            'error' => $this->db->error
        ];
    }
    
    /**
     * Get next patient in queue for a specialization
     */
    public function getNextInQueue($specialization_id) {
        $sql = "SELECT * FROM appointment_queue 
                WHERE specialization_id = $specialization_id 
                AND status = 'queued'
                ORDER BY request_time ASC
                LIMIT 1";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Get all queued patients for a specialization
     */
    public function getQueueList($specialization_id) {
        $sql = "SELECT * FROM appointment_queue 
                WHERE specialization_id = $specialization_id 
                AND status = 'queued'
                ORDER BY request_time ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get queue size for specialization
     */
    public function getQueueSize($specialization_id) {
        $sql = "SELECT COUNT(*) as queue_size FROM appointment_queue 
                WHERE specialization_id = $specialization_id 
                AND status = 'queued'";
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['queue_size'];
    }
    
    /**
     * Update queue status
     */
    public function updateQueueStatus($queue_id, $status) {
        $sql = "UPDATE appointment_queue SET status = '$status' WHERE id = $queue_id";
        return $this->db->query($sql);
    }
    
    /**
     * Generate unique reference number
     */
    private function generateReferenceNumber() {
        $year = date('Y');
        $count = $this->getLastReferenceNumber();
        
        return sprintf('HSP-%d-%05d', $year, $count + 1);
    }
    
    /**
     * Get last reference number count
     */
    private function getLastReferenceNumber() {
        $sql = "SELECT COUNT(*) as count FROM appointment_queue";
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['count'];
    }
}
?>
