<?php
/**
 * A Big Wrapper for Slim to make Apps "our" way
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

namespace OpenTHC;

class App
{
	static function factory() : \Slim\App
	{
		$dic = new \DI\Container();
		\Slim\Factory\AppFactory::setContainer($dic);
		\Slim\Factory\AppFactory::setResponseFactory(new \OpenTHC\HTTP\Response\Factory());
		$app = \Slim\Factory\AppFactory::create();

		// Add Error Handler
		$errorMiddleware = $app->addErrorMiddleware(
			displayErrorDetails: true,
			logErrors: true,
			logErrorDetails: true
		);
		$errorMiddleware->setDefaultErrorHandler(function (
			\Psr\Http\Message\ServerRequestInterface $request,
			\Throwable $exception,
			bool $displayErrorDetails
		) use ($app) {
			$response = $app->getResponseFactory()->createResponse(500);
			$response->getBody()->write($exception->getMessage());
			// if ($displayErrorDetails) {
				$response->getBody()->write("\n----\n");
				$response->getBody()->write($exception->getTraceAsString());
				// $p = $exception->getPrevious();
			// }
			return $response->withHeader('content-type', 'text/plain');
		});

		$errorMiddleware->setErrorHandler(\Slim\Exception\HttpNotFoundException::class, function() {

			$type_want = $_SERVER['HTTP_ACCEPT'] ?? '';
			$type_want = strtok($type_want, ',');
			$type_want = strtok($type_want, ';');

			$res_code = 404;
			$res_data = [
				'code' => $res_code,
				'data' => null,
				'meta' => [
					'note' => 'Not Found',
				]
			];

			switch ($type_want) {
				case 'application/json':
					_exit_json($res_data, $res_code);
					break;
				case 'text/html':
					$res_html = sprintf('<h1>%s [ERR-%03d]</h1>', $res_data['meta']['note'], $res_code);
					_exit_html_warn($res_html, $res_code);
					break;
				default:
					_exit_text($res_data['meta']['note'], $res_code);

			}

		});

		return $app;
	}
}
