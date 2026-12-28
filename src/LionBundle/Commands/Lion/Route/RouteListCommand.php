<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion\Route;

use DI\Attribute\Inject;
use GuzzleHttp\Exception\GuzzleException;
use Lion\Bundle\Kernel\ApiKernel;
use Lion\Bundle\Support\Http\Fetch;
use Lion\Command\Command;
use Lion\Helpers\Arr;
use Lion\Helpers\Str;
use Lion\Route\Interface\MiddlewareInterface;
use Lion\Route\Route;
use LogicException;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows a table with the defined web routes and their properties.
 */
class RouteListCommand extends Command
{
    /**
     * Modify and build arrays with different indexes or values.
     *
     * @var Arr $arr
     */
    private Arr $arr;

    /**
     * Modify and construct strings with different formats.
     *
     * @var Str $str
     */
    private Str $str;

    /**
     * List of defined web routes.
     *
     * @var array<string, array<string, array{
     *      filters: array<int, string>,
     *      handler: array{
     *          controller: bool|array{
     *              name: string,
     *              function: string
     *          },
     *          callback: bool
     *      }
     * }>> $routes
     */
    private array $routes = [];

    /**
     * List of defined Middleware.
     *
     * @var array<string, class-string<MiddlewareInterface>> $configMiddleware
     */
    private array $configMiddleware = [];

    /**
     * Inject the Arr helper instance.
     *
     * @param Arr $arr
     *
     * @return RouteListCommand
     */
    #[Inject]
    public function setArr(Arr $arr): RouteListCommand
    {
        $this->arr = $arr;

        return $this;
    }

    /**
     * Inject the Str helper instance.
     *
     * @param Str $str
     *
     * @return RouteListCommand
     */
    #[Inject]
    public function setStr(Str $str): RouteListCommand
    {
        $this->str = $str;

        return $this;
    }

    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this
            ->setName('route:list')
            ->setDescription('Command to view a list of available web routes')
            ->addOption('middleware', 'm', InputOption::VALUE_NONE, 'View the middleware for each route');
    }

    /**
     * Executes the current command.
     *
     * This method is not abstract because you can use this class as a concrete
     * class. In this case, instead of defining the execute() method, you set the
     * code to execute by passing a Closure to the setCode() method.
     *
     * @param InputInterface $input InputInterface is the interface implemented by
     * all input classes.
     * @param OutputInterface $output OutputInterface is the interface implemented
     * by all Output classes.
     *
     * @return int
     *
     * @throws LogicException When this abstract method is not implemented.
     * @throws GuzzleException If the request fails.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $showMiddleware = (bool) $input->getOption('middleware');

        $this->fetchRoutes();

        $cont = 0;
        $rows = [];

        foreach ($this->routes as $route => $methods) {
            foreach ($methods as $keyMethods => $method) {
                $routeUrl = $this->str->of("/{$route}")->replace('//', '/')->get();

                if ($method['handler']['callback']) {
                    $rows[] = [
                        $this->warningOutput($keyMethods),
                        $routeUrl,
                        $this->errorOutput('false'),
                        $this->errorOutput('callback'),
                    ];
                }

                if ($method['handler']['controller']) {
                    $rows[] = [
                        $this->warningOutput($keyMethods),
                        $routeUrl,
                        /** @phpstan-ignore-next-line */
                        $method['handler']['controller']['name'],
                        /** @phpstan-ignore-next-line */
                        $this->warningOutput($method['handler']['controller']['function']),
                    ];
                }

                if ($showMiddleware && $this->arr->of($method['filters'])->length() > 0) {
                    foreach ($method['filters'] as $filter) {
                        $rows[] = [
                            $this->infoOutput('MIDDLEWARE'),
                            $this->infoOutput($filter),
                            $this->configMiddleware[$filter] ?? $this->warningOutput('unmapped'),
                            $this->warningOutput('process'),
                        ];
                    }
                }

                $rows[] = new TableSeparator();
                $cont++;
            }
        }

        new Table($output)
            ->setHeaderTitle($this->successOutput('ROUTES'))
            ->setFooterTitle($this->successOutput("Showing [{$cont}] routes"))
            ->setHeaders(['HTTP METHOD', 'ROUTE', 'CLASS', 'FUNCTION'])
            ->setRows($rows)
            ->render();

        return parent::SUCCESS;
    }

    /**
     * Gets the parameters (Web Routes/Rules/Middleware) of the defined web routes.
     *
     * @return void
     *
     * @throws GuzzleException If the request fails.
     */
    private function fetchRoutes(): void
    {
        /** @var string $serverUrl */
        $serverUrl = env('SERVER_URL');

        $fetchRoutes = fetch(
            new Fetch(Route::GET, "{$serverUrl}/route-list", [
                'headers' => [
                    'Lion-Auth' => env('SERVER_HASH', ''),
                ],
            ])
        )
            ->getBody()
            ->getContents();

        $decoded = json_decode($fetchRoutes, true);

        if (is_array($decoded)) {
            if (isset($decoded['routes']) && is_array($decoded['routes'])) {
                /**
                 * @var array<string, array<string, array{
                 *      filters: array<int, string>,
                 *      handler: array{
                 *          controller: bool|array{
                 *              name: string,
                 *              function: string
                 *          },
                 *          callback: bool
                 *      }
                 * }>> $routes
                 */
                $routes = $decoded['routes'];
                $this->routes = $routes;
            } else {
                /**
                 * @var array<string, array<string, array{
                 *      filters: array<int, string>,
                 *      handler: array{
                 *          controller: bool|array{
                 *              name: string,
                 *              function: string
                 *          },
                 *          callback: bool
                 *      }
                 * }>> $decoded
                 */
                $this->routes = $decoded;
            }

            if (isset($decoded['middlewares']) && is_array($decoded['middlewares'])) {
                /** @var array<string, class-string<MiddlewareInterface>> $middlewares */
                $middlewares = $decoded['middlewares'];
                $this->configMiddleware = $middlewares;

                return;
            }
        }

        $this->configMiddleware = ApiKernel::forApi(basePath: (string) getcwd(), mutableEnv: true)
            ->resolveMiddleware();
    }
}
