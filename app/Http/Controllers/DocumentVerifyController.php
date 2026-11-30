<?php

namespace App\Http\Controllers;

use App\Models\IssuedDocument;
use Illuminate\View\View;

class DocumentVerifyController extends Controller
{
    public function show(string $token): View
    {
        $document = IssuedDocument::where('verification_token', $token)->first();

        return view('public.verify-document', [
            'document' => $document,
            'valid' => $document && $document->status === 'issued',
        ]);
    }
}
