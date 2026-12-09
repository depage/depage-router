<?php

use PHPUnit\Framework\TestCase;

/**
 * Tests for the router class.
 **/
class RouterTest extends TestCase
{
    // {{{ handlerFactory()
    /**
     * builds a router with a handler whose actions return the given values
     *
     * the handler uses __call to answer every action, so is_callable() is
     * true for all of them and the router calls them
     *
     * @param array $actions action name => return value
     * @return \Depage\Router\Router
     **/
    protected function handlerFactory(array $actions)
    {
        $handler = new class extends \Depage\Router\Handler {
            // {{{ actions
            public $actions = [];
            // }}}
            // {{{ __call()
            public function __call($name, $args)
            {
                return $this->actions[$name] ?? null;
            }
            // }}}
        };

        $handler->actions = $actions;

        $router = new \Depage\Router\Router("https://example.com/", []);
        $router->addHandler($handler);

        return $router;
    }
    // }}}
    // {{{ testRouteWithNullResponse()
    public function testRouteWithNullResponse()
    {
        $router = $this->handlerFactory(["index" => null]);

        $this->assertNull($router->route("https://example.com/"));
    }
    // }}}
    // {{{ testRouteWithNonObjectResponse()
    public function testRouteWithNonObjectResponse()
    {
        $router = $this->handlerFactory([
            "array" => ["a", "b"],
            "number" => 42,
            "string" => "a string",
        ]);

        $this->assertSame(["a", "b"], $router->route("https://example.com/array"));
        $this->assertSame(42, $router->route("https://example.com/number"));
        $this->assertSame("a string", $router->route("https://example.com/string"));
    }
    // }}}
    // {{{ testRouteWithMagicResponse()
    public function testRouteWithMagicResponse()
    {
        $response = new class {
            // {{{ sent
            public $sent = false;
            // }}}
            // {{{ __call()
            public function __call($name, $args)
            {
                if ($name == "sendHeaders") {
                    $this->sent = true;
                }
            }
            // }}}
        };

        $router = $this->handlerFactory(["index" => $response]);

        $this->assertSame($response, $router->route("https://example.com/"));
        $this->assertTrue($response->sent);
    }
    // }}}
    // {{{ testRouteWithNotFound()
    public function testRouteWithNotFound()
    {
        // the handler only answers index, so every other action falls back
        // to Handler::notFound()
        $handler = new class extends \Depage\Router\Handler {
            // {{{ index()
            public function index()
            {
                return new \Depage\Http\Response("index");
            }
            // }}}
        };

        $router = new \Depage\Router\Router("https://example.com/", []);
        $router->addHandler($handler);

        $response = $router->route("https://example.com/unknownaction");

        $this->assertInstanceOf(\Depage\Http\Response::class, $response);
        $this->assertSame("404", $response->getStatus()->code);
    }
    // }}}
    // {{{ testRouteWithResponse()
    public function testRouteWithResponse()
    {
        $response = new \Depage\Http\Response("hello", ["HTTP/1.1 200 OK"]);

        $router = $this->handlerFactory(["index" => $response]);

        $this->assertSame($response, $router->route("https://example.com/"));
        $this->assertSame("hello", (string) $response);
    }
    // }}}
}

// vim:set ft=php sw=4 sts=4 fdm=marker et :
