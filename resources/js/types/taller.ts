export type TallerOpcion = {
    id: number;
    razon_social: string;
    cuit?: string;
    cond_iva?: string;
    logo_url?: string | null;
};

export type ResultadoBusqueda = {
    id: number;
    etiqueta: string;
    detalle?: string | null;
    km?: number | null;
    cond_iva?: string | null;
};

export type ErrorDeDominio = {
    code: string;
    message: string;
};

export type OpcionMaestro = {
    value: string;
    label: string;
};

export type OpcionesMaestros = {
    cond_iva: OpcionMaestro[];
    tipo_persona: OpcionMaestro[];
    forma_juridica: OpcionMaestro[];
    tipo_doc: OpcionMaestro[];
    cond_pago: OpcionMaestro[];
    tipo_remuneracion: OpcionMaestro[];
    periodicidad_pago: OpcionMaestro[];
    tipo_rubro: OpcionMaestro[];
    vista_foto: OpcionMaestro[];
    roles: OpcionMaestro[];
    estado_ot?: OpcionMaestro[];
    tipo_item?: OpcionMaestro[];
    estado_item?: OpcionMaestro[];
    origen_pieza?: OpcionMaestro[];
    canal_aprobacion?: OpcionMaestro[];
    momento_evidencia?: OpcionMaestro[];
    alicuota_iva?: OpcionMaestro[];
    tipo_comprobante?: OpcionMaestro[];
    origen_comprobante?: OpcionMaestro[];
    estado_comprobante?: OpcionMaestro[];
    estado_pago?: OpcionMaestro[];
    estado_movimiento?: OpcionMaestro[];
    medio_pago?: OpcionMaestro[];
    naturaleza_movimiento?: OpcionMaestro[];
    periodicidad_cuota?: OpcionMaestro[];
    tipo_pago_movimiento?: OpcionMaestro[];
    ambiente_arca?: OpcionMaestro[];
    tipo_retencion?: OpcionMaestro[];
    periodicidad_gasto?: OpcionMaestro[];
    estado_vencimiento?: OpcionMaestro[];
};

export type VencimientoFicha = {
    id: number;
    taller_id: number;
    taller_nombre: string;
    origen: string;
    origen_etiqueta: string;
    concepto: string;
    trabajador: string | null;
    monto: string;
    fecha_vencimiento: string;
    periodo_desde: string | null;
    periodo_hasta: string | null;
    estado: string;
    estado_etiqueta: string;
    severidad: 'aviso' | 'urgente' | null;
    motivo_omision: string | null;
    movimiento_id: number | null;
    pagado: string | null;
    resuelto_en: string | null;
};

export type GastoFijoFicha = {
    id: number;
    taller_id: number;
    taller_nombre: string;
    concepto: string;
    monto_estimado: string;
    periodicidad: string;
    periodicidad_etiqueta: string;
    dia_vencimiento: number;
    inicio: string;
    fin: string | null;
    dias_aviso: number;
    rubro_id: number | null;
    rubro_nombre: string | null;
    archivado: boolean;
};

export type EnlacePaginacion = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginado<T> = {
    data: T[];
    links: EnlacePaginacion[] | {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    current_page?: number;
    last_page?: number;
    total?: number;
    meta?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
        links: EnlacePaginacion[];
    };
};

export type TallerFicha = {
    id: number;
    razon_social: string;
    cuit: string;
    cuit_formato: string;
    cond_iva: string;
    cond_iva_etiqueta: string;
    cond_iva_desde: string | null;
    domicilio: string | null;
    inicio_actividades: string | null;
    telefono: string | null;
    email: string | null;
    logo_url: string | null;
    archivado: boolean;
};

export type PuntoVentaFicha = {
    id: number;
    numero: number;
    alias: string | null;
    activo: boolean;
};

export type TallerFiscalFicha = TallerFicha & {
    arca_activa: boolean;
    arca_ambiente: string;
    arca_ambiente_etiqueta: string | null;
    arca_cuit: string | null;
    arca_vence_el: string | null;
    arca_disponible: boolean;
    tiene_certificado: boolean;
    puntos_venta: PuntoVentaFicha[];
};

export type SugerenciaPadron = {
    razon_social: string;
    cond_iva: string | null;
    cond_iva_etiqueta: string | null;
    domicilio: string | null;
};

export type EmpresaFicha = {
    id: number;
    razon_social: string;
    cuit: string;
    cuit_formato: string;
    cond_iva: string;
    cond_iva_etiqueta: string;
    tipo_persona: string;
    forma_juridica: string | null;
    forma_juridica_etiqueta: string | null;
    telefono: string | null;
    email: string | null;
    direccion: string | null;
    archivado: boolean;
};

export type ClienteFicha = {
    id: number;
    nombre: string;
    tipo_doc: string;
    nro_doc: string;
    telefono: string | null;
    email: string | null;
    cond_iva: string;
    cond_iva_etiqueta: string;
    tipo_persona: string;
    forma_juridica: string | null;
    empresa_id: number | null;
    empresa_nombre: string | null;
    archivado: boolean;
};

export type VehiculoFicha = {
    id: number;
    patente: string;
    marca: string;
    modelo: string;
    anio: number | null;
    vin: string | null;
    motor: string | null;
    color: string | null;
    km_actual: number;
    cliente_id: number;
    cliente_nombre: string | null;
    portada_url: string | null;
    archivado: boolean;
};

export type FotoVehiculoFicha = {
    id: number;
    vista: string;
    vista_etiqueta: string;
    url: string;
    nombre_original: string;
    content_type: string;
    es_video: boolean;
    nota: string | null;
    es_portada: boolean;
};

export type ProveedorFicha = {
    id: number;
    razon_social: string;
    cuit: string;
    cuit_formato: string;
    tipo_persona: string;
    forma_juridica: string | null;
    forma_juridica_etiqueta: string | null;
    telefono: string | null;
    email: string | null;
    cond_pago: string;
    cond_pago_etiqueta: string;
    cond_iva: string | null;
    cond_iva_etiqueta: string | null;
    archivado: boolean;
};

export type TrabajadorFicha = {
    id: number;
    nombre: string;
    tipo_remuneracion: string;
    tipo_remuneracion_etiqueta: string;
    monto_periodo: string | null;
    valor_hora: string | null;
    porcentaje_comision: string | null;
    periodicidad_pago: string;
    puede_entrar: boolean;
    email: string | null;
    roles: string[];
    archivado: boolean;
};

export type RubroFicha = {
    id: number;
    nombre: string;
    tipo: string;
    tipo_etiqueta: string;
    archivado: boolean;
};

export type TipoPagoFicha = {
    id: number;
    nombre: string;
    archivado: boolean;
};
