<?php

namespace Tests\Unit;

use App\Import\HtmlTransformer;
use PHPUnit\Framework\TestCase;

class HtmlTransformerTest extends TestCase
{
    private function transform(string $html): string
    {
        return (new HtmlTransformer(
            fn (string $path): int => $path === 'Altlieferingertage/2010' ? 7 : 8,
            fn (array $q): ?string => ($q['id'] ?? '') === '22' ? '/archiv/afrika-1003' : null,
        ))->transform($html);
    }

    public function test_gallery_is_replaced_and_markup_kept(): void
    {
        $this->assertSame('<p class="Stil4">[[galerie:7]]</p>',
            $this->transform('<p class="Stil4">{gallery}Altlieferingertage/2010{/gallery}</p>'));
    }

    public function test_gallery_options_are_parsed(): void
    {
        $this->assertSame(['Nostalgie', ['sort' => '1', 'limit_quantity' => '4']],
            HtmlTransformer::parseGallery('Nostalgie,sort=1,Limit_quantity=4'));
        $this->assertSame('', HtmlTransformer::parseGallery('../geheim')[0]);
    }

    public function test_only_resolvable_index_links_change(): void
    {
        $this->assertSame('<a href="/archiv/afrika-1003">x</a>',
            $this->transform('<a href="index.php?option=com_content&amp;view=article&amp;id=22&amp;catid=9">x</a>'));
        foreach (['<a href="images/a.pdf">x</a>', '<a href="index.php?view=article&amp;id=99">x</a>', '<a href="https://example.org/index.php?id=22">x</a>'] as $html) {
            $this->assertSame($html, $this->transform($html));
        }
    }
}
