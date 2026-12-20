<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

final class GoogleMapsCoordinateService
{
    private const NUMBER = '[+-]?(?:\d+(?:\.\d+)?|\.\d+)';
    private const MAP_HOSTS = [
        'google.com', 'www.google.com', 'maps.google.com',
        'google.co.id', 'www.google.co.id', 'maps.google.co.id',
        'google.com.sg', 'www.google.com.sg', 'maps.google.com.sg',
        'google.com.my', 'www.google.com.my', 'maps.google.com.my',
        'google.co.uk', 'www.google.co.uk', 'maps.google.co.uk',
        'google.com.au', 'www.google.com.au', 'maps.google.com.au',
        'google.co.jp', 'www.google.co.jp', 'maps.google.co.jp',
        'google.co.in', 'www.google.co.in', 'maps.google.co.in',
        'google.ca', 'www.google.ca', 'maps.google.ca',
        'google.de', 'www.google.de', 'maps.google.de',
        'google.fr', 'www.google.fr', 'maps.google.fr',
    ];

    public function resolve(string $input): array
    {
        $input = trim($input);
        if ($coordinates = $this->pair($input)) return $coordinates;

        // Google Maps snippets copied from mobile can include a place name before the link.
        if (preg_match('~https?://[^\s<>]+~i', $input, $match)) {
            $input = rtrim($match[0], '.,;)');
        } elseif (preg_match('~^(?:www\.|maps\.|google\.|goo\.gl|g\.co/)~i', $input)) {
            $input = 'https://'.$input;
        }

        $url = $this->validatedUrl($input);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if ($coordinates = $this->fromUrl($url)) return $coordinates;

            try {
                // Redirects are followed manually so every destination stays on a recognized Maps host.
                $client = Http::connectTimeout(5)->timeout(8)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                    ->withOptions(['allow_redirects' => false, 'stream' => true]);
                $response = $client->head($url);
                if (!$response->redirect()) {
                    $response->toPsrResponse()->getBody()->close();
                    $response = $client->get($url);
                }
            } catch (ConnectionException) {
                throw new RuntimeException('Tautan Google Maps tidak dapat dibuka. Coba lagi atau tempel tautan lengkap yang memuat koordinat.');
            }

            $location = $response->header('Location');
            $response->toPsrResponse()->getBody()->close();
            if (!$response->redirect() || !$location) break;

            $url = $this->validatedUrl((string) UriResolver::resolve(new Uri($url), new Uri($location)));
        }

        throw new InvalidArgumentException('Koordinat tidak ditemukan pada tautan ini. Buka pin lokasi di Google Maps, salin tautan lengkap yang memuat koordinat atau salin angka latitude dan longitude.');
    }

    private function validatedUrl(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '/';
        $scheme = strtolower($parts['scheme'] ?? '');

        $isMap = in_array($host, self::MAP_HOSTS, true)
            && (str_starts_with($host, 'maps.') || $path === '/maps' || str_starts_with($path, '/maps/'));
        $isShortLink = ($host === 'maps.app.goo.gl' && $path !== '/')
            || ($host === 'goo.gl' && str_starts_with($path, '/maps/'))
            || ($host === 'g.co' && (str_starts_with($path, '/kgs/') || str_starts_with($path, '/maps/')));

        if (!$parts || !in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['port']) || (!$isMap && !$isShortLink)) {
            throw new InvalidArgumentException('Masukkan tautan Google Maps yang valid atau koordinat latitude dan longitude.');
        }

        return $scheme === 'http' ? 'https://'.substr($url, 7) : $url;
    }

    private function fromUrl(string $url): ?array
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $path = rawurldecode($parts['path'] ?? '');
        $decoded = rawurldecode($url);

        foreach (['destination', 'daddr', 'query', 'q'] as $key) {
            if (isset($query[$key]) && is_string($query[$key]) && ($coordinates = $this->pair($query[$key]))) return $coordinates;
        }

        // Directions links can put the destination in the final path segment.
        $isDirections = str_starts_with($path, '/maps/dir/');
        $segments = explode('/', $path);
        if ($isDirections) {
            $segments = array_values(array_filter(array_slice($segments, 3), fn ($segment) => $segment !== '' && !str_starts_with($segment, '@') && !str_starts_with($segment, 'data=')));
            if ($segments && ($coordinates = $this->pair(end($segments)))) return $coordinates;
        } else {
            foreach (array_reverse($segments) as $segment) {
                if ($coordinates = $this->pair($segment)) return $coordinates;
            }
        }

        $number = self::NUMBER;
        // A place marker has its own coordinates, which can differ from the camera center after @.
        if (preg_match_all("~!3d($number)!4d($number)~", $decoded, $matches, PREG_SET_ORDER)) {
            foreach (array_reverse($matches) as $match) {
                if ($coordinates = $this->coordinates($match[1], $match[2])) return $coordinates;
            }
        }

        // Embedded Maps links store longitude first and latitude second.
        if (preg_match_all("~!2d($number)!3d($number)~", $decoded, $matches, PREG_SET_ORDER)) {
            foreach (array_reverse($matches) as $match) {
                if ($coordinates = $this->coordinates($match[2], $match[1])) return $coordinates;
            }
        }

        foreach ([['lat','lng'], ['latitude','longitude']] as [$latKey,$lngKey]) {
            if (isset($query[$latKey], $query[$lngKey]) && is_string($query[$latKey]) && is_string($query[$lngKey])
                && ($coordinates = $this->coordinates($query[$latKey], $query[$lngKey]))) return $coordinates;
        }

        if ($isDirections || isset($query['origin']) || isset($query['saddr'])) return null;

        foreach (['ll', 'center', 'sll'] as $key) {
            if (isset($query[$key]) && is_string($query[$key]) && ($coordinates = $this->pair($query[$key]))) return $coordinates;
        }

        if (preg_match("~@($number),($number)(?:[,/?]|$)~", $decoded, $match)) {
            return $this->coordinates($match[1], $match[2]);
        }

        return null;
    }

    private function pair(string $value): ?array
    {
        $number = self::NUMBER;
        $value = trim(rawurldecode($value));
        if (!preg_match("~^(?:(?:loc|geo):\s*)?($number)\s*,\s*($number)$~i", $value, $match)) return null;
        return $this->coordinates($match[1], $match[2]);
    }

    private function coordinates(string $latitude, string $longitude): ?array
    {
        if (!is_numeric($latitude) || !is_numeric($longitude)) return null;
        $lat = (float) $latitude;
        $lng = (float) $longitude;
        if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) return null;
        return ['latitude' => round($lat, 7), 'longitude' => round($lng, 7)];
    }
}
