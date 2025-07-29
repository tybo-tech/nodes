<?php
include_once '../../config/Database.php';
include_once '../../models/Node.php';

$data = json_decode(file_get_contents("php://input"));

//connect to db
$database = new Database();
$db = $database->connect();

$node = new Node($db);
$result = $node->search();
echo json_encode($result);
