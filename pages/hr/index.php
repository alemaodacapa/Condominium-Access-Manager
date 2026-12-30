<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$crud = new CrudPage(
    'Recursos Humanos – Funcionários da Empresa',
    'api/hr.php',
    [
        ['name' => 'name', 'label' => 'Nome completo', 'required' => true],
        ['name' => 'doc', 'label' => 'CPF'],
        ['name' => 'ctps', 'label' => 'CTPS'],
        ['name' => 'role', 'label' => 'Cargo'],
        ['name' => 'department', 'label' => 'Setor', 'placeholder' => 'Portaria, Limpeza, Admin...'],
        ['name' => 'admission_date', 'label' => 'Admissão', 'type' => 'date'],
        ['name' => 'termination_date', 'label' => 'Desligamento', 'type' => 'date'],
        ['name' => 'salary', 'label' => 'Salário (R$)', 'type' => 'number'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'photo', 'label' => 'Foto 3x4', 'type' => 'file'],
        ['name' => 'contract_file', 'label' => 'Contrato (pdf)', 'type' => 'file'],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
            ['ativo','Ativo'], ['afastado','Afastado'], ['ferias','Férias'], ['desligado','Desligado']]],
        ['name' => 'notes', 'label' => 'Observações', 'type' => 'textarea'],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'name', 'label' => 'Nome'],
        ['key' => 'role', 'label' => 'Cargo'],
        ['key' => 'department', 'label' => 'Setor'],
        ['key' => 'admission_date', 'label' => 'Admissão', 'type' => 'date'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'hr'],
    ['admin', 'manager', 'hr'],
    'general',
    '{"ativo":"badge-green","afastado":"badge-orange","ferias":"badge-blue","desligado":"badge-gray"}'
);
$crud->render();
