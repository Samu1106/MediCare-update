<?php
require_once 'User.php';
require_once 'Patient.php';

/**
 * Doctor Class
 * 
 * Handles doctor-specific functionality
 */
class Doctor extends User {
    private $specialization;
    private $experience;
    private $licenseNumber;

    public function __construct($userData = null) {
        parent::__construct($userData);
        $this->role = 'doctor';
        
        if ($userData) {
            $this->specialization = $userData['specialization'] ?? null;
            $this->experience = $userData['experience'] ?? null;
            $this->licenseNumber = $userData['license_number'] ?? null;
        }
    }

    /**
     * Get doctor's appointments
     * @param string $date
     * @param string $status
     * @return array
     */
    public function getAppointments($date = null, $status = null) {
        try {
            $params = ['doctor_id' => $this->id];
            $sql = "
                SELECT a.*, p.name as patient_name, p.age, p.gender,
                       p.medical_history, p.current_medications
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                WHERE a.doctor_id = :doctor_id
            ";
            
            if ($date) {
                $sql .= " AND DATE(a.appointment_date) = :date";
                $params['date'] = $date;
            }
            
            if ($status) {
                $sql .= " AND a.status = :status";
                $params['status'] = $status;
            }
            
            $sql .= " ORDER BY a.appointment_date, a.appointment_time";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            $this->logger->error("Error fetching appointments: " . $e->getMessage());
            throw new Exception("Could not fetch appointments");
        }
    }

    /**
     * Create a prescription
     * @param array $data
     * @return int
     */
    public function createPrescription($data) {
        try {
            if (!$this->id) {
                throw new Exception("Doctor ID not set");
            }
            
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("
                INSERT INTO prescriptions (
                    patient_id, doctor_id, appointment_id,
                    medications, dosage, duration, instructions
                ) VALUES (
                    :patient_id, :doctor_id, :appointment_id,
                    :medications, :dosage, :duration, :instructions
                )
            ");
            
            $stmt->execute([
                'patient_id' => $data['patient_id'],
                'doctor_id' => $this->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'medications' => $data['medications'],
                'dosage' => $data['dosage'],
                'duration' => $data['duration'],
                'instructions' => $data['instructions']
            ]);
            
            $prescriptionId = $this->db->lastInsertId();
            
            // Update appointment status if provided
            if (isset($data['appointment_id'])) {
                $stmt = $this->db->prepare("
                    UPDATE appointments 
                    SET status = 'completed'
                    WHERE id = :appointment_id AND doctor_id = :doctor_id
                ");
                $stmt->execute([
                    'appointment_id' => $data['appointment_id'],
                    'doctor_id' => $this->id
                ]);
            }
            
            $this->db->commit();
            $this->logger->info("Prescription created", [
                'doctor_id' => $this->id,
                'prescription_id' => $prescriptionId
            ]);
            
            return $prescriptionId;
        } catch (Exception $e) {
            $this->db->rollback();
            $this->logger->error("Error creating prescription: " . $e->getMessage());
            throw new Exception("Could not create prescription");
        }
    }

    /**
     * Record patient health data
     * @param array $data
     * @return int
     */
    public function recordHealthData($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO health_records (
                    patient_id, recorded_by, visit_date,
                    vital_signs, symptoms, diagnosis, treatment_notes, status
                ) VALUES (
                    :patient_id, :recorded_by, :visit_date,
                    :vital_signs, :symptoms, :diagnosis, :treatment_notes, :status
                )
            ");
            
            $stmt->execute([
                'patient_id' => $data['patient_id'],
                'recorded_by' => $this->id,
                'visit_date' => $data['visit_date'] ?? date('Y-m-d'),
                'vital_signs' => json_encode($data['vital_signs'] ?? []),
                'symptoms' => $data['symptoms'],
                'diagnosis' => $data['diagnosis'],
                'treatment_notes' => $data['treatment_notes'],
                'status' => $data['status'] ?? 'normal'
            ]);
            
            $recordId = $this->db->lastInsertId();
            $this->logger->info("Health record created", [
                'doctor_id' => $this->id,
                'record_id' => $recordId
            ]);
            
            return $recordId;
        } catch (Exception $e) {
            $this->logger->error("Error recording health data: " . $e->getMessage());
            throw new Exception("Could not record health data");
        }
    }

    /**
     * Get patient's medical history
     * @param int $patientId
     * @return array
     */
    public function getPatientHistory($patientId) {
        try {
            // Get health records
            $stmt = $this->db->prepare("
                SELECT hr.*, u.full_name as recorded_by_name
                FROM health_records hr
                JOIN users u ON hr.recorded_by = u.id
                WHERE hr.patient_id = :patient_id
                ORDER BY hr.visit_date DESC
            ");
            $stmt->execute(['patient_id' => $patientId]);
            $healthRecords = $stmt->fetchAll();
            
            // Get prescriptions
            $stmt = $this->db->prepare("
                SELECT p.*, u.full_name as doctor_name
                FROM prescriptions p
                JOIN users u ON p.doctor_id = u.id
                WHERE p.patient_id = :patient_id
                ORDER BY p.created_at DESC
            ");
            $stmt->execute(['patient_id' => $patientId]);
            $prescriptions = $stmt->fetchAll();
            
            return [
                'health_records' => $healthRecords,
                'prescriptions' => $prescriptions
            ];
        } catch (Exception $e) {
            $this->logger->error("Error fetching patient history: " . $e->getMessage());
            throw new Exception("Could not fetch patient history");
        }
    }

    // Getters for doctor-specific properties
    public function getSpecialization() { return $this->specialization; }
    public function getExperience() { return $this->experience; }
    public function getLicenseNumber() { return $this->licenseNumber; }
}
        return $stmt->execute([$this->id, $patientId, $prescription]);
    }

    public function viewPatientHistory($patientId) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare("SELECT * FROM health_records WHERE patient_id = ? ORDER BY date DESC");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function handleEmergency($emergencyId) {
        // Implementation for handling emergency alerts
    }
}
?>
