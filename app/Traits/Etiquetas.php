<?php

namespace App\Traits;

trait Etiquetas
{
    public function etiquetas()
    {
        $etiquetas = array_map('trim', explode(',', (string) $this->tags));

        return array_values(array_filter($etiquetas, fn ($etiqueta) => $etiqueta !== ''));
    }

    public function hasEtiqueta($etiqueta)
    {
        return in_array($etiqueta, $this->etiquetas());
    }

    public function hasEtiquetas($etiquetas)
    {
        $encontradas = true;

        foreach ($etiquetas as $etiqueta) {
            if (!$this->hasEtiqueta($etiqueta)) {
                $encontradas = false;
            }
        }

        return $encontradas;
    }

    /**
     * Comprueba si tiene al menos una de las etiquetas indicadas (acepta array
     * o CSV) para contar actividades con varias etiquetas alternativas.
     */
    public function hasCualquierEtiqueta($etiquetas)
    {
        if (is_string($etiquetas)) {
            $etiquetas = array_filter(array_map('trim', explode(',', $etiquetas)));
        }

        foreach ($etiquetas as $etiqueta) {
            if ($this->hasEtiqueta($etiqueta)) {
                return true;
            }
        }

        return false;
    }

    public function scopeTag($query, $tag, $exists = true)
    {
        return $this->buscarEtiqueta($query, $exists, $tag);
    }

    public function scopeTags($query, $tags, $exists = true)
    {
        if (!is_array($tags)) {
            $tags = array_map('trim', explode(',', (string) $tags));
        }

        foreach ($tags as $tag) {
            $query = $this->buscarEtiqueta($query, $exists, $tag);
        }

        return $query;
    }

    public function buscarEtiqueta($query, bool $exists, $tag)
    {
        // Limpiar la etiqueta de posibles caracteres de expresión regular (para poder poner "*" como etiqueta, por ejemplo)
        // REF: https://stackoverflow.com/a/4936376
        $tag = preg_quote((string) $tag);

        $regex = "(^|,)\s*{$tag}\s*(,|$)";  // Tag separado por comas y con espacios delante o detrás

        $query = $query->where('tags', $exists ? 'regexp' : 'not regexp', $regex);

        if (!$exists) {
            $query = $query->orWhereNull('tags');
        }

        return $query;
    }

    public function addEtiqueta($etiqueta)
    {
        $a_anadir = array_filter(array_map('trim', explode(',', (string) $etiqueta)), fn ($tag) => $tag !== '');

        $actuales = $this->etiquetas();

        foreach ($a_anadir as $tag) {
            if (!in_array($tag, $actuales, true)) {
                $actuales[] = $tag;
            }
        }

        $this->tags = implode(',', $actuales);
    }

    /**
     * Quita las etiquetas indicadas (acepta CSV) conservando el resto.
     * Normaliza el CSV resultante (sin entradas vacías ni comas iniciales).
     */
    public function removeEtiqueta($etiqueta)
    {
        $a_quitar = array_filter(array_map('trim', explode(',', (string) $etiqueta)), fn ($tag) => $tag !== '');

        $restantes = array_values(array_filter($this->etiquetas(), fn ($tag) => !in_array($tag, $a_quitar, true)));

        $this->tags = implode(',', $restantes);
    }
}
