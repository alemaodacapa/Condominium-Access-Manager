<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'services',
    'allowedRoles' => ['admin', 'manager', 'reception', 'hr'],
    'fields'       => ['company','cnpj_cpf','responsible','phone','trade','resident_id','work_order','photo','document_file','status','scheduled_at','entry_at','exit_at','notes'],
    'searchCols'   => ['company','responsible','cnpj_cpf','trade','work_order'],
    'orderBy'      => 'created_at DESC',
    'createdByField' => 'created_by',
]);
