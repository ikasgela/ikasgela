<?php

namespace Tests\Unit;

use App\Http\Controllers\FlashCardController;
use App\Http\Requests\StoreFlashCardRequest;
use App\Http\Requests\UpdateFlashCardRequest;
use App\Models\FlashCard;
use App\Models\FlashDeck;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FlashCardControllerTest extends TestCase
{
    use DatabaseTransactions;

    private FlashCardController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new FlashCardController;
    }

    public function test_index()
    {
        $result = $this->controller->index();
        $this->assertNull($result);
    }

    public function test_create()
    {
        $result = $this->controller->create();
        $this->assertNull($result);
    }

    public function test_show()
    {
        $deck = FlashDeck::factory()->create();
        $card = FlashCard::factory()->create(['flash_deck_id' => $deck->id]);
        $result = $this->controller->show($card);
        $this->assertNull($result);
    }

    public function test_edit()
    {
        $deck = FlashDeck::factory()->create();
        $card = FlashCard::factory()->create(['flash_deck_id' => $deck->id]);
        $result = $this->controller->edit($card);
        $this->assertNull($result);
    }

    public function test_store()
    {
        $request = new StoreFlashCardRequest;
        $result = $this->controller->store($request);
        $this->assertNull($result);
    }

    public function test_update()
    {
        $deck = FlashDeck::factory()->create();
        $card = FlashCard::factory()->create(['flash_deck_id' => $deck->id]);
        $request = new UpdateFlashCardRequest;
        $result = $this->controller->update($request, $card);
        $this->assertNull($result);
    }

    public function test_store_flash_card_request_authorize()
    {
        $request = new StoreFlashCardRequest;
        $this->assertTrue($request->authorize());
    }

    public function test_store_flash_card_request_rules()
    {
        $request = new StoreFlashCardRequest;
        $this->assertIsArray($request->rules());
    }

    public function test_update_flash_card_request_authorize()
    {
        $request = new UpdateFlashCardRequest;
        $this->assertTrue($request->authorize());
    }

    public function test_update_flash_card_request_rules()
    {
        $request = new UpdateFlashCardRequest;
        $this->assertIsArray($request->rules());
    }

    public function test_destroy()
    {
        $deck = FlashDeck::factory()->create();
        $card = FlashCard::factory()->create(['flash_deck_id' => $deck->id]);
        $result = $this->controller->destroy($card);
        $this->assertNull($result);
    }
}
