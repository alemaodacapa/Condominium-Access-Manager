<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/crud_page.php';

$res = db()->query("SELECT id, name FROM residents WHERE status='ativo' ORDER BY name")->fetchAll();
$resOpts = array_map(fn($r) => [$r['id'], $r['name']], $res);

$crud = new CrudPage(
    'Suporte ao Morador (Chamados)',
    'api/support.php',
    [
        ['name' => 'requester_name', 'label' => 'Solicitante', 'required' => true],
        ['name' => 'resident_id', 'label' => 'Morador vinculado', 'type' => 'select', 'options' => $resOpts],
        ['name' => 'contact', 'label' => 'Contato (tel/whatsapp)'],
        ['name' => 'subject', 'label' => 'Assunto', 'required' => true],
        ['name' => 'category', 'label' => 'Categoria', 'type' => 'select', 'options' => [
            ['manutencao','Manutenção'], ['portaria','Portaria'], ['administrativo','Administrativo'],
            ['conflito','Conflito/Vizinhos'], ['vaga','Vagas/Garagem'], ['condominio','Condomínio'], ['outro','Outro']]],
        ['name' => 'priority', 'label' => 'Prioridade', 'type' => 'select', 'options' => [
            ['baixa','Baixa'], ['media','Média'], ['alta','Alta'], ['urgente','Urgente']]],
        ['name' => 'description', 'label' => 'Descrição do problema', 'type' => 'textarea', 'required' => true],
        ['name' => 'attachment', 'label' => 'Anexo (foto/doc)', 'type' => 'file'],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
            ['aberto','Aberto'], ['em_andamento','Em andamento'],
            ['resolvido','Resolvido'], ['cancelado','Cancelado']]],
        ['name' => 'resolution', 'label' => 'Resolução (preencher ao resolver)', 'type' => 'textarea'],
    ],
    [
        ['key' => 'subject', 'label' => 'Assunto'],
        ['key' => 'requester_name', 'label' => 'Solicitante'],
        ['key' => 'category', 'label' => 'Categoria', 'type' => 'badge'],
        ['key' => 'priority', 'label' => 'Prioridade', 'type' => 'badge'],
        ['key' => 'created_at', 'label' => 'Aberto em', 'type' => 'date'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
    ],
    ['admin', 'manager', 'reception', 'resident', 'staff'],
    null,
    'general',
    '{"aberto":"badge-yellow","em_andamento":"badge-blue","resolvido":"badge-green","cancelado":"badge-gray","baixa":"badge-gray","media":"badge-blue","alta":"badge-orange","urgente":"badge-red"}'
);
$crud->render();
