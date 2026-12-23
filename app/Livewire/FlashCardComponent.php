<?php

namespace App\Livewire;

use App\Models\Criteria;
use App\Models\FlashCard;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/** @codeCoverageIgnore */
class FlashCardComponent extends Component
{
    public FlashCard $flash_card;

    /**
     * Señal de cambio de posición (ADR-013): hash de los `orden` de las tarjetas
     * adyacentes (UUID, ADR-005) en el mazo. Livewire 4 omite el re-renderizado
     * de un hijo cuyas props `#[Reactive]` no cambian; el modelo `flash_card` no
     * lo detecta fiablemente (comparación por flags dirty/changed). La firma
     * cambia exactamente en las tarjetas afectadas por mover (swap), añadir (el
     * anterior último) o borrar (los adyacentes), y fuerza el re-renderizado para
     * refrescar el estado de los botones. No se usa en el Blade: solo sirve de
     * señal de cambio.
     */
    #[Reactive]
    public $orden_vecinos;

    #[Reactive]
    public $flash_deck_is_editing = false;

    #[Reactive]
    public $flash_deck_is_qualifying = false;

    public $is_editing = false;

    public $titulo;
    public $descripcion;

    public function mount()
    {
        $this->titulo = $this->flash_card->titulo;
        $this->descripcion = $this->flash_card->descripcion;
    }

    public function render()
    {
        return view('livewire.flash-card-component');
    }

    #[Computed]
    public function is_first_flash_card($flash_card_id)
    {
        $flash_card = FlashCard::findOrFail($flash_card_id);
        if (!$flash_card?->flash_deck) {
            return true;
        }
        // Primera en la serie `(orden, id)` del mazo (ADR-005).
        return !FlashCard::where('flash_deck_id', $flash_card->flash_deck_id)
            ->where(fn ($q) => $q->where('orden', '<', $flash_card->orden)
                ->orWhere(fn ($q) => $q->where('orden', $flash_card->orden)->where('id', '<', $flash_card->id)))
            ->exists();
    }

    #[Computed]
    public function is_last_flash_card($flash_card_id)
    {
        $flash_card = FlashCard::findOrFail($flash_card_id);
        if (!$flash_card?->flash_deck) {
            return true;
        }
        // Última en la serie `(orden, id)` del mazo (ADR-005).
        return !FlashCard::where('flash_deck_id', $flash_card->flash_deck_id)
            ->where(fn ($q) => $q->where('orden', '>', $flash_card->orden)
                ->orWhere(fn ($q) => $q->where('orden', $flash_card->orden)->where('id', '>', $flash_card->id)))
            ->exists();
    }

    public function seleccionar($criteria_id)
    {
        $criteria = Criteria::findOrFail($criteria_id);
        $criteria->seleccionado = !$criteria->seleccionado;
        $criteria->save();

        $flash_card = $criteria->flash_card;
        foreach ($flash_card->criterias as $other_criteria) {
            if ($other_criteria->id != $criteria->id) {
                $other_criteria->seleccionado = false;
                $other_criteria->save();
            }
        }

        $flash_card->rubric->completada = true;
        $flash_card->rubric->save();

        $this->dispatch('hideModal');
        $this->dispatch('$parent.$refresh');
    }

    public function add_criteria($flash_card_id)
    {
        $flash_card = FlashCard::findOrFail($flash_card_id);

        Criteria::create([
            'texto' => __('Write your criteria here'),
            'puntuacion' => 0,
            'orden' => Str::uuid7(),
            'flash_card_id' => $flash_card->id,
        ]);
    }

    public function delete_criteria($criteria_id)
    {
        $criteria = Criteria::findOrFail($criteria_id);
        $criteria->delete();
    }

    public function left_criteria($criteria_id)
    {
        $c1 = Criteria::findOrFail($criteria_id);
        $orden = $c1->flash_card->criterias()->where('orden', '<', $c1->orden)->max('orden');
        $c2 = Criteria::where('orden', $orden)->first();

        if ($c2 != null) {
            $temp = $c1->orden;
            $c1->orden = $c2->orden;
            $c2->orden = $temp;

            $c1->save();
            $c2->save();
        }
    }

    public function right_criteria($criteria_id)
    {
        $c1 = Criteria::findOrFail($criteria_id);
        $c2 = $c1->flash_card->criterias()->where('orden', '>', $c1->orden)->first();

        if ($c2 != null) {
            $temp = $c1->orden;
            $c1->orden = $c2->orden;
            $c2->orden = $temp;

            $c1->save();
            $c2->save();
        }
    }

    public function toggle_edit()
    {
        $this->is_editing = !$this->is_editing;
    }

    public function save()
    {
        $this->is_editing = false;
        $this->flash_card->titulo = $this->titulo;
        $this->flash_card->descripcion = $this->descripcion;
        $this->flash_card->save();
    }

    #[Computed]
    public function total()
    {
        return $this->flash_card->criterias()->where('seleccionado', true)->sum('puntuacion');
    }

    #[Computed]
    public function max_total()
    {
        return $this->flash_card->criterias()->max('puntuacion') ?: 0;
    }

    #[On('hideModal')]
    public function refresh()
    {
    }

    #[Computed]
    public function is_rubric_completed()
    {
        $flash_card = FlashCard::find($this->flash_card->id);
        return $flash_card?->rubric?->completada;
    }
}
