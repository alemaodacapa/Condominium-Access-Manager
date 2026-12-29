<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'visitors',
    'allowedRoles' => ['admin', 'manager', 'reception', 'resident'],
    'fields'       => ['resident_id','name','doc','phone','purpose','vehicle_plate','photo','status','scheduled_at','entry_at','exit_at'],
    'searchCols'   => ['name','doc','phone','purpose'],
    'orderBy'      => 'created_at DESC',
    'residentScope' => 'resident_id',
    'createdByField' => 'registered_by',
]);
