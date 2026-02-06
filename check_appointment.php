<?php
include 'classes/Database.php';
include 'classes/AssignmentEngine.php';
include 'classes/SchedulingEngine.php';

$db = new Database();
$assignment_engine = new AssignmentEngine($db, new SchedulingEngine($db));

$appointment = null;
$error_message = '';
$not_found = false;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['reference'])) {
    $reference = $_GET['reference'];
    $appointment = $assignment_engine->getAppointmentByReference($reference);
    
    if (!$appointment) {
        $not_found = true;
        $error_message = 'Appointment not found. Please check your reference number.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Appointment - Hospital System</title>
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
        
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            display: none;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        
        .appointment-details {
            background: #d4edda;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
            border: 2px solid #155724;
        }
        
        .appointment-details h3 {
            color: #155724;
            margin-bottom: 15px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #c3e6cb;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #155724;
        }
        
        .detail-value {
            color: #155724;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 13px;
        }
        
        .status-scheduled {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-noshow {
            background: #fff3cd;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <h1>Smart Hospital Appointment System</h1>
        </div>
        <div>
            <a href="index.php">Make Appointment</a>
            <a href="login.php">Admin Login</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>🔍 Check Appointment Status</h2>
            
            <?php if (!empty($error_message)): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="GET">
                <div class="form-group">
                    <label for="reference">Reference Number</label>
                    <input type="text" id="reference" name="reference" placeholder="e.g., HSP-2026-00001" 
                           value="<?php echo isset($_GET['reference']) ? htmlspecialchars($_GET['reference']) : ''; ?>">
                </div>
                <button type="submit" class="btn">Search Appointment</button>
            </form>
            
            <?php if ($appointment): ?>
                <div class="appointment-details">
                    <h3>✅ Appointment Found</h3>
                    
                    <div class="detail-row">
                        <span class="detail-label">Reference Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($appointment['reference_number']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value">
                            <?php if ($appointment['appointment_type'] === 'queued'): ?>
                                <span class="status-badge status-queued">⏳ Waiting for Assignment</span>
                                <p style="font-size: 12px; color: #666; margin-top: 5px;">Your appointment is in the queue and waiting to be assigned to a doctor.</p>
                            <?php else: ?>
                                <span class="status-badge status-<?php echo strtolower(str_replace('_', '', $appointment['status'])); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $appointment['status'])); ?>
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Specialization:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($appointment['specialization']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Patient Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($appointment['patient_name']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Problem Description:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($appointment['problem_description']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Contact Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($appointment['patient_phone']); ?></span>
                    </div>
                    
                    <?php if ($appointment['appointment_type'] === 'assigned'): ?>
                        <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
                        
                        <div class="detail-row">
                            <span class="detail-label">Doctor Name:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($appointment['doctor_name']); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Appointment Date:</span>
                            <span class="detail-value"><?php echo date('F d, Y', strtotime($appointment['appointment_date'])); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Appointment Time:</span>
                            <span class="detail-value"><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Room Number:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($appointment['room_number']); ?></span>
                        </div>
                    <?php else: ?>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 10px; border-radius: 5px; margin-top: 15px;">
                            <strong>⏳ Status Update:</strong> Your appointment is waiting to be assigned. You will be assigned to the next available doctor slot.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
