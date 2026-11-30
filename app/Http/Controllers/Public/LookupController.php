<?php

namespace App\Http\Controllers\Public;

use App\Domain\Registration\PhoneLookupService;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function __invoke(Request $request, Event $event, PhoneLookupService $lookup): JsonResponse
    {
        abort_unless($event->is_published, 404);

        $raw = $request->input('phone');
        $phone = is_string($raw) ? Phone::normalize($raw) : null;

        if ($phone === null) {
            return response()->json(['message' => 'Ingresa un celular de 10 dígitos'], 422);
        }

        return response()->json($lookup->lookup($event, $phone)->toArray());
    }
}
