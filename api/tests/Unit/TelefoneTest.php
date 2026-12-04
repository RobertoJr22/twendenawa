<?php

use App\Support\Telefone;

it('normaliza telefones angolanos para E.164', function (string $entrada, string $esperado) {
    expect(Telefone::normalizar($entrada))->toBe($esperado);
})->with([
    ['923456789', '+244923456789'],
    ['923 456 789', '+244923456789'],
    ['244923456789', '+244923456789'],
    ['+244 923-456-789', '+244923456789'],
    ['00244923456789', '+244923456789'],
    ['222000111', '+244222000111'],
    ['+351912345678', '+351912345678'],
]);

it('rejeita telefones inválidos', function (?string $entrada) {
    expect(Telefone::valido($entrada))->toBeFalse();
})->with([null, '', '123', 'abc']);
