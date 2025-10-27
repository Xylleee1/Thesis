<?php
require_once __DIR__ . '/database.php';

class Faculty {
    public $panelist_id;
    public $first_name;
    public $last_name;
    public $email;
    public $department;
    public $expertise;

    protected $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addFaculty() {
        $conn = $this->db->connect();
        
        try {
            $conn->beginTransaction();
         
            $sql = "INSERT INTO faculty (first_name, last_name, email, department, expertise)
                    VALUES (:first_name, :last_name, :email, :department, :expertise)";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':first_name', $this->first_name);
            $stmt->bindParam(':last_name', $this->last_name);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':department', $this->department);
            $stmt->bindParam(':expertise', $this->expertise);
            $stmt->execute();
            
            $faculty_id = $conn->lastInsertId();
            $username = strtolower(explode('@', $this->email)[0]);
            $default_password = strtolower($this->last_name);
            
            $sql2 = "INSERT INTO panelist (panelist_id, username, password, first_name, last_name, email, designation)
                     VALUES (:panelist_id, :username, :password, :first_name, :last_name, :email, :designation)";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bindParam(':panelist_id', $faculty_id);
            $stmt2->bindParam(':username', $username);
            $stmt2->bindParam(':password', $default_password);
            $stmt2->bindParam(':first_name', $this->first_name);
            $stmt2->bindParam(':last_name', $this->last_name);
            $stmt2->bindParam(':email', $this->email);
            $designation = 'Panelist';
            $stmt2->bindParam(':designation', $designation);
            $stmt2->execute();
            
            $conn->commit();
            return true;
            
        } catch (PDOException $e) {
            $conn->rollBack();
            error_log("Add Faculty Error: " . $e->getMessage());
            return false;
        }
    }

    public function viewFaculty($filterDate = null) {
        $conn = $this->db->connect();
        
        if ($filterDate !== null) {
            $sql = "SELECT f.*, p.username, p.designation 
                    FROM faculty f
                    LEFT JOIN panelist p ON f.panelist_id = p.panelist_id
                    WHERE UNIX_TIMESTAMP(f.Date) <= :filterDate 
                    ORDER BY f.panelist_id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':filterDate', $filterDate, PDO::PARAM_INT);
        } else {
            $sql = "SELECT f.*, p.username, p.designation 
                    FROM faculty f
                    LEFT JOIN panelist p ON f.panelist_id = p.panelist_id
                    ORDER BY f.panelist_id DESC";
            $stmt = $conn->prepare($sql);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFacultyById($id) {
        $conn = $this->db->connect();
        $sql = "SELECT f.*, p.username, p.designation 
                FROM faculty f
                LEFT JOIN panelist p ON f.panelist_id = p.panelist_id
                WHERE f.panelist_id = :id LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    
    public function updateFaculty($id, $first_name, $last_name, $email, $department, $expertise) {
        $conn = $this->db->connect();
        
        try {
            $conn->beginTransaction();
            
            
            $sql = "UPDATE faculty 
                    SET first_name = :first_name, 
                        last_name = :last_name, 
                        email = :email, 
                        department = :department, 
                        expertise = :expertise 
                    WHERE panelist_id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':department', $department);
            $stmt->bindParam(':expertise', $expertise);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
           
            $sql2 = "UPDATE panelist 
                     SET first_name = :first_name,
                         last_name = :last_name,
                         email = :email
                     WHERE panelist_id = :id";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bindParam(':first_name', $first_name);
            $stmt2->bindParam(':last_name', $last_name);
            $stmt2->bindParam(':email', $email);
            $stmt2->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt2->execute();
            
            $conn->commit();
            return true;
            
        } catch (PDOException $e) {
            $conn->rollBack();
            error_log("Update Faculty Error: " . $e->getMessage());
            return false;
        }
    }

  
    public function deleteFaculty($id) {
        $conn = $this->db->connect();
        
        try {
          
            $sql = "DELETE FROM faculty WHERE panelist_id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Delete Faculty Error: " . $e->getMessage());
            return false;
        }
    }

 
    public function getFacultyCount($filterDate = null) {
        $conn = $this->db->connect();
        
        if ($filterDate !== null) {
            $sql = "SELECT COUNT(*) AS total FROM faculty WHERE UNIX_TIMESTAMP(Date) <= :filterDate";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':filterDate', $filterDate, PDO::PARAM_INT);
        } else {
            $sql = "SELECT COUNT(*) AS total FROM faculty";
            $stmt = $conn->prepare($sql);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['total'] : 0;
    }

  
    public function getFacultyByDepartment($department) {
        $conn = $this->db->connect();
        $sql = "SELECT * FROM faculty WHERE department = :department ORDER BY last_name ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':department', $department);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function getFacultyByExpertise($expertise) {
        $conn = $this->db->connect();
        $sql = "SELECT * FROM faculty WHERE expertise LIKE :expertise ORDER BY last_name ASC";
        $stmt = $conn->prepare($sql);
        $expertiseParam = "%{$expertise}%";
        $stmt->bindParam(':expertise', $expertiseParam);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function emailExists($email, $excludeId = null) {
        $conn = $this->db->connect();
        
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM faculty WHERE email = :email AND panelist_id != :id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $excludeId, PDO::PARAM_INT);
        } else {
            $sql = "SELECT COUNT(*) as count FROM faculty WHERE email = :email";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':email', $email);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

   
    public function getAllDepartments() {
        $conn = $this->db->connect();
        $sql = "SELECT DISTINCT department FROM faculty ORDER BY department ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

   
    public function resetPanelistPassword($panelist_id, $newPassword) {
        $conn = $this->db->connect();
        $sql = "UPDATE panelist SET password = :password WHERE panelist_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':password', $newPassword);
        $stmt->bindParam(':id', $panelist_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>