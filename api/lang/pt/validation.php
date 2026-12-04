<?php

/*
| Mensagens de validação em português. Cobre as regras usadas na API;
| acrescentar aqui quando se usar uma regra nova.
*/

return [
    'accepted' => 'O campo :attribute tem de ser aceite.',
    'after' => 'O campo :attribute tem de ser uma data posterior a :date.',
    'after_or_equal' => 'O campo :attribute tem de ser uma data igual ou posterior a :date.',
    'array' => 'O campo :attribute tem de ser uma lista.',
    'before' => 'O campo :attribute tem de ser uma data anterior a :date.',
    'before_or_equal' => 'O campo :attribute tem de ser uma data igual ou anterior a :date.',
    'between' => [
        'numeric' => 'O campo :attribute tem de estar entre :min e :max.',
        'string' => 'O campo :attribute tem de ter entre :min e :max caracteres.',
        'array' => 'O campo :attribute tem de ter entre :min e :max elementos.',
    ],
    'boolean' => 'O campo :attribute tem de ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação de :attribute não coincide.',
    'current_password' => 'A senha actual está incorrecta.',
    'date' => 'O campo :attribute não é uma data válida.',
    'date_format' => 'O campo :attribute tem de estar no formato :format.',
    'decimal' => 'O campo :attribute tem de ter :decimal casas decimais.',
    'different' => 'Os campos :attribute e :other têm de ser diferentes.',
    'email' => 'O campo :attribute tem de ser um email válido.',
    'enum' => 'O valor escolhido em :attribute não é válido.',
    'exists' => 'O valor escolhido em :attribute não existe.',
    'in' => 'O valor escolhido em :attribute não é válido.',
    'integer' => 'O campo :attribute tem de ser um número inteiro.',
    'lowercase' => 'O campo :attribute tem de estar em minúsculas.',
    'max' => [
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
        'array' => 'O campo :attribute não pode ter mais de :max elementos.',
        'file' => 'O ficheiro :attribute não pode ter mais de :max kilobytes.',
    ],
    'min' => [
        'numeric' => 'O campo :attribute tem de ser pelo menos :min.',
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
        'array' => 'O campo :attribute tem de ter pelo menos :min elementos.',
    ],
    'numeric' => 'O campo :attribute tem de ser um número.',
    'password' => [
        'letters' => 'O campo :attribute tem de ter pelo menos uma letra.',
        'mixed' => 'O campo :attribute tem de ter maiúsculas e minúsculas.',
        'numbers' => 'O campo :attribute tem de ter pelo menos um número.',
        'symbols' => 'O campo :attribute tem de ter pelo menos um símbolo.',
        'uncompromised' => 'Esta :attribute apareceu numa fuga de dados. Escolhe outra.',
    ],
    'prohibited' => 'O campo :attribute não é permitido.',
    'regex' => 'O formato de :attribute não é válido.',
    'required' => 'O campo :attribute é obrigatório.',
    'required_if' => 'O campo :attribute é obrigatório quando :other é :value.',
    'required_with' => 'O campo :attribute é obrigatório quando :values está presente.',
    'size' => [
        'string' => 'O campo :attribute tem de ter :size caracteres.',
    ],
    'string' => 'O campo :attribute tem de ser texto.',
    'unique' => 'Já existe um registo com este :attribute.',

    'custom' => [],

    'attributes' => [
        'nome' => 'nome',
        'email' => 'email',
        'password' => 'senha',
        'senha_actual' => 'senha actual',
        'telefone' => 'telefone',
        'username' => 'nome de utilizador',
        'papel' => 'papel',
        'login' => 'email ou nome de utilizador',
        'data_nascimento' => 'data de nascimento',
        'bi' => 'número do BI',
        'sexo' => 'sexo',
        'endereco' => 'endereço',
        'carta_numero' => 'número da carta de condução',
        'carta_validade' => 'validade da carta de condução',
        'descricao' => 'descrição',
        'motivo' => 'motivo',
        'parentesco' => 'parentesco',
    ],
];
