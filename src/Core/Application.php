<?php

declare(strict_types=1);

namespace Lumina\Core;

use Closure;
use Lumina\Core\Cache\FileCache;
use Lumina\Logging\Logger;
use Lumina\Queue\SimpleQueue;

class Application
{
    private static ?Application $instance = null;
    private array $config = [];
    public Container $container;
    public Request $request;
    public Response $response;
    public Router $router;
    public View $view;
    public Htmx $htmx;
    public Database $db;
    public ErrorHandler $errorHandler;
    public FileCache $cache;
    public Logger $logger;
    public SimpleQueue $queue;
    private bool $booted = false;

    public function __construct(string $configPath = null)
    {
        static::$instance = $this;
        $this->container = new Container();

        if ($configPath !== null) {
            $this->loadConfig($configPath);
        }

        $this->registerBaseBindings();
    }

    public static function getInstance(): ?self
    {
        return static::$instance;
    }

    public function boot(): void
    {
        if ($this->booted) return;
        $this->booted = true;

        $this->request = $this->container->get(Request::class);
        $this->response = $this->container->get(Response::class);
        $this->view = $this->container->get(View::class);
        $this->htmx = $this->container->get(Htmx::class);
        $this->router = $this->container->get(Router::class);
        $this->errorHandler = $this->container->get(ErrorHandler::class);
        $this->errorHandler->register();
        $this->setupDatabase();

        $this->router
            ->addControllerDir($this->path('app/Controllers'))
            ->autoRoute();

        if (!$this->router->hasRoute('GET', '/')) {
            $this->router->get('/', function () {
                $content = $this->view->render('welcome');
                return $this->response->withContent($content);
            });
        }
    }

    public function run(): void
    {
        $this->boot();

        try {
            $result = $this->router->dispatch($this->request);

            if ($result instanceof Response) {
                $result->send();
            } elseif ($result !== null) {
                echo $result;
            }
        } catch (\Throwable $e) {
            $this->errorHandler->handleException($e);
        }
    }

    public function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->config;

        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function path(string $relative = ''): string
    {
        $base = $this->config('app.base_path', dirname(__DIR__, 2));
        return $relative ? "{$base}/{$relative}" : $base;
    }

    public function environment(): string
    {
        return $this->config('app.env', 'production');
    }

    public function isDebug(): bool
    {
        return (bool) $this->config('app.debug', false);
    }

    public function isProduction(): bool
    {
        return $this->environment() === 'production';
    }

    private function loadConfig(string $configPath): void
    {
        if (!file_exists($configPath)) return;

        $files = glob(rtrim($configPath, '/') . '/*.php');
        foreach ($files as $file) {
            $key = pathinfo($file, PATHINFO_FILENAME);
            $this->config[$key] = require $file;
        }
    }

    private function registerBaseBindings(): void
    {
        $this->container->instance(Application::class, $this);
        $this->container->instance(Container::class, $this->container);

        $this->container->singleton(Request::class, function () {
            $this->request = new Request();
            return $this->request;
        });

        $this->container->singleton(Response::class, function () {
            $this->response = new Response();
            return $this->response;
        });

        $this->container->singleton(Database::class, function () {
            $dbConfig = $this->config('database', []);
            $this->db = new Database($dbConfig);
            Model::setDatabase($this->db);
            return $this->db;
        });

        $this->container->singleton(View::class, function () {
            $viewsPath = $this->path('resources/views');
            $this->view = new View($viewsPath);
            return $this->view;
        });

        $this->container->singleton(Htmx::class, function () {
            $this->htmx = new Htmx($this->request);
            return $this->htmx;
        });

        $this->container->singleton(Router::class, function () {
            $this->router = new Router($this->container);
            return $this->router;
        });

        $this->container->singleton(ErrorHandler::class, function () {
            $debug = $this->isDebug();
            $this->errorHandler = new ErrorHandler($debug, $this->view ?? null);
            return $this->errorHandler;
        });

        $this->container->singleton(FileCache::class, function () {
            $this->cache = new FileCache();
            return $this->cache;
        });

        $this->container->singleton(Logger::class, function () {
            $this->logger = new Logger();
            return $this->logger;
        });

        $this->container->singleton(SimpleQueue::class, function () {
            $this->queue = new SimpleQueue();
            return $this->queue;
        });
    }

    private function setupDatabase(): void
    {
        $this->container->get(Database::class);
    }
}
