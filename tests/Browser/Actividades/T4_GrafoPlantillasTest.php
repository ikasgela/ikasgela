<?php

namespace Tests\Browser\Actividades;

use App\Models\Actividad;
use App\Models\ActividadGrafo;
use App\Models\Curso;
use App\Models\Rule;
use App\Models\RuleGroup;
use App\Models\Selector;
use App\Models\Unidad;
use App\Models\User;
use Facebook\WebDriver\Remote\DriverCommand;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserUiHelpers;
use Tests\DuskTestCase;

class T4_GrafoPlantillasTest extends DuskTestCase
{
    use BrowserUiHelpers;

    private $plantilla1;

    private $plantilla2;

    private $plantilla3;

    private $unidad;

    private $selector;

    private $regla;

    public function test_grafo_plantillas()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $this->login($browser);

            // La vista de grafo se carga con los nodos visibles
            $browser->visit(route('actividades.plantillas.grafo'));
            $browser->assertRouteIs('actividades.plantillas.grafo');

            $this->esperarGrafo($browser);
            $browser->assertVisible('.vue-flow__node-plantilla');
            $browser->assertSee('Grafo plantilla uno');
            $browser->assertSee('Grafo plantilla dos');

            $this->assertNoAppErrors($browser);

            // La vista de tabla sigue disponible
            $browser->visit(route('actividades.plantillas'));
            $browser->assertRouteIs('actividades.plantillas');
            $browser->assertSee('Grafo plantilla uno');
        });
    }

    public function test_mover_nodo_guarda_posicion()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $this->login($browser);

            $this->abrirGrafo($browser);

            $this->arrastrar(
                $browser,
                '.vue-flow__node[data-id="' . $this->plantilla1->id . '"] .nodo-plantilla__nombre',
                '.vue-flow__node[data-id="' . $this->plantilla2->id . '"] .nodo-plantilla__nombre',
                120,
                90
            );

            $this->esperar(fn () => ActividadGrafo::where('actividad_id', $this->plantilla1->id)->exists());

            $this->assertNotNull(
                ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first(),
                'La posición del nodo no se ha guardado'
            );
        });
    }

    public function test_conectar_nodos_guarda_siguiente()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $this->login($browser);

            $this->abrirGrafo($browser);

            $this->arrastrar(
                $browser,
                '.vue-flow__node[data-id="' . $this->plantilla1->id . '"] .nodo-plantilla__handle--siguiente',
                '.vue-flow__node[data-id="' . $this->plantilla2->id . '"] .vue-flow__handle-left'
            );

            $browser->waitFor('.vue-flow__edge', 10);
            $this->esperar(fn () => $this->plantilla1->fresh()->siguiente_id === $this->plantilla2->id);

            $this->assertEquals(
                $this->plantilla2->id,
                $this->plantilla1->fresh()->siguiente_id,
                'La conexión entre plantillas no se ha guardado'
            );
        });
    }

    public function test_reconectar_enlace_cambia_destino()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(3);

            $this->login($browser);

            $this->abrirGrafo($browser);

            // Se encadena la primera plantilla con la segunda
            $this->arrastrar(
                $browser,
                '.vue-flow__node[data-id="' . $this->plantilla1->id . '"] .nodo-plantilla__handle--siguiente',
                '.vue-flow__node[data-id="' . $this->plantilla2->id . '"] .vue-flow__handle-left'
            );

            $browser->waitFor('.vue-flow__edgeupdater-target', 10);

            // Se arrastra el final del enlace hasta la tercera plantilla
            $this->arrastrar(
                $browser,
                '.vue-flow__edgeupdater-target',
                '.vue-flow__node[data-id="' . $this->plantilla3->id . '"] .vue-flow__handle-left'
            );

            $this->esperar(fn () => $this->plantilla1->fresh()->siguiente_id === $this->plantilla3->id);

            $this->assertEquals(
                $this->plantilla3->id,
                $this->plantilla1->fresh()->siguiente_id,
                'La conexión no se ha reconectado a la otra plantilla'
            );
        });
    }

    public function test_eliminar_conexion_borra_siguiente()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $this->plantilla1->update(['siguiente_id' => $this->plantilla2->id]);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitFor('.vue-flow__edge', 15);

            // Se selecciona el enlace y se elimina con la tecla Supr
            $browser->script("
                var enlace = document.querySelector('.vue-flow__edge');
                enlace.dispatchEvent(new MouseEvent('click', {bubbles: true, cancelable: true, view: window}));
            ");
            $browser->pause(500);
            $browser->driver->getKeyboard()->pressKey(WebDriverKeys::DELETE);
            $this->esperar(fn () => $this->plantilla1->fresh()->siguiente_id === null);

            $this->assertNull(
                $this->plantilla1->fresh()->siguiente_id,
                'La conexión entre plantillas no se ha eliminado'
            );
        });
    }

    public function test_condicion_del_selector_se_guarda()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(3);

            // La primera plantilla sigue encadenada con la segunda
            $this->plantilla1->update(['siguiente_id' => $this->plantilla2->id]);

            $this->posicionarPlantillas();

            $this->crearSelector();

            $this->login($browser);

            $this->abrirGrafo($browser);

            // La pastilla del selector aparece en el grafo
            $browser->waitForText('Selector de prueba', 20);
            $browser->assertVisible('.nodo-plantilla__selector');
            $browser->assertSee('Selector de prueba');

            // El enlace normal de la actividad sigue visible
            $browser->waitFor('.vue-flow__edge', 15);
            $browser->assertPresent(
                '.vue-flow__edge[data-id="e' . $this->plantilla1->id . '-' . $this->plantilla2->id . '"]'
            );

            // Se arrastra el tirador de condición hasta la tercera plantilla
            $this->arrastrar(
                $browser,
                '.vue-flow__node[data-id="' . $this->plantilla1->id . '"] .nodo-plantilla__handle--condicion',
                '.vue-flow__node[data-id="' . $this->plantilla3->id . '"] .vue-flow__handle-left'
            );

            $this->esperar(fn () => RuleGroup::where('selector_id', $this->selector->id)
                ->where('resultado', $this->plantilla3->id)->exists());

            $regla = RuleGroup::where('selector_id', $this->selector->id)->first();

            $this->assertNotNull(
                $regla,
                'No se ha creado la condición del selector'
            );

            $this->assertEquals(
                $this->plantilla3->id,
                $regla->resultado,
                'La condición del selector no apunta a la plantilla arrastrada'
            );

            // El enlace normal sigue estando junto al enlace condicionado
            $browser->assertScript("document.querySelectorAll('.vue-flow__edge').length", 2);

            // La flecha condicional tiene su propio path dibujado (flecha completa)
            $this->assertNotEmpty(
                $browser->driver->findElements(
                    WebDriverBy::cssSelector('.vue-flow__edge[data-id^="s' . $this->selector->id . '"] .vue-flow__edge-path')
                ),
                'La flecha condicional no se ha dibujado'
            );
        });
    }

    public function test_la_flecha_condicional_sale_de_la_plantilla()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->posicionarPlantillas();

            $this->crearSelector(true);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitForText('Selector de prueba', 20);
            $browser->waitFor(
                '.vue-flow__edge[data-id="s' . $this->selector->id . '-' . $this->regla->id . '-' . $this->plantilla2->id . '"]',
                15
            );

            // La flecha condicional tiene su propio path dibujado (flecha completa)
            $this->assertNotEmpty(
                $browser->driver->findElements(
                    WebDriverBy::cssSelector('.vue-flow__edge[data-id="s' . $this->selector->id . '-' . $this->regla->id . '-' . $this->plantilla2->id . '"] .vue-flow__edge-path')
                ),
                'La flecha condicional no se ha dibujado'
            );
        });
    }

    public function test_reconectar_condicion_cambia_destino()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(3);

            // La primera plantilla encadena con la segunda, donde está el círculo
            $this->plantilla1->update(['siguiente_id' => $this->plantilla2->id]);

            $this->posicionarPlantillas();

            $this->crearSelector(true);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $enlace = '.vue-flow__edge[data-id="s' . $this->selector->id . '-' . $this->regla->id . '-' . $this->plantilla2->id . '"]';

            $browser->waitForText('Selector de prueba', 20);
            $browser->waitFor($enlace, 15);

            // Se arrastra el extremo del enlace condicionado hasta la tercera plantilla
            $this->arrastrar(
                $browser,
                $enlace . ' .vue-flow__edgeupdater-target',
                '.vue-flow__node[data-id="' . $this->plantilla3->id . '"] .vue-flow__handle-left'
            );

            $this->esperar(fn () => RuleGroup::find($this->regla->id)?->resultado === $this->plantilla3->id);

            $this->assertEquals(
                $this->plantilla3->id,
                RuleGroup::find($this->regla->id)->resultado,
                'La condición del selector no se ha reconectado'
            );

            // Las reglas de la condición se conservan
            $this->assertEquals(
                1,
                Rule::where('rule_group_id', $this->regla->id)->count(),
                'Las reglas de la condición no se han conservado'
            );

            // No se ha creado ninguna condición nueva
            $this->assertEquals(
                1,
                RuleGroup::where('selector_id', $this->selector->id)->count(),
                'La condición se ha duplicado en lugar de reconectarse'
            );
        });
    }

    public function test_eliminar_condicion_borra_grupo_de_reglas()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->posicionarPlantillas();

            $this->crearSelector(true);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitForText('Selector de prueba', 20);
            $browser->waitFor('.vue-flow__edge', 15);

            // Se selecciona el enlace condicionado y se elimina con la tecla Supr
            $browser->script("
                var enlace = document.querySelector('.vue-flow__edge[data-id^=\"s\"]');
                enlace.dispatchEvent(new MouseEvent('click', {bubbles: true, cancelable: true, view: window}));
            ");
            $browser->pause(500);
            $browser->driver->getKeyboard()->pressKey(WebDriverKeys::DELETE);
            $this->esperar(fn () => !RuleGroup::where('selector_id', $this->selector->id)->exists());

            $this->assertNull(
                RuleGroup::where('selector_id', $this->selector->id)->first(),
                'La condición del selector no se ha eliminado'
            );

            $this->assertEquals(
                0,
                Rule::where('rule_group_id', $this->regla->id)->count(),
                'Las reglas de la condición no se han eliminado'
            );
        });
    }

    public function test_la_pastilla_del_selector_abre_la_edicion()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->posicionarPlantillas();

            $this->crearSelector(true);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitForText('Selector de prueba', 20);

            $original = $browser->driver->getWindowHandle();

            // Se pulsa la pastilla con un evento de puntero real
            $this->clic($browser, '.nodo-plantilla__selector');

            $this->esperar(fn () => count(array_diff($browser->driver->getWindowHandles(), [$original])) > 0);

            $nuevas = array_values(array_diff($browser->driver->getWindowHandles(), [$original]));

            $this->assertNotEmpty(
                $nuevas,
                'La pastilla del selector no ha abierto la edición del recurso'
            );

            $browser->driver->switchTo()->window($nuevas[0]);

            $browser->assertRouteIs('selectors.edit', [$this->selector->id]);
            $browser->assertSee(__('Edit selector'));
            $browser->assertInputValue('titulo', 'Selector de prueba');

            // El botón «Volver» regresa al grafo
            $browser->click('#boton_volver');
            $browser->waitForRoute('actividades.plantillas.grafo');

            $browser->waitForText('Selector de prueba', 20);
        });
    }

    public function test_el_boton_volver_desde_la_lista_vuelve_a_la_lista()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->crearSelector(true);

            $this->login($browser);

            // Se edita el selector desde la lista de selectores
            $browser->visit(route('selectors.index'));
            $browser->assertRouteIs('selectors.index');

            $browser->click('a[href="' . route('selectors.edit', $this->selector->id) . '"]');
            $browser->waitForRoute('selectors.edit', [$this->selector->id]);

            // El botón «Volver» regresa a la lista de selectores
            $browser->click('#boton_volver');
            $browser->waitForRoute('selectors.index');

            $browser->waitForText('Selector de prueba');
        });
    }

    public function test_el_cuadro_de_ayuda_se_puede_minimizar()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitForText('Grafo plantilla uno', 20);

            $selector = '.grafo-plantillas__ayuda-contenido';

            $inicial = $this->visible($browser, $selector);

            $browser->click('#grafo-ayuda');
            $this->esperar(fn () => $this->visible($browser, $selector) !== $inicial, 5);

            $this->assertNotEquals(
                $inicial,
                $this->visible($browser, $selector),
                'El cuadro de ayuda no se ha minimizado'
            );

            $browser->click('#grafo-ayuda');
            $this->esperar(fn () => $this->visible($browser, $selector) === $inicial, 5);

            $this->assertEquals(
                $inicial,
                $this->visible($browser, $selector),
                'El cuadro de ayuda no se ha restaurado'
            );
        });
    }

    public function test_el_minimapa_usa_el_titulo_traducido()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas(2);

            $this->login($browser);

            $this->abrirGrafo($browser);

            $browser->waitForText('Grafo plantilla uno', 20);

            $titulo = $browser->driver->findElement(
                WebDriverBy::cssSelector('.vue-flow__minimap title')
            );

            $this->assertEquals(
                __('Mini map of the graph'),
                $titulo->getDomProperty('textContent'),
                'El minimapa no muestra el título traducido'
            );
        });
    }

    /**
     * Indica si el elemento está presente y visible.
     */
    private function visible(Browser $browser, string $selector): bool
    {
        $elementos = $browser->driver->findElements(WebDriverBy::cssSelector($selector));

        if (!count($elementos)) {
            return false;
        }

        return $elementos[0]->isDisplayed();
    }

    public function test_filtro_unidad_muestra_solo_las_plantillas_de_la_unidad()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $usuario = User::where('email', 'admin@ikasgela.com')->first();
            $curso = Curso::find(setting_usuario('curso_actual', $usuario));

            $otraUnidad = Unidad::factory()->create(['curso_id' => $curso->id]);

            Actividad::factory()->create([
                'nombre' => 'Grafo plantilla fuera de filtro',
                'plantilla' => true,
                'unidad_id' => $otraUnidad->id,
            ]);

            $this->login($browser);

            $browser->visit(route('actividades.plantillas.grafo'));

            // Se quita cualquier filtro previo de la sesión
            $browser->select('select[name="unidad_id_disponibles"]', '');
            $browser->press(__('Filter'));

            $browser->waitForText('Grafo plantilla fuera de filtro', 20);

            // Al filtrar por la unidad solo quedan sus plantillas
            $browser->select('select[name="unidad_id_disponibles"]', (string) $this->unidad->id);
            $browser->press(__('Filter'));

            $this->esperarGrafo($browser);
            $browser->assertSee('Grafo plantilla uno');
            $browser->assertDontSee('Grafo plantilla fuera de filtro');

            $this->assertNoAppErrors($browser);
        });
    }

    public function test_organizar_automaticamente_guarda_la_disposicion()
    {
        $this->browse(function (Browser $browser) {
            $this->prepararPlantillas();

            $this->login($browser);

            $this->abrirGrafo($browser);

            // El guardado inicial de la disposición es asíncrono (fetch fire-and-forget
            // al montar el componente Vue): sin esta espera, la lectura de la BD puede
            // ocurrir antes de que el POST escriba la fila.
            $this->esperar(fn () => ActividadGrafo::where('actividad_id', $this->plantilla1->id)->exists());

            $original = ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first();

            $this->assertNotNull($original, 'La disposición inicial no se ha guardado');

            // Se mueve el nodo y después se reorganiza todo el grafo
            $this->arrastrar(
                $browser,
                '.vue-flow__node[data-id="' . $this->plantilla1->id . '"] .nodo-plantilla__nombre',
                '.vue-flow__node[data-id="' . $this->plantilla2->id . '"] .nodo-plantilla__nombre',
                150,
                120
            );

            $this->esperar(fn () => ($g = ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first())
                && ($g->posicion_x != $original->posicion_x || $g->posicion_y != $original->posicion_y));

            $movida = ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first();

            $this->assertNotEquals(
                [$original->posicion_x, $original->posicion_y],
                [$movida->posicion_x, $movida->posicion_y],
                'El nodo no se ha movido'
            );

            $browser->click('#grafo-organizar');
            $this->esperar(fn () => ($g = ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first())
                && $g->posicion_x == $original->posicion_x && $g->posicion_y == $original->posicion_y, 15);

            $organizada = ActividadGrafo::where('actividad_id', $this->plantilla1->id)->first();

            $this->assertEquals(
                [$original->posicion_x, $original->posicion_y],
                [$organizada->posicion_x, $organizada->posicion_y],
                'La organización automática no ha guardado la disposición'
            );
        });
    }

    public function test_usuario_no_admin_no_accede()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout();

            $this->loginAs($browser, 'profesor@ikasgela.com', '12345Abcde', 'profesor.index');

            $browser->visit(route('actividades.plantillas.grafo'));

            $browser->assertSee('403');
            $browser->assertDontSee('.vue-flow__node-plantilla');
        });
    }

    /**
     * Login como administrador.
     */
    private function login(Browser $browser): void
    {
        $browser->logout();

        $this->loginAs($browser, 'admin@ikasgela.com', '12345Abcde', 'admin.index');
    }

    /**
     * Espera activa (PHP) hasta que la condición sea cierta. No falla:
     * deja que el assert siguiente decida.
     */
    private function esperar(callable $condicion, int $segundos = 10): void
    {
        $limite = microtime(true) + $segundos;

        while (microtime(true) < $limite) {
            try {
                if ($condicion()) {
                    return;
                }
            } catch (\Throwable $e) {
                // La condición aún no está disponible: seguir esperando.
            }

            usleep(100_000);
        }
    }

    /**
     * Espera a que el grafo se haya dibujado en el lienzo.
     *
     * Vue Flow mantiene los nodos ocultos hasta que conoce sus dimensiones,
     * por lo que se espera a que sea visible el texto de una plantilla.
     */
    private function esperarGrafo(Browser $browser, int $segundos = 20): void
    {
        $browser->waitForText('Grafo plantilla uno', $segundos);
        $browser->waitFor('.vue-flow__node-plantilla', $segundos);
    }

    /**
     * Abre el grafo filtrando por la unidad de las plantillas de prueba.
     */
    private function abrirGrafo(Browser $browser): void
    {
        $browser->visit(route('actividades.plantillas.grafo'));

        $browser->select('select[name="unidad_id_disponibles"]', (string) $this->unidad->id);
        $browser->press(__('Filter'));

        $this->esperarGrafo($browser);

        $this->assertNoAppErrors($browser);
    }

    /**
     * Crea plantillas de actividades en el curso actual del administrador.
     */
    private function prepararPlantillas(int $cuantas = 2): void
    {
        $usuario = User::where('email', 'admin@ikasgela.com')->first();
        $curso = Curso::find(setting_usuario('curso_actual', $usuario));

        $this->unidad = Unidad::factory()->create(['curso_id' => $curso->id]);

        $this->plantilla1 = $this->crearPlantilla('Grafo plantilla uno');
        $this->plantilla2 = $this->crearPlantilla('Grafo plantilla dos');

        if ($cuantas > 2) {
            $this->plantilla3 = $this->crearPlantilla('Grafo plantilla tres');
        }
    }

    /**
     * Crea una plantilla de actividades en la unidad de pruebas.
     */
    private function crearPlantilla(string $nombre): Actividad
    {
        return Actividad::factory()->create([
            'nombre' => $nombre,
            'plantilla' => true,
            'unidad_id' => $this->unidad->id,
        ]);
    }

    /**
     * Coloca las plantillas en posiciones separadas para que los handles no se pisen.
     */
    private function posicionarPlantillas(): void
    {
        $posiciones = [
            [$this->plantilla1, 0],
            [$this->plantilla2, 600],
        ];

        if (!is_null($this->plantilla3)) {
            $posiciones[] = [$this->plantilla3, 1200];
        }

        foreach ($posiciones as [$plantilla, $x]) {
            ActividadGrafo::create([
                'actividad_id' => $plantilla->id,
                'posicion_x' => $x,
                'posicion_y' => 0,
            ]);
        }
    }

    /**
     * Crea un selector con sus reglas y lo adjunta a la primera plantilla.
     */
    private function crearSelector(bool $conReglas = false): void
    {
        $usuario = User::where('email', 'admin@ikasgela.com')->first();
        $curso = Curso::find(setting_usuario('curso_actual', $usuario));

        $this->selector = Selector::factory()->create([
            'titulo' => 'Selector de prueba',
            'curso_id' => $curso->id,
        ]);

        $this->plantilla1->selectors()->attach($this->selector, ['orden' => (string) Str::uuid7()]);

        if (!$conReglas) {
            return;
        }

        $regla = RuleGroup::factory()->create([
            'selector_id' => $this->selector->id,
            'operador' => 'and',
            'accion' => 'siguiente',
            'resultado' => $this->plantilla2->id,
        ]);

        $this->regla = $regla;

        Rule::factory()->create([
            'rule_group_id' => $regla->id,
            'propiedad' => 'puntuacion',
            'operador' => '<',
            'valor' => 80,
        ]);
    }

    /**
     * Arrastra un elemento a otro con eventos de puntero reales.
     */
    private function arrastrar(Browser $browser, string $origen, string $destino, int $dx = 0, int $dy = 0): void
    {
        $inicio = $this->centro($browser, $origen);
        $fin = $this->centro($browser, $destino);

        $fin['x'] += $dx;
        $fin['y'] += $dy;

        $acciones = [
            ['type' => 'pointerMove', 'duration' => 0, 'origin' => 'viewport', 'x' => $inicio['x'], 'y' => $inicio['y']],
            ['type' => 'pointerDown', 'button' => 0],
        ];

        $pasos = 12;

        for ($i = 1; $i <= $pasos; $i++) {
            $acciones[] = [
                'type' => 'pointerMove',
                'duration' => 30,
                'origin' => 'viewport',
                'x' => (int) round($inicio['x'] + ($fin['x'] - $inicio['x']) * $i / $pasos),
                'y' => (int) round($inicio['y'] + ($fin['y'] - $inicio['y']) * $i / $pasos),
            ];
        }

        $acciones[] = ['type' => 'pointerUp', 'button' => 0];

        $browser->driver->execute(DriverCommand::ACTIONS, [
            'actions' => [
                [
                    'type' => 'pointer',
                    'id' => 'mouse',
                    'parameters' => ['pointerType' => 'mouse'],
                    'actions' => $acciones,
                ],
            ],
        ]);

        $browser->pause(500);
    }

    /**
     * Pulsa un elemento con eventos de puntero reales.
     */
    private function clic(Browser $browser, string $selector): void
    {
        $centro = $this->centro($browser, $selector);

        $acciones = [
            ['type' => 'pointerMove', 'duration' => 0, 'origin' => 'viewport', 'x' => $centro['x'], 'y' => $centro['y']],
            ['type' => 'pointerDown', 'button' => 0],
            ['type' => 'pointerUp', 'button' => 0],
        ];

        $browser->driver->execute(DriverCommand::ACTIONS, [
            'actions' => [
                [
                    'type' => 'pointer',
                    'id' => 'mouse',
                    'parameters' => ['pointerType' => 'mouse'],
                    'actions' => $acciones,
                ],
            ],
        ]);

        $browser->pause(500);
    }

    /**
     * Centro del elemento en coordenadas de la ventana.
     */
    private function centro(Browser $browser, string $selector): array
    {
        $elemento = $browser->driver->findElement(WebDriverBy::cssSelector($selector));

        $posicion = $elemento->getLocation();
        $tamano = $elemento->getSize();

        $desplazamiento = $browser->driver->executeScript('return [window.scrollX, window.scrollY];');

        return [
            'x' => $posicion->getX() - $desplazamiento[0] + intdiv($tamano->getWidth(), 2),
            'y' => $posicion->getY() - $desplazamiento[1] + intdiv($tamano->getHeight(), 2),
        ];
    }
}
