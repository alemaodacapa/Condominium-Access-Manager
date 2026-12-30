<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$res = db()->query("SELECT id, name FROM residents WHERE status='ativo' ORDER BY name")->fetchAll();
$resOpts = array_map(fn($r) => [$r['id'], $r['name']], $res);

$crud = new CrudPage(
    'Prestadores de Serviço',
    'api/services.php',
    [
        ['name' => 'company', 'label' => 'Empresa / Autônomo', 'required' => true],
        ['name' => 'cnpj_cpf', 'label' => 'CNPJ/CPF'],
        ['name' => 'responsible', 'label' => 'Profissional responsável'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'trade', 'label' => 'Atividade', 'placeholder' => 'Eletricista, encanador...'],
        ['name' => 'resident_id', 'label' => 'Contratante (morador)', 'type' => 'select', 'options' => $resOpts],
        ['name' => 'work_order', 'label' => 'Nº da OS'],
        ['name' => 'scheduled_at', 'label' => 'Agendado para', 'type' => 'datetime'],
        ['name' => 'photo', 'label' => 'Foto do profissional', 'type' => 'file'],
        ['name' => 'document_file', 'label' => 'Credencial/laudo (pdf/img)', 'type' => 'file'],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
            ['agendado','Agendado'], ['em_andamento','Em andamento'],
            ['concluido','Concluído'], ['cancelado','Cancelado']]],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'company', 'label' => 'Empresa'],
        ['key' => 'responsible', 'label' => 'Responsável'],
        ['key' => 'trade', 'label' => 'Atividade'],
        ['key' => 'work_order', 'label' => 'OS'],
        ['key' => 'entry_at', 'label' => 'Entrada', 'type' => 'date'],
        ['key' => 'exit_at', 'label' => 'Saída', 'type' => 'date'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'reception', 'hr'],
    null,
    'services',
    '{"agendado":"badge-blue","em_andamento":"badge-yellow","concluido":"badge-green","cancelado":"badge-gray"}'
);
$crud->render();
