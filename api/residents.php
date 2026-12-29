<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'residents',
    'allowedRoles' => ['admin', 'manager', 'reception', 'hr'],
    'fields'       => ['unit_id','name','doc','birth_date','phone','email','vehicle_plate','relation','status','photo','document_file','notes'],
    'searchCols'   => ['name','doc','phone','vehicle_plate','email'],
    'orderBy'      => 'name ASC',
    'createdByField' => 'created_by',
]);
