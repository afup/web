<?php

declare(strict_types=1);

namespace AppBundle\Tests\AssetMapper;

use AppBundle\AssetMapper\SemanticUiGoogleFontsCompiler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\MappedAsset;

final class SemanticUiGoogleFontsCompilerTest extends TestCase
{
    private const string SEMANTIC_UI_CSS = '/*!
 * # Semantic UI 2.5.0 - Site
 */@import url(https://fonts.googleapis.com/css?family=Lato:400,700,400italic,700italic&subset=latin);body{font-family:Lato,\'Helvetica Neue\',Arial,Helvetica,sans-serif}';

    public function testSupportsOnlyTheSemanticUiStylesheet(): void
    {
        $compiler = new SemanticUiGoogleFontsCompiler();

        self::assertTrue($compiler->supports(new MappedAsset('vendor/semantic-ui/dist/semantic.min.css')));
        self::assertFalse($compiler->supports(new MappedAsset('vendor/semantic-ui/dist/semantic.min.js')));
        self::assertFalse($compiler->supports(new MappedAsset('styles/app.css')));
    }

    public function testRemovesTheGoogleFontsImport(): void
    {
        $compiled = new SemanticUiGoogleFontsCompiler()->compile(
            self::SEMANTIC_UI_CSS,
            new MappedAsset('vendor/semantic-ui/dist/semantic.min.css'),
            $this->createStub(AssetMapperInterface::class),
        );

        self::assertStringNotContainsString('fonts.googleapis.com', $compiled);
        self::assertStringContainsString('*/body{font-family:Lato,', $compiled);
    }
}
