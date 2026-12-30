<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$res = db()->query("SELECT id, name FROM residents WHERE status='ativo' ORDER BY name")->fetchAll();
$resOpts = array_map(fn($r) => [$r['id'], $r['name']], $res);

$crud = new CrudPage(
    'Visitantes',
    'api/visitors.php',
    [
        ['name' => 'name', 'label' => 'Nome completo', 'required' => true],
        ['name' => 'resident_id', 'label' => 'Morador anfitrião', 'type' => 'select', 'options' => $resOpts],
        ['name' => 'doc', 'label' => 'CPF / RG'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'purpose', 'label' => 'Motivo da visita', 'placeholder' => 'Ex.: visita familiar'],
        ['name' => 'vehicle_plate', 'label' => 'Placa do veículo'],
        ['name' => 'scheduled_at', 'label' => 'Visita agendada para', 'type' => 'datetime'],
        ['name' => 'photo', 'label' => 'Foto (verificação na portaria)', 'type' => 'file'],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
            ['agendado','Agendado'], ['dentro','Dentro do condomínio'],
            ['saiu','Saíram'], ['cancelado','Cancelado'], ['negado','Acesso negado']]],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'name', 'label' => 'Nome'],
        ['key' => 'host_name', 'label' => 'Anfitrião'],
        ['key' => 'purpose', 'label' => 'Motivo'],
        ['key' => 'entry_at', 'label' => 'Entrada', 'type' => 'date'],
        ['key' => 'exit_at', 'label' => 'Saída', 'type' => 'date'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'reception', 'resident'],
    null,
    'visitors',
    '{"agendado":"badge-blue","dentro":"badge-green","saiu":"badge-gray","cancelado":"badge-yellow","negado":"badge-red"}'
);
$crud->render();
