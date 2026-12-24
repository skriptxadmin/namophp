<?php

namespace App\Middlewares\Globals;

use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use App\Models\RateLimit;

class RateLimitMiddleware implements MiddlewareInterface
{
    private int $limit = 100;
    private int $window = 60;

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {

        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';

        // Hash IP address instead of storing it directly
        $secret = $_ENV['RATE_LIMIT_SECRET'] ?? '';

        if (!$secret) {
            throw new \RuntimeException('RATE_LIMIT_SECRET is not configured.');
        }

        $ipHash = hash_hmac('sha256', $ip, $secret);

        // Separate limits for each HTTP method and endpoint
        $endpoint = strtoupper($request->getMethod()) . ':' .
            $request->getUri()->getPath();

        $now = time();

        $model = new RateLimit();

        $record = $model->get([
            'ip_hash' => $ipHash,
            'endpoint' => $endpoint
        ]);


        if (!$record) {

            $count = 1;

            $model->insert([
                'ip_hash' => $ipHash,
                'endpoint' => $endpoint,
                'request_count' => $count,
                'window_start' => $now
            ]);
        } else {

            if (($now - (int) $record->window_start) >= $this->window) {

                $count = 1;

                $model->update([
                    'request_count' => $count,
                    'window_start' => $now
                ], [
                    'id' => $record->id
                ]);
            } else {

                $count = (int) $record->request_count + 1;

                $model->update([
                    'request_count' => $count
                ], [
                    'id' => $record->id
                ]);
            }
        }

        if ($count > $this->limit) {

            $response = new \Slim\Psr7\Response();

            $response->getBody()->write(json_encode([
                'error' => 'Too Many Requests',
                'message' => 'Rate limit exceeded. Allowed 100 requests per minute.'
            ]));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Retry-After', (string) max(
                    1,
                    $this->window - ($now - (int) ($record->window_start ?? $now))
                ))
                ->withStatus(429);
        }

        return $handler->handle($request);
    }
}
