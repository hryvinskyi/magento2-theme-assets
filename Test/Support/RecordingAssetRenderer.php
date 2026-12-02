<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ThemeAssets\Test\Support;

use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\View\Asset\File;

/**
 * An asset renderer that records every request a template makes and prints one marker element per requested file
 *
 * For unit tests of templates that render assets: the template is rendered with this renderer in place of the real
 * one, and the test asserts the recorded calls and the markers in the output. A marker is
 * `<script data-marker-file-id="Vendor_Module::js/file.js"></script>` (or `<style …>`), the file id escaped. Scripts
 * can be made to render empty, as a missing or unreadable asset does with the real renderer.
 */
class RecordingAssetRenderer implements AssetRendererInterface
{
    /**
     * @var list<array{
     *     kind: string,
     *     fileId: string,
     *     renderType: string,
     *     loadStrategy: string|null,
     *     preload: bool,
     *     options: array<mixed>
     * }> Every render request, in order
     */
    public array $calls = [];

    /**
     * @param bool $emptyScripts Whether scripts render as an empty string, as a missing or unreadable asset does
     */
    public function __construct(
        private readonly bool $emptyScripts = false
    ) {
    }

    /**
     * Refuse: a template asks for rendered tags, never builds assets
     *
     * @param string $fileId
     * @param array<mixed> $params
     * @return File
     * @throws \LogicException Always
     */
    public function createAsset(string $fileId, array $params = []): File
    {
        throw new \LogicException('The template must not create assets itself.');
    }

    /**
     * @inheritDoc
     */
    public function renderScript(
        string $fileId,
        string $renderType = self::RENDER_INLINE,
        string $loadStrategy = self::LOAD_SYNC,
        bool $preload = self::PRELOAD_DISABLED,
        array $params = [],
        array $options = []
    ): string {
        $this->calls[] = [
            'kind' => 'script',
            'fileId' => $fileId,
            'renderType' => $renderType,
            'loadStrategy' => $loadStrategy,
            'preload' => $preload,
            'options' => $options,
        ];

        return $this->emptyScripts ? '' : $this->marker('script', $fileId);
    }

    /**
     * @inheritDoc
     */
    public function renderStyle(
        string $fileId,
        string $renderType = self::RENDER_INLINE,
        bool $preload = self::PRELOAD_DISABLED,
        array $params = [],
        array $options = []
    ): string {
        $this->calls[] = [
            'kind' => 'style',
            'fileId' => $fileId,
            'renderType' => $renderType,
            'loadStrategy' => null,
            'preload' => $preload,
            'options' => $options,
        ];

        return $this->marker('style', $fileId);
    }

    /**
     * Refuse: a template asks for rendered tags, never reads asset content
     *
     * @param string $fileId
     * @param array<mixed> $params
     * @return string
     * @throws \LogicException Always
     */
    public function getContent(string $fileId, array $params = []): string
    {
        throw new \LogicException('The template must not read asset content itself.');
    }

    /**
     * The marker element printed for a requested file
     *
     * @param string $kind
     * @param string $fileId
     * @return string
     */
    private function marker(string $kind, string $fileId): string
    {
        return sprintf('<%1$s data-marker-file-id="%2$s"></%1$s>', $kind, htmlspecialchars($fileId, ENT_QUOTES));
    }
}
