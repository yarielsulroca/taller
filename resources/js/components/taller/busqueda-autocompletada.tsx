import { LoaderCircle, Search, X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { buscar } from '@/routes';
import type { ResultadoBusqueda } from '@/types';

type Props = {
    recurso: string;
    name: string;
    label: string;
    value?: number | null;
    etiquetaInicial?: string | null;
    placeholder?: string;
    tallerId?: number | null;
    onChange?: (id: number | null, resultado: ResultadoBusqueda | null) => void;
};

type RespuestaBusqueda = {
    resultados?: ResultadoBusqueda[];
};

export default function BusquedaAutocompletada({
    recurso,
    name,
    label,
    value = null,
    etiquetaInicial = null,
    placeholder = 'Tocá para elegir o buscá…',
    tallerId = null,
    onChange,
}: Props) {
    const listId = useId();
    const peticion = useRef(0);
    const [texto, setTexto] = useState(etiquetaInicial ?? '');
    const [elegido, setElegido] = useState<number | null>(value);
    const [enfocado, setEnfocado] = useState(false);
    const [abierto, setAbierto] = useState(false);
    const [activo, setActivo] = useState(0);
    const [buscando, setBuscando] = useState(false);
    const [resultados, setResultados] = useState<ResultadoBusqueda[]>([]);

    useEffect(() => {
        if (!enfocado || elegido !== null) {
            return;
        }

        if (recurso === 'ordenes' && !tallerId) {
            setResultados([]);
            setAbierto(false);

            return;
        }

        const consulta = texto.trim();
        const id = ++peticion.current;
        const temporizador = window.setTimeout(() => {
            setBuscando(true);

            const url = buscar.url(recurso, {
                query: {
                    q: consulta,
                    ...(tallerId ? { taller: tallerId } : {}),
                },
            });

            void fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            })
                .then(async (respuesta) => {
                    if (!respuesta.ok) {
                        throw new Error('Búsqueda fallida');
                    }

                    return (await respuesta.json()) as RespuestaBusqueda;
                })
                .then((datos) => {
                    if (id !== peticion.current) {
                        return;
                    }

                    setResultados(datos.resultados ?? []);
                    setAbierto(true);
                    setActivo(0);
                })
                .catch(() => {
                    if (id !== peticion.current) {
                        return;
                    }

                    setResultados([]);
                    setAbierto(true);
                })
                .finally(() => {
                    if (id === peticion.current) {
                        setBuscando(false);
                    }
                });
        }, consulta === '' ? 0 : 220);

        return () => {
            window.clearTimeout(temporizador);
        };
    }, [texto, enfocado, elegido, recurso, tallerId]);

    function elegir(resultado: ResultadoBusqueda): void {
        setElegido(resultado.id);
        setTexto(resultado.etiqueta);
        setAbierto(false);
        setEnfocado(false);
        onChange?.(resultado.id, resultado);
    }

    function limpiar(): void {
        setElegido(null);
        setTexto('');
        setResultados([]);
        setAbierto(false);
        onChange?.(null, null);
    }

    function onKeyDown(evento: React.KeyboardEvent<HTMLInputElement>): void {
        if (!abierto || resultados.length === 0) {
            return;
        }

        if (evento.key === 'ArrowDown') {
            evento.preventDefault();
            setActivo((actual) => (actual + 1) % resultados.length);
        }

        if (evento.key === 'ArrowUp') {
            evento.preventDefault();
            setActivo(
                (actual) =>
                    (actual - 1 + resultados.length) % resultados.length,
            );
        }

        if (evento.key === 'Enter') {
            evento.preventDefault();
            const resultado = resultados[activo];

            if (resultado) {
                elegir(resultado);
            }
        }

        if (evento.key === 'Escape') {
            setAbierto(false);
        }
    }

    return (
        <div className="relative space-y-2">
            <Label htmlFor={name} className="text-sm font-medium">
                {label}
            </Label>
            <input type="hidden" name={name} value={elegido ?? ''} />
            <div className="relative">
                <Search
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden
                />
                <Input
                    id={name}
                    value={texto}
                    placeholder={placeholder}
                    autoComplete="off"
                    inputMode="search"
                    role="combobox"
                    aria-expanded={abierto}
                    aria-controls={listId}
                    aria-autocomplete="list"
                    className="h-12 touch-manipulation pr-10 pl-10 text-base"
                    onFocus={() => setEnfocado(true)}
                    onClick={() => setEnfocado(true)}
                    onPointerDown={() => setEnfocado(true)}
                    onChange={(evento) => {
                        setTexto(evento.target.value);
                        setEnfocado(true);

                        if (elegido !== null) {
                            setElegido(null);
                            onChange?.(null, null);
                        }
                    }}
                    onKeyDown={onKeyDown}
                    onBlur={() => {
                        window.setTimeout(() => {
                            setAbierto(false);
                            setEnfocado(false);
                        }, 180);
                    }}
                />
                {elegido !== null ? (
                    <button
                        type="button"
                        className="absolute top-1/2 right-2 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground hover:bg-muted"
                        onClick={limpiar}
                        aria-label="Quitar selección"
                    >
                        <X className="size-4" />
                    </button>
                ) : null}
            </div>
            {buscando ? (
                <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <LoaderCircle className="size-3.5 animate-spin" />
                    Buscando…
                </p>
            ) : (
                <p className="text-xs text-muted-foreground">
                    Tocá el campo y elegí de la lista. Podés filtrar escribiendo.
                </p>
            )}
            {abierto && (
                <ul
                    id={listId}
                    role="listbox"
                    className="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-border bg-card shadow-lg"
                >
                    {resultados.length === 0 ? (
                        <li className="px-3 py-3 text-sm text-muted-foreground">
                            No hay coincidencias
                        </li>
                    ) : (
                        resultados.map((resultado, indice) => (
                            <li
                                key={resultado.id}
                                role="option"
                                aria-selected={indice === activo}
                            >
                                <button
                                    type="button"
                                    className={`flex min-h-12 w-full flex-col items-start px-3 py-2.5 text-left touch-manipulation ${
                                        indice === activo
                                            ? 'bg-blue-50 dark:bg-primary/15'
                                            : 'hover:bg-muted/60 active:bg-muted'
                                    }`}
                                    onMouseDown={(evento) =>
                                        evento.preventDefault()
                                    }
                                    onClick={() => elegir(resultado)}
                                >
                                    <span className="text-sm font-medium text-foreground">
                                        {resultado.etiqueta}
                                    </span>
                                    {resultado.detalle ? (
                                        <span className="text-xs text-muted-foreground">
                                            {resultado.detalle}
                                        </span>
                                    ) : null}
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            )}
        </div>
    );
}
