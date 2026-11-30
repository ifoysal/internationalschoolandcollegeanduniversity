<?php

namespace App\Models;

class AdmissionDocument extends UlidModel
{
    protected $table = 'admission_documents';

    protected $fillable = ['application_id', 'type', 'file_id'];
}
