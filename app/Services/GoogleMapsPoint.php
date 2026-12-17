<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class GoogleMapsPoint
{
    private function parts(string $url): array
    {
        if (strlen($url) > 4096 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            throw new InvalidArgumentException('Tautan Google Maps tidak valid.');
        }
        $p = parse_url($url);
        if (!$p || ($p['scheme'] ?? '') !== 'https' || isset($p['user'], $p['pass']) || isset($p['user']) || isset($p['pass']) || isset($p['port'])) {
            throw new InvalidArgumentException('Gunakan tautan HTTPS Google Maps.');
        }
        $host = strtolower($p['host'] ?? '');
        $path = $p['path'] ?? '/';
        $short = ($host === 'maps.app.goo.gl' && preg_match('~^/[A-Za-z0-9_-]+/?$~D', $path)) || ($host === 'goo.gl' && preg_match('~^/maps/[A-Za-z0-9_-]+/?$~D', $path));
        $long = in_array($host, ['google.com','www.google.com','maps.google.com','google.co.id','www.google.co.id','maps.google.co.id'], true) && (preg_match('~^/maps(?:/|$)~', $path) || (str_starts_with($host, 'maps.google.') && $path === '/'));
        if (!$short && !$long) {
            throw new InvalidArgumentException('Gunakan tautan lokasi dari Google Maps.');
        }
        return [$p, (bool) $short];
    }

    private function point(string $a, string $b): array
    {
        if (!is_numeric($a) || !is_numeric($b) || !is_finite((float) $a) || !is_finite((float) $b) || abs((float) $a) > 90 || abs((float) $b) > 180) {
            throw new InvalidArgumentException('Koordinat lokasi tidak valid.');
        }
        return ['latitude' => number_format((float) $a, 7, '.', ''), 'longitude' => number_format((float) $b, 7, '.', '')];
    }

    public function extract(string $url): array
    {
        [$p, $short] = $this->parts($url);
        if ($short) throw new InvalidArgumentException('Tautan pendek belum diuraikan.');
        $path = rawurldecode($p['path'] ?? '');
        parse_str($p['query'] ?? '', $query);
        $n = '(-?\d+(?:\.\d+)?)';
        $pair = '~^\s*'.$n.'\s*,\s*'.$n.'\s*$~D';
        if (preg_match('~^/maps/dir(?:/|$)~', $path)) throw new InvalidArgumentException('Salin tautan satu titik lokasi, bukan rute perjalanan.');
        foreach (['query','q','destination'] as $key) {
            if (isset($query[$key]) && is_string($query[$key]) && preg_match($pair, $query[$key], $m)) return $this->point($m[1], $m[2]);
        }
        if (preg_match('~^/maps/place/'.$n.','.$n.'(?:/|$)~', $path, $m)) return $this->point($m[1], $m[2]);
        $data = $path.' '.(is_string($query['data'] ?? null) ? $query['data'] : '');
        if (preg_match_all('~!3d'.$n.'!4d'.$n.'(?=!|/|\s|$)~', $data, $matches, PREG_SET_ORDER)) {
            $points = [];
            foreach ($matches as $m) { $point = $this->point($m[1], $m[2]); $points[implode(',', $point)] = $point; }
            if (count($points) === 1) return reset($points);
        }
        throw new InvalidArgumentException('Titik lokasi tidak ditemukan. Salin tautan dari pin lokasi atau gunakan koordinat manual.');
    }

    public function resolve(string $url): array
    {
        $url = trim($url);
        for ($i = 0; $i < 4; $i++) {
            [$p, $short] = $this->parts($url);
            if (!$short) return $this->extract($url);
            if ($i === 3) break;
            try {
                $response = Http::connectTimeout(3)->timeout(5)->withOptions(['allow_redirects' => false, 'stream' => true])->get($url);
                $next = $response->header('Location');
                $status = $response->status();
                $response->toPsrResponse()->getBody()->close();
            } catch (\Throwable $e) {
                throw new InvalidArgumentException('Tautan belum dapat dibuka. Periksa koneksi internet atau gunakan koordinat manual.');
            }
            if (!in_array($status, [301,302,303,307,308], true) || !$next) break;
            if (str_starts_with($next, '/') && !str_starts_with($next, '//')) $next = 'https://'.$p['host'].$next;
            $url = $next;
        }
        throw new InvalidArgumentException('Tautan lokasi belum dapat dibaca. Gunakan tautan lengkap atau koordinat manual.');
    }
}
