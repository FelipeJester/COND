<?php
/**
 * Middleware de Autenticação e Autorização
 * Verifica se o usuário está autenticado e possui as permissões necessárias
 */

session_start();

/**
 * Verifica se o usuário está autenticado
 * 
 * @return bool true se autenticado
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Verifica se o usuário é administrador
 * 
 * @return bool true se é administrador
 */
function isAdmin() {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador';
}

/**
 * Verifica se o usuário é gerente ou administrador
 * 
 * @return bool true se é gerente ou administrador
 */
function isManager() {
    return isset($_SESSION['user_tipo']) && 
           ($_SESSION['user_tipo'] === 'gerente' || $_SESSION['user_tipo'] === 'administrador');
}

/**
 * Verifica se o usuário é um usuário comum (não gerente nem admin)
 * 
 * @return bool true se é usuário comum
 */
function isRegularUser() {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'usuario';
}

/**
 * Obtém o tipo/perfil do usuário autenticado
 * 
 * @return string|null Tipo do usuário ou null se não autenticado
 */
function getUserType() {
    return isset($_SESSION['user_tipo']) ? $_SESSION['user_tipo'] : null;
}

/**
 * Obtém o ID do usuário autenticado
 * 
 * @return int|null ID do usuário ou null se não autenticado
 */
function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

/**
 * Obtém o nome do usuário autenticado
 * 
 * @return string|null Nome do usuário ou null se não autenticado
 */
function getUserName() {
    return isset($_SESSION['user_nome']) ? $_SESSION['user_nome'] : null;
}

/**
 * Obtém o email do usuário autenticado
 * 
 * @return string|null Email do usuário ou null se não autenticado
 */
function getUserEmail() {
    return isset($_SESSION['user_email']) ? $_SESSION['user_email'] : null;
}

/**
 * Requer autenticação - redireciona para login se não autenticado
 * 
 * @param string $redirectUrl URL para redirecionar se não autenticado
 */
function requireAuth($redirectUrl = '/GROF/frontend/pages/login_novo.html') {
    if (!isAuthenticated()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Requer permissão de administrador
 * 
 * @param string $redirectUrl URL para redirecionar se não autorizado
 */
function requireAdmin($redirectUrl = '/GROF/frontend/pages/dashboard.html') {
    if (!isAdmin()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Requer permissão de gerente ou administrador
 * 
 * @param string $redirectUrl URL para redirecionar se não autorizado
 */
function requireManager($redirectUrl = '/GROF/frontend/pages/dashboard.html') {
    if (!isManager()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Verifica se o usuário tem um tipo específico
 * 
 * @param string $type Tipo a verificar (administrador, gerente, usuario)
 * @return bool true se o usuário tem o tipo especificado
 */
function hasRole($type) {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === $type;
}

/**
 * Verifica se o usuário tem algum dos tipos especificados
 * 
 * @param array $types Array de tipos a verificar
 * @return bool true se o usuário tem algum dos tipos
 */
function hasAnyRole($types) {
    if (!isset($_SESSION['user_tipo'])) {
        return false;
    }
    return in_array($_SESSION['user_tipo'], $types);
}

/**
 * Retorna uma resposta JSON de acesso negado
 * 
 * @param string $message Mensagem de erro
 */
function denyAccess($message = 'Acesso negado') {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

/**
 * Retorna uma resposta JSON de não autenticado
 * 
 * @param string $message Mensagem de erro
 */
function requireLogin($message = 'Usuário não autenticado') {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

/**
 * Log de ação do usuário
 * 
 * @param string $action Ação realizada
 * @param string $details Detalhes adicionais
 */
function logUserAction($action, $details = '') {
    if (isAuthenticated()) {
        $userId = getUserId();
        $userName = getUserName();
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] User ID: {$userId} ({$userName}) - Action: {$action}";
        
        if (!empty($details)) {
            $logMessage .= " - Details: {$details}";
        }
        
        error_log($logMessage);
    }
}

?>
