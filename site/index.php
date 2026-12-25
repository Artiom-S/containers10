<?php

require_once __DIR__ . '/modules/database.php';
require_once __DIR__ . '/modules/page.php';
require_once __DIR__ . '/config.php';

// $db = new Database($config["db"]["path"]);
$dsn = "mysql:host={$config['db']['host']};dbname={$config['db']['database']};charset=utf8";

$db = new Database($dsn, $config['db']['username'], $config['db']['password']);

$page = new Page(__DIR__ . '/templates/index.tpl');

$pageId = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($pageId === false || $pageId === null || $pageId < 1) {
    http_response_code(400);
    exit('Invalid page ID');
}

$data = $db->Read('page', $pageId);

if ($data === false) {
    http_response_code(404);
    exit('Page not found');
}

echo $page->Render($data);
