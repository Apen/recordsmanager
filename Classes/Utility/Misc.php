<?php

declare(strict_types=1);

namespace Sng\Recordsmanager\Utility;

/*
 * This file is part of the "recordsmanager" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\TypoScript\AST\AstBuilder;
use TYPO3\CMS\Core\TypoScript\AST\Node\ChildNode;
use TYPO3\CMS\Core\TypoScript\AST\Node\NodeInterface;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\TypoScript\Tokenizer\LossyTokenizer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

class Misc
{
    /**
     * This function return an array with ###value###
     */
    public static function convertToMarkerArray(array $array, string $markerPrefix = ''): array
    {
        $temp = [];
        foreach ($array as $key => $val) {
            if (is_array($val)) {
                continue;
            }
            $temp[self::convertToMarker($key, $markerPrefix)] = $val;
        }

        return $temp;
    }

    /**
     * This function return a string with ###value###
     */
    public static function convertToMarker(string $value, string $markerPrefix = ''): string
    {
        return '###' . strtoupper($markerPrefix . $value) . '###';
    }

    /**
     * Load a TS string
     */
    public static function loadTS(array $conf, string $content): array
    {
        $root = new RootNode();
        self::populateTypoScriptNode($root, $conf);
        $tokenizer = new LossyTokenizer();
        $builder = new AstBuilder(new NoopEventDispatcher());

        return $builder->build($tokenizer->tokenize($content), $root)->toArray();
    }

    private static function populateTypoScriptNode(NodeInterface $parent, array $configuration): void
    {
        foreach ($configuration as $key => $value) {
            $name = rtrim((string) $key, '.');
            $node = $parent->getChildByName($name);
            if ($node === null) {
                $node = new ChildNode($name);
                $parent->addChild($node);
            }
            if (is_array($value)) {
                self::populateTypoScriptNode($node, $value);
            } else {
                $node->setValue((string) $value);
            }
        }
    }

    /**
     * Load a TS string and return array of fields
     */
    public static function loadAndExecTS(string $conf, array $data = [], string $table = ''): array
    {
        $tsArray = self::loadTS([], $conf);
        $datas = [];
        $lCobj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $lCobj->setRequest($GLOBALS['TYPO3_REQUEST']);
        foreach ($tsArray as $tsKey => $tsValue) {
            if (substr($tsKey, -1) === '.') {
                $field = substr($tsKey, 0, -1);
                $lCobj->start($data, $table);
                if (empty($tsValue['sngfunc'])) {
                    $datas[$field] = $lCobj->cObjGetSingle($tsArray[$field], $tsValue);
                } else {
                    $sngfuncs = GeneralUtility::trimExplode(',', $tsValue['sngfunc']);
                    $value = $lCobj->cObjGetSingle($tsArray[$field], $tsValue);
                    foreach ($sngfuncs as $sngfunc) {
                        switch ($sngfunc) {
                            case 'intval':
                                if (is_array($value)) {
                                    foreach ($value as $arrayKey => $arrayValue) {
                                        $value[$arrayKey] = (int) $arrayValue;
                                    }
                                } else {
                                    $value = (int) $value;
                                }

                                break;
                            case 'trimexplode':
                                $value = GeneralUtility::trimExplode($tsValue['sngfunc.']['trimexplode.']['token'], $value);

                                break;
                            default:
                                break;
                        }
                    }

                    $datas[$field] = $value;
                }
            }
        }

        return $datas;
    }

    public static function getModuleUrl(string $moduleName, array $urlParameters = []): string
    {
        $uriBuilder = GeneralUtility::makeInstance(UriBuilder::class);
        $uri = $uriBuilder->buildUriFromRoute($moduleName, $urlParameters);

        return (string) $uri;
    }

    public static function getLanguageService(): LanguageService
    {
        if (($GLOBALS['LANG'] ?? null) instanceof LanguageService) {
            return $GLOBALS['LANG'];
        }

        $factory = GeneralUtility::makeInstance(LanguageServiceFactory::class);
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $siteLanguage = $request?->getAttribute('language');
        if ($siteLanguage !== null) {
            return $factory->createFromSiteLanguage($siteLanguage);
        }

        return $factory->createFromUserPreferences($GLOBALS['BE_USER'] ?? null);
    }
}
