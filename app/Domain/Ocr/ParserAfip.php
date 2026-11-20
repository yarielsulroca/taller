<?php

namespace App\Domain\Ocr;

use App\Domain\Dinero;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Fiscal\Cuit;
use App\Domain\Texto\Normalizador;

final class ParserAfip
{
    /**
     * @var list<string>
     */
    private const SENALES = ['cuit', 'factura', 'ticket', 'recibo', 'nota', 'importe', 'total', 'cae'];

    public function parsear(string $texto, ?string $cuitTaller = null): LecturaComprobante
    {
        $plano = $this->normalizarTexto($texto);

        if ($this->contarSenales($plano) < 3) {
            return LecturaComprobante::vacia();
        }

        $cuits = $this->cuits($plano);
        $cuitEmisor = $this->cuitEmisor($cuits, $cuitTaller);
        $tipo = $this->tipo($plano);
        $puntoYNumero = $this->puntoYNumero($plano);
        $total = $this->importeEtiquetado($plano, ['importe total']);
        $neto = $this->importeEtiquetado($plano, ['importe neto gravado', 'neto gravado', 'subtotal']);
        $iva = $this->importeEtiquetado($plano, ['iva 21', 'iva 21%', 'importe iva']);
        $noGravado = $this->importeEtiquetado($plano, ['no gravado', 'exento']);
        $percepciones = $this->sumarImportes($plano, ['percep. iva', 'percepcion iva', 'percep. iibb', 'percepcion iibb', 'percep iibb']);
        $ivas = $this->ivas($plano);

        if ($iva === null && $ivas !== []) {
            $sumaIva = 0;

            foreach ($ivas as $linea) {
                $importeIva = $this->aDinero($linea['iva']);
                $sumaIva += $importeIva instanceof Dinero ? $importeIva->centavos() : 0;
            }

            $iva = Dinero::deCentavos($sumaIva);
        }

        if ($total instanceof Dinero && $total->esCero()) {
            $total = null;
        }

        // Factura C / layout en columnas: el importe suele estar arriba del rótulo.
        if ($total === null) {
            $total = $this->importeAntesDeEtiqueta($plano, 'importe total');
        }

        if ($neto === null) {
            $neto = $this->importeAntesDeEtiqueta($plano, 'subtotal');
        }

        if ($neto === null && $total instanceof Dinero && $tipo === TipoComprobante::FacturaC) {
            $neto = $total;
            $iva ??= Dinero::deCentavos(0);
        }

        return new LecturaComprobante(
            cuitEmisor: $cuitEmisor,
            emisorRazon: $this->razonSocial($texto, $cuitEmisor),
            receptorRazon: null,
            tipo: $tipo,
            ptoVenta: $puntoYNumero['pto'],
            numero: $puntoYNumero['numero'],
            fecha: $this->fecha($plano),
            neto: $neto,
            iva: $iva,
            noGravado: $noGravado,
            percepciones: $percepciones,
            total: $total,
            cae: $this->cae($plano),
            ivas: $ivas,
            vacio: false,
        );
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = str_replace(["\x00", "\r"], ['', "\n"], $texto);
        $texto = preg_replace('/[ \t]+/', ' ', $texto) ?? $texto;

        return Normalizador::sinAcentos($texto);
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

    /**
     * @return list<string>
     */
    private function cuits(string $plano): array
    {
        preg_match_all('/\b(\d{2}[-\s]?\d{8}[-\s]?\d)\b/', $plano, $coincidencias);
        $validos = [];

        foreach ($coincidencias[1] as $candidato) {
            $digitos = preg_replace('/\D+/', '', $candidato) ?? '';

            if (Cuit::esValido($digitos) && ! in_array($digitos, $validos, true)) {
                $validos[] = $digitos;
            }
        }

        return $validos;
    }

    /**
     * @param  list<string>  $cuits
     */
    private function cuitEmisor(array $cuits, ?string $cuitTaller): ?string
    {
        if ($cuits === []) {
            return null;
        }

        $taller = $cuitTaller !== null ? (preg_replace('/\D+/', '', $cuitTaller) ?? '') : '';

        foreach ($cuits as $cuit) {
            if ($cuit !== $taller) {
                return $cuit;
            }
        }

        return $cuits[0];
    }

    private function tipo(string $plano): ?TipoComprobante
    {
        if (preg_match('/cod\.?\s*0*(\d{1,3})/', $plano, $codigo) === 1) {
            return match ((int) $codigo[1]) {
                1, 51 => TipoComprobante::FacturaA,
                6, 81 => TipoComprobante::FacturaB,
                11, 82 => TipoComprobante::FacturaC,
                3, 53 => TipoComprobante::NotaCredito,
                8 => TipoComprobante::NotaCredito,
                13 => TipoComprobante::NotaCredito,
                2, 7, 12 => TipoComprobante::NotaDebito,
                default => null,
            } ?? $this->tipoPorPalabra($plano);
        }

        return $this->tipoPorPalabra($plano);
    }

    private function tipoPorPalabra(string $plano): ?TipoComprobante
    {
        if (str_contains($plano, 'nota de credito') || str_contains($plano, 'nota credito')) {
            return TipoComprobante::NotaCredito;
        }

        if (str_contains($plano, 'nota de debito') || str_contains($plano, 'nota debito')) {
            return TipoComprobante::NotaDebito;
        }

        if (str_contains($plano, 'ticket')) {
            return TipoComprobante::Ticket;
        }

        if (str_contains($plano, 'recibo')) {
            return TipoComprobante::Recibo;
        }

        if (str_contains($plano, 'factura a') || preg_match('/\bfactura\b.*\ba\b/', $plano) === 1) {
            return TipoComprobante::FacturaA;
        }

        if (str_contains($plano, 'factura b')) {
            return TipoComprobante::FacturaB;
        }

        if (str_contains($plano, 'factura c')) {
            return TipoComprobante::FacturaC;
        }

        if (str_contains($plano, 'factura')) {
            return TipoComprobante::FacturaB;
        }

        return null;
    }

    /**
     * @return array{pto: int|null, numero: int|null}
     */
    private function puntoYNumero(string $plano): array
    {
        if (preg_match('/\b(\d{4,5})\s*[-–]\s*(\d{4,8})\b/', $plano, $partes) === 1) {
            return ['pto' => (int) $partes[1], 'numero' => (int) $partes[2]];
        }

        // AFIP: "Punto de Venta: Comp. Nro:00001 00000038"
        if (preg_match('/(?:punto de venta[:\s]*)?comp(?:robante)?\.?\s*n(?:ro|umero)?\.?\s*:?\s*(\d{1,5})\s+(\d{1,8})/', $plano, $juntos) === 1) {
            return ['pto' => (int) $juntos[1], 'numero' => (int) $juntos[2]];
        }

        $pto = null;
        $numero = null;

        if (preg_match('/punto de venta[:\s]+(\d{1,5})/', $plano, $venta) === 1) {
            $pto = (int) $venta[1];
        }

        if (preg_match('/comp(?:robante)?\.?\s*n(?:ro|umero|\.?)[:\s]+(\d{1,8})/', $plano, $comp) === 1) {
            $numero = (int) $comp[1];
        }

        return ['pto' => $pto, 'numero' => $numero];
    }

    private function fecha(string $plano): ?string
    {
        if (preg_match('/(?:fecha(?: de emision)?)[:\s]+(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})/', $plano, $partes) !== 1
            && preg_match('/\b(\d{1,2})\/(\d{1,2})\/(\d{4})\b/', $plano, $partes) !== 1) {
            return null;
        }

        $anio = (int) $partes[3];

        if ($anio < 100) {
            $anio += 2000;
        }

        $mes = (int) $partes[2];
        $dia = (int) $partes[1];

        if (! checkdate($mes, $dia, $anio)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }

    /**
     * @param  list<string>  $etiquetas
     */
    private function importeEtiquetado(string $plano, array $etiquetas): ?Dinero
    {
        foreach ($etiquetas as $etiqueta) {
            if ($etiqueta === 'otros tributos') {
                continue;
            }

            $patron = '/'.preg_quote($etiqueta, '/').'\s*%?[:\s\$]*([0-9][0-9\.\,]*)/';

            if (preg_match($patron, $plano, $partes) === 1) {
                $importe = $this->aDinero($partes[1]);

                if ($importe instanceof Dinero && ! $importe->esCero()) {
                    return $importe;
                }
            }
        }

        return null;
    }

    private function importeAntesDeEtiqueta(string $plano, string $etiqueta): ?Dinero
    {
        if (preg_match('/'.preg_quote($etiqueta, '/').'/', $plano, $m, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $antes = substr($plano, max(0, $m[0][1] - 220), min(220, $m[0][1]));

        if (preg_match_all('/\b(\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})\b/', $antes, $montos) === 0) {
            return null;
        }

        $candidatos = array_reverse($montos[1]);

        foreach ($candidatos as $bruto) {
            $importe = $this->aDinero($bruto);

            if ($importe instanceof Dinero && ! $importe->esCero()) {
                return $importe;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $etiquetas
     */
    private function sumarImportes(string $plano, array $etiquetas): ?Dinero
    {
        $total = 0;
        $hay = false;

        foreach ($etiquetas as $etiqueta) {
            $importe = $this->importeEtiquetado($plano, [$etiqueta]);

            if ($importe instanceof Dinero) {
                $total += $importe->centavos();
                $hay = true;
            }
        }

        return $hay ? Dinero::deCentavos($total) : null;
    }

    /**
     * @return list<array{alicuota: string, neto: string, iva: string}>
     */
    private function ivas(string $plano): array
    {
        $lineas = [];

        foreach (['21', '10.5', '10,5', '27'] as $alicuota) {
            $clave = str_replace(',', '.', $alicuota);
            $patron = '/iva\s*'.preg_quote($alicuota, '/').'\s*%?[:\s\$]*([0-9][0-9\.\,]*)/';

            if (preg_match($patron, $plano, $partes) === 1) {
                $iva = $this->aDinero($partes[1]);

                if ($iva instanceof Dinero && ! $iva->esCero()) {
                    $lineas[] = [
                        'alicuota' => $clave === '10.5' ? '10.5' : $clave,
                        'neto' => '0.00',
                        'iva' => $iva->formato(),
                    ];
                }
            }
        }

        return $lineas;
    }

    private function razonSocial(string $original, ?string $cuitEmisor): ?string
    {
        $plano = $this->normalizarTexto($original);

        // AFIP suele poner el nombre entre comillas al pie.
        if (preg_match('/["“”]([A-ZÁÉÍÓÚÑ][^"“”\n]{3,80})["“”]/u', $original, $comillas) === 1) {
            $candidato = $this->limpiarRazon($comillas[1]);

            if ($candidato !== null) {
                return $candidato;
            }
        }

        // Encabezado: ORIGINAL / DUPLICADO seguido del emisor.
        if (preg_match('/\b(?:ORIGINAL|DUPLICADO|TRIPLICADO)\b\s*\n\s*([A-ZÁÉÍÓÚÑ][^\n]{3,80})/u', $original, $cabecera) === 1) {
            $candidato = $this->limpiarRazon($cabecera[1]);

            if ($candidato !== null) {
                return $candidato;
            }
        }

        if (preg_match('/raz[oó]n social[:\s]+([^\n]+)/iu', $original, $partes) === 1) {
            $candidato = $this->limpiarRazon($partes[1]);

            if ($candidato !== null) {
                return $candidato;
            }
        }

        if ($cuitEmisor !== null && preg_match('/([A-ZÁÉÍÓÚÑ][A-Za-záéíóúñ0-9\.\& ]{3,80})\s+(?:cuit|c\.u\.i\.t)/iu', $original, $antes) === 1) {
            $candidato = $this->limpiarRazon($antes[1]);

            if ($candidato !== null) {
                return $candidato;
            }
        }

        if (str_contains($plano, 'factura') && preg_match('/\n([A-ZÁÉÍÓÚÑ][A-Za-záéíóúñ0-9\.\& ]{4,60})\n/u', $original, $linea) === 1) {
            return $this->limpiarRazon($linea[1]);
        }

        return null;
    }

    private function limpiarRazon(string $valor): ?string
    {
        $valor = trim(preg_replace('/\s+/', ' ', $valor) ?? $valor);
        $valor = preg_split('/\s+(domicilio|fecha|cuit|c\.u\.i\.t|iva|condicion)/iu', $valor)[0] ?? $valor;
        $valor = trim($valor, " \t:-\"“”");

        $normalizado = Normalizador::sinAcentos(mb_strtolower($valor));
        $etiquetas = [
            'razon social', 'domicilio', 'fecha de emision', 'cuit', 'factura',
            'original', 'duplicado', 'triplicado', 'electronico', 'nico',
            'responsable monotributo', 'iva responsable inscripto',
        ];

        if ($valor === '' || mb_strlen($valor) < 5 || in_array($normalizado, $etiquetas, true)) {
            return null;
        }

        return mb_substr($valor, 0, 255);
    }

    private function cae(string $plano): ?string
    {
        // AFIP pone fechas entre "CAE N°" y el número: no usar [^0-9].
        if (preg_match('/cae.{0,220}?(\d{14})/us', $plano, $partes) === 1) {
            return $partes[1];
        }

        if (preg_match('/cae.{0,80}?(\d{10,14})/us', $plano, $partes) === 1) {
            return $partes[1];
        }

        return null;
    }

    private function aDinero(string $bruto): ?Dinero
    {
        $bruto = trim(str_replace(['$', ' '], '', $bruto));

        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $bruto) === 1) {
            $bruto = str_replace('.', '', $bruto);
            $bruto = str_replace(',', '.', $bruto);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $bruto) === 1) {
            $bruto = str_replace(',', '.', $bruto);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+\.\d{1,2}$/', $bruto) === 1) {
            $bruto = str_replace(',', '', $bruto);
        }

        if (preg_match('/^(?<entero>\d+)(?:\.(?<fraccion>\d{1,2}))?$/', $bruto, $partes) !== 1) {
            return null;
        }

        $fraccion = str_pad($partes['fraccion'] ?? '0', 2, '0');

        return Dinero::deCentavos(((int) $partes['entero']) * 100 + (int) $fraccion);
    }
}
