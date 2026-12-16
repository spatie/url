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

        // Encode every base name so real parameters cannot collide with placeholders.
        $query = preg_replace_callback('/(?<=^|&)[^=&]+/', function (array $match) {
            $name = explode("\0", urldecode($match[0]), 2)[0];
            $parts = explode('[', $name, 2);
            $name = $parts[0];

            if ($name === '') {
                return $match[0];
            }

            return 'spatie_url_'.bin2hex($name).(isset($parts[1]) ? urlencode('['.$parts[1]) : '');
        }, $query);

        $parsed = [];
        parse_str($query, $parsed);

        $parameters = [];
        foreach ($parsed as $name => $value) {
            $name = preg_replace_callback('/^spatie_url_([a-f0-9]+)/', fn (array $match) => hex2bin($match[1]), $name);
            $parameters[$name] = $value !== '' ? $value : null;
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
