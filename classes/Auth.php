<?php
session_start();

// Authentication Class
class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        $username = $this->db->real_escape_string($username);
        
        $sql = "SELECT * FROM users WHERE username = '$username'";
        $result = $this->db->query($sql);
        
        if ($result->num_rows === 0) {
            return [
                'success' => false,
                'error' => 'Invalid username or password'
            ];
        }
        
        $user = $result->fetch_assoc();
        
        if (!password_verify($password, $user['password'])) {
            return [
                'success' => false,
                'error' => 'Invalid username or password'
            ];
        }
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        return [
            'success' => true,
            'user_id' => $user['id'],
            'role' => $user['role']
        ];
    }
    
    /**
     * Logout user
     */
    public function logout() {
        session_destroy();
        return true;
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    /**
     * Check if user is doctor
     */
    public function isDoctor() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'doctor';
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user role
     */
    public function getUserRole() {
        return $_SESSION['role'] ?? null;
    }
    
    /**
     * Get doctor ID for logged-in doctor user
     */
    public function getDoctorId() {
        if (!$this->isDoctor()) {
            return null;
        }
        
        $user_id = $this->getUserId();
        $sql = "SELECT id FROM doctors WHERE user_id = $user_id";
        $result = $this->db->query($sql);
        
        if ($result->num_rows === 0) {
            return null;
        }
        
        $doctor = $result->fetch_assoc();
        return $doctor['id'];
    }
}
?>
