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

if (!$auth->isLoggedIn() || !$auth->isDoctor()) {
    header('Location: ../login.php');
    exit;
}

$assignment_engine = new AssignmentEngine($db, new SchedulingEngine($db));

// Get doctor ID
$doctor_id = $auth->getDoctorId();

// Get doctor info
$sql = "SELECT d.*, s.name as specialization FROM doctors d 
        JOIN specializations s ON d.specialization_id = s.id 
        WHERE d.id = $doctor_id";
$result = $db->getConnection()->query($sql);
$doctor = $result->fetch_assoc();

// Handle complete appointment action
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'complete_appointment') {
        $appointment_id = $_POST['appointment_id'] ?? '';
        
        if ($assignment_engine->completeAppointment($appointment_id)) {
            $success_message = 'Appointment marked as completed successfully';
        } else {
            $error_message = 'Failed to update appointment';
        }
    }
}

// Get today's appointments
$today_appointments = $assignment_engine->getDoctorAppointments($doctor_id);

// Get all appointments for this doctor
$all_appointments_sql = "SELECT a.*, s.name as specialization 
                         FROM appointments a
                         JOIN doctors d ON a.doctor_id = d.id
                         JOIN specializations s ON d.specialization_id = s.id
                         WHERE a.doctor_id = $doctor_id
                         ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$all_appointments = $db->getConnection()->query($all_appointments_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Hospital System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <nav class="fixed top-0 left-0 right-0 z-50 bg-gradient-to-r from-slate-800 to-slate-900 text-white shadow-2xl">
        <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center h-20">
            <div class="flex items-center gap-3">
                <i class="fas fa-hospital-user text-2xl text-indigo-400"></i>
                <h1 class="text-xl font-bold hidden sm:inline">Doctor Dashboard</h1>
            </div>
            <div class="flex gap-2 items-center">
                <span class="text-sm text-gray-300 px-3 py-2">
                    <i class="fas fa-user-md mr-2"></i>Dr. <?php echo htmlspecialchars($doctor['name']); ?>
                </span>
                <a href="../login.php?logout=1" class="px-3 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 rounded-lg transition flex items-center gap-2">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="max-w-7xl mx-auto px-6 py-12 pt-24">
        <!-- Success/Error Messages -->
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
        
        <!-- Doctor Information -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">👨‍⚕️ Your Information</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Name</label>
                    <div class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($doctor['name']); ?></div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Specialization</label>
                    <div class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($doctor['specialization']); ?></div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Room Number</label>
                    <div class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($doctor['room_number']); ?></div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Work Hours</label>
                    <div class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($doctor['work_start_time']); ?> - <?php echo htmlspecialchars($doctor['work_end_time']); ?></div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Time Per Patient</label>
                    <div class="text-lg font-bold text-gray-800"><?php echo $doctor['time_per_patient']; ?> minutes</div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg border-l-4 border-indigo-500">
                    <label class="block font-semibold text-gray-600 text-xs uppercase mb-2">Status</label>
                    <div><span class="inline-block px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold"><?php echo ucfirst($doctor['status']); ?></span></div>
                </div>
            </div>
        </div>
        
        <!-- Today's Appointments -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 pb-4 border-b-4 border-indigo-500">📅 Today's Appointment Schedule</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Time</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Reference</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Patient Name</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Problem</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Room</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($today_appointments->num_rows === 0) {
                            echo '<tr><td colspan="6" class="px-4 py-8 text-center text-gray-600">No appointments scheduled for today</td></tr>';
                        } else {
                            while ($apt = $today_appointments->fetch_assoc()):
                        ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-200">
                                <td class="px-4 py-3 text-sm font-semibold text-gray-700"><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars($apt['reference_number']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars(substr($apt['problem_description'], 0, 40)); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars($apt['room_number']); ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                        <?php echo ucfirst(str_replace('_', ' ', $apt['status'])); ?>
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
        
        <!-- All Assigned Patients Section -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-10">
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-users mr-3"></i>All Assigned Patients
                </h2>
            </div>
            
            <!-- Filter Section -->
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <div class="flex gap-3 flex-wrap">
                    <button onclick="filterPatients('all')" class="filter-btn active px-4 py-2 rounded-lg font-semibold transition text-sm" data-filter="all">
                        <i class="fas fa-list mr-2"></i>All Appointments
                    </button>
                    <button onclick="filterPatients('scheduled')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition text-sm bg-white border-2 border-gray-300 text-gray-700 hover:border-indigo-600 hover:text-indigo-600" data-filter="scheduled">
                        <i class="fas fa-calendar-check mr-2"></i>Scheduled
                    </button>
                    <button onclick="filterPatients('pending')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition text-sm bg-white border-2 border-gray-300 text-gray-700 hover:border-indigo-600 hover:text-indigo-600" data-filter="pending">
                        <i class="fas fa-hourglass-half mr-2"></i>Pending
                    </button>
                    <button onclick="filterPatients('completed')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition text-sm bg-white border-2 border-gray-300 text-gray-700 hover:border-indigo-600 hover:text-indigo-600" data-filter="completed">
                        <i class="fas fa-check-circle mr-2"></i>Completed
                    </button>
                    <button onclick="filterPatients('cancelled')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition text-sm bg-white border-2 border-gray-300 text-gray-700 hover:border-indigo-600 hover:text-indigo-600" data-filter="cancelled">
                        <i class="fas fa-ban mr-2"></i>Cancelled
                    </button>
                </div>
            </div>
            
            <!-- Patients Grid -->
            <div class="p-8">
                <?php 
                if ($all_appointments->num_rows === 0) {
                    echo '<div class="text-center py-12 text-gray-500"><i class="fas fa-inbox text-4xl mb-3"></i><p>No patients assigned yet</p></div>';
                } else {
                    echo '<div class="space-y-4" id="patients-container">';
                    while ($apt = $all_appointments->fetch_assoc()):
                        $status = strtolower($apt['status']);
                        $status_colors = [
                            'scheduled' => 'bg-blue-50 border-l-4 border-blue-500',
                            'pending' => 'bg-yellow-50 border-l-4 border-yellow-500',
                            'completed' => 'bg-green-50 border-l-4 border-green-500',
                            'cancelled' => 'bg-red-50 border-l-4 border-red-500'
                        ];
                        $color_class = $status_colors[$status] ?? 'bg-gray-50 border-l-4 border-gray-500';
                ?>
                    <div class="patient-row <?php echo $color_class; ?> p-6 rounded-lg hover:shadow-md transition" data-status="<?php echo $status; ?>">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-bold text-gray-800">
                                        <i class="fas fa-user-circle mr-2 text-indigo-600"></i>
                                        <?php echo htmlspecialchars($apt['patient_name']); ?>
                                    </h3>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?php 
                                        if ($status === 'completed') echo 'bg-green-200 text-green-800';
                                        elseif ($status === 'scheduled') echo 'bg-blue-200 text-blue-800';
                                        elseif ($status === 'pending') echo 'bg-yellow-200 text-yellow-800';
                                        elseif ($status === 'cancelled') echo 'bg-red-200 text-red-800';
                                    ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 mb-3">
                                    <i class="fas fa-file-alt mr-2"></i>
                                    <strong>Problem:</strong> <?php echo htmlspecialchars($apt['problem_description']); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4 text-sm">
                            <div class="bg-white p-3 rounded border border-gray-200">
                                <div class="text-gray-600 text-xs uppercase font-semibold">Reference #</div>
                                <div class="font-bold text-gray-800"><?php echo htmlspecialchars($apt['reference_number']); ?></div>
                            </div>
                            <div class="bg-white p-3 rounded border border-gray-200">
                                <div class="text-gray-600 text-xs uppercase font-semibold">Date</div>
                                <div class="font-bold text-gray-800"><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></div>
                            </div>
                            <div class="bg-white p-3 rounded border border-gray-200">
                                <div class="text-gray-600 text-xs uppercase font-semibold">Time</div>
                                <div class="font-bold text-gray-800"><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></div>
                            </div>
                            <div class="bg-white p-3 rounded border border-gray-200">
                                <div class="text-gray-600 text-xs uppercase font-semibold">Contact</div>
                                <div class="font-bold text-gray-800"><?php echo htmlspecialchars(substr($apt['patient_phone'] ?? 'N/A', -4)); ?></div>
                            </div>
                        </div>
                        
                        <?php if ($status === 'scheduled' || $status === 'pending'): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Mark this appointment as completed?');">
                            <input type="hidden" name="action" value="complete_appointment">
                            <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                            <button type="submit" class="mt-3 px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg font-semibold transition flex items-center gap-2 text-sm">
                                <i class="fas fa-check-circle"></i>Mark as Completed
                            </button>
                        </form>
                        <?php elseif ($status === 'completed'): ?>
                        <div class="mt-3 px-4 py-2 bg-green-500 text-white rounded-lg font-semibold flex items-center gap-2 text-sm w-fit">
                            <i class="fas fa-check-double"></i>Completed
                        </div>
                        <?php elseif ($status === 'cancelled'): ?>
                        <div class="mt-3 px-4 py-2 bg-red-500 text-white rounded-lg font-semibold flex items-center gap-2 text-sm w-fit">
                            <i class="fas fa-times-circle"></i>Cancelled
                        </div>
                        <?php endif; ?>
                    </div>
                <?php 
                    endwhile;
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterPatients(status) {
            // Update active button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active', 'bg-indigo-600', 'text-white', 'border-indigo-600');
                btn.classList.add('bg-white', 'border-2', 'border-gray-300', 'text-gray-700');
            });
            event.target.closest('.filter-btn').classList.add('active', 'bg-indigo-600', 'text-white', 'border-indigo-600');
            event.target.closest('.filter-btn').classList.remove('bg-white', 'border-2', 'border-gray-300', 'text-gray-700');
            
            // Filter rows
            const rows = document.querySelectorAll('.patient-row');
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    row.style.display = row.getAttribute('data-status') === status ? '' : 'none';
                }
            });
        }
    </script>
</body>
</html>
