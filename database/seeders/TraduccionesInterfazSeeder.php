<?php

namespace Database\Seeders;

use App\Models\TraduccionInterfaz;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class TraduccionesInterfazSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('traducciones_interfaz')) {
            return;
        }

        $diccionario = [
            // --- Navegación, botones y comunes ---
            'general' => [
                'Gestionale' => 'Gestión',
                'Elenco' => 'Listado',
                'Modifica' => 'Editar',
                'Elimina' => 'Eliminar',
                'Salva' => 'Guardar',
                'Annulla' => 'Cancelar',
                'Chiudi' => 'Cerrar',
                'Indietro' => 'Volver',
                'Nuovo' => 'Nuevo',
                'Nuova' => 'Nueva',
                'Aggiungi' => 'Agregar',
                'Cerca' => 'Buscar',
                'Filtra' => 'Filtrar',
                'Stampa' => 'Imprimir',
                'Esporta' => 'Exportar',
                'Dettagli' => 'Detalles',
                'Dettaglio' => 'Detalle',
                'Azioni' => 'Acciones',
                'Stato' => 'Estado',
                'Attivo' => 'Activo',
                'Attiva' => 'Activa',
                'Inattivo' => 'Inactivo',
                'Chiuso' => 'Cerrado',
                'Aperto' => 'Abierto',
                'Storia' => 'Historial',
                'Guida' => 'Guía',
                'Note' => 'Notas',
                'Note operative' => 'Notas operativas',
                'Note di gestione' => 'Notas de gestión',
                'Descrizione' => 'Descripción',
                'Tipologia' => 'Tipo',
                'Nome' => 'Nombre',
                'Codice' => 'Código',
                'Data' => 'Fecha',
                'Importo' => 'Importe',
                'Totale' => 'Total',
                'Saldo' => 'Saldo',
                'Nessun risultato' => 'Sin resultados',
                'Nessun dato disponibile' => 'No hay datos disponibles',
                'Caricamento...' => 'Cargando...',
                'Conferma' => 'Confirmar',
                'Tutto' => 'Todo',
                'Tutti' => 'Todos',
                'Tutte' => 'Todas',
            ],

            // --- Inmuebles / Unidades inmobiliarias ---
            'inmuebles' => [
                'Immobili' => 'Inmuebles',
                'Dettaglio unità immobiliare' => 'Detalle de unidad inmobiliaria',
                'Scheda informativa dell\'immobile:' => 'Ficha informativa de la unidad:',
                'Nuova unità immobiliare' => 'Nueva unidad inmobiliaria',
                'Modifica unità immobiliare' => 'Editar unidad inmobiliaria',
                'Scheda tecnica' => 'Ficha técnica',
                'Visualizza i dettagli strutturali dell\'unità: piano, scala e superficie calpestabile.' => 'Visualiza los detalles estructurales de la unidad: piso, torre/escalera y superficie.',
                'Identificazione catastale' => 'Datos catastrales y registrales',
                'I dati necessari per la comunicazione all\'anagrafe tributaria e la gestione fiscale.' => 'Datos registrales y tributarios de la unidad inmobiliaria.',
                'Informazioni aggiuntive utili per la gestione quotidiana dell\'unità immobiliare.' => 'Información adicional útil para la gestión cotidiana de la unidad.',
                'Informazioni generali' => 'Información general',
                'Caratteristiche fisiche dell\'unità.' => 'Características físicas de la unidad.',
                'Interno / Piano' => 'Unidad / Piso',
                'Palazzina / Scala' => 'Torre / Escalera',
                'Palazzina' => 'Torre / Edificio',
                'Palazzine' => 'Torres / Edificios',
                'Scala' => 'Escalera',
                'Scale' => 'Escaleras',
                'Piano' => 'Piso',
                'Interno' => 'Unidad / Dpto.',
                'Superficie' => 'Superficie',
                'Titolare' => 'Titular',
                'Titolari' => 'Titulares',
                'Proprietario' => 'Propietario',
                'Inquilino' => 'Inquilino',
                'Usufruttuario' => 'Usufructuario',
                'Abitazione' => 'Vivienda / Departamento',
                'Negozio' => 'Local comercial',
                'Ufficio' => 'Oficina',
                'Box / Garage' => 'Cochera / Estacionamiento',
                'Cantina' => 'Depósito',
                'Chi ha avuto questa unità' => 'Historial de titulares de esta unidad',
                'Identificativi catastali' => 'Datos catastrales / registrales',
                'Dati per visura e anagrafe tributaria.' => 'Datos registrales (SUNARP) y catastrales de la unidad.',
                'Comune (codice)' => 'Distrito / Código',
                'Sezione / Foglio' => 'Sección / Partida',
                'Particella / Sub' => 'Lote / Sublote',
                'Assicurati che questi dati siano corretti per la generazione automatica dei modelli fiscali.' => 'Verifica que estos datos registrales sean correctos para los reportes y documentación del condominio.',
                'Registra passaggio' => 'Registrar traspaso',
                'Passaggio di proprietà' => 'Traspaso de propiedad',
                'Anagrafiche collegate' => 'Contactos vinculados',
                'Documenti dell\'unità' => 'Documentos de la unidad',
            ],

            // --- Estructura, Tablas y Ejercicios ---
            'estructura' => [
                'Struttura' => 'Estructura',
                'Struttura del condominio' => 'Estructura del condominio',
                'Tabelle millesimali' => 'Tablas de participación',
                'Tabella millesimale' => 'Tabla de participación',
                'Quote millesimali' => 'Alícuotas de participación',
                'Millesimi' => 'Participación',
                'Esercizi' => 'Ejercicios',
                'Esercizio' => 'Ejercicio',
                'Nuovo esercizio' => 'Nuevo ejercicio',
                'Modifica esercizio' => 'Editar ejercicio',
                'Data inizio' => 'Fecha de inicio',
                'Data fine' => 'Fecha de fin',
                'Gestioni' => 'Gestiones',
                'Gestione' => 'Gestión',
                'Gestione ordinaria' => 'Gestión ordinaria',
                'Gestione straordinaria' => 'Gestión extraordinaria',
                'Nuova gestione' => 'Nueva gestión',
            ],

            // --- Plan de cuentas, Cuotas, Cajas y Saldos ---
            'contabilidad' => [
                'Piano dei conti' => 'Plan de cuentas',
                'Piani dei conti' => 'Planes de cuentas',
                'Nuovo conto' => 'Nueva cuenta',
                'Conto' => 'Cuenta',
                'Conti' => 'Cuentas',
                'Entrate' => 'Ingresos',
                'Uscite' => 'Egresos',
                'Preventivo' => 'Presupuesto',
                'Consuntivo' => 'Ejecutado',
                'Piani rate' => 'Planes de cuotas',
                'Piano rate' => 'Plan de cuotas',
                'Nuovo piano rate' => 'Nuevo plan de cuotas',
                'Rata' => 'Cuota',
                'Rate' => 'Cuotas',
                'Rate scadute' => 'Cuotas vencidas',
                'Scadenza' => 'Vencimiento',
                'Casse' => 'Cajas y bancos',
                'Cassa' => 'Caja / Banco',
                'Conto corrente' => 'Cuenta bancaria',
                'Saldi' => 'Saldos',
                'Saldo iniziale' => 'Saldo inicial',
                'Saldo finale' => 'Saldo final',
                'Estratto conto' => 'Estado de cuenta',
            ],

            // --- Movimientos, Facturas, Cobros, Pagos y Liquidación ---
            'movimientos' => [
                'Movimenti' => 'Movimientos',
                'Fatture' => 'Facturas',
                'Fattura' => 'Factura',
                'Nuova fattura' => 'Nueva factura',
                'Registra fattura' => 'Registrar factura',
                'Fornitore' => 'Proveedor',
                'Fornitori' => 'Proveedores',
                'Incassi' => 'Cobros',
                'Nuovo incasso' => 'Nuevo cobro',
                'Registra incasso' => 'Registrar cobro',
                'Pagamenti' => 'Pagos',
                'Nuovo pagamento' => 'Nuevo pago',
                'Registra pagamento' => 'Registrar pago',
                'Rendiconto' => 'Liquidación / Rendición',
                'Conguaglio' => 'Ajuste / Regularización',
                'Sintesi' => 'Resumen',
                'Nota sintetica' => 'Resumen ejecutivo',
                'Scaduto da incassare' => 'Vencido por cobrar',
                'Da pagare' => 'Por pagar',
                'Pagato' => 'Pagado',
                'Incassato' => 'Cobrado',
                'In scadenza' => 'Por vencer',
                'Scaduto' => 'Vencido',
            ],

            // --- Asambleas ---
            'asambleas' => [
                'Assemblee' => 'Asambleas',
                'Assemblea' => 'Asamblea',
                'Nuova assemblea' => 'Nueva asamblea',
                'Convocazione' => 'Convocatoria',
                'Verbale' => 'Acta',
                'Ordine del giorno' => 'Orden del día',
                'Delibere' => 'Acuerdos',
                'Quorum' => 'Quórum',
                'Deleghe' => 'Cartas poder / Delegaciones',
                'Presenze' => 'Asistentes',
                'Votazione' => 'Votación',
            ],
        ];

        $total = 0;
        foreach ($diccionario as $modulo => $pares) {
            foreach ($pares as $original => $traducido) {
                TraduccionInterfaz::updateOrCreate(
                    ['locale' => 'es', 'texto_original' => $original],
                    [
                        'texto_traducido' => $traducido,
                        'modulo' => $modulo,
                        'activo' => true,
                    ]
                );
                $total++;
            }
        }

        Cache::forget(TraduccionInterfaz::CACHE_PREFIX.'es');
        $this->command?->info("TraduccionesInterfazSeeder: {$total} entradas en español sincronizadas.");
    }
}
