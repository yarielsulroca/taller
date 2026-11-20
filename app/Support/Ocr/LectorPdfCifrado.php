<?php

namespace App\Support\Ocr;

/**
 * Lee texto de PDFs AFIP cifrados con seguridad Standard (V2/R3) y contraseña vacía.
 */
final class LectorPdfCifrado
{
    private const PADDING = '28BF4E5E4E758A4164004E56FFFA01082E2E00B6D0683E802F0CA9FE6453697A';

    public function estaCifrado(string $binario): bool
    {
        return str_contains($binario, '/Encrypt');
    }

    public function extraer(string $ruta): string
    {
        $binario = @file_get_contents($ruta);

        if (! is_string($binario) || $binario === '') {
            return '';
        }

        if (! $this->estaCifrado($binario)) {
            return '';
        }

        $clave = $this->claveUsuarioVacia($binario);

        if ($clave === null) {
            return '';
        }

        $textos = [];

        if (preg_match_all('/(\d+)\s+(\d+)\s+obj\b/s', $binario, $objetos, PREG_OFFSET_CAPTURE) === 0) {
            return '';
        }

        foreach ($objetos[0] as $indice => $match) {
            $obj = (int) $objetos[1][$indice][0];
            $gen = (int) $objetos[2][$indice][0];
            $inicio = $match[1];
            $fin = strpos($binario, 'endobj', $inicio);

            if ($fin === false) {
                continue;
            }

            $cuerpo = substr($binario, $inicio, $fin - $inicio);

            if (! str_contains($cuerpo, 'stream') || ! str_contains($cuerpo, '/FlateDecode')) {
                continue;
            }

            // Las imágenes no aportan texto AFIP útil.
            if (str_contains($cuerpo, '/Subtype/Image') || str_contains($cuerpo, '/Subtype /Image')) {
                continue;
            }

            if (preg_match('/\/Length\s+(\d+)/', $cuerpo, $largo) !== 1) {
                continue;
            }

            $posStream = strpos($cuerpo, 'stream');

            if ($posStream === false) {
                continue;
            }

            $abs = $inicio + $posStream + 6;

            if (isset($binario[$abs]) && ($binario[$abs] === "\r" || $binario[$abs] === "\n")) {
                if ($binario[$abs] === "\r" && isset($binario[$abs + 1]) && $binario[$abs + 1] === "\n") {
                    $abs += 2;
                } else {
                    $abs += 1;
                }
            }

            $stream = substr($binario, $abs, (int) $largo[1]);
            $dec = $this->rc4($this->claveObjeto($clave, $obj, $gen), $stream);
            $plano = $this->inflar($dec);

            if ($plano === '' || (! str_contains($plano, 'Tj') && ! str_contains($plano, 'TJ') && ! str_contains($plano, 'BT'))) {
                continue;
            }

            $textos[] = $this->textoDeOperadores($plano);
        }

        return $this->aUtf8(trim(implode("\n", array_filter($textos))));
    }

    private function aUtf8(string $texto): string
    {
        if ($texto === '') {
            return '';
        }

        if (mb_check_encoding($texto, 'UTF-8')) {
            return $texto;
        }

        $convertido = @mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');

        return is_string($convertido) && $convertido !== '' ? $convertido : $texto;
    }

    private function claveUsuarioVacia(string $binario): ?string
    {
        if (preg_match('/\/Encrypt\s+(\d+)\s+(\d+)\s+R/', $binario, $ref) !== 1) {
            return null;
        }

        $n = (int) $ref[1];
        $g = (int) $ref[2];

        if (preg_match('/'.preg_quote((string) $n, '/').'\s+'.preg_quote((string) $g, '/').'\s+obj\b(.*?)endobj/s', $binario, $obj) !== 1) {
            return null;
        }

        $dict = $obj[1];

        if (preg_match('/\/R\s+(\d+)/', $dict, $r) !== 1 || (int) $r[1] !== 3) {
            // Solo R=3 (AFIP típico). Otros se pueden ampliar después.
            return null;
        }

        if (preg_match('/\/V\s+(\d+)/', $dict, $v) === 1 && (int) $v[1] !== 2) {
            return null;
        }

        $length = 40;

        if (preg_match('/\/Length\s+(\d+)/', $dict, $len) === 1) {
            $length = (int) $len[1];
        }

        if (preg_match('/\/P\s+(-?\d+)/', $dict, $p) !== 1) {
            return null;
        }

        $O = $this->leerStringTrasClave($dict, '/O');

        if ($O === null || strlen($O) < 32) {
            return null;
        }

        $id1 = $this->idDocumento($binario);

        if ($id1 === null) {
            return null;
        }

        $padding = hex2bin(self::PADDING);

        if ($padding === false) {
            return null;
        }

        $data = $padding.$O.pack('V', ((int) $p[1]) & 0xFFFFFFFF).$id1;
        $hash = md5($data, true);

        for ($i = 0; $i < 50; $i++) {
            $hash = md5($hash, true);
        }

        return substr($hash, 0, intdiv($length, 8));
    }

    private function idDocumento(string $binario): ?string
    {
        if (preg_match('/\/ID\s*\[\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $binario, $m) !== 1) {
            return null;
        }

        $id = @hex2bin($m[1]);

        return is_string($id) && $id !== '' ? $id : null;
    }

    private function leerStringTrasClave(string $dict, string $clave): ?string
    {
        $pos = strpos($dict, $clave);

        if ($pos === false) {
            return null;
        }

        $i = $pos + strlen($clave);

        while (isset($dict[$i]) && ctype_space($dict[$i])) {
            $i++;
        }

        if (! isset($dict[$i])) {
            return null;
        }

        if ($dict[$i] === '<') {
            if (preg_match('/^<([0-9A-Fa-f]+)>/', substr($dict, $i), $hex) !== 1) {
                return null;
            }

            $bin = @hex2bin($hex[1]);

            return is_string($bin) ? $bin : null;
        }

        if ($dict[$i] !== '(') {
            return null;
        }

        $i++;
        $out = '';
        $profundidad = 1;

        while ($i < strlen($dict) && $profundidad > 0) {
            $c = $dict[$i];

            if ($c === '\\' && isset($dict[$i + 1])) {
                $siguiente = $dict[$i + 1];

                if (preg_match('/^[0-7]{1,3}/', substr($dict, $i + 1), $oct) === 1) {
                    $out .= chr(octdec($oct[0]));
                    $i += 1 + strlen($oct[0]);

                    continue;
                }

                $out .= match ($siguiente) {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'b' => "\x08",
                    'f' => "\x0C",
                    default => $siguiente,
                };
                $i += 2;

                continue;
            }

            if ($c === '(') {
                $profundidad++;
                $out .= $c;
                $i++;

                continue;
            }

            if ($c === ')') {
                $profundidad--;

                if ($profundidad === 0) {
                    break;
                }

                $out .= $c;
                $i++;

                continue;
            }

            $out .= $c;
            $i++;
        }

        return $out;
    }

    private function claveObjeto(string $clave, int $obj, int $gen): string
    {
        $ext = $clave.substr(pack('V', $obj), 0, 3).substr(pack('V', $gen), 0, 2);

        return substr(md5($ext, true), 0, min(strlen($clave) + 5, 16));
    }

    private function rc4(string $key, string $data): string
    {
        $s = range(0, 255);
        $j = 0;
        $keyLen = strlen($key);

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $keyLen])) % 256;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
        }

        $i = 0;
        $j = 0;
        $out = '';
        $n = strlen($data);

        for ($k = 0; $k < $n; $k++) {
            $i = ($i + 1) % 256;
            $j = ($j + $s[$i]) % 256;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
            $out .= chr(ord($data[$k]) ^ $s[($s[$i] + $s[$j]) % 256]);
        }

        return $out;
    }

    private function inflar(string $stream): string
    {
        foreach ([@gzuncompress($stream), @gzinflate($stream), @gzinflate(substr($stream, 2))] as $candidato) {
            if (is_string($candidato) && $candidato !== '') {
                return $candidato;
            }
        }

        return '';
    }

    private function textoDeOperadores(string $plano): string
    {
        $partes = [];

        if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)\s*Tj/s', $plano, $ops) > 0) {
            foreach ($ops[0] as $op) {
                if (preg_match('/^\((.*)\)\s*Tj$/s', $op, $m) === 1) {
                    $valor = stripcslashes($m[1]);
                    if (trim($valor) !== '') {
                        $partes[] = $valor;
                    }
                }
            }
        }

        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $plano, $arrays) > 0) {
            foreach ($arrays[1] as $arr) {
                $linea = '';

                if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)/', $arr, $frags) > 0) {
                    foreach ($frags[0] as $frag) {
                        $linea .= stripcslashes(substr($frag, 1, -1));
                    }
                }

                if (trim($linea) !== '') {
                    $partes[] = $linea;
                }
            }
        }

        return implode("\n", $partes);
    }
}
