
<?php

function message($type, $message)
{
    $time = date('Y-m-d H:i:s');
    echo "{$time} [{$type}] {$message}" . PHP_EOL;
}

function info($message)
{
    message('INFO', $message);
}

function error($message)
{
    message('ERROR', $message);
}

function assertExpression($expression, $pass = 'Pass', $fail = 'Fail'): bool
{
    if ($expression) {
        info($pass);
        return true;
    }

    error($fail);
    return false;
}

class TestFramework
{
    private $tests = [];
    private $success = 0;
    private $failed = 0;

    public function add($name, $test)
    {
        $this->tests[$name] = $test;
    }

    public function run()
    {
        foreach ($this->tests as $name => $test) {
            info("Running test {$name}");

            try {
                if ($test()) {
                    $this->success++;
                } else {
                    $this->failed++;
                }
            } catch (Throwable $exception) {
                $this->failed++;
                error($exception->getMessage());
            }

            info("End test {$name}");
        }
    }

    public function getResult()
    {
        return "{$this->success} / " . count($this->tests);
    }

    public function hasFailed()
    {
        return $this->failed > 0;
    }
}
