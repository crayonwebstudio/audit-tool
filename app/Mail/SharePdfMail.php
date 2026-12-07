<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class SharePdfMail extends Mailable
{

    public $pdfPath;
    public $filename;
    public $report_letter;

    // Constructor to accept and set values
    public function __construct($pdfPath, $filename,$report_letter)
    {
        $this->pdfPath = $pdfPath;
        $this->filename = $filename;
        $this->report_letter = $report_letter;
    }

    public function build()
    {
        return $this->subject(formatTitle([__('Shared PDF Document'), config('settings.title')]))
            ->markdown('emails.sharepdf', [
                'report_letter' => $this->report_letter,
            ])
            ->attach($this->pdfPath, [
                'as' =>  $this->filename,
                'mime' => 'application/pdf',
            ]);
    }
}
