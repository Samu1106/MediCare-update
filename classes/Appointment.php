<?php
require_once 'Database.php';
require_once 'Logger.php';
require_once 'Patient.php';
require_once 'Doctor.php';
require_once 'Nurse.php';

/**
 * Appointment Class
 * 
 * Handles appointment scheduling and management
 */
class Appointment {
    private $db;
    private $logger;
    
    private $id;
    private $patientId;
    private $doctorId;
    private $nurseId;
    private $appointmentDate;
    private $appointmentTime;
    private $type;
    private $symptoms;
    private $status;
    private $notes;
    private $createdAt;
    private $updatedAt;

    public function __construct($appointmentData = null) {
        $this->db = Database::getInstance();
        $this->logger = Logger::getInstance();
        
        if ($appointmentData) {
            $this->loadAppointmentData($appointmentData);
        }
    }

    /**
     * Load appointment data into object properties
     * @param array $appointmentData
     */
    private function loadAppointmentData($data) {
        $this->id = $data['id'] ?? null;
        $this->patientId = $data['patient_id'] ?? null;
        $this->doctorId = $data['doctor_id'] ?? null;
        $this->nurseId = $data['nurse_id'] ?? null;
        $this->appointmentDate = $data['appointment_date'] ?? null;
        $this->appointmentTime = $data['appointment_time'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->symptoms = $data['symptoms'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->notes = $data['notes'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    /**
     * Schedule a new appointment
     * @param array $data
     * @return int
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // Validate required fields
            $requiredFields = ['patient_id', 'appointment_date', 'appointment_time', 'type'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            // Check for provider availability
            if (!$this->checkProviderAvailability($data)) {
                throw new Exception("Provider not available at selected time");
            }
            
            // Insert appointment
            $stmt = $this->db->prepare("
                INSERT INTO appointments (
                    patient_id, doctor_id, nurse_id, appointment_date,
                    appointment_time, type, symptoms, status, notes
                ) VALUES (
                    :patient_id, :doctor_id, :nurse_id, :appointment_date,
                    :appointment_time, :type, :symptoms, :status, :notes
                )
            ");
            
            $stmt->execute([
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'] ?? null,
                'nurse_id' => $data['nurse_id'] ?? null,
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                'type' => $data['type'],
                'symptoms' => $data['symptoms'] ?? null,
                'status' => $data['status'] ?? 'scheduled',
                'notes' => $data['notes'] ?? null
            ]);
            
            $appointmentId = $this->db->lastInsertId();
            $this->db->commit();
            
            $this->logger->info("New appointment scheduled", ['appointment_id' => $appointmentId]);
            return $appointmentId;
        } catch (Exception $e) {
            $this->db->rollback();
            $this->logger->error("Error scheduling appointment: " . $e->getMessage());
            throw new Exception("Could not schedule appointment: " . $e->getMessage());
        }
    }

    /**
     * Check provider availability
     * @param array $data
     * @return bool
     */
    private function checkProviderAvailability($data) {
        $providerId = $data['type'] === 'doctor' ? $data['doctor_id'] : $data['nurse_id'];
        $providerField = $data['type'] === 'doctor' ? 'doctor_id' : 'nurse_id';
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count
            FROM appointments
            WHERE $providerField = :provider_id
            AND appointment_date = :date
            AND appointment_time = :time
            AND status NOT IN ('cancelled', 'completed')
        ");
        
        $stmt->execute([
            'provider_id' => $providerId,
            'date' => $data['appointment_date'],
            'time' => $data['appointment_time']
        ]);
        
        return $stmt->fetch()['count'] == 0;
    }

    /**
     * Update appointment status
     * @param string $status
     * @param string $notes
     * @return bool
     */
    public function updateStatus($status, $notes = null) {
        try {
            if (!$this->id) {
                throw new Exception("Appointment ID not set");
            }
            
            $sql = "UPDATE appointments SET status = :status";
            $params = ['id' => $this->id, 'status' => $status];
            
            if ($notes !== null) {
                $sql .= ", notes = :notes";
                $params['notes'] = $notes;
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->status = $status;
                if ($notes !== null) {
                    $this->notes = $notes;
                }
                $this->logger->info("Appointment status updated", [
                    'appointment_id' => $this->id,
                    'new_status' => $status
                ]);
            }
            
            return $result;
        } catch (Exception $e) {
            $this->logger->error("Error updating appointment status: " . $e->getMessage());
            throw new Exception("Could not update appointment status");
        }
    }

    /**
     * Get upcoming appointments for a provider
     * @param int $providerId
     * @param string $type
     * @param string $date
     * @return array
     */
    public static function getUpcomingAppointments($providerId, $type, $date = null) {
        try {
            $db = Database::getInstance();
            $providerField = $type === 'doctor' ? 'doctor_id' : 'nurse_id';
            
            $sql = "
                SELECT a.*, p.name as patient_name, p.age, p.gender,
                       p.medical_history, p.current_medications
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                WHERE a.$providerField = :provider_id
                AND a.status = 'scheduled'
            ";
            
            if ($date) {
                $sql .= " AND a.appointment_date = :date";
            } else {
                $sql .= " AND a.appointment_date >= CURRENT_DATE()";
            }
            
            $sql .= " ORDER BY a.appointment_date, a.appointment_time";
            
            $stmt = $db->prepare($sql);
            $params = ['provider_id' => $providerId];
            
            if ($date) {
                $params['date'] = $date;
            }
            
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            Logger::getInstance()->error("Error fetching upcoming appointments: " . $e->getMessage());
            throw new Exception("Could not fetch upcoming appointments");
        }
    }

    /**
     * Get appointment by ID
     * @param int $id
     * @return Appointment|null
     */
    public static function getById($id) {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM appointments WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $appointmentData = $stmt->fetch();
            
            return $appointmentData ? new Appointment($appointmentData) : null;
        } catch (Exception $e) {
            Logger::getInstance()->error("Error fetching appointment: " . $e->getMessage());
            throw new Exception("Could not fetch appointment");
        }
    }

    // Getters
    public function getId() { return $this->id; }
    public function getPatientId() { return $this->patientId; }
    public function getDoctorId() { return $this->doctorId; }
    public function getNurseId() { return $this->nurseId; }
    public function getAppointmentDate() { return $this->appointmentDate; }
    public function getAppointmentTime() { return $this->appointmentTime; }
    public function getType() { return $this->type; }
    public function getSymptoms() { return $this->symptoms; }
    public function getStatus() { return $this->status; }
    public function getNotes() { return $this->notes; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
}
