<?php
/**
 * Modelo de Usuário (users)
 * Gerencia operações de autenticação, cadastro e validação de usuários
 * com suporte a perfis (administrador, gerente, usuário)
 */

require_once '../config/db.php';

/**
 * Autentica um usuário pelo nome de usuário e senha
 * 
 * @param string $usuario Nome de usuário
 * @param string $senha Senha em texto plano
 * @return array|false Dados do usuário ou false se falhar
 */
function autenticarUsuario($usuario, $senha) {
    global $pdo;
    try {
        error_log("Tentativa de login para usuário: " . $usuario);
        
        $sql = "SELECT id, nome, email, usuario, senha, tipo, data, ultimo_login FROM users WHERE usuario = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            error_log("Usuário não encontrado: " . $usuario);
            return false;
        }
        
        error_log("Usuário encontrado: " . $user['usuario']);
        
        // Verificar senha com hash
        if (password_verify($senha, $user['senha'])) {
            error_log("Senha verificada com sucesso");
            unset($user['senha']);
            return $user;
        } else {
            error_log("Senha incorreta para usuário: " . $usuario);
            return false;
        }
        
    } catch (PDOException $e) {
        error_log("Erro na autenticação: " . $e->getMessage());
        return ['error' => 'Erro na autenticação: ' . $e->getMessage()];
    }
}

/**
 * Cria um novo usuário no banco de dados
 * 
 * @param array $data Dados do usuário (nome, email, usuario, senha, tipo)
 * @return int|array ID do novo usuário ou array com erro
 */
function criarUsuario($data) {
    global $pdo;
    try {
        // Validar dados obrigatórios
        if (empty($data['nome']) || empty($data['email']) || empty($data['usuario']) || empty($data['senha'])) {
            return ['error' => 'Todos os campos são obrigatórios'];
        }
        
        // Validar email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Email inválido'];
        }
        
        // Validar usuário (3-20 caracteres, apenas letras, números, _ e -)
        if (!preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $data['usuario'])) {
            return ['error' => 'Usuário deve conter 3-20 caracteres (letras, números, _ ou -)'];
        }
        
        // Validar senha (mínimo 8 caracteres)
        if (strlen($data['senha']) < 8) {
            return ['error' => 'Senha deve ter no mínimo 8 caracteres'];
        }
        
        // Verificar se o usuário ou email já existem
        $sql = "SELECT id FROM users WHERE usuario = ? OR email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['usuario'], $data['email']]);
        
        if ($stmt->fetch()) {
            return ['error' => 'Usuário ou email já existem'];
        }
        
        // Hash da senha
        $senhaHash = password_hash($data['senha'], PASSWORD_DEFAULT);
        
        // Determinar tipo de usuário (padrão: usuario)
        $tipo = isset($data['tipo']) && in_array($data['tipo'], ['administrador', 'gerente', 'usuario']) 
            ? $data['tipo'] 
            : 'usuario';
        
        // Inserir novo usuário
        $sql = "INSERT INTO users (nome, email, usuario, senha, tipo, data, ativo) 
                VALUES (?, ?, ?, ?, ?, NOW(), 1)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['nome'],
            $data['email'],
            $data['usuario'],
            $senhaHash,
            $tipo
        ]);
        
        error_log("Usuário criado com sucesso: " . $data['usuario']);
        return $pdo->lastInsertId();
        
    } catch (PDOException $e) {
        error_log("Erro ao criar usuário: " . $e->getMessage());
        return ['error' => 'Erro ao criar usuário: ' . $e->getMessage()];
    }
}

/**
 * Busca um usuário pelo ID
 * 
 * @param int $id ID do usuário
 * @return array|false Dados do usuário ou false se não encontrado
 */
function buscarUsuarioPorId($id) {
    global $pdo;
    try {
        $sql = "SELECT id, nome, email, usuario, tipo, data, ultimo_login FROM users WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar usuário: " . $e->getMessage());
        return ['error' => 'Erro ao buscar usuário: ' . $e->getMessage()];
    }
}

/**
 * Busca um usuário pelo nome de usuário
 * 
 * @param string $usuario Nome de usuário
 * @return array|false Dados do usuário ou false se não encontrado
 */
function buscarUsuarioPorUsername($usuario) {
    global $pdo;
    try {
        $sql = "SELECT id, nome, email, usuario, tipo, data, ultimo_login FROM users WHERE usuario = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar usuário: " . $e->getMessage());
        return false;
    }
}

/**
 * Atualiza o último login do usuário
 * 
 * @param int $userId ID do usuário
 * @return bool true se atualizado com sucesso
 */
function atualizarUltimoLogin($userId) {
    global $pdo;
    try {
        $sql = "UPDATE users SET ultimo_login = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return true;
    } catch (PDOException $e) {
        error_log("Erro ao atualizar último login: " . $e->getMessage());
        return false;
    }
}

/**
 * Lista todos os usuários ativos
 * 
 * @return array Lista de usuários
 */
function listarUsuarios() {
    global $pdo;
    try {
        $sql = "SELECT id, nome, email, usuario, tipo, data, ultimo_login FROM users WHERE ativo = 1 ORDER BY nome";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao listar usuários: " . $e->getMessage());
        return ['error' => 'Erro ao listar usuários: ' . $e->getMessage()];
    }
}

/**
 * Altera a senha de um usuário
 * 
 * @param int $userId ID do usuário
 * @param string $senhaAtual Senha atual em texto plano
 * @param string $novaSenha Nova senha em texto plano
 * @return bool|array true se alterado com sucesso ou array com erro
 */
function alterarSenha($userId, $senhaAtual, $novaSenha) {
    global $pdo;
    try {
        // Validar nova senha
        if (strlen($novaSenha) < 8) {
            return ['error' => 'Senha deve ter no mínimo 8 caracteres'];
        }
        
        // Verificar senha atual
        $sql = "SELECT senha FROM users WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($senhaAtual, $user['senha'])) {
            return ['error' => 'Senha atual incorreta'];
        }
        
        // Atualizar senha
        $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET senha = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$senhaHash, $userId]);
        
        error_log("Senha alterada com sucesso para usuário: " . $userId);
        return true;
        
    } catch (PDOException $e) {
        error_log("Erro ao alterar senha: " . $e->getMessage());
        return ['error' => 'Erro ao alterar senha: ' . $e->getMessage()];
    }
}

/**
 * Verifica se um usuário é administrador
 * 
 * @param int $userId ID do usuário
 * @return bool true se é administrador
 */
function isAdmin($userId) {
    global $pdo;
    try {
        $sql = "SELECT tipo FROM users WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user && $user['tipo'] === 'administrador';
    } catch (PDOException $e) {
        error_log("Erro ao verificar admin: " . $e->getMessage());
        return false;
    }
}

/**
 * Verifica se um usuário é gerente ou administrador
 * 
 * @param int $userId ID do usuário
 * @return bool true se é gerente ou administrador
 */
function isManager($userId) {
    global $pdo;
    try {
        $sql = "SELECT tipo FROM users WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user && ($user['tipo'] === 'gerente' || $user['tipo'] === 'administrador');
    } catch (PDOException $e) {
        error_log("Erro ao verificar gerente: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtém o tipo/perfil de um usuário
 * 
 * @param int $userId ID do usuário
 * @return string|false Tipo do usuário (administrador, gerente, usuario) ou false
 */
function getUserType($userId) {
    global $pdo;
    try {
        $sql = "SELECT tipo FROM users WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user ? $user['tipo'] : false;
    } catch (PDOException $e) {
        error_log("Erro ao obter tipo de usuário: " . $e->getMessage());
        return false;
    }
}

/**
 * Atualiza o perfil/tipo de um usuário (apenas admin)
 * 
 * @param int $userId ID do usuário a ser atualizado
 * @param string $novoTipo Novo tipo (administrador, gerente, usuario)
 * @return bool|array true se atualizado com sucesso ou array com erro
 */
function atualizarTipoUsuario($userId, $novoTipo) {
    global $pdo;
    try {
        // Validar tipo
        if (!in_array($novoTipo, ['administrador', 'gerente', 'usuario'])) {
            return ['error' => 'Tipo de usuário inválido'];
        }
        
        $sql = "UPDATE users SET tipo = ? WHERE id = ? AND ativo = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$novoTipo, $userId]);
        
        error_log("Tipo de usuário atualizado para: " . $userId . " -> " . $novoTipo);
        return true;
        
    } catch (PDOException $e) {
        error_log("Erro ao atualizar tipo de usuário: " . $e->getMessage());
        return ['error' => 'Erro ao atualizar tipo de usuário: ' . $e->getMessage()];
    }
}

/**
 * Desativa um usuário (soft delete)
 * 
 * @param int $userId ID do usuário
 * @return bool|array true se desativado com sucesso ou array com erro
 */
function desativarUsuario($userId) {
    global $pdo;
    try {
        $sql = "UPDATE users SET ativo = 0 WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        
        error_log("Usuário desativado: " . $userId);
        return true;
        
    } catch (PDOException $e) {
        error_log("Erro ao desativar usuário: " . $e->getMessage());
        return ['error' => 'Erro ao desativar usuário: ' . $e->getMessage()];
    }
}

/**
 * Reativa um usuário desativado
 * 
 * @param int $userId ID do usuário
 * @return bool|array true se reativado com sucesso ou array com erro
 */
function reativarUsuario($userId) {
    global $pdo;
    try {
        $sql = "UPDATE users SET ativo = 1 WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        
        error_log("Usuário reativado: " . $userId);
        return true;
        
    } catch (PDOException $e) {
        error_log("Erro ao reativar usuário: " . $e->getMessage());
        return ['error' => 'Erro ao reativar usuário: ' . $e->getMessage()];
    }
}

/**
 * Conta o número de usuários por tipo
 * 
 * @return array Contagem de usuários por tipo
 */
function contarUsuariosPorTipo() {
    global $pdo;
    try {
        $sql = "SELECT tipo, COUNT(*) as total FROM users WHERE ativo = 1 GROUP BY tipo";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao contar usuários: " . $e->getMessage());
        return [];
    }
}

?>
