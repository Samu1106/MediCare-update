<?php
require_once 'Database.php';

class Patient {
    private $db;
    private $id;
    private $hostId;
    private $name;
    private $age;
    private $gender;
    private $medicalHistory;
    private $bloodGroup;
    private $emergencyContact;
    private $currentMedications;
    private $allergies;

    public function __construct() {
        $this->db = new Database();
    }

    public function getPatientsByHost($hostId) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT * FROM patients WHERE host_id = ? ORDER BY created_at DESC");
        $stmt->execute([$hostId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function canAccess($userId, $role, $patientId) {
        $conn = $this->db->connect();
        
        switch($role) {
            case 'admin':
                return true;
                
            case 'host':
                $stmt = $conn->prepare("SELECT id FROM patients WHERE id = ? AND host_id = ?");
                $stmt->execute([$patientId, $userId]);
                return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
                
            case 'doctor':
            case 'nurse':
                $stmt = $conn->prepare("SELECT DISTINCT p.id 
                                      FROM patients p 
                                      JOIN appointments a ON p.id = a.patient_id 
                                      WHERE p.id = ? AND (a.doctor_id = ? OR a.nurse_id = ?)");
                $stmt->execute([$patientId, $userId, $userId]);
                return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
                
            default:
                return false;
        }
    }

    public function create($data) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("INSERT INTO patients (host_id, name, age, gender, medical_history) 
                               VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['host_id'],
            $data['name'],
            $data['age'],
            $data['gender'],
            $data['medical_history']
        ]);
    }

    public function update($id, $data) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("UPDATE patients SET name = ?, age = ?, medical_history = ? 
                               WHERE id = ?");
        return $stmt->execute([
            $data['name'],
            $data['age'],
            $data['medical_history'],
            $id
        ]);
    }

    public function getDetails($id) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getHealthRecords($id) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT hr.*, n.name as nurse_name, d.name as doctor_name 
                               FROM health_records hr 
                               LEFT JOIN nurses n ON hr.nurse_id = n.id 
                               LEFT JOIN doctors d ON hr.doctor_id = d.id 
                               WHERE hr.patient_id = ? 
                               ORDER BY hr.date DESC");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPrescriptions($id) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT p.*, d.name as doctor_name 
                               FROM prescriptions p 
                               JOIN doctors d ON p.doctor_id = d.id 
                               WHERE p.patient_id = ? 
                               ORDER BY p.date DESC");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
