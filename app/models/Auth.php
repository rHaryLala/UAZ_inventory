<?php

class Auth {
    private $conn;

    public function __construct(Database $db) {
        $this->conn = $db->getConnection();
    }

    public function login($email, $password) {
        $sql = "SELECT id, username, email, password, COALESCE(role, 'admin') as role FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            $this->redirectWithError('Une erreur technique est survenue (préparation de la requête).');
            return false;
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                if (session_status() == PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                if(isset($_SESSION['login_error'])) {
                    unset($_SESSION['login_error']);
                }
                header("Location: ../views/home.php");
                exit();
            } else {
                $this->redirectWithError('Le mot de passe est incorrect.');
            }
        } else {
            $this->redirectWithError('Aucun compte trouvé avec cette adresse email.');
        }
        $stmt->close();
        return false;
    }

    public static function logout() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        header("Location: ../index.php");
        exit();
    }

    public static function check() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['username'])) {
            header("Location: ../index.php");
            exit();
        }
    }

    private function redirectWithError($message) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['login_error'] = $message;
        header('Location: ../index.php');
        exit();
    }
}
