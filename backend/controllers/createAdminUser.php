<?php
/**
 * Script para criar o usuário administrador inicial
 * Execute este script uma única vez para criar o admin padrão
 * 
 * Acesso: http://localhost/COND/backend/controllers/createAdminUser.php
 */

require_once '../config/db.php';
require_once '../models/userModel.php';

// Verificar se já existe um admin
try {
    $sql = "SELECT COUNT(*) as total FROM users WHERE tipo = 'administrador'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Já existe um usuário administrador no sistema',
            'admin_exists' => true
        ]);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao verificar administrador: ' . $e->getMessage()
    ]);
    exit;
}

// Dados do administrador padrão
$adminData = [
    'nome' => 'Administrador',
    'email' => 'admin@cond.com',
    'usuario' => 'admin',
    'senha' => 'Admin@123456', // Alterar após primeiro acesso!
    'tipo' => 'administrador'
];

// Criar o usuário administrador
$result = criarUsuario($adminData);

if (is_array($result) && isset($result['error'])) {
    echo json_encode([
        'success' => false,
        'message' => $result['error']
    ]);
} else {
    echo json_encode([
        'success' => true,
        'message' => 'Usuário administrador criado com sucesso!',
        'admin_id' => $result,
        'credentials' => [
            'usuario' => $adminData['usuario'],
            'email' => $adminData['email'],
            'senha_temporaria' => $adminData['senha'],
            'aviso' => 'IMPORTANTE: Altere a senha do administrador imediatamente após o primeiro login!'
        ]
    ]);
}

?>
