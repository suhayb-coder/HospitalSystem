<?php
session_start();

// Prevent caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

include '../classes/Database.php';
include '../classes/Auth.php';
include '../classes/AssignmentEngine.php';
include '../classes/SchedulingEngine.php';

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$assignment_engine = new AssignmentEngine($db, new SchedulingEngine($db));

$success_message = '';
$error_message = '';

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'cancel_appointment') {
        $appointment_id = $_POST['appointment_id'] ?? '';
        $reason = $_POST['reason'] ?? '';
        
        if ($assignment_engine->cancelAppointment($appointment_id, $reason)) {
            $success_message = 'Appointment cancelled successfully';
        } else {
            $error_message = 'Failed to cancel appointment';
        }
    }
    
    if ($action === 'complete_appointment') {
        $appointment_id = $_POST['appointment_id'] ?? '';
        
        if ($assignment_engine->completeAppointment($appointment_id)) {
            $success_message = 'Appointment marked as completed';
        } else {
            $error_message = 'Failed to update appointment';
        }
    }
}


// Get upcoming appointments (including today if not completed)
$upcoming_sql = "SELECT a.*, d.name as doctor_name, s.name as specialization
                 FROM appointments a
                 JOIN doctors d ON a.doctor_id = d.id
                 JOIN specializations s ON d.specialization_id = s.id
                 WHERE a.status IN ('scheduled', 'pending')
                 ORDER BY a.appointment_date ASC, a.appointment_time ASC
                 LIMIT 50";

$upcoming_appointments = $db->getConnection()->query($upcoming_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments Management - Hospital System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f3f4f6 0%, #e9ecef 100%);
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }
        table tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }
        .badge-custom {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Navigation Bar -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-gradient-to-r from-slate-800 to-slate-900 text-white shadow-2xl">
        <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center h-20">
            <div class="flex items-center gap-3">
                <i class="fas fa-hospital-user text-2xl text-indigo-400"></i>
                <h1 class="text-xl font-bold hidden sm:inline">Hospital Admin</h1>
            </div>
            <div class="flex gap-2 items-center">
                <a href="dashboard.php" class="px-3 py-2 text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-home"></i>Dashboard
                </a>
                <a href="doctors.php" class="px-3 py-2 text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-user-md"></i>Doctors
                </a>
                <a href="appointments.php" class="px-3 py-2 text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-calendar"></i>Appointments
                </a>
                <a href="reports.php" class="px-3 py-2 text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-chart-bar"></i>Reports
                </a>
                <a href="../login.php?logout=1" class="px-3 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-6 py-12 pt-24">
        <!-- Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 mr-3 text-xl"></i>
                    <p class="text-green-700 font-semibold"><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 mr-3 text-xl"></i>
                    <p class="text-red-700 font-semibold"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Upcoming Appointments -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-calendar-check mr-3"></i>Upcoming Appointments
                </h2>
            </div>
            <div class="p-8 overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 text-left">Reference</th>
                            <th class="px-6 py-3 text-left">Patient Name</th>
                            <th class="px-6 py-3 text-left">Doctor</th>
                            <th class="px-6 py-3 text-left">Date</th>
                            <th class="px-6 py-3 text-left">Time</th>
                            <th class="px-6 py-3 text-left">Specialization</th>
                            <th class="px-6 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($upcoming_appointments->num_rows === 0) {
                            echo '<tr><td colspan="7" class="px-6 py-8 text-center text-gray-500"><i class="fas fa-inbox mr-2"></i>No upcoming appointments</td></tr>';
                        } else {
                            while ($apt = $upcoming_appointments->fetch_assoc()):
                        ?>
                            <tr class="border-t border-gray-200 hover:bg-gray-50">
                                <td class="px-6 py-4"><strong><?php echo htmlspecialchars($apt['reference_number']); ?></strong></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <i class="fas fa-user text-indigo-600 mr-2"></i>
                                        <?php echo htmlspecialchars($apt['patient_name']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <i class="fas fa-stethoscope text-green-600 mr-2"></i>
                                        <?php echo htmlspecialchars($apt['doctor_name']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                <td class="px-6 py-4">
                                    <i class="fas fa-clock text-blue-600 mr-2"></i>
                                    <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?>
                                </td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($apt['specialization']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="inline-block px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                        ✓ <?php echo ucfirst(str_replace('_', ' ', $apt['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
