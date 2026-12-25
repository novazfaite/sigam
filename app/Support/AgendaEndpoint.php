<?php

namespace App\Support;

class AgendaEndpoint
{
    // As leituras do portal e a sincronização consultam a mesma API institucional.
    public const LIGACAO_SEGUNDOS = 8;
    public const CONSULTA_SEGUNDOS = 50;

    public static function url(mixed $base): ?string
    {
        if (!is_string($base) || str_contains($base, '\\') || !filter_var($base, FILTER_VALIDATE_URL)) {
            return null;
        }
        $partes = parse_url($base);
        if (!$partes || empty($partes['host']) || isset($partes['user']) || isset($partes['pass'])
            || isset($partes['query']) || isset($partes['fragment'])) {
            return null;
        }
        $esquema = strtolower($partes['scheme'] ?? '');
        if ($esquema === 'https') {
            return rtrim($base, '/');
        }

        $host = strtolower($partes['host']);
        $local = in_array($host, ['localhost', '[::1]'], true)
            || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && str_starts_with($host, '127.'));
        return $esquema === 'http' && $local && app()->environment(['local', 'testing'])
            ? rtrim($base, '/') : null;
    }
}
