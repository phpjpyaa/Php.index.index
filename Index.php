<?php
// ==================================================
// SISTEMA DE GERAÇÃO DE CHAVES PARA MODS/HACKS
// ==================================================
session_start();

// Inicializar array de chaves se não existir
if (!isset($_SESSION['keys'])) {
    $_SESSION['keys'] = [];
}

// Função para gerar chave única
function generateLicenseKey() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $key = '';
    for ($i = 0; $i < 4; $i++) {
        for ($j = 0; $j < 4; $j++) {
            $key .= $chars[rand(0, strlen($chars) - 1)];
        }
        if ($i < 3) $key .= '-';
    }
    return $key;
}

// Função para gerar usuário
function generateUsername($name) {
    $clean = preg_replace('/[^a-zA-Z0-9]/', '', $name);
    $random = rand(100, 9999);
    return strtolower($clean) . '_' . $random;
}

// Função para gerar senha forte
function generatePassword($length = 12) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

// Função para calcular data de expiração
function getExpirationDate($days) {
    $date = new DateTime();
    $date->add(new DateInterval("P{$days}D"));
    return $date->format('d/m/Y H:i:s');
}

// Processar ações
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_key'])) {
        $client = trim($_POST['client']);
        $mod = $_POST['mod'];
        $duration = intval($_POST['duration']);
        
        if (empty($client)) {
            $message = '❌ Digite o nome do cliente!';
            $message_type = 'error';
        } else {
            // Gerar dados
            $username = generateUsername($client);
            $password = generatePassword();
            $license_key = generateLicenseKey();
            $hash = hash('sha256', $password);
            $created = date('d/m/Y H:i:s');
            $expires = getExpirationDate($duration);
            
            // Salvar chave
            $key_data = [
                'id' => count($_SESSION['keys']) + 1,
                'client' => $client,
                'username' => $username,
                'password' => $password,
                'license_key' => $license_key,
                'hash' => $hash,
                'mod' => $mod,
                'duration' => $duration,
                'created' => $created,
                'expires' => $expires,
                'status' => 'Ativa'
            ];
            
            array_unshift($_SESSION['keys'], $key_data);
            
            $message = "✅ Chave gerada com sucesso para <strong>$client</strong>!";
            $message_type = 'success';
            
            // Mostrar dados gerados
            $generated_data = $key_data;
        }
    }
    
    // Deletar chave
    if (isset($_POST['delete_key'])) {
        $key_id = intval($_POST['key_id']);
        foreach ($_SESSION['keys'] as $index => $key) {
            if ($key['id'] == $key_id) {
                unset($_SESSION['keys'][$index]);
                $_SESSION['keys'] = array_values($_SESSION['keys']);
                $message = '✅ Chave deletada com sucesso!';
                $message_type = 'success';
                break;
            }
        }
    }
    
    // Limpar tudo
    if (isset($_POST['clear_all'])) {
        $_SESSION['keys'] = [];
        $message = '🗑️ Todas as chaves foram removidas!';
        $message_type = 'success';
    }
    
    // Exportar para JSON
    if (isset($_POST['export_json'])) {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="chaves_mods_' . date('Y-m-d') . '.json"');
        echo json_encode($_SESSION['keys'], JSON_PRETTY_PRINT);
        exit;
    }
}

// Contar chaves por mod
$mod_stats = [];
foreach ($_SESSION['keys'] as $key) {
    $mod = $key['mod'];
    if (!isset($mod_stats[$mod])) {
        $mod_stats[$mod] = 0;
    }
    $mod_stats[$mod]++;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎮 GERAÇÃO DE CHAVES - MODS/HACKS</title>
    <style>
        /* RESET E BASE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, 
                #0f0c29 0%, 
                #1a1a2e 25%, 
                #16213e 50%, 
                #0f3460 75%, 
                #1a1a2e 100%);
            color: white;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 226, 0.15) 0%, transparent 50%);
            z-index: -1;
            animation: float 20s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(0.5deg); }
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        /* HEADER ESTILIZADO */
        .header {
            text-align: center;
            margin-bottom: 50px;
            padding: 50px 30px;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            border-radius: 25px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                #ff00ff, #00ffff, #ffff00, #ff00ff);
            animation: rainbow 3s linear infinite;
            background-size: 200% 100%;
        }
        
        @keyframes rainbow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        h1 {
            font-size: 3.2em;
            margin-bottom: 15px;
            background: linear-gradient(45deg, 
                #ff00ff 0%, 
                #00ffff 33%, 
                #ffff00 66%, 
                #ff00ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-size: 200% auto;
            animation: textShine 3s ease-in-out infinite;
            text-shadow: 0 0 30px rgba(255, 0, 255, 0.3);
            font-weight: 800;
            letter-spacing: -1px;
        }
        
        @keyframes textShine {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.3em;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
            font-weight: 300;
        }
        
        /* MENSAGENS */
        .message {
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 40px;
            font-weight: 500;
            line-height: 1.6;
            border: 2px solid;
            backdrop-filter: blur(10px);
            animation: slideDown 0.5s ease-out;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success {
            background: linear-gradient(135deg, 
                rgba(0, 255, 0, 0.15) 0%, 
                rgba(0, 255, 128, 0.1) 100%);
            border-color: #00ff88;
            color: #00ff88;
            border-left: 8px solid #00ff88;
        }
        
        .error {
            background: linear-gradient(135deg, 
                rgba(255, 0, 0, 0.15) 0%, 
                rgba(255, 100, 100, 0.1) 100%);
            border-color: #ff5555;
            color: #ff5555;
            border-left: 8px solid #ff5555;
        }
        
        /* ESTATÍSTICAS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ff00ff, #00ffff);
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1);
        }
        
        .stat-card h3 {
            font-size: 3.5em;
            margin-bottom: 15px;
            color: #00ffff;
            font-weight: 700;
            text-shadow: 0 0 20px rgba(0, 255, 255, 0.3);
        }
        
        .stat-card p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1em;
            font-weight: 500;
        }
        
        /* LAYOUT PRINCIPAL */
        .main-grid {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 40px;
            margin-bottom: 50px;
        }
        
        @media (max-width: 1100px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* CARDS */
        .card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border-radius: 25px;
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        
        .card h2 {
            color: #00ffff;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid rgba(0, 255, 255, 0.3);
            font-size: 1.8em;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .card h2::before {
            content: '🎮';
            font-size: 1.5em;
        }
        
        /* FORMULÁRIO */
        .form-group {
            margin-bottom: 30px;
            position: relative;
        }
        
        label {
            display: block;
            margin-bottom: 15px;
            color: #00ffff;
            font-weight: 600;
            font-size: 1.1em;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        label::before {
            font-size: 1.2em;
        }
        
        input, select {
            width: 100%;
            padding: 18px 25px;
            background: rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(0, 255, 255, 0.3);
            border-radius: 12px;
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #00ffff;
            box-shadow: 
                0 0 30px rgba(0, 255, 255, 0.4),
                inset 0 0 10px rgba(0, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.5);
            transform: translateY(-2px);
        }
        
        /* BOTÕES DE MOD */
        .mod-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        
        .mod-btn {
            background: rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 18px;
            border-radius: 12px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 1em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .mod-btn:hover {
            background: rgba(0, 255, 255, 0.1);
            border-color: #00ffff;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 255, 255, 0.2);
        }
        
        .mod-btn.active {
            background: linear-gradient(135deg, #00ffff, #0080ff);
            border-color: #00ffff;
            color: black;
            box-shadow: 
                0 10px 20px rgba(0, 255, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }
        
        /* BOTÕES PRINCIPAIS */
        .btn {
            background: linear-gradient(135deg, 
                #ff00ff 0%, 
                #00ffff 50%, 
                #ff00ff 100%);
            background-size: 200% 100%;
            color: white;
            padding: 20px 40px;
            border: none;
            border-radius: 15px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            width: 100%;
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            animation: gradientShift 3s ease infinite;
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.2), 
                transparent);
            transition: 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 20px 40px rgba(255, 0, 255, 0.4),
                0 0 60px rgba(0, 255, 255, 0.4);
        }
        
        .btn:active {
            transform: translateY(-2px);
        }
        
        /* DADOS GERADOS */
        .generated-card {
            background: linear-gradient(135deg, 
                rgba(0, 255, 0, 0.1) 0%, 
                rgba(0, 255, 128, 0.05) 100%);
            border: 2px solid #00ff88;
            border-left: 10px solid #00ff88;
            padding: 30px;
            border-radius: 20px;
            margin-top: 30px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 20px rgba(0, 255, 136, 0.3); }
            50% { box-shadow: 0 0 40px rgba(0, 255, 136, 0.5); }
        }
        
        .data-field {
            background: rgba(0, 0, 0, 0.3);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 5px solid #00ffff;
        }
        
        .field-label {
            color: #00ffff;
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
            font-size: 1.1em;
        }
        
        .field-value {
            color: #ffffff;
            font-family: 'Courier New', monospace;
            font-size: 1.2em;
            word-break: break-all;
            padding: 10px;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* TABELA DE CHAVES */
        .keys-container {
            max-height: 600px;
            overflow-y: auto;
            border-radius: 20px;
            background: rgba(0, 0, 0, 0.2);
            padding: 20px;
            margin-top: 20px;
        }
        
        .keys-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .keys-table th {
            background: linear-gradient(135deg, #00ffff, #0080ff);
            color: black;
            padding: 25px 20px;
            text-align: left;
            font-weight: 700;
            font-size: 1.1em;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .keys-table td {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            vertical-align: middle;
        }
        
        .keys-table tr {
            transition: all 0.3s ease;
        }
        
        .keys-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }
        
        /* BADGES */
        .badge {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 25px;
            font-size: 0.9em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .badge-mod {
            background: linear-gradient(135deg, #ff00ff, #ff0080);
            color: white;
        }
        
        .badge-active {
            background: linear-gradient(135deg, #00ff88, #00cc66);
            color: black;
        }
        
        .badge-expired {
            background: linear-gradient(135deg, #ff5555, #cc0000);
            color: white;
        }
        
        /* AÇÕES */
        .actions {
            display: flex;
            gap: 15px;
        }
        
        .a
