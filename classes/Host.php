<?php
require_once 'User.php';
require_once 'Patient.php';
require_once 'Appointment.php';

/**
 * Host Class
 * 
 * Handles host-specific functionality for managing patients and their care
 */
class Host extends User {
    public function __construct($userData = null) {
        parent::__construct($userData);
        $this->role = 'host';
    }

    /**
     * Get all patients under this host
     * @return array
     */
    public function getPatients() {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM patients 
                WHERE host_id = :host_id 
                ORDER BY name
            ");
            
            $stmt->execute(['host_id' => $this->id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            $this->logger->error("Error fetching patients: " . $e->getMessage());
            throw new Exception("Could not fetch patients");
        }
    }

    /**
     * Add a new patient
     * @param array $data
     * @return int
     */
    public function addPatient($data) {
        try {
            $data['host_id'] = $this->id;
            $patient = new Patient();
            return $patient->create($data);
        } catch (Exception $e) {
            $this->logger->error("Error adding patient: " . $e->getMessage());
            throw new Exception("Could not add patient");
        }
    }

    /**
     * Schedule an appointment for a patient
     * @param array $data
     * @return int
     */
    public function scheduleAppointment($data) {
        try {
            // Verify the patient belongs to this host
            $stmt = $this->db->prepare("
                SELECT id FROM patients 
                WHERE id = :patient_id AND host_id = :host_id
            ");
            
            $stmt->execute([
                'patient_id' => $data['patient_id'],
                'host_id' => $this->id
            ]);
            
            if (!$stmt->fetch()) {
                throw new Exception("Patient not found or not authorized");
            }
            
            $appointment = new Appointment();
            return $appointment->create($data);
        } catch (Exception $e) {
            $this->logger->error("Error scheduling appointment: " . $e->getMessage());
            throw new Exception("Could not schedule appointment");
        }
    }

    /**
     * Get all appointments for all patients under this host
     * @param string $status
     * @return array
     */
    public function getAllAppointments($status = null) {
        try {
            $sql = "
                SELECT a.*, p.name as patient_name,
                       CASE 
                           WHEN a.type = 'doctor' THEN d.full_name
                           WHEN a.type = 'nurse' THEN n.full_name
                       END as provider_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN users d ON a.doctor_id = d.id
                LEFT JOIN users n ON a.nurse_id = n.id
                WHERE p.host_id = :host_id
            ";
            
            if ($status) {
                $sql .= " AND a.status = :status";
            }
            
            $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
            
            $stmt = $this->db->prepare($sql);
            $params = ['host_id' => $this->id];
            
            if ($status) {
                $params['status'] = $status;
            }
            
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            $this->logger->error("Error fetching appointments: " . $e->getMessage());
            throw new Exception("Could not fetch appointments");
        }
    }

    /**
     * Get all emergency alerts for all patients under this host
     * @param string $status
     * @return array
     */
    public function getEmergencyAlerts($status = null) {
        try {
            $sql = "
                SELECT ea.*, p.name as patient_name,
                       u.full_name as triggered_by_name
                FROM emergency_alerts ea
                JOIN patients p ON ea.patient_id = p.id
                JOIN users u ON ea.triggered_by = u.id
                WHERE p.host_id = :host_id
            ";
            
            if ($status) {
                $sql .= " AND ea.status = :status";
            }
            
            $sql .= " ORDER BY ea.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $params = ['host_id' => $this->id];
            
            if ($status) {
                $params['status'] = $status;
            }
            
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            $this->logger->error("Error fetching emergency alerts: " . $e->getMessage());
            throw new Exception("Could not fetch emergency alerts");
        }
    }

    /**
     * Get health summary for a patient
     * @param int $patientId
     * @return array
     */
    public function getPatientHealthSummary($patientId) {
        try {
            // Verify the patient belongs to this host
            $stmt = $this->db->prepare("
                SELECT id FROM patients 
                WHERE id = :patient_id AND host_id = :host_id
            ");
            
            $stmt->execute([
                'patient_id' => $patientId,
                'host_id' => $this->id
            ]);
            
            if (!$stmt->fetch()) {
                throw new Exception("Patient not found or not authorized");
            }
            
            // Get latest health record
            $stmt = $this->db->prepare("
                SELECT hr.*, u.full_name as recorded_by_name
                FROM health_records hr
                JOIN users u ON hr.recorded_by = u.id
                WHERE hr.patient_id = :patient_id
                ORDER BY hr.visit_date DESC
                LIMIT 1
            ");
            
            $stmt->execute(['patient_id' => $patientId]);
            $latestRecord = $stmt->fetch();
            
            // Get latest prescription
            $stmt = $this->db->prepare("
                SELECT p.*, u.full_name as doctor_name
                FROM prescriptions p
                JOIN users u ON p.doctor_id = u.id
                WHERE p.patient_id = :patient_id
                ORDER BY p.created_at DESC
                LIMIT 1
            ");
            
            $stmt->execute(['patient_id' => $patientId]);
            $latestPrescription = $stmt->fetch();
            
            // Get active emergency alerts
            $stmt = $this->db->prepare("
                SELECT * FROM emergency_alerts
                WHERE patient_id = :patient_id
                AND status = 'active'
            ");
            
            $stmt->execute(['patient_id' => $patientId]);
            $activeAlerts = $stmt->fetchAll();
            
            return [
                'latest_health_record' => $latestRecord,
                'latest_prescription' => $latestPrescription,
                'active_alerts' => $activeAlerts
            ];
        } catch (Exception $e) {
            $this->logger->error("Error fetching patient health summary: " . $e->getMessage());
            throw new Exception("Could not fetch patient health summary");
        }
    }
}
            $data['scheduled_date'],
            $data['symptoms']
        ]);
    }

    /**
     * Get a single patient's details
     * @param int $id
     * @return array|false
     */
    /**
     * Get a single patient's details
     * @param int $id
     * @return array|false
     */
    public function getPatient($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT p.*, COUNT(a.id) as total_appointments
                FROM patients p
                LEFT JOIN appointments a ON p.id = a.patient_id
                WHERE p.id = :id AND p.host_id = :host_id
                GROUP BY p.id
            ");
            
            $stmt->execute([
                'id' => $id,
                'host_id' => $this->id
            ]);
            
            return $stmt->fetch();
        } catch (Exception $e) {
            $this->logger->error("Error fetching patient: " . $e->getMessage());
            return false;
        }
    }
}
?>
