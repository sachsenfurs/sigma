<?php

namespace App\Services;

use DeepL\DeepLClient;
use DeepL\DeepLException;
use Illuminate\Support\Facades\Cache;

class Translator
{
    private ?DeepLClient $translator = null;

    public function __construct(
        private readonly ?string $authKey,
        private string $sourceLang = "de",
        private readonly string $targetLang = "en-US"
    ) {
        $this->sourceLang = $this->parseLanguage($this->sourceLang);

        if (filled($this->authKey)) {
            $this->translator = new DeepLClient($this->authKey);
        }
    }

    public function getUsage(): ?\DeepL\Usage {
        try {
            return $this->translator?->getUsage();
        } catch (DeepLException) {
            return null;
        }
    }

    public function translate($text, $sourceLang = null, $targetLang = null) {
        // source language MUST BE be a 2 character language code!
        // https://developers.deepl.com/docs/v/de/resources/supported-languages#source-languages
        $sourceLang = $this->parseLanguage($sourceLang ?? $this->sourceLang);

        if($targetLang == null)
            $targetLang = $this->targetLang;

        try {
            return Cache::remember(md5($text . $sourceLang . $targetLang), 3600 * 24 * 14, function () use ($targetLang, $sourceLang, $text) {
                $result = $this->translator?->translateText(
                    $text,
                    $sourceLang,
                    $targetLang
                );

                return $result?->text;
            }) ?? $text;
        } catch(\Exception $e) {
            return $text;
        }
    }

    private function parseLanguage(string $languageCode): string|null {
        if($languageCode == null)
            return null;

        $lang = explode("-", $languageCode);
        return $lang[0];
    }
}
