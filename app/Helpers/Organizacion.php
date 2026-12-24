<?php

if (!function_exists('subdominio')) {

    /**
     * description
     */
    function organizacion()
    {
        return !empty(subdominio()) ? subdominio() : 'ikasgela';
    }
}
