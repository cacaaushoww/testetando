<?php
header('Content-Type: application/json');

// Sua Access Token Privada (Secret Key)
$access_token = "APP_USR-1954942567690031-012818-20e9de4b75bb3d0c284b51790db079c8-3163639724";

// Recebe os dados enviados pelo seu pagamento.html
$input = file_get_contents('php://input');
$dados = json_decode($input, true);

if (!$dados || !isset($dados['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'Dados ausentes']);
    exit;
}

// Configura a cobrança de teste (ou valor real)
// Cartões de geradores falham aqui porque o Mercado Pago consulta o banco emissor
$payment_data = [
    "transaction_amount" => 150.00, // Ajuste para o valor do seu produto
    "token" => $dados['token'],
    "description" => "Pedido LojaTech Oficial",
    "installments" => 1,
    "payment_method_id" => $dados['method'], // Ex: visa, mastercard
    "payer" => [
        "email" => "pagamento.verificado@loja.com", 
        "identification" => [
            "type" => "CPF",
            "number" => $dados['cpf']
        ]
    ]
];

$ch = curl_init("https://api.mercadopago.com/v1/payments");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $access_token
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payment_data));

$response = curl_exec($ch);
$result = json_decode($response, true);
curl_close($ch);

// Verifica se o status é "approved" (aprovado)
// Se for "rejected" (recusado), o código fake é bloqueado aqui
if (isset($result['status']) && $result['status'] === 'approved') {
    echo json_encode(['status' => 'approved']);
} else {
    // Retorna o erro detalhado (ex: saldo insuficiente, cc_rejected_bad_filled, etc)
    echo json_encode([
        'status' => 'rejected', 
        'detail' => $result['status_detail'] ?? 'invalid_card'
    ]);
}
?>
