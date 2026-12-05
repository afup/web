<?php

declare(strict_types=1);

namespace AppBundle\AssetMapper;

use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\Compiler\AssetCompilerInterface;
use Symfony\Component\AssetMapper\MappedAsset;

/**
 * Retire du CSS de Semantic UI (installé par importmap:install, non versionné) l'@import
 * de Lato depuis Google Fonts : la police est servie par AssetMapper (assets/admin/lato.css).
 */
final class SemanticUiGoogleFontsCompiler implements AssetCompilerInterface
{
    private const string LOGICAL_PATH = 'vendor/semantic-ui/dist/semantic.min.css';

    public function supports(MappedAsset $asset): bool
    {
        return $asset->logicalPath === self::LOGICAL_PATH;
    }

    public function compile(string $content, MappedAsset $asset, AssetMapperInterface $assetMapper): string
    {
        return (string) preg_replace('#@import\s+url\(\s*[\'"]?https://fonts\.googleapis\.com/[^)]*\)\s*;#', '', $content);
    }
}
