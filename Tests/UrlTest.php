<?php

use PHPUnit\Framework\TestCase;

/**
 * General tests for the url class.
 **/
class UrlTest extends TestCase
{
    // {{{ testFromUrlSimplePath()
    public function testFromUrlSimplePath()
    {
        $url = \Depage\Router\Url::fromUrl("/path/to/page");

        $this->assertSame(["path", "to", "page"], $url->parts);
        $this->assertSame("/path/to/page/", $url->path);
    }
    // }}}
    // {{{ testFromUrlStripsBasePath()
    public function testFromUrlStripsBasePath()
    {
        $url = \Depage\Router\Url::fromUrl("https://example.com/cms/page", "https://example.com/cms/");

        $this->assertSame("example.com", $url->host);
        $this->assertSame("https", $url->scheme);
        $this->assertSame(["page"], $url->parts);
    }
    // }}}
    // {{{ testFromUrlDefaultPort()
    public function testFromUrlDefaultPort()
    {
        $this->assertSame(443, \Depage\Router\Url::fromUrl("/", "https://example.com")->port);
        $this->assertSame(80, \Depage\Router\Url::fromUrl("/", "http://example.com")->port);
    }
    // }}}
    // {{{ testFromUrlExplicitPort()
    public function testFromUrlExplicitPort()
    {
        $url = \Depage\Router\Url::fromUrl("/", "http://example.com:8080/");

        // @bug parse_url() returns the port as an int, the defaults are set as ints too,
        //      but the property is documented as a string
        $this->assertSame(8080, $url->port);
    }
    // }}}
    // {{{ testFromUrlAddsTrailingSlashToBasePath()
    public function testFromUrlAddsTrailingSlashToBasePath()
    {
        $url = \Depage\Router\Url::fromUrl("/cms/page", "http://example.com/cms");

        $this->assertSame("/cms/", $url->basePath);
        $this->assertSame(["page"], $url->parts);
    }
    // }}}
    // {{{ testFromUrlDetectsLanguage()
    public function testFromUrlDetectsLanguage()
    {
        $url = \Depage\Router\Url::fromUrl("/de/page", "", ["de", "en"]);

        $this->assertSame("de", $url->lang);
        $this->assertSame(["page"], $url->parts);
    }
    // }}}
    // {{{ testFromUrlRejectsUnknownLanguage()
    public function testFromUrlRejectsUnknownLanguage()
    {
        // @bug a two character segment is always spliced out of the parts, even when
        //      it is not one of the configured languages. "/fr/page" therefore
        //      resolves to "/page/" instead of keeping "fr" as a path part.
        $url = \Depage\Router\Url::fromUrl("/fr/page", "", ["de", "en"]);

        $this->assertSame("", $url->lang);
        $this->assertSame(["page"], $url->parts);
        $this->assertSame("/page/", $url->path);
    }
    // }}}
    // {{{ testFromUrlDecodesParts()
    public function testFromUrlDecodesParts()
    {
        $url = \Depage\Router\Url::fromUrl("/a%20b/c");

        $this->assertSame(["a b", "c"], $url->parts);
    }
    // }}}

    // {{{ testGetPart()
    public function testGetPart()
    {
        $url = \Depage\Router\Url::fromUrl("/a/b/c");

        $this->assertSame("a", $url->getPart(0));
        $this->assertSame("c", $url->getPart(2));
        $this->assertNull($url->getPart(9));
    }
    // {{{ testGetPartFromEnd()
    /**
     * @brief testGetPartFromEnd
     *
     * A negative offset counts from the end. Router::route() uses it as the
     * default for urlSubArgs, so without it every request was routed to
     * "index" because getPart(-1) returned null.
     *
     * @return  void
     */
    public function testGetPartFromEnd()
    {
        $url = \Depage\Router\Url::fromUrl("/a/b/c");

        $this->assertSame("c", $url->getPart(-1));
        $this->assertSame("b", $url->getPart(-2));
        $this->assertSame("a", $url->getPart(-3));
        $this->assertNull($url->getPart(-4));
    }
    // {{{ testGetPartFromEndEmpty()
    /**
     * @brief testGetPartFromEndEmpty
     *
     * An url that is only the base has one empty part, so its last part is
     * the empty string rather than null.
     *
     * @return  void
     */
    public function testGetPartFromEndEmpty()
    {
        $url = \Depage\Router\Url::fromUrl("/");

        $this->assertSame([""], $url->getParts());
        $this->assertSame("", $url->getPart(-1));
        $this->assertNull($url->getPart(-2));
    }
    // }}}
    // {{{ testGetParts()
    public function testGetParts()
    {
        $url = \Depage\Router\Url::fromUrl("/a/b/c");

        $this->assertSame(["b", "c"], $url->getParts(1));
        $this->assertSame(["a", "b"], $url->getParts(0, 2));
    }
    // }}}
    // {{{ testGetPartsShorterResult()
    public function testGetPartsShorterResult()
    {
        // a requested length beyond the available parts is padded with empty strings
        $url = \Depage\Router\Url::fromUrl("/a/b");

        $this->assertSame(["a", "b", ""], $url->getParts(0, 3));
    }
    // }}}
    // {{{ testGetPartsNonPositiveLength()
    public function testGetPartsNonPositiveLength()
    {
        $url = \Depage\Router\Url::fromUrl("/a/b");

        $this->assertSame([], $url->getParts(0, 0));
        $this->assertSame([], $url->getParts(0, -1));
    }
    // }}}
    // {{{ testSetPart()
    public function testSetPart()
    {
        $url = \Depage\Router\Url::fromUrl("/a/b/c");
        $url->setPart(1, "x");

        $this->assertSame(["a", "x", "c"], $url->parts);
        $this->assertSame("/a/x/c/", $url->path);
    }
    // }}}
    // {{{ testToString()
    public function testToString()
    {
        $url = \Depage\Router\Url::fromUrl("/de/a/b", "http://example.com/", ["de"]);

        $this->assertSame("http://example.com/de/a/b/", (string) $url);
    }
    // }}}
    // {{{ testToStringWithoutLanguage()
    public function testToStringWithoutLanguage()
    {
        // @bug __toString() concatenates baseUrl, lang and path unconditionally.
        //      When no language is detected the result contains a double slash,
        //      because the baseUrl already ends with one.
        $url = \Depage\Router\Url::fromUrl("/a/b", "http://example.com/");

        $this->assertSame("http://example.com//a/b/", (string) $url);
    }
    // }}}
    // {{{ testFromRelativeUrl()
    public function testFromRelativeUrl()
    {
        $url = \Depage\Router\Url::fromRelativeUrl("a/b", "http://example.com/");

        $this->assertSame(["a", "b"], $url->parts);
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
