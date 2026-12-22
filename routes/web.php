<?php

/**
 * -----------------------------------------------------------------------------
 * Web Routes
 * -----------------------------------------------------------------------------
 * Here is where you can register web routes for your application
 * -----------------------------------------------------------------------------
 **/

use Lion\Bundle\Enums\LogTypeEnum;
use Lion\Bundle\Helpers\Commands\Queue\TaskQueue;
use Lion\Bundle\Middleware\RouteListMiddleware;
use Lion\Bundle\Support\Task;
use Lion\Request\Http;
use Lion\Route\Route;
use Tests\Providers\ExampleProvider;

Route::get('/', function (): stdClass {
    /** @phpstan-ignore-next-line */
    $taskQueue = new TaskQueue([
        TaskQueue::SCHEME => env('REDIS_SCHEME'),
        TaskQueue::HOST => env('REDIS_HOST'),
        TaskQueue::PORT => env('REDIS_PORT'),
        TaskQueue::DATABASE => TaskQueue::LION_DATABASE,
        TaskQueue::PARAMETERS => [
            TaskQueue::PASSWORD => env('REDIS_PASSWORD'),
        ],
    ]);

    $taskQueue
        ->push(
            new Task(ExampleProvider::class, 'getArrExample', ['name' => 'root']),
            new Task(ExampleProvider::class, 'getResult'),
            new Task(ExampleProvider::class, 'generateError')
        );

    return info(message: '[index]');
});

Route::get('logger', function () {
    logger('test-logger', LogTypeEnum::INFO, [
        'user' => 'Sleon',
    ]);

    return success();
});

Route::prefix('api', function () {
    Route::post('test', [ExampleProvider::class, 'getResult']);
    Route::get('test', fn () => success('test-response'));
    Route::put('test/{id:i}', fn (string $id) => success('test-response: ' . $id));

    Route::middleware([RouteListMiddleware::NAME], function () {
        Route::delete('test/{id:i}', fn (string $id) => success('test-response: ' . $id));
    });
});

/*
Route::get('exception', function (): void {
    throw new Exception('ERR', Http::INTERNAL_SERVER_ERROR);
});
*/

// Route::prefix('users', function () {
//     Route::get('/', function () {
//         return null;
//     });

//     Route::post('/', function () {
//         return null;
//     });
// });

Route::get('route-list', fn () => Route::getFullRoutes(), [RouteListMiddleware::NAME]);
