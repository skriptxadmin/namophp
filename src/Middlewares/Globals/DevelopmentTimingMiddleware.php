<?php

namespace App\Middlewares\Globals;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Stream;

class DevelopmentTimingMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {

        // Only run in development
        if (($_ENV['APP_ENV'] ?? '') == 'production') {
            return $handler->handle($request);
        }

        // Start timer
        $start = hrtime(true);

        // Process request
        $response = $handler->handle($request);

        // Calculate execution time in milliseconds
        $timeTaken = round((hrtime(true) - $start) / 1e6, 2);

        try {

            // Get response content type
            $contentType = $response->getHeaderLine('Content-Type');

            // Only modify JSON and HTML responses
            $isJson = str_contains($contentType, 'application/json')
                || str_contains($contentType, '+json');

            $isHtml = str_contains($contentType, 'text/html');

            if (!$isJson && !$isHtml) {
                return $response;
            }

            $body = $response->getBody();

            // Check whether body can be read
            if (!$body->isSeekable()) {
                return $response;
            }

            $body->rewind();
            $content = $body->getContents();

            // JSON response
            if ($isJson) {

                $decoded = json_decode($content);

                // Only modify JSON objects
                if (is_object($decoded)) {

                    $decoded->timetaken = $timeTaken.' ms';

                    $content = json_encode(
                        $decoded,
                        JSON_UNESCAPED_UNICODE |
                        JSON_UNESCAPED_SLASHES
                    );

                    if ($content === false) {
                        return $response;
                    }
                }
            }

            // HTML response
            if ($isHtml) {

                $footer = sprintf(
                    '<div style="
                        position:fixed;
                        bottom:0;
                        right:0;
                        z-index:999999;
                        padding:5px 10px;
                        background:#222;
                        color:#0f0;
                        font:12px monospace;
                        opacity:.85;
                        border-radius:4px 0 0 0;
                    ">PHP: %s ms</div>',
                    $timeTaken
                );

                if (stripos($content, '</body>') !== false) {

                    $content = str_ireplace(
                        '</body>',
                        $footer . '</body>',
                        $content
                    );

                } else {

                    $content .= $footer;
                }
            }

            // Create a fresh response stream
            $stream = fopen('php://temp', 'r+');

            if ($stream === false) {
                return $response;
            }

            fwrite($stream, $content);
            rewind($stream);

            // Replace response body
            return $response
                ->withBody(new Stream($stream))
                ->withoutHeader('Content-Length');

        } catch (\Throwable $e) {

            // Never let debugging middleware break the application
            error_log(
                'DevelopmentTimingMiddleware: ' . $e->getMessage()
            );

            return $response;
        }
    }
}
