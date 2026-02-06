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
include '../classes/LoadBalancer.php';

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$doctor_manager = new DoctorManager($db, new SchedulingEngine($db));
$spec_manager = new SpecializationManager($db);
$load_balancer = new LoadBalancer($db);

$success_message = '';
$error_message = '';

// Handle doctor actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'deactivate_doctor') {
        $doctor_id = $_POST['doctor_id'] ?? '';
        if ($doctor_manager->deactivateDoctor($doctor_id)) {
            $success_message = 'Doctor deactivated successfully';
        } else {
            $error_message = 'Failed to deactivate doctor';
        }
    }
    
    if ($action === 'activate_doctor') {
        $doctor_id = $_POST['doctor_id'] ?? '';
        if ($doctor_manager->activateDoctor($doctor_id)) {
            $success_message = 'Doctor activated successfully';
        } else {
            $error_message = 'Failed to activate doctor';
        }
    }
    
    if ($action === 'update_doctor') {
        $doctor_id = $_POST['doctor_id'] ?? '';
        $doctor_name = $_POST['doctor_name'] ?? '';
        $room_number = $_POST['room_number'] ?? '';
        $work_start = $_POST['work_start'] ?? '';
        $work_end = $_POST['work_end'] ?? '';
        $time_per_patient = $_POST['time_per_patient'] ?? 30;
        
        if ($doctor_manager->updateDoctor($doctor_id, $doctor_name, $room_number, $work_start, $work_end, $time_per_patient)) {
            $success_message = 'Doctor information updated successfully';
        } else {
            $error_message = 'Failed to update doctor';
        }
    }
}

// Fetch ALL doctors (both active and inactive)
$sql = "SELECT d.*, s.name as specialization 
        FROM doctors d 
        JOIN specializations s ON d.specialization_id = s.id 
        ORDER BY d.status DESC, d.name ASC";
$result = $db->getConnection()->query($sql);
$doctors = [];
while ($row = $result->fetch_assoc()) {
    $doctors[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Management - Hospital System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f3f4f6 0%, #e9ecef 100%);
        }
        
        .doctor-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .doctor-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
        }
        
        .doctor-card.active {
            border-left-color: #10b981;
        }
        
        .doctor-card.inactive {
            border-left-color: #ef4444;
            opacity: 0.8;
        }
        
        .doctor-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }
        
        .doctor-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        
        .doctor-spec {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 4px 0 0 0;
        }
        
        .spec-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 8px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #7f1d1d;
        }
        
        .doctor-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 16px;
            margin: 16px 0;
        }
        
        .stat-item {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            padding: 12px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-icon {
            font-size: 1.5rem;
            margin-bottom: 4px;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: uppercase;
        }
        
        .doctor-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 16px 0;
        }
        
        .info-item {
            background: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #4f46e5;
        }
        
        .info-label {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .info-value {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin-top: 4px;
        }
        
        .doctor-actions {
            display: flex;
            gap: 8px;
            margin-top: 16px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            flex: 1;
            min-width: 100px;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn-edit {
            background: #4f46e5;
            color: white;
        }
        
        .btn-edit:hover {
            background: #4338ca;
        }
        
        .btn-deactivate {
            background: #ef4444;
            color: white;
        }
        
        .btn-deactivate:hover {
            background: #dc2626;
        }
        
        .btn-activate {
            background: #10b981;
            color: white;
        }
        
        .btn-activate:hover {
            background: #059669;
        }
        
        .metric-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .metric-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .metric-label {
            font-size: 0.875rem;
            opacity: 0.9;
        }
        
        .search-filter-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .filter-toggle {
            display: inline-flex;
            gap: 8px;
            margin-top: 12px;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .filter-btn.active {
            background: #4f46e5;
            color: white;
            border-color: #4f46e5;
        }
        
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.show {
            display: flex;
        }
        
        .modal-content-new {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 500px;
            width: 90%;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .form-group-new {
            margin-bottom: 18px;
        }
        
        .form-group-new label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            font-size: 0.875rem;
        }
        
        .form-group-new input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        
        .form-group-new input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .modal-buttons-new {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }
        
        .modal-btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .modal-btn-cancel {
            background: #f3f4f6;
            color: #374151;
        }
        
        .modal-btn-cancel:hover {
            background: #e5e7eb;
        }
        
        .modal-btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .modal-btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #6b7280;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .close-btn:hover {
            color: #1f2937;
        }
        
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #7f1d1d;
            border-left: 4px solid #ef4444;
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
        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="metric-box">
                <i class="fas fa-user-md" style="font-size: 2rem;"></i>
                <div class="metric-value"><?php echo count($doctors); ?></div>
                <div class="metric-label">Total Doctors</div>
            </div>
            <div class="metric-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);">
                <i class="fas fa-check-circle" style="font-size: 2rem;"></i>
                <div class="metric-value"><?php echo count(array_filter($doctors, fn($d) => $d['status'] === 'active')); ?></div>
                <div class="metric-label">Active Doctors</div>
            </div>
            <div class="metric-box" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);">
                <i class="fas fa-user-slash" style="font-size: 2rem;"></i>
                <div class="metric-value"><?php echo count(array_filter($doctors, fn($d) => $d['status'] === 'inactive')); ?></div>
                <div class="metric-label">Inactive Doctors</div>
            </div>
        </div>
        
        <!-- Search and Filter Section -->
        <div class="search-filter-box">
            <input type="text" class="search-input" id="searchInput" placeholder="🔍 Search doctors by name or specialization...">
            <div class="filter-toggle">
                <button class="filter-btn active" onclick="filterDoctors(event, 'all')">
                    <i class="fas fa-list mr-2"></i>All Doctors
                </button>
                <button class="filter-btn" onclick="filterDoctors(event, 'active')">
                    <i class="fas fa-check-circle mr-2"></i>Active Only
                </button>
                <button class="filter-btn" onclick="filterDoctors(event, 'inactive')">
                    <i class="fas fa-user-slash mr-2"></i>Inactive Only
                </button>
            </div>
            <div style="margin-top: 12px; padding: 12px; background: #f0f9ff; border-left: 3px solid #0284c7; border-radius: 6px; font-size: 0.875rem; color: #0c4a6e;">
                <i class="fas fa-info-circle mr-2"></i>
                Showing all doctors. Use filters above to view active or inactive doctors only.
            </div>
        </div>
        
        <!-- Doctors Grid -->
        <div class="doctors-grid" id="doctorsContainer">
            <?php 
            $total_slots = 0;
            foreach ($doctors as $doctor):
                $workload = $load_balancer->getDoctorWorkload($doctor['specialization_id'], $today);
                $doc_workload = null;
                while ($w = $workload->fetch_assoc()) {
                    if ($w['id'] == $doctor['id']) {
                        $doc_workload = $w;
                        break;
                    }
                }
                if ($doc_workload) {
                    $total_slots += $doc_workload['available_slots'];
                }
            ?>
                <div class="doctor-card <?php echo $doctor['status'] === 'active' ? 'active' : 'inactive'; ?>" data-doctor="<?php echo strtolower($doctor['name'] . ' ' . $doctor['specialization']); ?>">
                    <div class="doctor-header">
                        <div>
                            <h3 class="doctor-name">
                                <i class="fas fa-user-md" style="color: #667eea; margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($doctor['name']); ?>
                            </h3>
                            <p class="doctor-spec"><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                            <span class="spec-badge">
                                <i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($doctor['specialization']); ?>
                            </span>
                        </div>
                        <span class="status-badge <?php echo $doctor['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                            <i class="fas fa-<?php echo $doctor['status'] === 'active' ? 'circle-check' : 'circle-xmark'; ?>"></i>
                            <?php echo ucfirst($doctor['status']); ?>
                        </span>
                    </div>
                    
                    <!-- Doctor Stats -->
                    <div class="doctor-stats">
                        <div class="stat-item">
                            <div class="stat-icon">🚪</div>
                            <div class="stat-value"><?php echo htmlspecialchars($doctor['room_number']); ?></div>
                            <div class="stat-label">Room</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon">⏱️</div>
                            <div class="stat-value"><?php echo $doctor['time_per_patient']; ?></div>
                            <div class="stat-label">Min/Patient</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon">📅</div>
                            <div class="stat-value">
                                <?php if ($doc_workload): ?>
                                    <?php echo $doc_workload['available_slots']; ?>/<?php echo $doc_workload['total_slots']; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </div>
                            <div class="stat-label">Slots</div>
                        </div>
                    </div>
                    
                    <!-- Doctor Info Grid -->
                    <div class="doctor-info-grid">
                        <div class="info-item">
                            <div class="info-label">📍 Room Number</div>
                            <div class="info-value"><?php echo htmlspecialchars($doctor['room_number']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">🕐 Work Hours</div>
                            <div class="info-value"><?php echo htmlspecialchars($doctor['work_start_time']); ?> - <?php echo htmlspecialchars($doctor['work_end_time']); ?></div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="doctor-actions">
                        <button class="action-btn btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($doctor)); ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php if ($doctor['status'] === 'active'): ?>
                            <form method="POST" style="flex: 1;" onsubmit="return confirm('Are you sure you want to deactivate this doctor?');">
                                <input type="hidden" name="action" value="deactivate_doctor">
                                <input type="hidden" name="doctor_id" value="<?php echo $doctor['id']; ?>">
                                <button type="submit" class="action-btn btn-deactivate" style="width: 100%;">
                                    <i class="fas fa-ban"></i> Deactivate
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="action" value="activate_doctor">
                                <input type="hidden" name="doctor_id" value="<?php echo $doctor['id']; ?>">
                                <button type="submit" class="action-btn btn-activate" style="width: 100%;">
                                    <i class="fas fa-circle-check"></i> Activate
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Edit Doctor Modal -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-content-new">
            <button class="close-btn" onclick="closeEditModal()"><i class="fas fa-times"></i></button>
            <div class="modal-header">
                <i class="fas fa-user-edit" style="color: #667eea;"></i>
                Edit Doctor Information
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_doctor">
                <input type="hidden" id="doctorId" name="doctor_id">
                
                <div class="form-group-new">
                    <label for="doctor_name">Doctor Name</label>
                    <input type="text" id="doctor_name" name="doctor_name" required>
                </div>
                
                <div class="form-group-new">
                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number" required>
                </div>
                
                <div class="form-group-new">
                    <label for="work_start">Work Start Time</label>
                    <input type="time" id="work_start" name="work_start" required>
                </div>
                
                <div class="form-group-new">
                    <label for="work_end">Work End Time</label>
                    <input type="time" id="work_end" name="work_end" required>
                </div>
                
                <div class="form-group-new">
                    <label for="time_per_patient">Time Per Patient (minutes)</label>
                    <input type="number" id="time_per_patient" name="time_per_patient" required>
                </div>
                
                <div class="modal-buttons-new">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="modal-btn modal-btn-submit">Update Doctor</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Calculate total slots on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotalSlots();
            // Ensure all doctors are shown by default
            const cards = document.querySelectorAll('.doctor-card');
            cards.forEach(card => {
                card.style.display = '';
            });
        });
        
        function calculateTotalSlots() {
            const cards = document.querySelectorAll('.stat-item');
            let total = 0;
            cards.forEach(card => {
                const statValue = card.querySelector('.stat-value')?.textContent || '0/0';
                if (statValue.includes('/')) {
                    const available = parseInt(statValue.split('/')[0]);
                    total += isNaN(available) ? 0 : available;
                }
            });
            document.getElementById('total-slots').textContent = total > 0 ? total : '0';
        }
        
        function openEditModal(doctorData) {
            document.getElementById('doctorId').value = doctorData.id;
            document.getElementById('doctor_name').value = doctorData.name;
            document.getElementById('room_number').value = doctorData.room_number;
            document.getElementById('work_start').value = doctorData.work_start_time;
            document.getElementById('work_end').value = doctorData.work_end_time;
            document.getElementById('time_per_patient').value = doctorData.time_per_patient;
            document.getElementById('editModal').classList.add('show');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
        }
        
        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.doctor-card');
            
            cards.forEach(card => {
                const doctorName = card.getAttribute('data-doctor');
                const currentDisplay = card.style.display === 'none' ? 'none' : '';
                
                if (doctorName.includes(searchTerm)) {
                    card.style.display = currentDisplay;
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Filter functionality
        function filterDoctors(event, status) {
            // Update active filter button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Clear search on filter change
            document.getElementById('searchInput').value = '';
            
            // Filter cards
            const cards = document.querySelectorAll('.doctor-card');
            cards.forEach(card => {
                if (status === 'all') {
                    card.style.display = '';
                } else if (status === 'active') {
                    card.style.display = card.classList.contains('active') ? '' : 'none';
                } else if (status === 'inactive') {
                    card.style.display = card.classList.contains('inactive') ? '' : 'none';
                }
            });
        }
    </script>
</body>
</html>
