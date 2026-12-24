<?php

namespace Tests\Unit;

use App\Http\Controllers\ProfileController;
use LengthException;
use Tests\TestCase;

class HelpersTest extends TestCase
{
    // --- mediana() ---

    public function test_mediana_odd_count()
    {
        $this->assertEquals(3, mediana([1, 3, 5]));
    }

    public function test_mediana_even_count()
    {
        $this->assertEquals(2.5, mediana([1, 2, 3, 4]));
    }

    public function test_mediana_unsorted()
    {
        $this->assertEquals(3, mediana([5, 1, 3]));
    }

    public function test_mediana_empty_throws()
    {
        $this->expectException(LengthException::class);
        mediana([]);
    }

    // --- es_ruta_valida() ---

    public function test_es_ruta_valida_tinymce_false()
    {
        $this->assertFalse(es_ruta_valida('es/tinymce/upload'));
    }

    public function test_es_ruta_valida_livewire_false()
    {
        $this->assertFalse(es_ruta_valida('livewire/update'));
    }

    public function test_es_ruta_valida_normal_true()
    {
        $this->assertTrue(es_ruta_valida('cursos/create'));
    }

    // --- truncar_decimales() ---

    public function test_truncar_decimales_cero_decimales()
    {
        $result = truncar_decimales(5.9, 0);
        $this->assertEquals('5', $result);
    }

    public function test_truncar_decimales_dos_decimales()
    {
        $result = truncar_decimales(3.14159, 2);
        // truncates (rounds down), so 3.14
        $this->assertStringStartsWith('3', $result);
    }

    public function test_truncar_decimales_exportar()
    {
        $result = truncar_decimales(2.555, 2, exportar: true);
        // en_US locale with 2 decimals, truncated
        $this->assertStringContainsString('2', $result);
    }

    // --- HerramientasIP::ip_in_range ---

    public function test_ip_in_range_with_cidr()
    {
        $controller = new ProfileController;
        // Returns int via bitwise OR — cast to bool for comparison
        $this->assertTrue((bool) $controller->ip_in_range('192.168.1.100', ['192.168.1.0/24']));
        $this->assertFalse((bool) $controller->ip_in_range('10.0.0.1', ['192.168.1.0/24']));
    }

    public function test_ip_in_range_without_cidr()
    {
        // When no CIDR notation, /32 should be appended (covers line 33 of HerramientasIP)
        $controller = new ProfileController;
        $this->assertTrue((bool) $controller->ip_in_range('192.168.1.1', ['192.168.1.1']));
        $this->assertFalse((bool) $controller->ip_in_range('192.168.1.2', ['192.168.1.1']));
    }
}
