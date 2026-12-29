<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'contacts',
    'allowedRoles' => ['admin', 'manager', 'reception', 'hr'],
    'fields'       => ['name','doc','phone','email','category','notes','photo'],
    'searchCols'   => ['name','doc','phone','email'],
    'orderBy'      => 'name ASC',
    'createdByField' => 'created_by',
]);
