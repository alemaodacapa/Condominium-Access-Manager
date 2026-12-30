<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'packages',
    'allowedRoles' => ['admin', 'manager', 'reception', 'resident'],
    'fields'       => ['resident_id','recipient_name','carrier','tracking_code','description','kind','photo','signature_photo','verified','status','delivered_at'],
    'searchCols'   => ['recipient_name','tracking_code','carrier','description'],
    'orderBy'      => 'received_at DESC',
    'residentScope' => 'resident_id',
    'createdByField' => 'received_by',
]);
