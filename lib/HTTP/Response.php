<?php
/**
 * PSR7 Reponse w/Attributes
 * @todo should move to setting attributes on REQ in the Middleware
 * Set it early, then the controller runs and after that the middleware can see the modified attributes
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

namespace OpenTHC\HTTP;

class Response extends \GuzzleHttp\Psr7\Response
{
	private $_attr = [];

	function getAttribute($key)
	{
		return $this->_attr[$key];
	}

	function withAttribute($key, $val)
	{
		$obj1 = clone $this;
		$obj1->_attr[ $key ] = $val;
		return $obj1;
	}

	function withJSON($data, $code=200, $flag=null)
	{
		if (empty($flag)) {
			$flag = JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
		}

		// return parent::withJSON($data, $code, $flag);
		$data = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		$this->getBody()->write($data);

		return $this
			->withHeader('content-type', 'application/json')
			->withStatus($code);

	}

	function withRedirect($path, $code=302)
	{
		$RES = new \GuzzleHttp\Psr7\Response($code);
		return $RES->withHeader('Location', $path);
	}

}
