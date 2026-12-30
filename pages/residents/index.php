<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$units = db()->query('SELECT id, CONCAT(block," ",number) label FROM units ORDER BY block, number')->fetchAll();
$unitOpts = array_map(fn($u) => [$u['id'], $u['label']], $units);

$crud = new CrudPage(
    'Moradores',
    'api/residents.php',
    [
        ['name' => 'name', 'label' => 'Nome completo', 'required' => true],
        ['name' => 'unit_id', 'label' => 'Unidade', 'type' => 'select', 'options' => $unitOpts],
        ['name' => 'doc', 'label' => 'CPF/CNPJ'],
        ['name' => 'birth_date', 'label' => 'Nascimento', 'type' => 'date'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'vehicle_plate', 'label' => 'Placa do veículo'],
        ['name' => 'relation', 'label' => 'Vínculo', 'type' => 'select', 'options' => [
            ['proprietario','Proprietário'], ['cnpj_proprietario','CNPJ Proprietário'],
            ['inquilino','Inquilino'], ['familiar','Familiar'], ['funcionario_domestico','Funcionário doméstico']]],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [['ativo','Ativo'],['inativo','Inativo']]],
        ['name' => 'photo', 'label' => 'Foto (verificação facial)', 'type' => 'file'],
        ['name' => 'document_file', 'label' => 'Comprovante (pdf/img)', 'type' => 'file'],
        ['name' => 'notes', 'label' => 'Observações', 'type' => 'textarea'],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'name', 'label' => 'Nome'],
        ['key' => 'phone', 'label' => 'Telefone'],
        ['key' => 'vehicle_plate', 'label' => 'Placa'],
        ['key' => 'relation', 'label' => 'Vínculo'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'reception', 'hr'],
    ['admin', 'manager', 'reception', 'hr'],
    'residents',
    '{"ativo":"badge-green","inativo":"badge-gray"}'
);
$crud->render();
