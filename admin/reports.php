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
include '../classes/ReportEngine.php';
include '../classes/LoadBalancer.php';

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$report_engine = new ReportEngine($db);
$load_balancer = new LoadBalancer($db);

// Get date range
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$today = date('Y-m-d');

// Get reports
$success_rate = $report_engine->getSuccessRate($start_date, $end_date);
$busiest_spec = $report_engine->getBusiestSpecialization($start_date, $end_date);
$doctor_performance = $report_engine->getDoctorPerformance($start_date, $end_date);
$appointments_per_day = $report_engine->getAppointmentsPerDay($start_date, $end_date);
$peak_days = $report_engine->getPeakDays(7);
$spec_report = $report_engine->getSpecializationReport($start_date, $end_date);

// Get system capacity
$today_capacity = $load_balancer->getSystemCapacity($today);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .percentage {
            font-weight: 600;
            color: #4f46e5;
        }
    </style>
</head>
<body class="bg-gray-100">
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
        <!-- Filter Bar -->
        <div class="bg-white p-6 rounded-lg shadow-md mb-8 flex gap-4 items-center flex-wrap">
            <form method="GET" class="flex gap-4 items-center flex-wrap">
                <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <span class="text-gray-600">to</span>
                <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">Filter</button>
            </form>
        </div>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">Total Appointments</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $success_rate['total_appointments']; ?></div>
                <div class="text-xs text-gray-500 mt-2"><?php echo htmlspecialchars($start_date); ?> to <?php echo htmlspecialchars($end_date); ?></div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">Completed</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $success_rate['completed']; ?></div>
                <div class="text-xs text-gray-500 mt-2"><span class="percentage"><?php echo $success_rate['success_rate']; ?>%</span> success rate</div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">Cancelled</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $success_rate['cancelled']; ?></div>
                <div class="text-xs text-gray-500 mt-2">of total appointments</div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">No-Show</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $success_rate['no_show']; ?></div>
                <div class="text-xs text-gray-500 mt-2">missed appointments</div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">Today's Capacity</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $today_capacity['available_slots']; ?> / <?php echo $today_capacity['total_slots']; ?></div>
                <div class="text-xs text-gray-500 mt-2">available slots</div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-indigo-500 text-center">
                <h3 class="text-sm font-semibold uppercase text-gray-600 mb-3">Active Doctors</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo $today_capacity['total_doctors']; ?></div>
                <div class="text-xs text-gray-500 mt-2">working today</div>
            </div>
        </div>
        
        <!-- Busiest Specialization -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 pb-4 border-b-4 border-indigo-500">📊 Busiest Specializations</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Specialization</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Total Appointments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($spec = $busiest_spec->fetch_assoc()):
                        ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-200">
                                <td class="px-4 py-3 text-sm text-gray-700 font-semibold"><?php echo htmlspecialchars($spec['name']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $spec['total_appointments']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Specialization Report -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 pb-4 border-b-4 border-indigo-500">📈 Specialization-wise Performance</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Specialization</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Total</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Completed</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Cancelled</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">No-Show</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($spec = $spec_report->fetch_assoc()):
                        ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-200">
                                <td class="px-4 py-3 text-sm text-gray-700 font-semibold"><?php echo htmlspecialchars($spec['name']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $spec['total_appointments']; ?></td>
                                <td class="px-4 py-3 text-sm"><span class="inline-block px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold"><?php echo $spec['completed']; ?></span></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $spec['cancelled']; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $spec['no_show']; ?></td>
                                <td class="px-4 py-3 text-sm"><span class="percentage"><?php echo $spec['completion_rate'] ?? 0; ?>%</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Doctor Performance -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 pb-4 border-b-4 border-indigo-500">👨‍⚕️ Doctor Performance</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Doctor Name</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Specialization</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Total Appts</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Completed</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Cancelled</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">No-Show</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($doctor = $doctor_performance->fetch_assoc()):
                        ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-200">
                                <td class="px-4 py-3 text-sm text-gray-700 font-semibold"><?php echo htmlspecialchars($doctor['name']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $doctor['total_appointments']; ?></td>
                                <td class="px-4 py-3 text-sm"><span class="inline-block px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold"><?php echo $doctor['completed']; ?></span></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $doctor['cancelled']; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $doctor['no_show']; ?></td>
                                <td class="px-4 py-3 text-sm"><span class="percentage"><?php echo $doctor['completion_rate'] ?? 0; ?>%</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Peak Days -->
        <div class="bg-white p-8 rounded-lg shadow-md mb-10">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 pb-4 border-b-4 border-indigo-500">🔥 Peak Days (Busiest Days)</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Date</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b-2 border-gray-200">Total Appointments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($peak = $peak_days->fetch_assoc()):
                        ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-200">
                                <td class="px-4 py-3 text-sm text-gray-700 font-semibold"><?php echo date('F d, Y', strtotime($peak['peak_date'])); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo $peak['total_appointments']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
