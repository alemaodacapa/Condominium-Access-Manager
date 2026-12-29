<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/crud.php';

crud_handle([
    'table'        => 'support_tickets',
    'allowedRoles' => ['admin', 'manager', 'reception', 'resident', 'staff'],
    'fields'       => ['resident_id','requester_name','contact','subject','category','priority','description','attachment','status','assigned_to','resolution'],
    'searchCols'   => ['subject','requester_name','description'],
    'orderBy'      => 'created_at DESC',
    'residentScope' => 'resident_id',
]);
