<?php

namespace App\Domain\Ocr;

use App\Domain\Dinero;
use App\Domain\Economia\MedioPago;
use App\Domain\Fiscal\Cuit;
use App\Domain\Texto\Normalizador;

final class ParserComprobantePago
{
    /**
     * @var list<string>
     */
    private const SENALES = [
        'comprobante', 'transferencia', 'mercado pago', 'mercado', 'importe',
        'operacion', 'cbu', 'cvu', 'santander', 'galicia',
    ];

    /**
     * @var array<string, int>
     */
    private const MESES = [
        'enero' => 1,
        'febrero' => 2,
        'marzo' => 3,
        'abril' => 4,
        'mayo' => 5,
        'junio' => 6,
        'julio' => 7,
        'agosto' => 8,
        'septiembre' => 9,
        'setiembre' => 9,
        'octubre' => 10,
        '0ctubre' => 10,
        'noviembre' => 11,
        'diciembre' => 12,
    ];

    public function parsear(string $texto): LecturaComprobantePago
    {
        $plano = $this->normalizar($texto);

        if ($this->contarSenales($plano) < 2) {
            return LecturaComprobantePago::vacia();
        }

        $monto = $this->monto($plano);
        $fecha = $this->fecha($plano);
        $operacion = $this->operacion($plano);
        $medio = $this->medio($plano);
        $contraparte = $this->contraparte($texto, $plano);
        $cuit = $this->cuit($plano);
        $cbu = $this->cbuCvu($plano);
        $motivo = $this->motivo($plano);
        $origen = $this->origen($plano);

        if ($monto === null && $operacion === null && $fecha === null) {
            return LecturaComprobantePago::vacia();
        }

        return new LecturaComprobantePago(
            medio: $medio,
            monto: $monto,
            fecha: $fecha,
            contraparte: $contraparte,
            operacion: $operacion,
            cuit: $cuit,
            cbuCvu: $cbu,
            motivo: $motivo,
            origen: $origen,
            vacio: false,
        );
    }

    private function normalizar(string $texto): string
    {
        $texto = str_replace(["\x00", "\r"], ['', "\n"], $texto);
        $texto = preg_replace('/[ \t]+/', ' ', $texto) ?? $texto;

        return mb_strtolower(Normalizador::sinAcentos($texto));
    }

    private function contarSenales(string $plano): int
    {
        $cuenta = 0;

        foreach (self::SENALES as $senal) {
            if (str_contains($plano, $senal)) {
                $cuenta++;
            }
        }

        return $cuenta;
    }

    private function medio(string $plano): ?MedioPago
    {
        if (str_contains($plano, 'tarjeta')) {
            return MedioPago::Tarjeta;
        }

        // Comprobante emitido por el banco (no la app de MP).
        if (str_contains($plano, 'santander')
            || str_contains($plano, 'bsantander')
            || str_contains($plano, 'cuenta de debito')
            || str_contains($plano, 'fecha de ejecucion')) {
            return MedioPago::Transferencia;
        }

        if (str_contains($plano, 'mercado pago') || str_contains($plano, 'mercado libre')) {
            return MedioPago::MercadoPago;
        }

        if (str_contains($plano, 'transferencia')
            || str_contains($plano, 'galicia')
            || str_contains($plano, 'banco')) {
            return MedioPago::Transferencia;
        }

        return null;
    }

    private function monto(string $plano): ?Dinero
    {
        $patrones = [
            '/importe\s*\$?\s*([0-9\.]+(?:,[0-9]{1,2})?)/',
            '/\$\s*([0-9]{1,3}(?:\.[0-9]{3})+(?:,[0-9]{1,2})?)/',
            '/\$\s*([0-9]+,[0-9]{2})/',
            '/\$\s*([0-9]{1,3}(?:\.[0-9]{3})+)/',
            '/\$\s*([0-9]+)/',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $plano, $m) === 1) {
                $importe = $this->aDinero($m[1]);

                if ($importe instanceof Dinero && ! $importe->esCero()) {
                    return $importe;
                }
            }
        }

        return null;
    }

    private function fecha(string $plano): ?string
    {
        // 21/10/2026 | 21-10-2026
        if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})\b/', $plano, $m) === 1) {
            return $this->armarFecha((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // 4/noviembre/2026 | 29/0ctubre/2026
        if (preg_match('/\b(\d{1,2})[\/\-]([a-z0-9]+)[\/\-](\d{4})\b/', $plano, $m) === 1) {
            $mes = self::MESES[$m[2]] ?? null;

            if ($mes !== null) {
                return $this->armarFecha((int) $m[3], $mes, (int) $m[1]);
            }
        }

        // jueves, 5 de noviembre de 2026
        if (preg_match('/\b(\d{1,2})\s+de\s+([a-z]+)\s+de\s+(\d{4})\b/', $plano, $m) === 1) {
            $mes = self::MESES[$m[2]] ?? null;

            if ($mes !== null) {
                return $this->armarFecha((int) $m[3], $mes, (int) $m[1]);
            }
        }

        return null;
    }

    private function armarFecha(int $anio, int $mes, int $dia): ?string
    {
        if (! checkdate($mes, $dia, $anio)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }

    private function operacion(string $plano): ?string
    {
        $patrones = [
            '/n\.?\s*[*o°º]?\s*de\s*operacion(?:\s+de\s+mercado\s+pago)?\s*[:\s]*([0-9]{8,14})/u',
            '/operacion(?:\s+de\s+mercado\s+pago)?\s*[:\s]*([0-9]{8,14})/',
            '/numero\s+de\s+comprobante\s*[:\s]*([0-9]{6,14})/',
            '/codigo\s+de\s+identificacion\s*[:\s]*([0-9a-z]{8,24})/',
            '/numero\s+de\s+transaccion\s*[:\s]*([0-9]{6,14})/',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $plano, $m) === 1) {
                return strtoupper($m[1]);
            }
        }

        return null;
    }

    private function cuit(string $plano): ?string
    {
        if (preg_match_all('/\b(\d{2}[-\s]?\d{8}[-\s]?\d)\b/', $plano, $m) === 0) {
            return null;
        }

        foreach ($m[1] as $candidato) {
            $digitos = preg_replace('/\D+/', '', $candidato) ?? '';

            if (Cuit::esValido($digitos)) {
                return $digitos;
            }
        }

        return null;
    }

    private function cbuCvu(string $plano): ?string
    {
        if (preg_match('/(?:cbu|cvu)\s*:?\s*(\d{22})/', $plano, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    private function motivo(string $plano): ?string
    {
        if (preg_match('/motivo\s*:?\s*([^\n]{2,40})/', $plano, $m) === 1) {
            return trim($m[1]);
        }

        if (preg_match('/concepto\s*:?\s*([^\n]{2,40})/', $plano, $m) === 1) {
            $valor = trim($m[1]);

            if (! str_starts_with($valor, 'factura') || strlen($valor) > 7) {
                return $valor === 'factura' ? 'Factura' : $valor;
            }

            return 'Factura';
        }

        return null;
    }

    private function origen(string $plano): ?string
    {
        if (str_contains($plano, 'santander')) {
            return 'banco_santander';
        }

        if (str_contains($plano, 'galicia')) {
            return 'banco_galicia';
        }

        if (str_contains($plano, 'mercado pago') || str_contains($plano, 'mercado libre')) {
            return 'mercado_pago';
        }

        return null;
    }

    private function contraparte(string $original, string $plano): ?string
    {
        // Banco: "Nombre o razón social X" (primera aparición = quien recibe).
        if (preg_match('/nombre o raz[oó]n social\s+([^\n]{3,80})/iu', $original, $m) === 1) {
            return $this->limpiarNombre($m[1]);
        }

        // MP pago de servicio: monto + nombre empresa
        if (preg_match('/comprobante de pago/i', $original) === 1
            && preg_match('/\$\s*[0-9\.,]+\s*\n\s*([A-ZÁÉÍÓÚÑ][^\n]{2,60})/u', $original, $m) === 1) {
            $nombre = $this->limpiarNombre($m[1]);

            if ($nombre !== null && ! str_contains(mb_strtolower($nombre), 'motivo')) {
                return $nombre;
            }
        }

        // MP transferencia: destinatario suele ser el segundo bloque "Yariel Sulroca"
        if (preg_match('/quien recibe(?: la transferencia)?\s*\n?\s*(?:nombre[^\n]*\n)?\s*([^\n]{3,80})/iu', $original, $m) === 1) {
            return $this->limpiarNombre($m[1]);
        }

        if (preg_match('/\$\s*[0-9\.,]+\s*\n\s*([A-ZÁÉÍÓÚÑ][A-Za-záéíóúñ ]{3,60})\s*\n\s*Motivo/u', $original, $m) === 1) {
            return $this->limpiarNombre($m[1]);
        }

        if (str_contains($plano, 'persona que pago')
            && preg_match('/persona que pag[oó]\s*\n\s*([^\n]{3,60})/iu', $original, $m) === 1) {
            return $this->limpiarNombre($m[1]);
        }

        return null;
    }

    private function limpiarNombre(string $valor): ?string
    {
        $valor = trim(preg_replace('/\s+/', ' ', $valor) ?? $valor);
        $valor = trim($valor, " \t:-|");

        $n = Normalizador::sinAcentos(mb_strtolower($valor));
        $basura = [
            'mercado pago', 'origen y destino', 'misma titularidad', 'cvu', 'cbu',
            'cuit', 'cuil', 'motivo', 'varios',
        ];

        if ($valor === '' || mb_strlen($valor) < 3 || in_array($n, $basura, true)) {
            return null;
        }

        if (str_starts_with($n, 'cvu') || str_starts_with($n, 'cbu') || str_starts_with($n, 'cuit')) {
            return null;
        }

        return mb_substr($valor, 0, 120);
    }

    private function aDinero(string $bruto): ?Dinero
    {
        $bruto = trim(str_replace(['$', ' '], '', $bruto));

        // OCR a veces pierde la coma: 112.8397 → intentar 112.839,7 no; mejor 112839.7 inválido.
        // Si hay un solo punto y 1 dígito tras él en contexto miles: no.
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $bruto) === 1) {
            $bruto = str_replace('.', '', $bruto);
            $bruto = str_replace(',', '.', $bruto);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $bruto) === 1) {
            $bruto = str_replace(',', '.', $bruto);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $bruto) === 1) {
            // $ 93.000 o $ 1.483.470 sin centavos
            $bruto = str_replace('.', '', $bruto);
        } elseif (preg_match('/^\d+\.\d{3}\d$/', $bruto) === 1) {
            // OCR: 112.8397 ≈ 112.839,7 → reinterpretar últimos dígitos sueltos como centavos incompletos
            // Mejor: 1128397 / 100 si parece miles+centavos pegados: 112.8397 → 112839 + 7?
            // Caso real 112.839,37 → 112.8397: insertar coma antes de último dígito no alcanza.
            // Tomar 1128397 como centavos? 11283.97 wrong.
            // Preferimos: quitar puntos de miles si hay 4+ dígitos finales raros → fallar a null
            return null;
        }

        if (preg_match('/^(?<entero>\d+)(?:\.(?<fraccion>\d{1,2}))?$/', $bruto, $partes) !== 1) {
            return null;
        }

        $fraccion = str_pad($partes['fraccion'] ?? '0', 2, '0');

        return Dinero::deCentavos(((int) $partes['entero']) * 100 + (int) $fraccion);
    }
}
