<?php

namespace Tests\Concerns;

use App\Models\Category;

trait KategorijeNaloga
{
    protected function kategorijaId(string $tip): int
    {
        return Category::firstOrCreate(['key' => "test-{$tip}"], ['label' => 'Test '.$tip, 'type' => $tip, 'color' => '#0E8275'])->id;
    }
}
