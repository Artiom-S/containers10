<?php

require_once __DIR__ . '/testframework.php';

require_once __DIR__ . '/../modules/database.php';
require_once __DIR__ . '/../modules/page.php';

$testFramework = new TestFramework();

$dbPath = sys_get_temp_dir() . '/containers08_test.sqlite';

if (file_exists($dbPath)) {
    unlink($dbPath);
}

$db = new Database($dbPath);

$db->Execute(
    'CREATE TABLE page (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT,
        content TEXT
    )'
);

// Test 1: database connection
function testDbConnection()
{
    global $db;

    return assertExpression(
        $db instanceof Database,
        'Database connection successful',
        'Database connection failed'
    );
}

// Test 2: Execute
function testDbExecute()
{
    global $db;

    $result = $db->Execute(
        "INSERT INTO page (title, content)
         VALUES ('Test page', 'Test content')"
    );

    return assertExpression(
        $result === 1,
        'Execute method works',
        'Execute method failed'
    );
}

// Test 3: Fetch
function testDbFetch()
{
    global $db;

    $result = $db->Fetch('SELECT * FROM page');

    return assertExpression(
        count($result) === 1 && $result[0]['title'] === 'Test page',
        'Fetch method works',
        'Fetch method failed'
    );
}

// Test 4: Create
function testDbCreate()
{
    global $db;

    $id = $db->Create('page', [
        'title' => 'Created page',
        'content' => 'Created content'
    ]);

    return assertExpression(
        $id > 0,
        'Create method works',
        'Create method failed'
    );
}

// Test 5: Read
function testDbRead()
{
    global $db;

    $result = $db->Read('page', 2);

    return assertExpression(
        $result !== false && $result['title'] === 'Created page',
        'Read method works',
        'Read method failed'
    );
}

// Test 6: Update
function testDbUpdate()
{
    global $db;

    $result = $db->Update('page', 2, [
        'title' => 'Updated page',
        'content' => 'Updated content'
    ]);

    $updated = $db->Read('page', 2);

    return assertExpression(
        $result && $updated['title'] === 'Updated page',
        'Update method works',
        'Update method failed'
    );
}

// Test 7: Delete
function testDbDelete()
{
    global $db;

    $result = $db->Delete('page', 2);

    return assertExpression(
        $result && $db->Read('page', 2) === false,
        'Delete method works',
        'Delete method failed'
    );
}

// Test 8: Count
function testDbCount()
{
    global $db;

    return assertExpression(
        $db->Count('page') === 1,
        'Count method works',
        'Count method failed'
    );
}

// Test 9: Page constructor and Render
function testPageRender()
{
    $templatePath = sys_get_temp_dir() . '/containers08_test.tpl';

    file_put_contents(
        $templatePath,
        '<h1>{{title}}</h1><p>{{content}}</p>'
    );

    $page = new Page($templatePath);

    $result = $page->Render([
        'title' => 'Test title',
        'content' => 'Test content'
    ]);

    unlink($templatePath);

    return assertExpression(
        $result === '<h1>Test title</h1><p>Test content</p>',
        'Page Render method works',
        'Page Render method failed'
    );
}

// Test 10: Page HTML escaping
function testPageEscaping()
{
    $templatePath = sys_get_temp_dir() . '/containers08_escape.tpl';

    file_put_contents($templatePath, '<p>{{content}}</p>');

    $page = new Page($templatePath);

    $result = $page->Render([
        'content' => '<script>alert(1)</script>'
    ]);

    unlink($templatePath);

    return assertExpression(
        $result === '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>',
        'Page escapes HTML correctly',
        'Page HTML escaping failed'
    );
}

// Register tests
$testFramework->add('Database connection', 'testDbConnection');
$testFramework->add('Database Execute', 'testDbExecute');
$testFramework->add('Database Fetch', 'testDbFetch');
$testFramework->add('Database Create', 'testDbCreate');
$testFramework->add('Database Read', 'testDbRead');
$testFramework->add('Database Update', 'testDbUpdate');
$testFramework->add('Database Delete', 'testDbDelete');
$testFramework->add('Database Count', 'testDbCount');
$testFramework->add('Page Render', 'testPageRender');
$testFramework->add('Page HTML escaping', 'testPageEscaping');

// Run tests
$testFramework->run();

echo PHP_EOL . $testFramework->getResult() . PHP_EOL;

if ($testFramework->hasFailed()) {
    exit(1);
}

if (file_exists($dbPath)) {
    unlink($dbPath);
}
