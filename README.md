# 🏥 Hospital Appointment & Scheduling System

A complete PHP-based hospital appointment management system with automated scheduling, FIFO queue management, and multi-doctor load balancing.

## 🎯 System Overview

This system implements a fully automated hospital appointment booking and scheduling system with the following actors:

- **Patients** - No login required, can book appointments and check status
- **Admin** - System controller, manages doctors, specializations, and appointments
- **Doctors** - Assigned patients automatically, view daily schedules

## ✨ Core Features

### 1. **Scheduling Engine**
- Automatic slot generation based on doctor's work hours
- Configurable time per patient
- Multi-day slot management
- Automatic FIFO queue processing

### 2. **FIFO Queue System**
- Patients added to queue upon booking request
- Processed in order of request time
- Automatic slot assignment from queue
- Real-time queue monitoring

### 3. **Load Balancing**
- Multi-doctor distribution
- Workload analysis per doctor
- Automatic balancing across specializations
- System capacity monitoring

### 4. **Appointment Management**
- Automatic patient-doctor-slot assignment
- Status tracking (scheduled, completed, cancelled, no-show)
- Reference number generation
- Audit logging of all changes

### 5. **Admin Dashboard**
- Add specializations
- Register doctors with automatic slot generation
- View and manage appointments
- Process pending queue
- View system reports

### 6. **Doctor Dashboard**
- View daily appointments
- Patient information and problem descriptions
- Room assignments

### 7. **Patient Interface**
- Make appointment request (no login)
- Check appointment status with reference number
- View assigned doctor, date, time, and room

### 8. **Reporting & Analytics**
- Busiest specializations
- Doctor performance metrics
- Appointment completion rates
- Peak days analysis
- System utilization reports

## 🚀 Getting Started

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Web server (Apache, Nginx, etc.)

### Installation

1. **Extract the system** to `/var/www/html/HospitalSystem`

2. **Initialize the database**:
```bash
php config/init_db.php
```

This will:
- Create all required tables
- Add default specializations (General, Dental, Surgery, Cardiology, Pediatrics)
- Create default admin account

3. **Access the system**:

   **Patient Interface**: http://localhost/HospitalSystem/
   
   **Admin/Doctor Login**: http://localhost/HospitalSystem/login.php

### Default Credentials

```
Username: admin
Password: admin123
```

## 📋 System Architecture

### Database Schema

**users** - Admin and doctor accounts
**specializations** - Treatment types
**doctors** - Doctor information and schedule
**doctor_slots** - Generated appointment time slots
**appointment_queue** - FIFO queue for pending patients
**appointments** - Confirmed appointments
**appointment_logs** - Audit trail
**reports** - Generated reports

### Core Classes

#### Database.php
- Database connection wrapper
- Query execution
- Common database operations

#### SchedulingEngine.php
- Slot generation algorithm
- Time slot allocation
- Doctor schedule management

#### QueueEngine.php
- FIFO queue management
- Reference number generation
- Queue status tracking

#### AssignmentEngine.php
- Patient-to-doctor assignment
- Slot booking confirmation
- Appointment status management

#### LoadBalancer.php
- Multi-doctor workload analysis
- System capacity monitoring
- Doctor distribution

#### DoctorManager.php
- Doctor registration
- Doctor profile management
- Status activation/deactivation

#### SpecializationManager.php
- Specialization CRUD operations
- Validation

#### ReportEngine.php
- Performance analytics
- Statistical reports
- Date range filtering

#### Auth.php
- User authentication
- Session management
- Role-based access control

## 📊 System Flow

### Step 1: System Startup (Admin)

1. Admin logs in (admin/admin123)
2. Admin adds specializations
3. Admin registers doctors with:
   - Name
   - Specialization
   - Room number
   - Work hours
   - Time per patient

**System automatically**:
- Calculates available slots per day
- Generates time slots for all doctors

### Step 2: Patient Booking (No Login)

1. Patient opens index.php
2. Patient fills booking form:
   - Name
   - Phone
   - Specialization
   - Problem description
3. Patient receives reference number
4. Patient is added to queue

### Step 3: Automatic Assignment

**System automatically**:
1. Identifies specialization requirement
2. Finds available doctors
3. Selects earliest available slot
4. Creates appointment record
5. Sends confirmation

If today is full → checks tomorrow → checks next days (up to 30 days ahead)

### Step 4: Patient Check Status

1. Patient enters reference number
2. System displays:
   - Doctor name
   - Date and time
   - Room number
   - Status

### Step 5: Doctor Views Schedule

1. Doctor logs in
2. Sees today's appointment list
3. Prepares for patient meetings

### Step 6: Admin Monitoring

1. Admin views appointments dashboard
2. Can manually:
   - Complete appointments
   - Cancel appointments
   - Process queue
   - View reports

## 🔄 Workflow Examples

### Example 1: Patient Books General Checkup

**Input**:
- Patient: "Ahmed Ali"
- Phone: "0123456789"
- Specialization: "General"
- Problem: "Regular checkup"

**System Processing**:
1. Add to appointment_queue table
2. Generate reference: HSP-2026-00001
3. Check available General doctors
4. Find Dr. Ahmed in General - has slots at 10:30
5. Create appointment record
6. Update slot status to "booked"

**Output**:
- Reference: HSP-2026-00001
- Doctor: Dr. Ahmed
- Date: Today
- Time: 10:30
- Room: 10

### Example 2: Admin Registers Doctor

**Input**:
- Name: Dr. Mohammed Hassan
- Specialization: Cardiology
- Room: 15
- Work: 8:00 - 4:00
- Time per patient: 30 min

**System Calculation**:
- Working hours: 480 minutes (8:00 to 16:00)
- Slots = 480 ÷ 30 = 16 slots per day

**Auto-generated Slots**:
- Slot 1: 8:00
- Slot 2: 8:30
- Slot 3: 9:00
- ...
- Slot 16: 3:30

## 🎨 User Interfaces

### Patient Landing Page
- Clean, simple design
- Two main options: Make Appointment, Check Appointment
- Information about system process

### Admin Dashboard
- Specialization management
- Doctor registration form
- Doctors list with current status
- Quick access to all modules

### Doctor Dashboard
- Personal information
- Today's appointment schedule
- Patient details and problems
- Simple, focused interface

### Admin Appointments Manager
- Today's appointments
- Pending queue
- Upcoming appointments
- Quick actions (complete, cancel)

### Admin Reports
- System statistics
- Doctor performance
- Specialization analysis
- Peak days chart
- Success rates

## 📈 Key Metrics

The system tracks and reports:

1. **Utilization Rate** - % of booked slots
2. **Completion Rate** - % of completed vs total
3. **No-Show Rate** - % of missed appointments
4. **Doctor Workload** - Appointments per doctor
5. **Specialization Load** - Demand per specialization
6. **Peak Hours** - Busiest times
7. **Queue Size** - Waiting patients

## 🔐 Security Features

- Password hashing (bcrypt)
- Session-based authentication
- Role-based access control
- Input sanitization
- SQL injection prevention
- Secure database connection

## 📱 API Endpoints

### /api/appointments.php

**process_queue**
```
GET /api/appointments.php?action=process_queue
```
Processes all queued appointments and assigns slots

**check_reference**
```
GET /api/appointments.php?action=check_reference&reference=HSP-2026-00001
```
Returns appointment details for a reference number

**get_queue_size**
```
GET /api/appointments.php?action=get_queue_size&specialization_id=1
```
Returns pending queue size for a specialization

**get_system_status**
```
GET /api/appointments.php?action=get_system_status
```
Returns overall system capacity and utilization

## 🛠 Configuration

Database credentials are in `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Coder2024.');
define('DB_NAME', 'hospital_system');
```

## 📝 File Structure

```
HospitalSystem/
├── config/
│   ├── database.php (Database configuration)
│   ├── schema.sql (Database schema)
│   └── init_db.php (Database initialization)
├── classes/
│   ├── Database.php
│   ├── Auth.php
│   ├── SchedulingEngine.php
│   ├── QueueEngine.php
│   ├── AssignmentEngine.php
│   ├── LoadBalancer.php
│   ├── DoctorManager.php
│   ├── SpecializationManager.php
│   └── ReportEngine.php
├── admin/
│   ├── dashboard.php
│   ├── doctors.php
│   ├── appointments.php
│   └── reports.php
├── doctor/
│   └── dashboard.php
├── api/
│   └── appointments.php
├── index.php (Patient landing page)
├── login.php (Authentication)
├── check_appointment.php (Check status)
└── assets/
    └── css/
```

## 🚀 Usage Scenarios

### Scenario 1: Normal Workflow
1. Patient books → System queues
2. System assigns earliest available slot
3. Patient checks status → Gets appointment details
4. Doctor logs in → Sees today's schedule
5. Admin monitors → Views reports

### Scenario 2: Full Day
1. Admin views capacity (today's slots)
2. All 32 slots filled (assuming 2 doctors × 16 slots)
3. New patient gets tomorrow's slot
4. Admin can see queue of waiting patients

### Scenario 3: Doctor Availability
1. Doctor deactivated
2. Their slots marked unavailable
3. Patients redirected to other doctors
4. Load automatically rebalanced

## ⚙️ Customization

### Add New Specialization
1. Log in as admin
2. Go to Dashboard
3. Fill "Add Specialization" form
4. Submit

### Register New Doctor
1. Go to Dashboard
2. Fill "Register Doctor" form
3. System automatically generates slots
4. Doctor account created

### Change Doctor's Schedule
1. Go to Doctors page
2. Click Edit
3. Modify hours/time per patient
4. Slots auto-regenerate

## 📞 Support

For issues or questions about the system:
1. Check database initialization
2. Verify MySQL is running
3. Check user roles and permissions
4. Review error logs

## 📄 License

This system is built for hospital appointment management.

---

**Version**: 1.0  
**Last Updated**: February 5, 2026  
**Status**: Production Ready
