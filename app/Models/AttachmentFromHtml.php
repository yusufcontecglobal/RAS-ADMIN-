<?php

namespace App\Models;

class AttachmentFromHtml
{
    private $html;
    private $fileName;
    private $fileMime;
    
    public function __construct(string $html, string $fileName, string $fileMime)
    {
        $this->html = $html;
        $this->fileName = $fileName;
        $this->fileMime = $fileMime;
    }

    public function getHtml(): string {
        return $this->html;
    }

    public function getFileName(): string {
        return $this->fileName;
    }

    public function getFileMime(): string {
        return $this->fileMime;
    }
}
