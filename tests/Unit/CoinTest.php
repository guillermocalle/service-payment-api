<?php

namespace Tests\Unit;

use App\Models\Coin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// use PHPUnit\Framework\TestCase;

class CoinTest extends TestCase
{

    use RefreshDatabase;

    public function test_create_coin_successfully()
    {
        $coin = Coin::createCoin('PE');
        $this->assertDatabaseHas('coins', ['name' => 'PE']);
        $this->assertEquals('PE', $coin->getNameCoin());
    }

    public function test_get_all_coins()
    {
        Coin::createCoin('usd');
        Coin::createCoin('eur');

        $coins = Coin::getAllCoins();
        $this->assertCount(2, $coins);
    }

    public function test_get_coin_by_id()
    {
        $coin = Coin::createCoin('usd');

        $found = Coin::getCoinById($coin->id);

        $this->assertEquals('USD', $found->getNameCoin());
    }

    public function test_update_coin()
    {
        Coin::createCoin('usd');

        $coin2 = Coin::createCoin('eur');

        $coin2->updateCoin('usd');

    }


    public function test_it_sets_the_name_when_provided()
    {
        $coin = Coin::at('USD');

        $this->assertEquals('USD', $coin->getNameCoin());
    }

    public function test_it_allows_changing_the_name_after_creation()
    {
        $coin = Coin::at('BS');
        $coin->setNameCoin('USD');

        $this->assertEquals('USD', $coin->getNameCoin());
    }

    public function test_format_coin()
    {
        $coin = Coin::at('bs');

        $this->assertEquals('BS', $coin->formatCoin());
    }

    public function test_format_coin2()
    {
        $coin = Coin::at('bs');
        $coin2 = Coin::at('BS');

        $this->assertTrue($coin->compareCoin($coin2));
    }
}

