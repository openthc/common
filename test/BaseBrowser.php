<?php
/**
 * https://gist.github.com/aczietlow/7c4834f79a7afd920d8f
 * https://github.com/seleniumhq/selenium-google-code-issue-archive/issues/2766
 * https://php-webdriver.github.io/php-webdriver/1.4.0/Facebook/WebDriver/Remote/RemoteWebDriver.html
 */

namespace OpenTHC\Test;

use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;

class BaseBrowser extends Base {

	public static $cfg = [];

	protected static $stat = 'PASSED';
	protected static $stat_int = 0;
	protected static $stat_msg = '';

	protected static $wd;

	/**
	 *
	 */
	public static function setUpBeforeClass() : void
	{
		parent::setUpBeforeClass();

		// Pick URL
		$url = '';
		if (empty($_ENV['OPENTHC_TEST_WEBDRIVER_URL'])) {
			self::$wd = null;
			return;
		}
		$url = $_ENV['OPENTHC_TEST_WEBDRIVER_URL']; // v1

		if (empty($_ENV['OPENTHC_TEST_WEBDRIVER_BROWSER'])) {
			// return;
		}

		$b = $_ENV['OPENTHC_TEST_WEBDRIVER_BROWSER'];
		$ob_combo_pick = preg_split('/\s+\|\s+/', $b);

		// Base Options
		$cfg = array(
			// OS on BrowserStack
			'os' => 'linux', //  $ob_combo_pick[0] ?? 'linux', // 'Windows',
			// 'os_version' => $ob_combo_pick[1],
			// 'platformName' => $ob_combo_pick[0],
			// Both call it this
			// 'browser' => $ob_combo_pick[2], // v0
			'browserName' => 'chrome', // $ob_combo_pick[2], // v1
			'browserVersion' => 'latest', //  $ob_combo_pick[3],  // v1
			// 'project' => '', // Valid, Preferred if both present
			// 'projectName' => '', // Valid
			// 'build' => '',
			// 'buildName' => '',
			// 'sessionName' => sprintf('B2B %d', getmypid()),
			// 'idleTimeout' => 16,
			// Selenium Grid Specific Options
			// 'se:name' => 'Something',
			// 'se:recordVideo' => true,
			// 'se:screenResolution' => '1920x1080',
			// 'se:timeZone' => 'America/New_York',
			// 'se:applicationName' => 'Custom App Name',
			// 'se:*' => 'Custom Field Could Be Here',
			// 'bstack:options' => [],
			// 'browserstack.console' => 'verbose', // @deprecated
			// 'browserstack.debug' => true,  // @deprecated
			// 'LT:Options' => [],
			// 'sauce:options' => [],
			'goog:chromeOptions' => [ 'args' => [
				'--window-size=1920,1080',
			]],
			// 'moz:firefoxOptions' => [ 'args' => [] ]
			// 'ms:edgeOptions' => [ 'args' => [] ],
		);

		$chk = getenv('OPENTHC_TEST_WEBDRIVER_URL');
		if (preg_match('/browserstack/', $chk)) {
			$cfg['bstack:options'] = [
				'os' => 'linux',
				'osVersion' => 'latest',
				// 'projectName' => '',
				// 'buildName' => '',
				// 'sessionName' => '',
			];
		} elseif (preg_match('/lambdatest/', $chk)) {
			$cfg['platformName'] = 'linux';
			$cfg['LT:options'] = [
				// 'username'    => getenv('LT_USERNAME'),
				// 'accessKey'   => getenv('LT_ACCESS_KEY'),
				// 'project'     => 'My PHP Test Suite',
				// 'build'       => 'Build ' . date('Y-m-d'),
				// 'name'        => 'Automated Test',
				'w3c' => true,
				// 'visual'      => true, // Optional: step-by-step screenshots
				// 'video'       => true, // Optional: video recording
				// 'tunnel'      => false, // Set true if using LambdaTest Tunnel for localho
			];
		} else {
			$cfg['goog:chromeOptions']['args'] = [
				// '--headless=new',
				// Use /tmp not /dev/shm, I think this is needed for Selenium to not run out of RAM and die with exit code 137
				'--disable-dev-shm-usage',
				'--disable-gpu',
				'--disable-notifications',
				'--enable-logging', // Enable Chrome browser-level debug logging (saved in Chrome's user data dir)
				'--no-sandbox',
				// '--v=1',  // Verbosity
				'--window-size=1920,1080',
			];
		}

		$cfg = array_merge($cfg, self::$cfg);

		self::$wd = RemoteWebDriver::create($url, $cfg);

		// Selenium Only?
		// self::$wd->manage()->window()->maximize();

	}

	/**
	 *
	 *
	 */
	function tearDown() : void
	{
		$status = $this->status();
		$isFailed = $status->isFailure() || $status->isError();

		self::$stat = ($isFailed ? 'FAILED' : 'PASSED');

		self::$stat_int = $isFailed ? 1 : 0; // Or whatever int mapping OpenTHC previously expected
		self::$stat_msg = $status->message();

	}

	public static function tearDownAfterClass() : void
	{
		if ( ! empty(self::$wd)) {

			$sid = self::$wd->getSessionId();
			$sim = sprintf('int=%d; msg=%s', self::$stat_int, self::$stat_msg);

			echo "\nDONE SESSION ID: {$sid}; stat:{$sim}\n";

			$chk = getenv('OPENTHC_TEST_WEBDRIVER_URL');
			if (preg_match('/browserstack/', $chk)) {
				self::tearDownAfterClass_BrowserStack();
			} elseif (preg_match('/lambdatest/', $chk)) {
				self::tearDownAfterClass_LambdaTest();
			}

			// file_put_contents(sprintf('%s/webroot/test-output/last-screenshot.png', APP_ROOT), self::$wd->takeScreenshot());

			// Let Screen-Capture get a few frames of last state
			sleep(4);

			self::$wd->quit();

		}

	}

	public static function tearDownAfterClass_LambdaTest() : void
	{
		// switch (self::$stat) {
		// case 'FAILED':
		// 	self::$wd->executeScript("lambda-status=failed");
		// 	break;
		// case 'PASSED':
		// 	self::$wd->executeScript("lambda-status=passed");
		// 	break;
		// default:
		// 	self::$wd->executeScript("lambda-status=unknown");
		// 	break;
		// }
		// // "passed","failed","skipped", "ignored", "unknown", "error"

		$sid = self::$wd->getSessionId();
		$url = getenv('OPENTHC_TEST_WEBDRIVER_URL');
		$url = parse_url($url);
		$cfg = [];
		$cfg['username'] = $url['user'];
		$cfg['password'] = $url['pass'];

		$arg = [
			// 'name' => ''
			'status_ind' => (self::$stat == 'PASSED' ? 'passed' : 'failed'),
			'reason' => self::$stat_msg,
			// 'custom_data' => [ 'more' => 'data' ],
			// 'tags' => [ 'tag1', 'tagN' ]
		];

		$url = sprintf('https://api.lambdatest.com/automation/api/v1/sessions/%s', $sid);
		$req = __curl_init($url);
		curl_setopt($req, CURLOPT_USERPWD, sprintf('%s:%s', $cfg['username'], $cfg['password']));
		curl_setopt($req, CURLOPT_CUSTOMREQUEST, 'PATCH');
		curl_setopt($req, CURLOPT_POSTFIELDS, json_encode($arg));
		curl_setopt($req, CURLOPT_HTTPHEADER, [
			'accept: application/json',
			'content-type: application/json'
		]);
		$res = curl_exec($req);
		$inf = curl_getinfo($req);
		$res = json_decode($res, true);
		// var_dump($res);

		$url = sprintf('https://api.lambdatest.com/automation/api/v1/sessions/%s', $sid);
		$req = __curl_init($url);
		curl_setopt($req, CURLOPT_USERPWD, sprintf('%s:%s', $cfg['username'], $cfg['password']));
		$res = curl_exec($req);
		$inf = curl_getinfo($req);
		$res = json_decode($res);
		// var_dump($res);
		if ( ! empty($res->data->video_url)) {

		}
	}

	/**
	 *
	 */
	public static function tearDownAfterClass_BrowserStack() : void
	{
		$sid = self::$wd->getSessionId();
		$url = getenv('OPENTHC_TEST_WEBDRIVER_URL');
		$url = parse_url($url);
		$cfg = [];
		$cfg['username'] = $url['user'];
		$cfg['password'] = $url['pass'];

		$url = sprintf('https://api.browserstack.com/automate/sessions/%s.json', $sid);
		$req = __curl_init($url);
		curl_setopt($req, CURLOPT_USERPWD, sprintf('%s:%s', $cfg['username'], $cfg['password']));
		curl_setopt($req, CURLOPT_CUSTOMREQUEST, 'PUT');
		curl_setopt($req, CURLOPT_POSTFIELDS, json_encode([
			'status' => (self::$stat == 'PASSED' ? 'passed' : 'failed'), // 'completed' is another option?
			'reason' => self::$stat_msg
		]));
		curl_setopt($req, CURLOPT_HTTPHEADER, [
			'content-type: application/json'
		]);
		$res = curl_exec($req);
		$res = json_decode($res, true);
		var_dump($res);

		// Get session details
		// https://www.browserstack.com/docs/automate/api-reference/selenium/session#get-session-logs
		$url = sprintf('https://api.browserstack.com/automate/sessions/%s.json', $sid);
		$req = __curl_init($url);
		curl_setopt($req, CURLOPT_USERPWD, sprintf('%s:%s', $cfg['username'], $cfg['password']));
		curl_setopt($req, CURLOPT_HTTPHEADER, [
			'content-type: application/json'
		]);
		$res = curl_exec($req);
		print_r($res);
		$res = json_decode($res, true);

		$video_url = $res['automation_session']['video_url'];
		$req = __curl_init($video_url);
		curl_setopt($req, CURLOPT_USERPWD, sprintf('%s:%s', $cfg['username'], $cfg['password']));
		$buf = curl_exec($req);
		$inf = curl_getinfo($req);

		$fname = sprintf('browserstack_%s_%s.mp4', APP_BUILD, $sid);
		$fname = sprintf('%s/webroot/test-output/%s', APP_ROOT, $fname);
		// The video may not be available at this point
		if (404 == $inf['http_code']) {
			$buf = json_encode($res); // Promote the session details
			$fname = $fname . '.json';
		}
		file_put_contents($fname, $buf);

	}

	/**
	 * Load a Page
	 */
	public function getPage($u)
	{
		self::$wd->get($u);
		// Check for PHP Errors, get text, or source or HTML and clean-up or something, then Assert? Make a evalPHPErrors common routine?
		//$html = self::$wd->getPageSource();
		//$this->assertDoesNotMatchRegularExpression('/parse error/im', $html );
		//$this->assertDoesNotMatchRegularExpression('/syntax error/im', $html );
		//$this->assertDoesNotMatchRegularExpression('/error:.+in.+on line \d+/im', $html );
		//$this->assertDoesNotMatchRegularExpression('/notice:.+in.+on line \d+/im', $html );
		//$this->assertDoesNotMatchRegularExpression('/warning:.+in.+on line \d+/im', $html );
		//return $html;
	}

	/**
	 * Wrap WebDriver::getPageSource
	 */
	public function getPageSource()
	{
		return self::$wd->getPageSource();
	}

	/**
	 * Wrap WebDriver
	 */
	public function getPageTitle()
	{
		return self::$wd->getTitle();
	}

	/**
	 * Get an Element by Selector, does magic string promotion
	 */
	public function findElement($find)
	{
		if (is_object($find)) {
			// OK
		} elseif (is_string($find)) {
			if (preg_match('/^([\#\.])(.+)$/', $find, $m)) {
				switch ($m[1]) {
				case '#':
					$find = WebDriverBy::id($m[2]);
					break;
				case '.':
					$find = WebDriverBy::className($m[2]);
					break;
				}
			} elseif (preg_match('/^\/\/.+$/', $find)) {
				$find = WebDriverBy::xpath($find);
			} else {
				$find = WebDriverBy::cssSelector($find);
			}
		}

		$e = self::$wd->findElement($find);

		// Scroll
		$pt = $e->getLocation();
		self::$wd->executeScript('arguments[0].scrollIntoView({ behavior: "instant", block: "center", inline: "center" })', [ $e ]);

		return $e;
	}

	/**
		Wrap WebDriver
	*/
	public function findElements($find)
	{
		return self::$wd->findElements($find);
	}

	/**
		Send the String, Slowly
		@param $e Element
		@param $s String to SEnd
	*/
	public function sendKeysSlow($e, $s)
	{
		$c_list = str_split($s);
		foreach ($c_list as $c) {
			$e->sendKeys($c);
		}
	}

	/**
	 * @after
	 */
	// public function afterTestTakeScreenshot()
	// {
	// 	$this->takeScreenshot($filename);
	// }

	// public function takeScreenshot($filename = null)
	// {
	// 	if (empty($filename)) {
	// 		$class_name = get_class($this);
	// 		$test_name = $this->getName();
	// 		if (empty($class_name)) {
	// 			$class_name = 'UnknownClass';
	// 		}
	// 		if (empty($test_name)) {
	// 			$test_name = 'TestClass_' . uniqid();
	// 		}
	// 		$filename = sprintf("%s::%s", $class_name, $test_name);
	// 	}
	// 	$when = date('Y-z');

	// 	$path = sprintf("%s/%s", APP_ROOT, "test/var/$when/");
	// 	if (!is_dir($path)) {
	// 		mkdir($path, 0755, true);
	// 	}

	// 	$filepath = sprintf("%s/%s", $path, "$filename.png");
	// 	return self::$wd->takeScreenshot($filepath);
	// }

}
