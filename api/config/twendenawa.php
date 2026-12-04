<?php

/*
| Regras de funcionamento da plataforma que podem ser afinadas sem mexer no código.
*/

return [
    'viagem' => [
        // Quantos minutos antes da hora do turno o motorista pode iniciar a viagem.
        // Iniciar depois da hora é permitido (fica registado o atraso).
        'antecedencia_minutos' => (int) env('VIAGEM_ANTECEDENCIA_MINUTOS', 45),

        // A que distância (em metros) da paragem se avisa a família de que o transporte está a chegar.
        'raio_aproximacao_metros' => (int) env('VIAGEM_RAIO_APROXIMACAO_METROS', 500),

        // Posições que o motorista pode enviar de uma vez (ex.: guardadas sem rede).
        'max_posicoes_por_envio' => 50,
    ],
];
