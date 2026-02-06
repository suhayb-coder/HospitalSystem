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
include '../classes/DoctorManager.php';
include '../classes/SpecializationManager.php';
include '../classes/SchedulingEngine.php';

$db = new Database();
$auth = new Auth($db);

// Check if user is admin - if not logged in, redirect to login
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$doctor_manager = new DoctorManager($db, new SchedulingEngine($db));
$spec_manager = new SpecializationManager($db);

// Handle actions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_specialization') {
        $name = $_POST['spec_name'] ?? '';
        $description = $_POST['spec_description'] ?? '';
        
        if (!empty($name)) {
            $result = $spec_manager->addSpecialization($name, $description);
            if ($result['success']) {
                $success_message = 'Specialization added successfully';
            } else {
                $error_message = $result['error'];
            }
        } else {
            $error_message = 'Specialization name is required';
        }
    }
    
    if ($action === 'delete_specialization') {
        $spec_id = $_POST['spec_id'] ?? '';
        
        if (!empty($spec_id)) {
            $result = $spec_manager->deleteSpecialization($spec_id);
            if ($result['success']) {
                $success_message = 'Specialization deleted successfully';
            } else {
                $error_message = $result['error'] ?? 'Failed to delete specialization. Make sure no doctors are assigned to this specialization.';
            }
        } else {
            $error_message = 'Specialization ID is required';
        }
    }
    
    if ($action === 'register_doctor') {
        $doctor_name = $_POST['doctor_name'] ?? '';
        $specialization_id = $_POST['specialization_id'] ?? '';
        $room_number = $_POST['room_number'] ?? '';
        $work_start = $_POST['work_start'] ?? '';
        $work_end = $_POST['work_end'] ?? '';
        $time_per_patient = $_POST['time_per_patient'] ?? 30;
        $username = $_POST['doctor_username'] ?? '';
        $password = $_POST['doctor_password'] ?? '';
        
        if (!empty($doctor_name) && !empty($specialization_id) && !empty($username) && !empty($password)) {
            $result = $doctor_manager->registerDoctor(
                $doctor_name, $specialization_id, $room_number,
                $work_start, $work_end, $time_per_patient,
                $username, $password
            );
            
            if ($result['success']) {
                $success_message = 'Doctor registered successfully. Slots generated automatically.';
            } else {
                $error_message = $result['error'];
            }
        } else {
            $error_message = 'All fields are required';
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
    <title>Admin Dashboard - Hospital System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f3f4f6 0%, #e9ecef 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.2);
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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

        <!-- Grid Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Add Specialization Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                <div class="bg-gradient-to-r from-blue-600 to-blue-800 px-8 py-6">
                    <h2 class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-plus-circle mr-3"></i>Add Specialization
                    </h2>
                </div>
                <div class="p-8">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_specialization">
                        
                        <div class="mb-6">
                            <label for="spec_name" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-stethoscope text-blue-600 mr-2"></i>Specialization Name *
                            </label>
                            <input type="text" id="spec_name" name="spec_name" 
                                   class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition"
                                   placeholder="Enter specialization name" required>
                        </div>
                        
                        <div class="mb-6">
                            <label for="spec_description" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-file-alt text-blue-600 mr-2"></i>Description
                            </label>
                            <textarea id="spec_description" name="spec_description" rows="3"
                                      class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 transition resize-none"
                                      placeholder="Enter description..."></textarea>
                        </div>
                        
                        <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-blue-800 hover:from-blue-700 hover:to-blue-900 text-white font-bold py-3 rounded-lg transition transform hover:scale-105">
                            <i class="fas fa-check mr-2"></i>Add Specialization
                        </button>
                    </form>
                </div>
            </div>

            <!-- View & Manage Specializations Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                <div class="bg-gradient-to-r from-green-600 to-green-800 px-8 py-6">
                    <h2 class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-list mr-3"></i>Current Specializations
                    </h2>
                </div>
                <div class="p-8 max-h-96 overflow-y-auto">
                    <?php 
                    $specializations_copy = $spec_manager->getAllSpecializations();
                    if ($specializations_copy->num_rows === 0): 
                    ?>
                        <p class="text-gray-500 text-center py-8">
                            <i class="fas fa-inbox mr-2"></i>No specializations yet. Add one above.
                        </p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php while ($spec = $specializations_copy->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-green-300 transition">
                                    <div class="flex-1">
                                        <h3 class="font-bold text-gray-800">
                                            <i class="fas fa-stethoscope text-green-600 mr-2"></i>
                                            <?php echo htmlspecialchars($spec['name']); ?>
                                        </h3>
                                        <?php if (!empty($spec['description'])): ?>
                                            <p class="text-sm text-gray-600 mt-1">
                                                <?php echo htmlspecialchars($spec['description']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure? This specialization must have no assigned doctors.');">
                                        <input type="hidden" name="action" value="delete_specialization">
                                        <input type="hidden" name="spec_id" value="<?php echo $spec['id']; ?>">
                                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition text-sm font-semibold">
                                            <i class="fas fa-trash mr-2"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Register Doctor Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden card-hover">
                <div class="bg-gradient-to-r from-purple-600 to-purple-800 px-8 py-6">
                    <h2 class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-user-md mr-3"></i>Register Doctor
                    </h2>
                </div>
                <div class="p-8 max-h-96 overflow-y-auto">
                    <form method="POST">
                        <input type="hidden" name="action" value="register_doctor">
                        
                        <div class="mb-4">
                            <label for="doctor_name" class="block text-sm font-semibold text-gray-700 mb-2">Doctor Name *</label>
                            <input type="text" id="doctor_name" name="doctor_name" 
                                   class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                   required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="specialization_id" class="block text-sm font-semibold text-gray-700 mb-2">Specialization *</label>
                            <select id="specialization_id" name="specialization_id" 
                                    class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                    required>
                                <option value="">-- Select --</option>
                                <?php while ($spec = $specializations->fetch_assoc()): ?>
                                    <option value="<?php echo $spec['id']; ?>">
                                        <?php echo htmlspecialchars($spec['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="room_number" class="block text-sm font-semibold text-gray-700 mb-2">Room Number *</label>
                            <input type="text" id="room_number" name="room_number" 
                                   class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                   required>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div>
                                <label for="work_start" class="block text-sm font-semibold text-gray-700 mb-2">Start Time</label>
                                <input type="time" id="work_start" name="work_start" value="08:00"
                                       class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                       required>
                            </div>
                            <div>
                                <label for="work_end" class="block text-sm font-semibold text-gray-700 mb-2">End Time</label>
                                <input type="time" id="work_end" name="work_end" value="16:00"
                                       class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="time_per_patient" class="block text-sm font-semibold text-gray-700 mb-2">Time/Patient (min)</label>
                            <input type="number" id="time_per_patient" name="time_per_patient" value="30"
                                   class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                   required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="doctor_username" class="block text-sm font-semibold text-gray-700 mb-2">Username *</label>
                            <input type="text" id="doctor_username" name="doctor_username" 
                                   class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                   required>
                        </div>
                        
                        <div class="mb-6">
                            <label for="doctor_password" class="block text-sm font-semibold text-gray-700 mb-2">Password *</label>
                            <input type="password" id="doctor_password" name="doctor_password" 
                                   class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 transition"
                                   required>
                        </div>
                        
                        <button type="submit" class="w-full bg-gradient-to-r from-purple-600 to-purple-800 hover:from-purple-700 hover:to-purple-900 text-white font-bold py-3 rounded-lg transition transform hover:scale-105">
                            <i class="fas fa-check mr-2"></i>Register Doctor
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
