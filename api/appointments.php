<?php
// API for automatic appointment assignment
include '../classes/Database.php';
include '../classes/QueueEngine.php';
include '../classes/AssignmentEngine.php';
include '../classes/SchedulingEngine.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

$db = new Database();
$queue_engine = new QueueEngine($db);
$scheduling_engine = new SchedulingEngine($db);
$assignment_engine = new AssignmentEngine($db, $scheduling_engine);

if ($action === 'process_queue') {
    // Process all queued appointments
    $spec_sql = "SELECT DISTINCT specialization_id FROM appointment_queue WHERE status = 'queued'";
    $result = $db->getConnection()->query($spec_sql);
    
    $processed = 0;
    $failed = 0;
    
    while ($row = $result->fetch_assoc()) {
        // Get next in queue
        $queue_patient = $queue_engine->getNextInQueue($row['specialization_id']);
        
        if ($queue_patient) {
            // Try to assign
            $assign_result = $assignment_engine->assignNextAppointment($queue_patient);
            
            if ($assign_result['success']) {
                $processed++;
            } else {
                $failed++;
            }
        }
    }
    
    $response = [
        'success' => true,
        'message' => 'Queue processing completed',
        'processed' => $processed,
        'failed' => $failed
    ];
}

if ($action === 'check_reference') {
    $reference = $_GET['reference'] ?? '';
    
    if (!empty($reference)) {
        $appointment = $assignment_engine->getAppointmentByReference($reference);
        
        if ($appointment) {
            $response = [
                'success' => true,
                'appointment' => $appointment
            ];
        } else {
            $response = [
                'success' => false,
                'message' => 'Appointment not found'
            ];
        }
    }
}

if ($action === 'get_queue_size') {
    $specialization_id = $_GET['specialization_id'] ?? '';
    
    if (!empty($specialization_id)) {
        $size = $queue_engine->getQueueSize($specialization_id);
        $response = [
            'success' => true,
            'queue_size' => $size,
            'specialization_id' => $specialization_id
        ];
    }
}

if ($action === 'get_system_status') {
    // Get system-wide status
    include 'classes/LoadBalancer.php';
    $load_balancer = new LoadBalancer($db);
    
    $today = date('Y-m-d');
    $capacity = $load_balancer->getSystemCapacity($today);
    
    $response = [
        'success' => true,
        'system_status' => [
            'date' => $today,
            'total_doctors' => $capacity['total_doctors'],
            'total_slots' => $capacity['total_slots'],
            'available_slots' => $capacity['available_slots'],
            'booked_slots' => $capacity['booked_slots'],
            'utilization_rate' => round(($capacity['booked_slots'] / $capacity['total_slots'] * 100), 2) . '%'
        ]
    ];
}

echo json_encode($response);
?>
