
<?php
abstract class User {
    protected $id;
    protected $username;
    protected $email;
    protected $password;
    protected $firstName;
    protected $lastName;
    protected $role;
    protected $createdAt;
    protected $updatedAt;
    protected $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function getEmail() { return $this->email; }
    public function getFirstName() { return $this->firstName; }
    public function getLastName() { return $this->lastName; }
    public function getRole() { return $this->role; }
    public function getFullName() { return $this->firstName . ' ' . $this->lastName; }

    public function setUsername($username) { $this->username = $username; }
    public function setEmail($email) { $this->email = $email; }
    public function setPassword($password) { $this->password = password_hash($password, PASSWORD_DEFAULT); }
    public function setFirstName($firstName) { $this->firstName = $firstName; }
    public function setLastName($lastName) { $this->lastName = $lastName; }

    public function authenticate($username, $password) {
        $query = "SELECT id, username, email, password, first_name, last_name, role, created_at, updated_at 
                  FROM users WHERE username = :username";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->firstName = $row['first_name'];
                $this->lastName = $row['last_name'];
                $this->role = $row['role'];
                $this->createdAt = $row['created_at'];
                $this->updatedAt = $row['updated_at'];
                return true;
            }
        }
        return false;
    }

    public function register() {
        $query = "INSERT INTO users (username, email, password, first_name, last_name, role) 
                  VALUES (:username, :email, :password, :first_name, :last_name, :role)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':password', $this->password);
        $stmt->bindParam(':first_name', $this->firstName);
        $stmt->bindParam(':last_name', $this->lastName);
        $stmt->bindParam(':role', $this->role);

        return $stmt->execute();
    }

    public function usernameExists($username) {
        $query = "SELECT id FROM users WHERE username = :username";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function emailExists($email) {
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?>
