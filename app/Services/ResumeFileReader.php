<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Reads the plain text of an uploaded resume (.docx, .txt, and .pdf when a PDF reader package is installed).
 * The file is read from PHP's temporary upload and is never stored. The text is checked and masked by the
 * caller and shown to the student before anything is sent anywhere.
 */
class ResumeFileReader
{
    private const MAX_XML_BYTES = 4_000_000;

    public static function pdfAvailable(): bool
    {
        return class_exists(\Smalot\PdfParser\Parser::class);
    }

    /** File extensions that can be read right now. */
    public static function extensions(): array
    {
        return array_values(array_filter(['docx', 'txt', self::pdfAvailable() ? 'pdf' : null]));
    }

    /** @throws RuntimeException with a message that is safe to show the student. */
    public function read(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $text = match ($extension) {
                'docx' => $this->docx($file->getRealPath()),
                'txt' => $this->plain($file->getRealPath()),
                'pdf' => $this->pdf($file->getRealPath()),
                default => throw new RuntimeException('Upload a .'.implode(', .', self::extensions()).' file.'),
            };
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Throwable) {
            throw new RuntimeException('That file could not be read. Try saving it again, or paste the text instead.');
        }

        $text = trim(preg_replace(["/[ \t]+/", "/\n{3,}/"], [' ', "\n\n"], str_replace("\r", '', $text)));

        if (mb_strlen($text) < 80) {
            throw new RuntimeException('Not enough readable text was found. A scanned or image-only file cannot be read: paste the text instead.');
        }

        return $text;
    }

    private function plain(string $path): string
    {
        $text = (string) file_get_contents($path, false, null, 0, 200_000);

        if (! mb_check_encoding($text, 'UTF-8')) {
            throw new RuntimeException('That text file is not UTF-8. Save it as UTF-8 or paste the text instead.');
        }

        return $text;
    }

    private function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('That is not a valid .docx file.');
        }

        try {
            $stat = $zip->statName('word/document.xml');
            if ($stat === false) {
                throw new RuntimeException('That is not a valid .docx file.');
            }
            if ($stat['size'] > self::MAX_XML_BYTES) {
                throw new RuntimeException('That document is too large to read. Paste the text instead.');
            }
            $xml = (string) $zip->getFromName('word/document.xml', self::MAX_XML_BYTES + 1);
        } finally {
            $zip->close();
        }

        // Text only, by pattern: the XML is never parsed as XML, so nothing in it is ever loaded or run.
        $xml = preg_replace(['~<w:tab\b[^>]*/>~', '~<w:(br|cr)\b[^>]*/>~', '~</w:p>~'], ["\t", "\n", "\n"], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function pdf(string $path): string
    {
        if (! self::pdfAvailable()) {
            throw new RuntimeException('PDF files cannot be read on this installation. Upload a .docx or .txt file, or paste the text.');
        }

        return (new \Smalot\PdfParser\Parser)->parseFile($path)->getText();
    }
}
