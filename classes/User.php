<?php
require_once 'Database.php';
require_once 'Security.php';
require_once 'Logger.php';

/**
 * Abstract User Class
 * 
 * Base class for all user types in the system
 */
abstract class User {
    protected $db;
    protected $security;
    protected $logger;
    
    protected $id;
    protected $username;
    protected $email;
    protected $fullName;
    protected $phone;
    protected $address;
    protected $role;
    protected $status;
    protected $createdAt;
    protected $updatedAt;

    public function __construct($userData = null) {
        $this->db = Database::getInstance();
        $this->security = Security::getInstance();
        $this->logger = Logger::getInstance();
        
        if ($userData) {
            $this->loadUserData($userData);
        }
    }

    /**
     * Load user data into object properties
     * @param array $userData
     */
    protected function loadUserData($userData) {
        $this->id = $userData['id'] ?? null;
        $this->username = $userData['username'] ?? null;
        $this->email = $userData['email'] ?? null;
        $this->fullName = $userData['full_name'] ?? null;
        $this->phone = $userData['phone'] ?? null;
        $this->address = $userData['address'] ?? null;
        $this->role = $userData['role'] ?? null;
        $this->status = $userData['status'] ?? null;
        $this->createdAt = $userData['created_at'] ?? null;
        $this->updatedAt = $userData['updated_at'] ?? null;
    }

    /**
     * Authenticate user
     * @param string $email
     * @param string $password
     * @return bool|array
     */
    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM users 
                WHERE email = :email AND status = 'active'
            ");
            
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user && $this->security->verifyPassword($password, $user['password'])) {
                $this->loadUserData($user);
                $this->logger->info("User logged in successfully", ['user_id' => $user['id']]);
                return $user;
            }
            
            return false;
        } catch (Exception $e) {
            $this->logger->error("Login failed: " . $e->getMessage());
            throw new Exception("Login failed. Please try again.");
        }
    }

    /**
     * Register new user
     * @param array $data
     * @return int|bool
     */
    public function register($data) {
        try {
            $this->db->beginTransaction();
            
            // Validate required fields
            $requiredFields = ['username', 'email', 'password', 'full_name', 'role'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            // Check if email already exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $data['email']]);
            if ($stmt->fetch()) {
                throw new Exception("Email already registered");
            }
            
            // Hash password
            $data['password'] = $this->security->hashPassword($data['password']);
            
            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password, full_name, phone, address, role, status)
                VALUES (:username, :email, :password, :full_name, :phone, :address, :role, 'active')
            ");
            
            $stmt->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'role' => $data['role']
            ]);
            
            $userId = $this->db->lastInsertId();
            $this->db->commit();
            
            $this->logger->info("New user registered", ['user_id' => $userId]);
            return $userId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            $this->logger->error("Registration failed: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Update user profile
     * @param array $data
     * @return bool
     */
    public function update($data) {
        try {
            if (!$this->id) {
                throw new Exception("User ID not set");
            }
            
            $updateFields = [];
            $params = ['id' => $this->id];
            
            $allowedFields = ['username', 'email', 'full_name', 'phone', 'address', 'status'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = :$field";
                    $params[$field] = $data[$field];
                }
            }
            
            if (isset($data['password'])) {
                $updateFields[] = "password = :password";
                $params['password'] = $this->security->hashPassword($data['password']);
            }
            
            if (empty($updateFields)) {
                return false;
            }
            
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->loadUserData($data + ['id' => $this->id]);
                $this->logger->info("User profile updated", ['user_id' => $this->id]);
            }
            
            return $result;
        } catch (Exception $e) {
            $this->logger->error("Update failed: " . $e->getMessage());
            throw new Exception("Update failed. Please try again.");
        }
    }

    /**
     * Get user by ID
     * @param int $id
     * @return User|null
     */
    public static function getById($id) {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $userData = $stmt->fetch();
        
        if ($userData) {
            $className = ucfirst($userData['role']);
            if (class_exists($className)) {
                return new $className($userData);
            }
        }
        
        return null;
    }

    // Getters
    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function getEmail() { return $this->email; }
    public function getFullName() { return $this->fullName; }
    public function getPhone() { return $this->phone; }
    public function getAddress() { return $this->address; }
    public function getRole() { return $this->role; }
    public function getStatus() { return $this->status; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
}
?>
