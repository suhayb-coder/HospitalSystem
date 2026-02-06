<?php
// Database Initialization Script
include 'database.php';

// Define all SQL statements
$statements = [
    // Users Table
    "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'doctor') NOT NULL,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Specializations Table
    "CREATE TABLE IF NOT EXISTS specializations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Doctors Table
    "CREATE TABLE IF NOT EXISTS doctors (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        specialization_id INT NOT NULL,
        room_number VARCHAR(50),
        work_start_time TIME NOT NULL,
        work_end_time TIME NOT NULL,
        time_per_patient INT NOT NULL DEFAULT 30,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (specialization_id) REFERENCES specializations(id) ON DELETE CASCADE
    )",
    
    // Doctor Slots Table
    "CREATE TABLE IF NOT EXISTS doctor_slots (
        id INT PRIMARY KEY AUTO_INCREMENT,
        doctor_id INT NOT NULL,
        slot_date DATE NOT NULL,
        slot_time TIME NOT NULL,
        slot_number INT NOT NULL,
        status ENUM('available', 'booked', 'cancelled') DEFAULT 'available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
        UNIQUE KEY unique_slot (doctor_id, slot_date, slot_time)
    )",
    
    // Appointments Queue Table
    "CREATE TABLE IF NOT EXISTS appointment_queue (
        id INT PRIMARY KEY AUTO_INCREMENT,
        reference_number VARCHAR(50) NOT NULL UNIQUE,
        patient_name VARCHAR(100) NOT NULL,
        patient_phone VARCHAR(20) NOT NULL,
        specialization_id INT NOT NULL,
        problem_description TEXT,
        request_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('queued', 'assigned', 'completed', 'cancelled', 'no_show') DEFAULT 'queued',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (specialization_id) REFERENCES specializations(id)
    )",
    
    // Appointments Table
    "CREATE TABLE IF NOT EXISTS appointments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        reference_number VARCHAR(50) NOT NULL UNIQUE,
        queue_id INT NOT NULL,
        doctor_id INT NOT NULL,
        slot_id INT NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        room_number VARCHAR(50),
        patient_name VARCHAR(100) NOT NULL,
        patient_phone VARCHAR(20) NOT NULL,
        problem_description TEXT,
        status ENUM('scheduled', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (queue_id) REFERENCES appointment_queue(id),
        FOREIGN KEY (doctor_id) REFERENCES doctors(id),
        FOREIGN KEY (slot_id) REFERENCES doctor_slots(id)
    )",
    
    // Appointment Logs Table
    "CREATE TABLE IF NOT EXISTS appointment_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        appointment_id INT,
        reference_number VARCHAR(50),
        action VARCHAR(100),
        old_status VARCHAR(50),
        new_status VARCHAR(50),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
    )",
    
    // Reports Table
    "CREATE TABLE IF NOT EXISTS reports (
        id INT PRIMARY KEY AUTO_INCREMENT,
        report_type VARCHAR(100),
        report_data JSON,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

// Create indexes
$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_doctor_specialization ON doctors(specialization_id)",
    "CREATE INDEX IF NOT EXISTS idx_slot_doctor_date ON doctor_slots(doctor_id, slot_date)",
    "CREATE INDEX IF NOT EXISTS idx_appointment_doctor ON appointments(doctor_id)",
    "CREATE INDEX IF NOT EXISTS idx_appointment_date ON appointments(appointment_date)",
    "CREATE INDEX IF NOT EXISTS idx_queue_specialization ON appointment_queue(specialization_id)",
    "CREATE INDEX IF NOT EXISTS idx_queue_status ON appointment_queue(status)",
    "CREATE INDEX IF NOT EXISTS idx_appointment_reference ON appointments(reference_number)",
    "CREATE INDEX IF NOT EXISTS idx_queue_reference ON appointment_queue(reference_number)"
];

// Execute all statements
foreach ($statements as $statement) {
    if ($conn->query($statement) === FALSE) {
        die("Error executing statement: " . $conn->error . "\n");
    }
}

// Create indexes
foreach ($indexes as $index) {
    $conn->query($index);
}

// Insert default specializations
$specializations = [
    'General',
    'Dental',
    'Surgery',
    'Cardiology',
    'Pediatrics'
];

foreach ($specializations as $spec) {
    $sql = "INSERT IGNORE INTO specializations (name) VALUES ('$spec')";
    $conn->query($sql);
}

// Create default admin user
$admin_username = 'admin';
$admin_password = password_hash('admin123', PASSWORD_BCRYPT);

$sql = "INSERT IGNORE INTO users (username, password, role, email) 
        VALUES ('$admin_username', '$admin_password', 'admin', 'admin@hospital.com')";
if ($conn->query($sql) === FALSE) {
    die("Error: " . $conn->error);
}

echo "✅ Database initialized successfully!\n\n";
echo "Admin Login Credentials:\n";
echo "Username: admin\n";
echo "Password: admin123\n";
$conn->close();
?>
