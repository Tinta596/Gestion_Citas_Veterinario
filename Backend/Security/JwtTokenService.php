<?php

namespace Backend\Security;

use Backend\Models\SesionNoValidaException;
use Backend\Models\Usuario;
use JsonException;

final class JwtTokenService
{
    private const EMISOR = 'clinica-veterinaria';

    public function __construct(
        private readonly string $secreto,
        private readonly int $duracionSegundos = 3600
    ) {
        if (strlen($this->secreto) < 32) {
            throw new \RuntimeException('JWT_SECRET debe tener al menos 32 caracteres.');
        }

        if ($this->duracionSegundos < 60 || $this->duracionSegundos > 86400) {
            throw new \RuntimeException('JWT_TTL_SECONDS debe estar entre 60 y 86400 segundos.');
        }
    }

    /** @return array{token: string, expira_en: int, expira_en_unix: int} */
    public function emitir(Usuario $usuario): array
    {
        $ahora = time();
        $expira = $ahora + $this->duracionSegundos;
        $cabecera = $this->codificar(['typ' => 'JWT', 'alg' => 'HS256']);
        $cuerpo = $this->codificar([
            'iss' => self::EMISOR,
            'sub' => $usuario->id,
            'iat' => $ahora,
            'exp' => $expira,
        ]);
        $datos = $cabecera . '.' . $cuerpo;
        $firma = $this->base64Url(hash_hmac('sha256', $datos, $this->secreto, true));

        return [
            'token' => $datos . '.' . $firma,
            'expira_en' => $this->duracionSegundos,
            'expira_en_unix' => $expira,
        ];
    }

    public function validarAuthorization(?string $authorization): int
    {
        if ($authorization === null || strlen($authorization) > 8192 ||
            preg_match('/^Bearer\s+([A-Za-z0-9_.-]+)$/i', trim($authorization), $coincidencias) !== 1
        ) {
            throw new SesionNoValidaException('Debes iniciar sesión con un token Bearer válido.');
        }

        $partes = explode('.', $coincidencias[1]);
        if (count($partes) !== 3) {
            throw new SesionNoValidaException('El token no es válido.');
        }

        [$cabeceraCodificada, $cuerpoCodificado, $firmaCodificada] = $partes;
        $firmaEsperada = $this->base64Url(hash_hmac(
            'sha256',
            $cabeceraCodificada . '.' . $cuerpoCodificado,
            $this->secreto,
            true
        ));

        if (!hash_equals($firmaEsperada, $firmaCodificada)) {
            throw new SesionNoValidaException('El token no es válido.');
        }

        try {
            $cabecera = json_decode($this->decodificar($cabeceraCodificada), true, 8, JSON_THROW_ON_ERROR);
            $cuerpo = json_decode($this->decodificar($cuerpoCodificado), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException | \InvalidArgumentException) {
            throw new SesionNoValidaException('El token no es válido.');
        }

        if (!is_array($cabecera) || !is_array($cuerpo)) {
            throw new SesionNoValidaException('El token no es válido.');
        }

        $ahora = time();
        $id = $cuerpo['sub'] ?? null;
        if (($cabecera['alg'] ?? null) !== 'HS256' ||
            ($cabecera['typ'] ?? null) !== 'JWT' ||
            ($cuerpo['iss'] ?? null) !== self::EMISOR ||
            !is_int($id) || $id <= 0 ||
            !isset($cuerpo['iat'], $cuerpo['exp']) ||
            !is_int($cuerpo['iat']) || !is_int($cuerpo['exp']) ||
            $cuerpo['iat'] > $ahora + 60 || $cuerpo['exp'] <= $ahora ||
            $cuerpo['exp'] <= $cuerpo['iat']
        ) {
            throw new SesionNoValidaException('El token expiró o no es válido.');
        }

        return $id;
    }

    private function codificar(array $datos): string
    {
        return $this->base64Url(json_encode($datos, JSON_THROW_ON_ERROR));
    }

    private function base64Url(string $valor): string
    {
        return rtrim(strtr(base64_encode($valor), '+/', '-_'), '=');
    }

    private function decodificar(string $valor): string
    {
        $decodificado = base64_decode(strtr($valor, '-_', '+/'), true);
        if ($decodificado === false) {
            throw new \InvalidArgumentException('Codificación base64 inválida.');
        }

        return $decodificado;
    }
}
