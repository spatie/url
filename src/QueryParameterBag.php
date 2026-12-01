<?php

namespace Spatie\Url;

class QueryParameterBag implements \Stringable
{
    public function __construct(
        protected array $parameters = [],
    ) {
        //
    }

    public static function fromString(string $query = ''): static
    {
        if ($query === '') {
            return new static();
        }

        // parse_str() turns dots and spaces in parameter names into underscores,
        // so swap those names for placeholders and restore them afterwards.
        $names = [];
        $query = preg_replace_callback('/(?<=^|&)[^=&\[]+/', function (array $match) use (&$names) {
            $name = urldecode($match[0]);
            $bracket = strpos($name, '[');
            $suffix = $bracket === false ? '' : substr($name, $bracket);
            $name = $bracket === false ? $name : substr($name, 0, $bracket);

            if (! str_contains($name, '.') && ! str_contains($name, ' ')) {
                return $match[0];
            }

            $placeholder = 'spatie_url_'.bin2hex($name);
            $names[$placeholder] = $name;

            return $placeholder.urlencode($suffix);
        }, $query);

        $parsed = [];
        parse_str($query, $parsed);

        $parameters = [];
        foreach ($parsed as $name => $value) {
            $parameters[$names[$name] ?? $name] = $value !== '' ? $value : null;
        }

        return new static($parameters);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->has($key)) {
            return $this->parameters[$key];
        }

        return is_callable($default) ? $default() : $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->parameters);
    }

    public function set(string $key, string|array $value): self
    {
        $this->parameters[$key] = $value;

        return $this;
    }

    public function unset(string $key): self
    {
        unset($this->parameters[$key]);

        return $this;
    }

    public function unsetAll(): self
    {
        $this->parameters = [];

        return $this;
    }

    public function all(): array
    {
        return $this->parameters;
    }

    public function __toString(): string
    {
        return http_build_query($this->parameters, '', '&', PHP_QUERY_RFC3986);
    }
}
