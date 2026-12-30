<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'employees',
    'allowedRoles' => ['admin', 'manager', 'hr'],
    'fields'       => ['name','doc','ctps','role','department','admission_date','termination_date','salary','phone','email','photo','contract_file','status','notes'],
    'searchCols'   => ['name','doc','role','department','email'],
    'orderBy'      => 'name ASC',
]);
