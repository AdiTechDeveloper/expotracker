<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CardImageController extends Controller
{
    public function __invoke(Lead $lead): BinaryFileResponse
    {
        $this->authorize('view', $lead);

        return MediaController::privateFile($lead->card_image_path, 'inline', 'image/jpeg');
    }
}
