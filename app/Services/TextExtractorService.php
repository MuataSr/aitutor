<?php

namespace App\Services;

use PhpOffice\PhpWord\IOFactory as PhpWordIOFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\HTMLToMarkdown\HtmlConverter;

class TextExtractorService
{
    protected ?string $pdftotextPath;

    public function __construct()
    {
        $this->pdftotextPath = config('services.pdftotext.path', '/usr/bin/pdftotext');
    }

    /**
     * Extract text from a file based on its extension.
     *
     * @param string $filePath Path to the file
     * @param string $extension File extension (pdf, docx, pptx, etc.)
     * @return string Extracted text
     */
    public function extract(string $filePath, string $extension): string
    {
        $method = 'extract' . ucfirst(strtolower($extension));

        if (!method_exists($this, $method)) {
            throw new \Exception("Unsupported file format: {$extension}");
        }

        return $this->$method($filePath);
    }

    /**
     * Extract text from PDF files.
     */
    public function extractPdf(string $filePath): string
    {
        try {
            if (!file_exists($this->pdftotextPath)) {
                throw new \Exception("pdftotext binary not found at {$this->pdftotextPath}");
            }

            if (!file_exists($filePath)) {
                throw new \Exception("PDF file not found: {$filePath}");
            }

            $text = (new \Spatie\PdfToText\Pdf($this->pdftotextPath))->getText($filePath);

            if (empty(trim($text))) {
                throw new \Exception("PDF extracted empty text");
            }

            Log::info('TextExtractor: PDF extraction successful', [
                'path' => $filePath,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: PDF extraction failed, using fallback', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            // Return empty string so caller can use mock data
            return '';
        }
    }

    /**
     * Extract text from DOCX files.
     */
    public function extractDocx(string $filePath): string
    {
        try {
            if (!file_exists($filePath)) {
                throw new \Exception("DOCX file not found: {$filePath}");
            }

            $phpWord = PhpWordIOFactory::load($filePath, 'Word2007');
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $text .= $this->extractTextFromElement($element) . "\n";
                }
            }

            if (empty(trim($text))) {
                throw new \Exception("DOCX extracted empty text");
            }

            Log::info('TextExtractor: DOCX extraction successful', [
                'path' => $filePath,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: DOCX extraction failed', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Extract text from PPTX (PowerPoint) files.
     */
    public function extractPptx(string $filePath): string
    {
        try {
            if (!file_exists($filePath)) {
                throw new \Exception("PPTX file not found: {$filePath}");
            }

            $zip = new \ZipArchive();
            if ($zip->open($filePath) !== true) {
                throw new \Exception("Cannot open PPTX file: {$filePath}");
            }

            $text = '';
            $slideCount = 0;

            // PPTX is a zip file containing XML documents
            // Slides are in ppt/slides/slide*.xml
            for ($i = 1; $i <= 50; $i++) {
                $slidePath = "ppt/slides/slide{$i}.xml";
                if ($zip->locateName($slidePath) !== false) {
                    $slideXml = $zip->getFromName($slidePath);
                    $slideText = $this->extractTextFromXml($slideXml);
                    if (!empty(trim($slideText))) {
                        $text .= "=== Slide {$i} ===\n{$slideText}\n\n";
                        $slideCount++;
                    }
                } else {
                    break; // No more slides
                }
            }

            $zip->close();

            if (empty(trim($text))) {
                throw new \Exception("PPTX extracted empty text");
            }

            Log::info('TextExtractor: PPTX extraction successful', [
                'path' => $filePath,
                'slides' => $slideCount,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: PPTX extraction failed', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Extract text from plain text files (TXT).
     */
    public function extractTxt(string $filePath): string
    {
        try {
            $text = file_get_contents($filePath);

            if ($text === false) {
                throw new \Exception("Cannot read TXT file: {$filePath}");
            }

            Log::info('TextExtractor: TXT extraction successful', [
                'path' => $filePath,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: TXT extraction failed', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Extract text from Markdown files.
     */
    public function extractMd(string $filePath): string
    {
        try {
            $text = file_get_contents($filePath);

            if ($text === false) {
                throw new \Exception("Cannot read MD file: {$filePath}");
            }

            Log::info('TextExtractor: MD extraction successful', [
                'path' => $filePath,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: MD extraction failed', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Extract text from HTML files.
     */
    public function extractHtml(string $filePath): string
    {
        try {
            $html = file_get_contents($filePath);

            if ($html === false) {
                throw new \Exception("Cannot read HTML file: {$filePath}");
            }

            // Strip script and style tags
            $html = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html);
            $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);

            // Convert HTML to markdown, then strip markdown
            $converter = new HtmlConverter([
                'remove_nodes' => 'script style nav footer header',
            ]);

            $markdown = $converter->convert($html);

            // Strip markdown syntax to get plain text
            $text = preg_replace('/\*\*([^*]+)\*\*/', '$1', $markdown); // Bold
            $text = preg_replace('/\*([^*]+)\*/', '$1', $text); // Italic
            $text = preg_replace('/##+\s*/', "\n", $text); // Headers
            $text = preg_replace('/\n\s*[-*]\s*/', "\n", $text); // Lists
            $text = preg_replace('/\[([^\]]+)\]\([^\)]+\)/', '$1', $text); // Links
            $text = preg_replace('/!\[([^\]]*)\]\([^\)]+\)/', '$1', $text); // Images

            // Clean up whitespace
            $text = preg_replace('/\n{3,}/', "\n\n", $text);
            $text = trim($text);

            if (empty($text)) {
                throw new \Exception("HTML extracted empty text");
            }

            Log::info('TextExtractor: HTML extraction successful', [
                'path' => $filePath,
                'length' => strlen($text),
            ]);

            return $text;
        } catch (\Exception $e) {
            Log::warning('TextExtractor: HTML extraction failed', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Extract text from a PhpWord element.
     */
    protected function extractTextFromElement($element): string
    {
        $text = '';

        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $text .= $this->extractTextFromElement($child);
            }
        } elseif (method_exists($element, 'getText')) {
            $text .= $element->getText() . ' ';
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            foreach ($element->getElements() as $child) {
                $text .= $this->extractTextFromElement($child);
            }
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\Text) {
            $text .= $element->getText();
        }

        return $text;
    }

    /**
     * Extract text from XML content (used for PPTX).
     */
    protected function extractTextFromXml(string $xml): string
    {
        $text = '';

        // Parse XML and extract text content
        libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $doc->loadXML($xml);

        $paragraphs = $doc->getElementsByTagName('p'); // DrawingML text
        $textElements = $doc->getElementsByTagName('t'); // Text content

        foreach ($textElements as $t) {
            if ($t->nodeValue) {
                $text .= trim($t->nodeValue) . ' ';
            }
        }

        return trim($text);
    }

    /**
     * Get supported file extensions.
     */
    public function getSupportedExtensions(): array
    {
        return ['pdf', 'docx', 'pptx', 'txt', 'md', 'html'];
    }

    /**
     * Check if an extension is supported.
     */
    public function isSupported(string $extension): bool
    {
        return in_array(strtolower($extension), $this->getSupportedExtensions());
    }
}
