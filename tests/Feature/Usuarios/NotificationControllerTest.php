<?php

namespace Tests\Feature\Usuarios;

use App\Mail\NotificationTest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->alumno);

        // When
        $response = $this->get(route('notifications.edit'));

        // Then
        $response->assertSuccessful()->assertSee(__('Notification settings'));
    }

    public function test_not_auth_not_edit()
    {
        // When
        $response = $this->get(route('notifications.edit'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = [
            'notificacion_mensaje_recibido' => true,
            'notificacion_feedback_recibido' => true,
        ];

        // When
        $response = $this->put(route('notifications.update'), $data);

        // Then
        $response->assertSuccessful()->assertSee(__('Notification settings'));
    }

    public function test_not_auth_not_update()
    {
        // When
        $response = $this->put(route('notifications.update'), []);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_test()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        Mail::fake();

        // When
        $response = $this->get(route('notifications.test'));

        // Then
        $response->assertRedirect(route('notifications.edit'));
        Mail::assertQueued(NotificationTest::class);
    }

    public function test_not_auth_not_test()
    {
        // Auth
        // When
        $response = $this->get(route('notifications.test'));

        // Then
        $response->assertRedirect(route('login'));
    }
}
