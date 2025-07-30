<?php
require_once 'User.php';

class Nurse extends User {
    private $licenseNumber;
    private $availability;

    public function __construct() {
        parent::__construct();
        $this->role = 'nurse';
    }

    public function login($email, $password) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT * FROM nurses WHERE email = ? AND password = ?");
        $stmt->execute([$email, hash('sha256', $password)]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function register($data) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("INSERT INTO nurses (name, email, password, phone, license_number) 
                               VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'], 
            $data['email'], 
            hash('sha256', $data['password']), 
            $data['phone'],
            $data['license_number']
        ]);
    }

    public function update($data) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("UPDATE nurses SET name = ?, email = ?, phone = ? WHERE id = ?");
        return $stmt->execute([$data['name'], $data['email'], $data['phone'], $this->id]);
    }

    public function checkIn($visitId) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("UPDATE visits SET check_in_time = NOW(), status = 'checked_in' 
                               WHERE id = ? AND nurse_id = ?");
        return $stmt->execute([$visitId, $this->id]);
    }

    public function checkOut($visitId) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("UPDATE visits SET check_out_time = NOW(), status = 'completed' 
                               WHERE id = ? AND nurse_id = ?");
        return $stmt->execute([$visitId, $this->id]);
    }

    public function updatePatientStatus($patientId, $vitals, $notes) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("INSERT INTO health_records (patient_id, nurse_id, vitals, notes, date) 
                               VALUES (?, ?, ?, ?, NOW())");
        return $stmt->execute([$patientId, $this->id, json_encode($vitals), $notes]);
    }

    public function raiseEmergencyAlert($patientId, $details) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("INSERT INTO emergency_alerts (patient_id, nurse_id, details, status, created_at) 
                               VALUES (?, ?, ?, 'active', NOW())");
        return $stmt->execute([$patientId, $this->id, $details]);
    }
}
?>
