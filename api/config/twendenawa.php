<?php

/*
| Regras de funcionamento da plataforma que podem ser afinadas sem mexer no código.
*/

return [
    'viagem' => [
        // Quantos minutos antes da hora do turno o motorista pode iniciar a viagem.
        // Iniciar depois da hora é permitido (fica registado o atraso).
        'antecedencia_minutos' => (int) env('VIAGEM_ANTECEDENCIA_MINUTOS', 45),
    ],
];
