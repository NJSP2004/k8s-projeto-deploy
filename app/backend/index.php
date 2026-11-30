
<?php

header("Content-Type: application/json; charset=UTF-8");

function responder($status, $success, $message)
{
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder(405, false, "Método não permitido.");
}

$nome = trim($_POST["nome"] ?? "");
$email = trim($_POST["email"] ?? "");
$comentario = trim($_POST["comentario"] ?? "");

if ($nome === "" || $email === "" || $comentario === "") {
    responder(400, false, "Todos os campos são obrigatórios.");
}

if (
    mb_strlen($nome, "UTF-8") > 255 ||
    mb_strlen($email, "UTF-8") > 255 ||
    mb_strlen($comentario, "UTF-8") > 300
) {
    responder(400, false, "Um ou mais campos excedem o limite permitido.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(400, false, "E-mail inválido.");
}

try {
    include 'conexao.php';

    $stmt = $link->prepare(
        "INSERT INTO mensagens (nome, email, comentario) VALUES (?, ?, ?)"
    );

    $stmt->bind_param("sss", $nome, $email, $comentario);
    $stmt->execute();

    $stmt->close();
    $link->close();

    responder(201, true, "Mensagem salva com sucesso.");

} catch (mysqli_sql_exception $e) {
    error_log("Database operation failed: " . $e->getMessage());

    responder(500, false, "Não foi possível salvar a mensagem.");
}

?>
