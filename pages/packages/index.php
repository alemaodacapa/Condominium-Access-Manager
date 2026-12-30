<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$res = db()->query("SELECT id, name FROM residents WHERE status='ativo' ORDER BY name")->fetchAll();
$resOpts = array_map(fn($r) => [$r['id'], $r['name']], $res);

$crud = new CrudPage(
    'Mercadorias & Encomendas',
    'api/packages.php',
    [
        ['name' => 'recipient_name', 'label' => 'Destinatário', 'required' => true],
        ['name' => 'resident_id', 'label' => 'Morador vinculado', 'type' => 'select', 'options' => $resOpts],
        ['name' => 'kind', 'label' => 'Tipo', 'type' => 'select', 'options' => [
            ['encomenda','Encomenda'], ['correio','Correio'], ['mercadoria','Mercadoria'],
            ['documentos','Documentos'], ['farmacia','Farmácia'], ['food','Delivery/Comida']]],
        ['name' => 'carrier', 'label' => 'Transportadora / Loja'],
        ['name' => 'tracking_code', 'label' => 'Código de rastreio'],
        ['name' => 'description', 'label' => 'Descrição'],
        ['name' => 'photo', 'label' => 'Foto da mercadoria (verificação)', 'type' => 'file'],
        ['name' => 'signature_photo', 'label' => 'Foto da assinatura/recebimento', 'type' => 'file'],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
            ['recebido','Recebido'], ['notificado','Notificado'],
            ['entregue','Entregue'], ['devolvido','Devolvido']]],
    ],
    [
        ['key' => 'photo', 'label' => '', 'type' => 'image'],
        ['key' => 'recipient_name', 'label' => 'Destinatário'],
        ['key' => 'kind', 'label' => 'Tipo', 'type' => 'badge'],
        ['key' => 'carrier', 'label' => 'Transportadora'],
        ['key' => 'tracking_code', 'label' => 'Rastreio'],
        ['key' => 'received_at', 'label' => 'Recebido', 'type' => 'date'],
        ['key' => 'verified', 'label' => 'Verif.', 'type' => 'text'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'reception'],
    null,
    'packages',
    '{"recebido":"badge-yellow","notificado":"badge-blue","entregue":"badge-green","devolvido":"badge-red","encomenda":"badge-blue","correio":"badge-purple","mercadoria":"badge-orange","documentos":"badge-gray","farmacia":"badge-green","food":"badge-yellow"}'
);

$crud->render();
