<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/models/Toy.php';
header('Content-Type: application/json');
$q = $_GET['q'] ?? '';
$toys = (new Toy())->search($q);
echo json_encode(['success'=>true,'data'=>$toys]);
