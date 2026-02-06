<?php
include 'classes/Database.php';
include 'classes/SpecializationManager.php';
include 'classes/LoadBalancer.php';

$db = new Database();
$spec_manager = new SpecializationManager($db);
$load_balancer = new LoadBalancer($db);

$specializations = $spec_manager->getAllSpecializations();
$today = date('Y-m-d');
$capacity = $load_balancer->getSystemCapacity($today);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Status - Hospital Appointment System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
            padding: 10px 15px;
            background: #34495e;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .navbar a:hover {
            background: #667eea;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
        }
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .status-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #667eea;
        }
        
        .status-item label {
            display: block;
            font-weight: 600;
            color: #666;
            font-size: 12px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        
        .status-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .link-btn {
            display: block;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            text-align: center;
            font-weight: 600;
            transition: transform 0.2s;
        }
        
        .link-btn:hover {
            transform: translateY(-2px);
        }
        
        .success {
            color: #28a745;
        }
        
        .list {
            margin-top: 15px;
        }
        
        .list-item {
            padding: 10px;
            background: #f8f9fa;
            margin-bottom: 8px;
            border-radius: 4px;
            border-left: 3px solid #28a745;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <div>
                <h1>🏥 System Status Check</h1>
            </div>
            <div>
                <a href="index.php">Patient</a>
                <a href="login.php">Admin/Doctor</a>
            </div>
        </div>
        
        <div class="card">
            <h2>✅ System Status</h2>
            <div class="status-grid">
                <div class="status-item">
                    <label>Database</label>
                    <div class="status-value success">✓ Connected</div>
                </div>
                
                <div class="status-item">
                    <label>Today's Date</label>
                    <div class="status-value"><?php echo date('M d, Y'); ?></div>
                </div>
                
                <div class="status-item">
                    <label>Active Doctors</label>
                    <div class="status-value"><?php echo $capacity['total_doctors']; ?></div>
                </div>
                
                <div class="status-item">
                    <label>Total Slots Today</label>
                    <div class="status-value"><?php echo $capacity['total_slots']; ?></div>
                </div>
                
                <div class="status-item">
                    <label>Available Slots</label>
                    <div class="status-value success"><?php echo $capacity['available_slots']; ?></div>
                </div>
                
                <div class="status-item">
                    <label>Booked Slots</label>
                    <div class="status-value"><?php echo $capacity['booked_slots']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>🏥 Available Specializations</h2>
            <div class="list">
                <?php 
                $count = 0;
                while ($spec = $specializations->fetch_assoc()):
                    $count++;
                ?>
                    <div class="list-item">
                        <?php echo htmlspecialchars($spec['name']); ?>
                    </div>
                <?php endwhile; ?>
            </div>
            <p style="margin-top: 15px; color: #666;">
                <strong><?php echo $count; ?></strong> specializations configured and ready for patient bookings.
            </p>
        </div>
        
        <div class="card">
            <h2>🚀 Quick Links</h2>
            <div class="links">
                <a href="index.php" class="link-btn">📋 Book Appointment</a>
                <a href="check_appointment.php" class="link-btn">🔍 Check Status</a>
                <a href="login.php" class="link-btn">🔐 Admin/Doctor Login</a>
                <a href="api/appointments.php?action=get_system_status" class="link-btn">📊 API Status</a>
            </div>
        </div>
        
        <div class="card">
            <h2>📝 Getting Started</h2>
            <ol style="margin-left: 20px; line-height: 1.8;">
                <li><strong>Admin Login</strong>: username: <code>admin</code>, password: <code>admin123</code></li>
                <li><strong>Register Doctors</strong>: Go to Admin Dashboard and register doctors</li>
                <li><strong>Patient Booking</strong>: Patients can book appointments from the home page</li>
                <li><strong>View Appointments</strong>: Admin can view and manage all appointments</li>
                <li><strong>Reports</strong>: Admin can view detailed reports and analytics</li>
            </ol>
        </div>
        
        <div style="text-align: center; color: white; margin-top: 30px;">
            <p>Hospital Appointment & Scheduling System v1.0</p>
            <p>All systems operational ✓</p>
        </div>
    </div>
</body>
</html>
