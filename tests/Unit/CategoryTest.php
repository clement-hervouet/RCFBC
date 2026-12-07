<?php

namespace Tests\Unit;

use App\Support\Category;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CategoryTest extends TestCase
{
    public static function competitions(): array
    {
        return [
            ['Départementale masculine U9 - Division 3 - Phase 2', 'U9', 9, 'M', 'Départementale'],
            ['Régionale féminine U15', 'U15', 15, 'F', 'Régionale'],
            ['NATIONALE FEMININE U18 ELITE GROUPE B', 'U18', 18, 'F', 'Nationale'],
            ['Régionale masculine U21', 'U21', 21, 'M', 'Régionale'],
            ['Pré régionale masculine', 'SE', Category::SENIOR_RANK, 'M', 'Pré-régionale'],
            ['NATIONALE FEMININE 2', 'SE', Category::SENIOR_RANK, 'F', 'Nationale'],
            ['Départementale féminine vétérans - Division 2', 'VE', Category::VETERAN_RANK, 'F', 'Départementale'],
            ['COUPE DE FRANCE ROBERT BUSNEL 1/8', 'SE', Category::SENIOR_RANK, null, 'Coupe'],
            // Breton committee names: the gender letter is glued to the age.
            ['MATCHS DE CLASSEMENTS U11F D1-D2', 'U11', 11, 'F', null],
            ['MATCHS DE CLASSEMENTS U13M D1', 'U13', 13, 'M', null],
            ['U15F - Plateau 4', 'U15', 15, 'F', null],
            ['U18M - Plateau 14', 'U18', 18, 'M', null],
            ['U11M - Plateau 11', 'U11', 11, 'M', null],
            // "plateau 11" must not be read as U11.
            ['Départementale masculine seniors - Plateau 11', 'SE', Category::SENIOR_RANK, 'M', 'Départementale'],
        ];
    }

    #[DataProvider('competitions')]
    public function test_it_parses_competition_names(string $name, string $code, int $rank, ?string $gender, ?string $level): void
    {
        $category = Category::fromCompetition($name);

        $this->assertSame($code, $category->code);
        $this->assertSame($rank, $category->rank);
        $this->assertSame($gender, $category->gender);
        $this->assertSame($level, $category->level);
    }

    public function test_youth_sorts_before_seniors_before_veterans(): void
    {
        $ranks = array_map(
            fn ($n) => Category::fromCompetition($n)->rank,
            ['Régionale masculine U21', 'Départementale masculine U9', 'Pré régionale masculine', 'Départementale féminine vétérans'],
        );

        $this->assertSame([21, 9, 100, 200], $ranks);
        sort($ranks);
        $this->assertSame([9, 21, 100, 200], $ranks);
    }
}
