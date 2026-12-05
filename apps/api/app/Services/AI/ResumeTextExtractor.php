<?php

namespace App\Services\AI;

use App\Exceptions\ApiException;
use App\Models\Resume;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/** Texte brut d'un CV (PDF ou Word .docx), pour l'envoyer à l'IA. */
class ResumeTextExtractor
{
    private const MAX_CHARS = 12000;

    public function extract(Resume $resume): string
    {
        $path = Storage::disk('local')->path($resume->path);
        $extension = strtolower(pathinfo($resume->original_name, PATHINFO_EXTENSION));

        $text = match ($extension) {
            'pdf' => $this->pdf($path),
            'docx' => $this->docx($path),
            default => throw new ApiException('Seuls les CV au format PDF ou Word (.docx) peuvent être lus automatiquement.', 'unsupported_format', 422),
        };

        $text = trim(preg_replace('/[ \t]+/u', ' ', preg_replace("/\n{3,}/", "\n\n", $text)));

        if (mb_strlen($text) < 80) {
            throw new ApiException('Ce CV ne contient pas de texte lisible (document scanné ?). Remplissez votre profil manuellement.', 'unreadable_resume', 422);
        }

        return mb_substr($text, 0, self::MAX_CHARS);
    }

    private function pdf(string $path): string
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new ApiException('La lecture des PDF n’est pas encore installée sur le serveur.', 'unsupported_format', 422);
        }

        try {
            return (new \Smalot\PdfParser\Parser)->parseFile($path)->getText();
        } catch (\Throwable) {
            throw new ApiException('Ce PDF ne peut pas être lu. Essayez avec une autre version de votre CV.', 'unreadable_resume', 422);
        }
    }

    private function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw new ApiException('Ce document Word ne peut pas être lu.', 'unreadable_resume', 422);
        }
        $zip->close();

        $xml = str_replace(['</w:p>', '<w:tab/>', '<w:br/>'], ["\n", ' ', "\n"], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
