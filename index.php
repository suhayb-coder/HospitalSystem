<?php
include 'classes/Database.php';
include 'classes/QueueEngine.php';
include 'classes/SpecializationManager.php';
include 'classes/AssignmentEngine.php';
include 'classes/SchedulingEngine.php';

$db = new Database();
$queue_engine = new QueueEngine($db);
$spec_manager = new SpecializationManager($db);
$scheduling_engine = new SchedulingEngine($db);
$assignment_engine = new AssignmentEngine($db, $scheduling_engine);

$success_message = '';
$error_message = '';
$reference_number = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'make_appointment') {
        $patient_name = $_POST['patient_name'] ?? '';
        $patient_phone = $_POST['patient_phone'] ?? '';
        $specialization_id = $_POST['specialization_id'] ?? '';
        $problem_description = $_POST['problem_description'] ?? '';
        
        if (empty($patient_name) || empty($patient_phone) || empty($specialization_id)) {
            $error_message = 'All fields are required';
        } else {
            $result = $queue_engine->addToQueue($patient_name, $patient_phone, $specialization_id, $problem_description);
            
            if ($result['success']) {
                $reference_number = $result['reference_number'];
                $success_message = '✅ Appointment request submitted successfully!';
                
                // Try to auto-assign the appointment
                try {
                    $queue_patient = $queue_engine->getNextInQueue($specialization_id);
                    if ($queue_patient && $queue_patient['status'] === 'queued') {
                        $assignment_result = $assignment_engine->assignNextAppointment($queue_patient);
                        if ($assignment_result['success']) {
                            // Get doctor name
                            $db_conn = $db->getConnection();
                            $doc_sql = "SELECT name FROM doctors WHERE id = " . intval($assignment_result['doctor_id']);
                            $doc_result = $db_conn->query($doc_sql);
                            $doctor = $doc_result->fetch_assoc();
                            $doctor_name = $doctor ? $doctor['name'] : 'Unknown';
                            
                            $success_message = '✅ Appointment Assigned Successfully! | Doctor: ' . htmlspecialchars($doctor_name) . ' | Date: ' . htmlspecialchars($assignment_result['appointment_date']) . ' | Time: ' . htmlspecialchars($assignment_result['appointment_time']) . ' | Room: ' . htmlspecialchars($assignment_result['room_number']);
                        } else {
                            $success_message = '⏳ Appointment queued. Status: Waiting for available slot.';
                        }
                    } else {
                        $success_message = '⏳ Appointment queued. Status: Waiting for available slot.';
                    }
                } catch (Exception $e) {
                    // Auto-assignment failed, but appointment is still in queue
                    $success_message = '⏳ Appointment queued. Status: Waiting for available slot.';
                }
            } else {
                $error_message = $result['error'];
            }
        }
    }
}

$specializations = $spec_manager->getAllSpecializations();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Appointment System - Make Appointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.3);
        }
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            font-weight: 600;
        }
        .btn-gradient:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-600 to-purple-700 min-h-screen pt-6 pb-12">
    <!-- Navigation Bar -->
    <nav class="bg-gradient-to-r from-slate-800 to-slate-900 shadow-2xl mb-12">
        <div class="max-w-7xl mx-auto px-6 py-5">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <i class="fas fa-hospital text-white text-3xl"></i>
                    <h1 class="text-white text-3xl font-bold">Smart Hospital Appointment System</h1>
                </div>
                <div class="flex gap-4">
                    <a href="check_appointment.php" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition transform hover:scale-105">
                        <i class="fas fa-search mr-2"></i>Check Appointment
                    </a>
                    <a href="login.php" class="px-6 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg font-semibold transition transform hover:scale-105">
                        <i class="fas fa-lock mr-2"></i>Admin Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="max-w-4xl mx-auto px-4">
        <div class="flex justify-center">
            <!-- Appointment Card -->
            <div class="w-full max-w-xl">
                <div class="bg-white rounded-2xl shadow-2xl overflow-hidden card-hover">
                    <!-- Card Header -->
                    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-8 text-center">
                        <h2 class="text-3xl font-bold text-white mb-2">
                            <i class="fas fa-calendar-check mr-3"></i>Make an Appointment
                        </h2>
                        <p class="text-indigo-100">Schedule your medical appointment in seconds</p>
                    </div>

                    <!-- Card Body -->
                    <div class="px-8 py-8">
                        <?php if (!empty($error_message)): ?>
                            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-circle text-red-600 mr-3 text-xl"></i>
                                    <p class="text-red-700 font-semibold"><?php echo htmlspecialchars($error_message); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success_message)): ?>
                            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle text-green-600 mr-3 text-xl"></i>
                                    <p class="text-green-700 font-semibold"><?php echo htmlspecialchars($success_message); ?></p>
                                </div>
                            </div>
                            
                            <?php if (!empty($reference_number)): ?>
                                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-indigo-300 rounded-xl p-6 text-center mb-6">
                                    <h3 class="text-lg font-bold text-indigo-900 mb-3">
                                        <i class="fas fa-certificate text-indigo-600 mr-2"></i>Your Reference Number
                                    </h3>
                                    <div class="bg-white rounded-lg p-4 mb-4">
                                        <p class="text-3xl font-mono font-bold text-indigo-700 tracking-wider">
                                            <?php echo htmlspecialchars($reference_number); ?>
                                        </p>
                                    </div>
                                    <p class="text-sm text-indigo-800 mb-4">
                                        Use this number to check your appointment status
                                    </p>
                                    <div class="text-sm text-indigo-700 bg-white rounded-lg p-3">
                                        <?php
                                        if (strpos($success_message, 'Assigned Successfully') !== false) {
                                            echo '<i class="fas fa-check-double text-green-600 mr-2"></i><strong>✅ Your appointment has been automatically assigned to a doctor!</strong>';
                                        } else {
                                            echo '<i class="fas fa-clock text-blue-600 mr-2"></i><strong>⏳ Your appointment will be automatically assigned to the next available doctor slot!</strong>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="make_appointment">
                                
                                <div class="mb-6">
                                    <label for="patient_name" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-user text-indigo-600 mr-2"></i>Full Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="patient_name" name="patient_name" 
                                           class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition"
                                           placeholder="Enter your full name" required>
                                </div>
                                
                                <div class="mb-6">
                                    <label for="patient_phone" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-phone text-indigo-600 mr-2"></i>Phone Number <span class="text-red-500">*</span>
                                    </label>
                                    <input type="tel" id="patient_phone" name="patient_phone" 
                                           class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition"
                                           placeholder="Enter your phone number" required>
                                </div>
                                
                                <div class="mb-6">
                                    <label for="specialization_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-stethoscope text-indigo-600 mr-2"></i>Treatment Type <span class="text-red-500">*</span>
                                    </label>
                                    <select id="specialization_id" name="specialization_id" 
                                            class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition"
                                            required>
                                        <option value="">-- Select Treatment Type --</option>
                                        <?php while ($spec = $specializations->fetch_assoc()): ?>
                                            <option value="<?php echo $spec['id']; ?>">
                                                <?php echo htmlspecialchars($spec['name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-6">
                                    <label for="problem_description" class="block text-sm font-semibold text-gray-700 mb-2">
                                        <i class="fas fa-notes-medical text-indigo-600 mr-2"></i>Problem Description
                                    </label>
                                    <textarea id="problem_description" name="problem_description" rows="4"
                                              class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition resize-none"
                                              placeholder="Briefly describe your medical problem..."></textarea>
                                </div>
                                
                                <button type="submit" class="w-full btn-gradient py-3 px-6 rounded-lg font-bold text-lg transition transform hover:-translate-y-1">
                                    <i class="fas fa-paper-plane mr-2"></i>Submit Appointment Request
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="mt-8 bg-white bg-opacity-95 rounded-xl p-6 shadow-lg">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">
                        <i class="fas fa-info-circle text-indigo-600 mr-2"></i>How It Works
                    </h3>
                    <ol class="space-y-3 text-gray-700">
                        <li class="flex items-start">
                            <span class="flex-shrink-0 w-8 h-8 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold mr-3">1</span>
                            <span>Fill in your details and select your treatment type</span>
                        </li>
                        <li class="flex items-start">
                            <span class="flex-shrink-0 w-8 h-8 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold mr-3">2</span>
                            <span>Receive your reference number immediately</span>
                        </li>
                        <li class="flex items-start">
                            <span class="flex-shrink-0 w-8 h-8 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold mr-3">3</span>
                            <span>System automatically assigns you to the nearest available doctor</span>
                        </li>
                        <li class="flex items-start">
                            <span class="flex-shrink-0 w-8 h-8 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold mr-3">4</span>
                            <span>Check your appointment status anytime using your reference number</span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
