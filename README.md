# depage-router

**A very simple url router.**

depage-router splits the url of a request into its parts, picks the handler
that is responsible and calls it. There are no route definitions and no regex —
a handler is a class, and the url parts are passed to it.

## Features

- **No route table.** A handler is registered per language, and the url parts
  are its `action` and `params`. Adding a page does not mean editing a config.
- **Language aware.** The router knows the languages of the application and
  takes the first url part as the language when it is one of them.
- **Base url aware.** The base url of the application is stripped before the
  parts are read, so the same code runs below a subdirectory.
- **A `Handler` base class.** It carries the url parts, the language and the
  base url, and it answers with the 404, 403 and 500 responses of the
  application.
- **`Url` splits a url.** The parts are available as an array and can be read
  and written individually.
- **Redirects.** `Router::redirect()` sends a redirect and ends the request.

## Requirements

- **PHP >= 5.3**
- [depage/http](https://github.com/depage/depage-http) for the responses

## Installation

```sh
composer require depage/router
```

## Usage

Register a handler and route the current request:

```php
use Depage\Router\{Router, Handler};

class PageHandler extends Handler
{
    // the method whose name matches the last url part is called
    public function page(...$args)
    {
        // $this->action   the url part that was matched
        // $this->lang     the language, when the url had one
        // $this->baseUrl  the base url of the application
        // $args           the whole url, part by part

        return new \Depage\Http\Response('hello ' . $this->action);
    }
}

$router = new Router('https://example.com/', ['en', 'de']);
$router->addHandler(new PageHandler());

$response = $router->route('https://example.com/de/42/page');
echo $response->body;
```

The last url part is the action, and everything before it is passed to the
method as arguments. Dashes in the action become underscores and a trailing
`.html` or `.php` is dropped. A url without a part calls `index()`, and a
missing method answers with `Handler::notFound()`.

### Urls

`analyzeUrl()` splits a url, `analyzeCurrentUrl()` does the same for the request:

```php
$url = $router->analyzeUrl('https://example.com/de/page/42');

echo $url->lang;              // "de"
print_r($url->getParts());    // ["page", "42"]
echo $url->getPart(0);        // "page"
echo $url->getPart(-1);       // "42" — a negative offset counts from the end
```

`setPart()` changes one part, and the url prints with it:

```php
$url->setPart(0, 'post');
echo $url;                    // "https://example.com/de/post/42/"
```

Redirect:

```php
Router::redirect('https://example.com/new-page');
```

## Development

```sh
make test       # run the PHPUnit test suite
make cs         # check the code style
make compat     # check the PHP version compatibility
make doc        # generate the API documentation
```

## License (dual)

- GPL-2.0: <https://www.gnu.org/licenses/gpl-2.0.html>
- MIT: <https://opensource.org/licenses/MIT>