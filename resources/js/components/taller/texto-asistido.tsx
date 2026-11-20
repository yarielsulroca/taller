import { useHttp } from '@inertiajs/react';
import { useEffect, useId, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    corregir,
    sugerencias as rutaSugerencias,
} from '@/actions/App/Http/Controllers/TextoController';

type Sugerencia = { termino: string; usos: number };
type Correccion = { palabra: string; sugerencias: string[] };

export default function TextoAsistido({
    name,
    label,
    defaultValue = '',
    required = false,
    id,
}: {
    name: string;
    label: string;
    defaultValue?: string;
    required?: boolean;
    id?: string;
}) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const listId = useId();
    const [valor, setValor] = useState(defaultValue);
    const [opciones, setOpciones] = useState<Sugerencia[]>([]);
    const [abierto, setAbierto] = useState(false);
    const [activo, setActivo] = useState(0);
    const [correcciones, setCorrecciones] = useState<Correccion[]>([]);
    const { get } = useHttp<Record<string, never>, { sugerencias?: Sugerencia[] }>();
    const { post, setData } = useHttp<
        { texto: string },
        { correcciones?: Correccion[] }
    >({ texto: '' });

    useEffect(() => {
        const partes = valor.trim().split(/\s+/);
        const ultima = partes[partes.length - 1] ?? '';

        if (ultima.length < 2) {
            setOpciones([]);
            setAbierto(false);

            return;
        }

        let cancelado = false;
        const temporizador = window.setTimeout(() => {
            void get(rutaSugerencias.url({ query: { q: ultima } })).then((datos) => {
                if (cancelado) {
                    return;
                }

                const lista = datos.sugerencias ?? [];
                setOpciones(lista);
                setAbierto(lista.length > 0);
                setActivo(0);
            });
        }, 250);

        return () => {
            cancelado = true;
            window.clearTimeout(temporizador);
        };
    }, [valor, get]);

    const aplicar = (termino: string) => {
        const partes = valor.split(/(\s+)/);
        if (partes.length === 0) {
            setValor(termino);

            return;
        }

        partes[partes.length - 1] = termino;
        setValor(partes.join('') + ' ');
        setAbierto(false);
    };

    const reemplazar = (palabra: string, sugerencia: string) => {
        const regex = new RegExp(`\\b${palabra}\\b`, 'i');
        setValor((actual) => actual.replace(regex, sugerencia));
        setCorrecciones((actual) =>
            actual.filter((item) => item.palabra !== palabra),
        );
    };

    return (
        <div className="grid gap-2">
            <Label htmlFor={inputId}>{label}</Label>
            <div className="relative">
                <Input
                    id={inputId}
                    name={name}
                    required={required}
                    value={valor}
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-controls={listId}
                    onChange={(evento) => setValor(evento.target.value)}
                    onBlur={() => {
                        window.setTimeout(() => setAbierto(false), 150);

                        if (valor.trim().length < 3) {
                            return;
                        }

                        setData('texto', valor);
                        void post(corregir.url()).then((datos) => {
                            setCorrecciones(datos.correcciones ?? []);
                        });
                    }}
                    onKeyDown={(evento) => {
                        if (!abierto || opciones.length === 0) {
                            return;
                        }

                        if (evento.key === 'ArrowDown') {
                            evento.preventDefault();
                            setActivo((actual) => (actual + 1) % opciones.length);
                        }

                        if (evento.key === 'ArrowUp') {
                            evento.preventDefault();
                            setActivo((actual) =>
                                actual === 0 ? opciones.length - 1 : actual - 1,
                            );
                        }

                        if (evento.key === 'Enter' || evento.key === 'Tab') {
                            evento.preventDefault();
                            aplicar(opciones[activo]?.termino ?? '');
                        }

                        if (evento.key === 'Escape') {
                            setAbierto(false);
                        }
                    }}
                />
                {abierto ? (
                    <ul
                        id={listId}
                        role="listbox"
                        className="absolute z-20 mt-1 max-h-40 w-full overflow-auto rounded-md border bg-popover p-1 text-sm shadow"
                    >
                        {opciones.map((opcion, indice) => (
                            <li key={opcion.termino}>
                                <button
                                    type="button"
                                    role="option"
                                    aria-selected={indice === activo}
                                    className={`w-full rounded px-2 py-1 text-left ${indice === activo ? 'bg-accent' : ''}`}
                                    onMouseDown={(evento) => evento.preventDefault()}
                                    onClick={() => aplicar(opcion.termino)}
                                >
                                    {opcion.termino}
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : null}
            </div>
            {correcciones.length > 0 ? (
                <ul className="text-muted-foreground text-sm">
                    {correcciones.map((item) => (
                        <li key={item.palabra}>
                            ¿Quisiste decir{' '}
                            {item.sugerencias.map((sugerencia) => (
                                <button
                                    key={sugerencia}
                                    type="button"
                                    className="text-foreground underline-offset-2 hover:underline"
                                    onClick={() => reemplazar(item.palabra, sugerencia)}
                                >
                                    {sugerencia}
                                </button>
                            ))}
                            ? No se reescribe solo.
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );
}
