<?php
// Report Generation Engine
class ReportEngine {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Get busiest specialization
     */
    public function getBusiestSpecialization($start_date = null, $end_date = null) {
        if (!$start_date) $start_date = date('Y-m-01');
        if (!$end_date) $end_date = date('Y-m-d');
        
        $sql = "SELECT s.id, s.name, COUNT(a.id) as total_appointments
                FROM specializations s
                LEFT JOIN doctors d ON s.id = d.specialization_id
                LEFT JOIN appointments a ON d.id = a.doctor_id 
                    AND DATE(a.appointment_date) BETWEEN '$start_date' AND '$end_date'
                GROUP BY s.id
                ORDER BY total_appointments DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get doctor performance metrics
     */
    public function getDoctorPerformance($start_date = null, $end_date = null) {
        if (!$start_date) $start_date = date('Y-m-01');
        if (!$end_date) $end_date = date('Y-m-d');
        
        $sql = "SELECT d.id, d.name, s.name as specialization,
                COUNT(a.id) as total_appointments,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN a.status = 'no_show' THEN 1 ELSE 0 END) as no_show,
                SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                ROUND(SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) / 
                      COUNT(a.id) * 100, 2) as completion_rate
                FROM doctors d
                JOIN specializations s ON d.specialization_id = s.id
                LEFT JOIN appointments a ON d.id = a.doctor_id 
                    AND DATE(a.appointment_date) BETWEEN '$start_date' AND '$end_date'
                WHERE d.status = 'active'
                GROUP BY d.id
                ORDER BY total_appointments DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get appointments per day
     */
    public function getAppointmentsPerDay($start_date = null, $end_date = null) {
        if (!$start_date) $start_date = date('Y-m-01');
        if (!$end_date) $end_date = date('Y-m-d');
        
        $sql = "SELECT DATE(appointment_date) as appointment_date,
                COUNT(id) as total_appointments,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show,
                SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled
                FROM appointments
                WHERE DATE(appointment_date) BETWEEN '$start_date' AND '$end_date'
                GROUP BY DATE(appointment_date)
                ORDER BY appointment_date DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get peak days (busiest appointment days)
     */
    public function getPeakDays($limit = 7) {
        $sql = "SELECT DATE(appointment_date) as peak_date, COUNT(id) as total_appointments
                FROM appointments
                WHERE status != 'cancelled'
                GROUP BY DATE(appointment_date)
                ORDER BY total_appointments DESC
                LIMIT $limit";
        
        return $this->db->query($sql);
    }
    
    /**
     * Get appointment success rate
     */
    public function getSuccessRate($start_date = null, $end_date = null) {
        if (!$start_date) $start_date = date('Y-m-01');
        if (!$end_date) $end_date = date('Y-m-d');
        
        $sql = "SELECT 
                COUNT(id) as total_appointments,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show,
                SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled,
                ROUND(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) / 
                      COUNT(id) * 100, 2) as success_rate
                FROM appointments
                WHERE DATE(appointment_date) BETWEEN '$start_date' AND '$end_date'";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    /**
     * Get specialization-wise report
     */
    public function getSpecializationReport($start_date = null, $end_date = null) {
        if (!$start_date) $start_date = date('Y-m-01');
        if (!$end_date) $end_date = date('Y-m-d');
        
        $sql = "SELECT s.name,
                COUNT(a.id) as total_appointments,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN a.status = 'no_show' THEN 1 ELSE 0 END) as no_show,
                ROUND(SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) / 
                      COUNT(a.id) * 100, 2) as completion_rate
                FROM specializations s
                LEFT JOIN doctors d ON s.id = d.specialization_id
                LEFT JOIN appointments a ON d.id = a.doctor_id 
                    AND DATE(a.appointment_date) BETWEEN '$start_date' AND '$end_date'
                GROUP BY s.id
                ORDER BY total_appointments DESC";
        
        return $this->db->query($sql);
    }
}
?>
