<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$crud = new CrudPage(
    'Cadastro Geral (Contatos)',
    'api/contacts.php',
    [
        ['name' => 'name', 'label' => 'Nome completo', 'required' => true],
        ['name' => 'doc', 'label' => 'CPF/CNPJ'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'category', 'label' => 'Categoria', 'type' => 'select', 'options' => [
            ['morador','Morador'], ['ex_morador','Ex-morador'], ['familiar','Familiar'],
            ['locatario','Locatário'], ['funcionario','Funcionário'], ['prestador','Prestador'],
            ['visitante','Visitante'], ['outro','Outro']]],
        ['name' => 'photo', 'label' => 'Foto', 'type' => 'file'],
        ['name' => 'notes', 'label' => 'Observações', 'type' => 'textarea'],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'name', 'label' => 'Nome'],
        ['key' => 'category', 'label' => 'Categoria', 'type' => 'badge'],
        ['key' => 'phone', 'label' => 'Telefone'],
        ['key' => 'email', 'label' => 'E-mail'],
    ],
    ['admin', 'manager', 'reception', 'hr'],
    ['admin', 'manager', 'reception', 'hr'],
    'general',
    '{"morador":"badge-green","ex_morador":"badge-gray","familiar":"badge-blue","locatario":"badge-blue","funcionario":"badge-purple","prestador":"badge-orange","visitante":"badge-yellow","outro":"badge-gray"}'
);
$crud->render();
