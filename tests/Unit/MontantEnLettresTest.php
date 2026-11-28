<?php

namespace Tests\Unit;

use App\Support\MontantEnLettres;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MontantEnLettresTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function nombres(): array
    {
        return [
            'zéro' => [0, 'zéro'],
            'un' => [1, 'un'],
            'seize' => [16, 'seize'],
            'dix-sept' => [17, 'dix-sept'],
            'vingt et un' => [21, 'vingt et un'],
            'trente-deux' => [32, 'trente-deux'],
            'soixante-dix' => [70, 'soixante-dix'],
            'soixante et onze' => [71, 'soixante et onze'],
            'soixante-dix-neuf' => [79, 'soixante-dix-neuf'],
            'quatre-vingts' => [80, 'quatre-vingts'],
            'quatre-vingt-un' => [81, 'quatre-vingt-un'],
            'quatre-vingt-onze' => [91, 'quatre-vingt-onze'],
            'cent' => [100, 'cent'],
            'deux cents' => [200, 'deux cents'],
            'deux cent un' => [201, 'deux cent un'],
            'mille' => [1000, 'mille'],
            'deux mille' => [2000, 'deux mille'],
            'quatre-vingt mille' => [80_000, 'quatre-vingt mille'],
            'deux cent mille' => [200_000, 'deux cent mille'],
            'un million' => [1_000_000, 'un million'],
            'deux cents millions' => [200_000_000, 'deux cents millions'],
            'quatre-vingts millions' => [80_000_000, 'quatre-vingts millions'],
            'montant courant' => [1_121_000, 'un million cent vingt et un mille'],
            'montant détaillé' => [250_480, 'deux cent cinquante mille quatre cent quatre-vingts'],
            'milliard' => [3_000_000_001, 'trois milliards un'],
            'maximum' => [999_999_999_999, 'neuf cent quatre-vingt-dix-neuf milliards neuf cent quatre-vingt-dix-neuf millions neuf cent quatre-vingt-dix-neuf mille neuf cent quatre-vingt-dix-neuf'],
        ];
    }

    #[DataProvider('nombres')]
    public function test_conversion_en_lettres(int $nombre, string $attendu): void
    {
        $this->assertSame($attendu, MontantEnLettres::convertir($nombre));
    }

    public function test_formulation_en_francs_cfa(): void
    {
        $this->assertSame('Cent six mille deux cents francs CFA', MontantEnLettres::enFrancsCfa(106_200));
    }

    public function test_les_montants_hors_limites_sont_refuses(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MontantEnLettres::convertir(-1);
    }
}
