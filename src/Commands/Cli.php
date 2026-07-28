<?php

declare(strict_types=1);

namespace Lumina\Commands;

class Cli
{
    private array $args;
    private string $basePath;

    public function __construct(array $argv)
    {
        $this->args = $argv;
        $this->basePath = dirname(__DIR__, 2);
    }

    public function run(): void
    {
        $command = $this->args[1] ?? 'help';

        $result = match ($command) {
            'mc', 'make:controller' => $this->makeController(),
            'mm', 'make:model' => $this->makeModel(),
            'ms', 'make:service' => $this->makeService(),
            'mi', 'make:migration' => $this->makeMigration(),
            'migrate' => $this->migrate(),
            's', 'serve' => $this->serve(),
            'r', 'routes' => $this->routes(),
            'h', 'help' => $this->help(),
            default => "Unknown command: {$command}" . PHP_EOL . $this->help(),
        };

        echo $result;
    }

    private function makeController(): string
    {
        $name = $this->args[2] ?? null;
        if ($name === null) return "Usage: php lumina mc|make:controller ControllerName" . PHP_EOL;

        $name = $this->normalizeName($name, 'Controller');
        $path = $this->basePath . "/app/Controllers/{$name}.php";

        if (file_exists($path)) return "Controller {$name} already exists." . PHP_EOL;

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Controllers;

use Lumina\Core\Controller;
use Lumina\Core\Response;

class {$name} extends Controller
{
    public function index(): Response
    {
        return \$this->view('{$this->classToView($name)}.index');
    }

    public function create(): Response
    {
        return \$this->view('{$this->classToView($name)}.create');
    }

    public function store(): Response
    {
        return \$this->redirect('/{$this->classToRoute($name)}');
    }

    public function show(string \$id): Response
    {
        return \$this->view('{$this->classToView($name)}.show', ['id' => \$id]);
    }

    public function edit(string \$id): Response
    {
        return \$this->view('{$this->classToView($name)}.edit', ['id' => \$id]);
    }

    public function update(string \$id): Response
    {
        return \$this->redirect('/{$this->classToRoute($name)}');
    }

    public function delete(string \$id): Response
    {
        return \$this->redirect('/{$this->classToRoute($name)}');
    }
}

PHP;

        file_put_contents($path, $stub);
        return "Controller created: {$path}" . PHP_EOL;
    }

    private function makeModel(): string
    {
        $name = $this->args[2] ?? null;
        if ($name === null) return "Usage: php lumina mm|make:model ModelName" . PHP_EOL;

        $name = $this->normalizeName($name);
        $path = $this->basePath . "/app/Models/{$name}.php";

        if (file_exists($path)) return "Model {$name} already exists." . PHP_EOL;

        $table = $this->camelToSnake($name) . 's';
        $fillable = "[\n        // 'column1', 'column2'\n    ]";

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Models;

use Lumina\Core\Model;

class {$name} extends Model
{
    protected string \$table = '{$table}';
    protected array \$fillable = {$fillable};
}

PHP;

        file_put_contents($path, $stub);
        return "Model created: {$path}" . PHP_EOL;
    }

    private function makeService(): string
    {
        $name = $this->args[2] ?? null;
        if ($name === null) return "Usage: php lumina ms|make:service ServiceName" . PHP_EOL;

        $name = $this->normalizeName($name, 'Service');
        $path = $this->basePath . "/app/Services/{$name}.php";

        if (file_exists($path)) return "Service {$name} already exists." . PHP_EOL;

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Services;

use Lumina\Core\Service;

class {$name} extends Service
{
    //
}

PHP;

        file_put_contents($path, $stub);
        return "Service created: {$path}" . PHP_EOL;
    }

    private function makeMigration(): string
    {
        $name = $this->args[2] ?? null;
        if ($name === null) return "Usage: php lumina mi|make:migration MigrationName" . PHP_EOL;

        $timestamp = date('YmdHis');
        $filename = "{$timestamp}_{$name}.php";
        $path = $this->basePath . "/migrations/{$filename}";

        if (file_exists($path)) return "Migration {$filename} already exists." . PHP_EOL;

        $className = $this->normalizeName($name, 'Migration');

        $stub = <<<PHP
<?php

declare(strict_types=1);

class {$className}
{
    public function up(): string
    {
        return '';
    }

    public function down(): string
    {
        return '';
    }
}

PHP;

        file_put_contents($path, $stub);
        return "Migration created: {$path}" . PHP_EOL;
    }

    private function migrate(): string
    {
        $migrationsDir = $this->basePath . '/migrations';
        if (!is_dir($migrationsDir)) {
            return "Migrations directory not found." . PHP_EOL;
        }

        require_once $this->basePath . '/vendor/autoload.php';
        $app = new \Lumina\Core\Application($this->basePath . '/config');
        $app->boot();
        $db = $app->container->get(\Lumina\Core\Database::class);

        $this->ensureMigrationsTable($db);
        $executed = $this->getExecutedMigrations($db);

        $files = glob($migrationsDir . '/*.php');
        sort($files);

        $count = 0;
        foreach ($files as $file) {
            $filename = basename($file);
            if (in_array($filename, $executed, true)) continue;

            require_once $file;
            $className = $this->getMigrationClass($filename);
            if ($className === null) continue;

            $migration = new $className();
            $sql = $migration->up();

            if ($sql !== '') {
                $db->query($sql);
            }

            $db->insert('migrations', ['migration' => $filename, 'batch' => $this->getNextBatch($db)]);
            $count++;
        }

        return "Executed {$count} migration(s)." . PHP_EOL;
    }

    private function serve(): string
    {
        $host = $this->args[2] ?? 'localhost:8000';

        $out = "Server started at http://{$host}" . PHP_EOL;
        $out .= "Press Ctrl+C to stop." . PHP_EOL;

        $descriptors = [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ];

        $proc = proc_open("php -S {$host} -t {$this->basePath}/public {$this->basePath}/public/index.php", $descriptors, $pipes);
        if ($proc) {
            proc_close($proc);
        }

        return $out;
    }

    private function routes(): string
    {
        require_once $this->basePath . '/vendor/autoload.php';

        $app = new \Lumina\Core\Application($this->basePath . '/config');
        $app->boot();

        $output = PHP_EOL . "  Method  Path" . PHP_EOL . "  ------  ----" . PHP_EOL;
        foreach ($app->router->getRoutes() as $route) {
            $method = str_pad($route['method'], 8);
            $name = $route['name'] ? " [" . $route['name'] . "]" : '';
            $output .= "  {$method}{$route['path']}{$name}" . PHP_EOL;
        }
        $output .= PHP_EOL;

        return $output;
    }

    private function help(): string
    {
        return <<<TEXT
Lumina Framework - CLI Tool

Usage: php lumina <command> [arguments]

Commands:
  mc, make:controller   Create a new controller
  mm, make:model        Create a new model
  ms, make:service      Create a new service
  mi, make:migration    Create a new migration
  migrate               Run pending migrations
  s, serve              Start the development server
  r, routes             List all registered routes
  h, help               Show this help

Examples:
  php lumina mc UserController
  php lumina mm User
  php lumina ms UserService
  php lumina s localhost:8000

TEXT;
    }

    private function normalizeName(string $name, string $suffix = ''): string
    {
        $name = str_replace(['/', '\\'], '\\', $name);
        $parts = explode('\\', $name);
        $last = array_pop($parts);

        $last = str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $last)));

        if ($suffix && !str_ends_with($last, $suffix)) {
            $last .= $suffix;
        }

        $parts[] = $last;
        return implode('\\', $parts);
    }

    private function camelToSnake(string $input): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    private function classToView(string $className): string
    {
        $name = str_replace('Controller', '', $className);
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
    }

    private function classToRoute(string $className): string
    {
        $name = str_replace('Controller', '', $className);
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
    }

    private function ensureMigrationsTable(\Lumina\Core\Database $db): void
    {
        $driver = $db->getDriver();
        $sql = match ($driver) {
            'sqlite' => "CREATE TABLE IF NOT EXISTS migrations (id INTEGER PRIMARY KEY AUTOINCREMENT, migration TEXT NOT NULL, batch INTEGER NOT NULL)",
            'pgsql' => "CREATE TABLE IF NOT EXISTS migrations (id SERIAL PRIMARY KEY, migration TEXT NOT NULL, batch INTEGER NOT NULL)",
            default => "CREATE TABLE IF NOT EXISTS migrations (id INT AUTO_INCREMENT PRIMARY KEY, migration VARCHAR(255) NOT NULL, batch INT NOT NULL)",
        };

        $db->query($sql);
    }

    private function getExecutedMigrations(\Lumina\Core\Database $db): array
    {
        $results = $db->fetchAll("SELECT migration FROM migrations ORDER BY id");
        return array_map(fn($row) => $row->migration, $results);
    }

    private function getNextBatch(\Lumina\Core\Database $db): int
    {
        $result = $db->fetch("SELECT MAX(batch) as max_batch FROM migrations");
        return ($result->max_batch ?? 0) + 1;
    }

    private function getMigrationClass(string $filename): ?string
    {
        if (preg_match('/^\d+_(.+)\.php$/', $filename, $matches)) {
            $name = str_replace(' ', '', ucwords(str_replace('_', ' ', $matches[1])));
            return $name . 'Migration';
        }
        return null;
    }
}
