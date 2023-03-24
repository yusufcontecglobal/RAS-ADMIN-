<?php

namespace App\Models;

class ListOfAttachmentFromHtml
{
    private $attachments = [];

    public function appendAttachment(AttachmentFromHtml $attachmentFromHtml) {
        $this->attachments[] = $attachmentFromHtml;
    }

    public function getAttachments() {
        return $this->attachments;
    }
}
