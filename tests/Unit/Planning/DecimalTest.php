<?php

namespace Tests\Unit\Planning;

use App\Modules\Planning\Support\Decimal;
use App\Modules\Planning\Support\Format;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalTest extends TestCase
{
    /** @return list<array<int, mixed>> */
    public static function provideInterpretaValoresDigitadosEm(): array
    {
        return [
            ['3.000,50', '3000.5000'],
            ['R$ 12.000', '12000.0000'],
            ['0,1', '0.1000'],
            ['1234.5678', '1234.5678'],
            ['-250,00', '-250.0000'],
            ['0.125', '0.1250'],
            ['999999999999999,9999', '999999999999999.9999'],
        ];
    }

    #[DataProvider('provideInterpretaValoresDigitadosEm')]
    public function test_interpreta_valores_digitados_em_pt_br_sem_perder_precisao(string $input, string $expected): void
    {
        expect(Decimal::parse($input))->toBe($expected);
    }

    /** @return list<array<int, mixed>> */
    public static function provideRecusaTextoQueNao(): array
    {
        return [[''], ['abc'], ['1,2,3'], ['1e5'], ['1,23456'], ['--1']];
    }

    #[DataProvider('provideRecusaTextoQueNao')]
    public function test_recusa_texto_que_nao_e_numero(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::parse($input);
    }

    public function test_formata_sem_passar_por_ponto_flutuante(): void
    {
        expect(Format::money('999999999999999.9900', 'BRL'))->toBe("R$\u{00A0}999.999.999.999.999,99")
            ->and(Format::money('-250.0000', 'BRL'))->toBe("−R$\u{00A0}250,00")
            ->and(Format::percent('133.3300'))->toBe('133,3%')
            ->and(Format::input('1234.5000'))->toBe('1234,5')
            ->and(Format::number('0.0000'))->toBe('0');
    }
}
